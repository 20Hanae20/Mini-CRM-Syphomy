<?php

namespace App\User\Service;

use App\Entity\Assignment;
use App\Entity\AuditLog;
use App\Entity\Lead;
use App\Entity\Notification;
use App\Entity\PasswordResetToken;
use App\Entity\RefreshToken;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Shared\Contract\AuditLoggerInterface;
use App\Shared\Exception\ApiException;
use App\Shared\Normalizer\UserNormalizer;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserManagementService
{
    private const ALLOWED_ROLES = ['ROLE_ADMIN', 'ROLE_COMMERCIAL'];
    private const EDITABLE_FIELDS = ['firstName', 'lastName', 'email', 'role', 'phone', 'city', 'password'];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly UserNormalizer $normalizer,
    ) {
    }

    public function listUsers(int $page, int $limit, User $actor): array
    {
        $rows = $this->users->findAllWithLeadCounts();
        $total = count($rows);
        $items = [];
        $pageOffset = $page - 1;
        $offset = $pageOffset > intdiv(PHP_INT_MAX, $limit)
            ? PHP_INT_MAX
            : $pageOffset * $limit;

        foreach (array_slice($rows, $offset, $limit) as $row) {
            /** @var User $user */
            $user = $row[0];
            $items[] = [
                ...$this->normalizer->normalizeEntity($user),
                'leadsCount' => (int) $row['leadsCount'],
                'activeLeadsCount' => (int) $row['activeLeadsCount'],
            ];
        }

        $this->auditLogger->log('USER_LISTED', [
            'actor' => $actor,
            'entityType' => 'User',
            'afterValue' => json_encode(['page' => $page, 'limit' => $limit], JSON_THROW_ON_ERROR),
        ]);

        return [
            'items' => $items,
            'users' => $items,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => (int) ceil($total / $limit),
        ];
    }

    public function createUser(array $payload, User $actor): array
    {
        $firstName = $this->requiredString($payload, 'firstName', 100);
        $lastName = $this->requiredString($payload, 'lastName', 100);
        $email = $this->validatedEmail($this->requiredString($payload, 'email', 180));
        $password = $this->validatedPassword($this->requiredString($payload, 'password', 4096));
        $role = $this->validatedRole($payload['role'] ?? null);
        $phone = $this->optionalString($payload, 'phone', 30);
        $city = $this->optionalString($payload, 'city', 100);

        $this->assertEmailAvailable($email);

        $user = (new User())
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setEmail($email)
            ->setRole($role)
            ->setPhone($phone)
            ->setCity($city)
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $user->setPasswordHash($this->passwordHasher->hashPassword($user, $password));

        try {
            $this->entityManager->wrapInTransaction(function () use ($user, $actor): void {
                $this->entityManager->persist($user);
                $this->entityManager->flush();
                $this->auditLogger->log('USER_CREATED', [
                    'actor' => $actor,
                    'entityType' => 'User',
                    'entityId' => $user->getId(),
                    'afterValue' => $this->snapshot($user),
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw new ApiException(JsonResponse::HTTP_CONFLICT, 'A user with this email already exists.', [], $exception);
        }

        return $this->serializeUser($user);
    }

    public function updateUser(int $id, array $payload, User $actor): array
    {
        $user = $this->getUser($id);
        $unknownFields = array_diff(array_keys($payload), self::EDITABLE_FIELDS);
        if ([] !== $unknownFields) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'The request contains unsupported fields.');
        }
        if ([] === $payload) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'At least one user field is required.');
        }

        $before = $this->snapshot($user);
        $changes = [];
        if (array_key_exists('email', $payload)) {
            $changes['email'] = $this->validatedEmail($this->requiredString($payload, 'email', 180));
            $this->assertEmailAvailable($changes['email'], $user);
        }
        if (array_key_exists('firstName', $payload)) {
            $changes['firstName'] = $this->requiredString($payload, 'firstName', 100);
        }
        if (array_key_exists('lastName', $payload)) {
            $changes['lastName'] = $this->requiredString($payload, 'lastName', 100);
        }
        if (array_key_exists('role', $payload)) {
            $changes['role'] = $this->validatedRole($payload['role']);
        }
        if (array_key_exists('phone', $payload)) {
            $changes['phone'] = $this->optionalString($payload, 'phone', 30);
        }
        if (array_key_exists('city', $payload)) {
            $changes['city'] = $this->optionalString($payload, 'city', 100);
        }
        if (array_key_exists('password', $payload)) {
            $password = $this->validatedPassword($this->requiredString($payload, 'password', 4096));
            $changes['passwordHash'] = $this->passwordHasher->hashPassword($user, $password);
        }

        try {
            $this->entityManager->wrapInTransaction(function () use ($user, $changes, $actor, $before): void {
                if (array_key_exists('firstName', $changes)) {
                    $user->setFirstName($changes['firstName']);
                }
                if (array_key_exists('lastName', $changes)) {
                    $user->setLastName($changes['lastName']);
                }
                if (array_key_exists('email', $changes)) {
                    $user->setEmail($changes['email']);
                }
                if (array_key_exists('role', $changes)) {
                    $user->setRole($changes['role']);
                }
                if (array_key_exists('phone', $changes)) {
                    $user->setPhone($changes['phone']);
                }
                if (array_key_exists('city', $changes)) {
                    $user->setCity($changes['city']);
                }
                if (array_key_exists('passwordHash', $changes)) {
                    $user->setPasswordHash($changes['passwordHash']);
                }

                $this->entityManager->flush();
                $this->auditLogger->log('USER_UPDATED', [
                    'actor' => $actor,
                    'entityType' => 'User',
                    'entityId' => $user->getId(),
                    'beforeValue' => $before,
                    'afterValue' => $this->snapshot($user),
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw new ApiException(JsonResponse::HTTP_CONFLICT, 'A user with this email already exists.', [], $exception);
        }

        return $this->serializeUser($user);
    }

    public function setUserStatus(int $id, bool $isActive, User $actor): array
    {
        $user = $this->getUser($id);
        if (!$isActive && $user->getId() === $actor->getId()) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'You cannot deactivate your own account.');
        }

        $before = $this->snapshot($user);
        $this->entityManager->wrapInTransaction(function () use ($user, $isActive, $actor, $before): void {
            $user->setIsActive($isActive);
            if (!$isActive && 'ACTIVE' === $user->getApprovalStatus()) {
                $user->setApprovalStatus('DISABLED');
            } elseif ($isActive && 'DISABLED' === $user->getApprovalStatus()) {
                $user->setApprovalStatus('ACTIVE');
            }

            $this->entityManager->flush();
            $this->auditLogger->log('USER_STATUS_UPDATED', [
                'actor' => $actor,
                'entityType' => 'User',
                'entityId' => $user->getId(),
                'beforeValue' => $before,
                'afterValue' => $this->snapshot($user),
            ]);
        });

        return $this->serializeUser($user);
    }

    public function deleteUser(int $id, User $actor): void
    {
        $user = $this->getUser($id);
        if ('PENDING' === $user->getApprovalStatus()) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Pending registrations cannot be deleted.');
        }

        $before = $this->snapshot($user);
        $this->entityManager->wrapInTransaction(function () use ($user, $actor, $before): void {
            $this->auditLogger->log('USER_DELETED', [
                'actor' => $actor,
                'entityType' => 'User',
                'entityId' => $user->getId(),
                'beforeValue' => $before,
            ]);

            $this->entityManager->createQuery(
                'UPDATE '.AuditLog::class.' audit SET audit.actor = NULL WHERE audit.actor = :user',
            )->setParameter('user', $user)->execute();
            $this->entityManager->createQuery(
                'DELETE FROM '.RefreshToken::class.' token WHERE token.user = :user',
            )->setParameter('user', $user)->execute();
            $this->entityManager->createQuery(
                'DELETE FROM '.PasswordResetToken::class.' token WHERE token.user = :user',
            )->setParameter('user', $user)->execute();
            $this->entityManager->createQuery(
                'DELETE FROM '.Notification::class.' notification WHERE notification.recipient = :user',
            )->setParameter('user', $user)->execute();
            $this->entityManager->createQuery(
                'UPDATE App\Entity\AssignmentSettings settings SET settings.lastAssignedUser = NULL WHERE settings.lastAssignedUser = :user',
            )->setParameter('user', $user)->execute();

            $this->entityManager->remove($user);
            $this->entityManager->flush();
        });
    }

    public function reassignLeads(int $id, int $toUserId, User $actor): int
    {
        $source = $this->getUser($id);
        $target = $this->getUser($toUserId);
        if (
            'ROLE_COMMERCIAL' !== $target->getRole()
            || !$target->isActive()
            || 'ACTIVE' !== $target->getApprovalStatus()
        ) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Leads can only be reassigned to an active commercial user.');
        }
        if ($source->getId() === $target->getId()) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'The destination must differ from the source user.');
        }

        $leads = $this->entityManager->getRepository(Lead::class)->findBy(
            ['assignedTo' => $source, 'deletedAt' => null],
            ['id' => 'ASC'],
        );

        $this->entityManager->wrapInTransaction(function () use ($leads, $source, $target, $actor): void {
            foreach ($leads as $lead) {
                $lead->setAssignedTo($target)->setUpdatedAt(new \DateTimeImmutable());
                $this->entityManager->persist(
                    (new Assignment())
                        ->setLead($lead)
                        ->setAssignee($target)
                        ->setAssignedBy($actor)
                        ->setReason('USER_REASSIGNMENT'),
                );
                $this->auditLogger->log('LEAD_REASSIGNED', [
                    'actor' => $actor,
                    'entityType' => 'Lead',
                    'entityId' => $lead->getId(),
                    'beforeValue' => json_encode(['assignedToId' => $source->getId()], JSON_THROW_ON_ERROR),
                    'afterValue' => json_encode(['assignedToId' => $target->getId()], JSON_THROW_ON_ERROR),
                ]);
            }

            $this->auditLogger->log('USER_LEADS_REASSIGNED', [
                'actor' => $actor,
                'entityType' => 'User',
                'entityId' => $source->getId(),
                'beforeValue' => json_encode(['toUserId' => $target->getId()], JSON_THROW_ON_ERROR),
                'afterValue' => json_encode([
                    'toUserId' => $target->getId(),
                    'reassignedCount' => count($leads),
                ], JSON_THROW_ON_ERROR),
            ]);
        });

        return count($leads);
    }

    private function getUser(int $id): User
    {
        $user = $this->users->find($id);
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'User not found.');
        }

        return $user;
    }

    private function serializeUser(User $user): array
    {
        $row = $this->users->findAllWithLeadCounts($user)[0] ?? null;

        return [
            ...$this->normalizer->normalizeEntity($user),
            'leadsCount' => (int) ($row['leadsCount'] ?? 0),
            'activeLeadsCount' => (int) ($row['activeLeadsCount'] ?? 0),
        ];
    }

    private function snapshot(User $user): string
    {
        return json_encode($this->normalizer->normalizeEntity($user), JSON_THROW_ON_ERROR);
    }

    private function assertEmailAvailable(string $email, ?User $except = null): void
    {
        $existing = $this->users->findOneBy(['emailNormalized' => $email]);
        if ($existing instanceof User && $existing->getId() !== $except?->getId()) {
            throw new ApiException(JsonResponse::HTTP_CONFLICT, 'A user with this email already exists.');
        }
    }

    private function requiredString(array $payload, string $field, int $maxLength): string
    {
        $value = $payload[$field] ?? null;
        if (!is_string($value) || '' === trim($value) || mb_strlen(trim($value)) > $maxLength) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, sprintf('%s is invalid.', $field));
        }

        return trim($value);
    }

    private function optionalString(array $payload, string $field, int $maxLength): ?string
    {
        if (!array_key_exists($field, $payload) || null === $payload[$field]) {
            return null;
        }
        if (!is_string($payload[$field]) || mb_strlen(trim($payload[$field])) > $maxLength) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, sprintf('%s is invalid.', $field));
        }

        $value = trim($payload[$field]);

        return '' === $value ? null : $value;
    }

    private function validatedEmail(string $email): string
    {
        $email = strtolower($email);
        if (false === filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Email is invalid.');
        }

        return $email;
    }

    private function validatedPassword(string $password): string
    {
        if (1 !== preg_match('/\A(?=.*[A-Z])(?=.*\d).{8,}\z/', $password)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Password must be at least 8 characters long and include an uppercase letter and a number.');
        }

        return $password;
    }

    private function validatedRole(mixed $role): string
    {
        if (!is_string($role) || !in_array($role, self::ALLOWED_ROLES, true)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Role is invalid.');
        }

        return $role;
    }
}

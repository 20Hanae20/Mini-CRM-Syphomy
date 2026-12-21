<?php

namespace App\Auth\Controller;

use App\Entity\PasswordResetToken;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Shared\Exception\ApiException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

final class AccountController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly RateLimiterFactory $registerLimiter,
        private readonly RateLimiterFactory $forgotPasswordLimiter,
        private readonly RateLimiterFactory $resetPasswordLimiter,
    ) {
    }

    #[Route('/auth/register', name: 'api_v1_auth_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $limit = $this->registerLimiter->create($request->getClientIp() ?? 'unknown')->consume();
        if (!$limit->isAccepted()) {
            throw $this->tooManyRequests($limit);
        }

        $payload = $this->jsonPayload($request);
        $firstName = $this->requiredString($payload, 'firstName', 100);
        $lastName = $this->requiredString($payload, 'lastName', 100);
        $email = $this->email($payload);
        $password = $this->password($payload);

        if (!$this->users->findOneBy(['emailNormalized' => $email])) {
            $user = (new User())
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setEmail($email)
                ->setRole('ROLE_COMMERCIAL')
                ->setIsActive(false)
                ->setApprovalStatus('PENDING');
            $user->setPasswordHash($this->passwordHasher->hashPassword($user, $password));
            try {
                $this->entityManager->persist($user);
                $this->entityManager->flush();
            } catch (UniqueConstraintViolationException) {
                // Keep registration responses enumeration-safe even under a concurrent duplicate.
            }
        }

        return $this->json([
            'message' => 'If the email is available, a registration request was received.',
        ], JsonResponse::HTTP_CREATED);
    }

    #[Route('/auth/forgot-password', name: 'api_v1_auth_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request): JsonResponse
    {
        $payload = $this->jsonPayload($request);
        $emailKey = strtolower(trim((string) ($payload['email'] ?? ''))) ?: 'unknown';
        $limit = $this->forgotPasswordLimiter->create(($request->getClientIp() ?? 'unknown').'|'.$emailKey)->consume();
        if (!$limit->isAccepted()) {
            throw $this->tooManyRequests($limit);
        }
        $email = $this->email($payload);

        $user = $this->users->findOneBy(['emailNormalized' => $email]);
        if ($user instanceof User) {
            $rawToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $resetToken = (new PasswordResetToken())
                ->setUser($user)
                ->setToken(hash('sha256', $rawToken))
                ->setExpiresAt(new \DateTimeImmutable('+30 minutes'));

            $this->entityManager->persist($resetToken);
            $this->entityManager->flush();

            $html = $this->twig->render('emails/password-reset.html.twig', [
                'resetUrl' => 'http://localhost:3000/reinitialiser?token='.$rawToken,
            ]);
            $this->mailer->send(
                (new Email())
                    ->from('no-reply@yallead.local')
                    ->to($user->getEmail())
                    ->subject('Reset your password')
                    ->html($html),
            );
        }

        return $this->json([
            'message' => 'If an account exists for this email, password reset instructions have been sent.',
        ]);
    }

    #[Route('/auth/reset-password', name: 'api_v1_auth_reset_password', methods: ['POST'])]
    public function resetPassword(Request $request): JsonResponse
    {
        $payload = $this->jsonPayload($request);
        $limit = $this->resetPasswordLimiter->create($request->getClientIp() ?? 'unknown')->consume();
        if (!$limit->isAccepted()) {
            throw $this->tooManyRequests($limit);
        }

        $rawToken = $payload['token'] ?? null;
        if (!is_string($rawToken) || '' === $rawToken) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Invalid or expired reset token.');
        }

        $password = $this->password($payload);
        $token = $this->entityManager->getRepository(PasswordResetToken::class)->findOneBy([
            'token' => hash('sha256', $rawToken),
        ]);
        if (
            !$token instanceof PasswordResetToken
            || null !== $token->getUsedAt()
            || $token->getExpiresAt() <= new \DateTimeImmutable()
        ) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Invalid or expired reset token.');
        }

        $user = $token->getUser();
        $user->setPasswordHash($this->passwordHasher->hashPassword($user, $password));
        $token->setUsedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $this->json(['message' => 'Password reset successful.']);
    }

    private function tooManyRequests($limit): ApiException
    {
        $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());

        return new ApiException(429, 'Too many requests.', ['retryAfter' => $retryAfter], headers: ['Retry-After' => (string) $retryAfter]);
    }

    /** @return array<string, mixed> */
    private function jsonPayload(Request $request): array
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, 'Request body must be valid JSON.');
        }

        return is_array($payload) ? $payload : [];
    }

    private function requiredString(array $payload, string $field, int $maxLength): string
    {
        $value = $payload[$field] ?? null;
        if (!is_string($value) || '' === trim($value) || mb_strlen(trim($value)) > $maxLength) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, $field.' is invalid.');
        }

        return trim($value);
    }

    private function email(array $payload): string
    {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        if ('' === $email || false === filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Email is invalid.');
        }

        return $email;
    }

    private function password(array $payload): string
    {
        $password = $payload['password'] ?? null;
        if (!is_string($password) || 1 !== preg_match('/\A(?=.*[A-Z])(?=.*\d).{8,}\z/', $password)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Password must be at least 8 characters long and include an uppercase letter and a number.');
        }

        return $password;
    }
}

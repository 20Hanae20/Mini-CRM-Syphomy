<?php

namespace App\Auth\Controller;

use App\Entity\User;
use App\Shared\Exception\ApiException;
use App\Shared\Normalizer\UserNormalizer;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class MeController extends AbstractController
{
    #[Route('/auth/me', name: 'api_v1_auth_me', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/auth/me',
        summary: 'Get the authenticated user',
        tags: ['Authentication'],
        security: [['Bearer' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Current user'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function __invoke(TokenStorageInterface $security, UserNormalizer $normalizer): JsonResponse
    {
        $token = $security->getToken();
        if (!$token) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }
        $user = $token->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        return $this->json($normalizer->normalizeEntity($user));
    }

    #[Route('/auth/me', name: 'api_v1_auth_me_update', methods: ['PATCH'])]
    public function updateProfile(
        Request $request,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        UserNormalizer $normalizer,
    ): JsonResponse {
        $user = $this->authenticatedUser($security);
        $payload = $this->jsonPayload($request);
        $allowed = ['firstName', 'lastName'];
        if ([] !== array_diff(array_keys($payload), $allowed)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Only firstName and lastName may be updated.');
        }
        if ([] === $payload) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'At least one profile field is required.');
        }

        if (array_key_exists('firstName', $payload)) {
            $user->setFirstName($this->requiredName($payload['firstName'], 'firstName'));
        }
        if (array_key_exists('lastName', $payload)) {
            $user->setLastName($this->requiredName($payload['lastName'], 'lastName'));
        }

        $entityManager->flush();

        return $this->json($normalizer->normalizeEntity($user));
    }

    #[Route('/auth/me/password', name: 'api_v1_auth_me_password', methods: ['PUT'])]
    public function updatePassword(
        Request $request,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): JsonResponse {
        $user = $this->authenticatedUser($security);
        $payload = $this->jsonPayload($request);
        $currentPassword = $payload['currentPassword'] ?? null;
        $newPassword = $payload['newPassword'] ?? null;
        if (!is_string($currentPassword) || !is_string($newPassword)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'currentPassword and newPassword are required.');
        }
        if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Current password is incorrect.');
        }
        if (1 !== preg_match('/\A(?=.*[A-Z])(?=.*\d).{8,}\z/', $newPassword)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Password must be at least 8 characters long and include an uppercase letter and a number.');
        }

        $user->setPasswordHash($passwordHasher->hashPassword($user, $newPassword));
        $entityManager->flush();

        return $this->json(['message' => 'Password updated.']);
    }

    private function authenticatedUser(TokenStorageInterface $security): User
    {
        $token = $security->getToken();
        $user = $token?->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        return $user;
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

    private function requiredName(mixed $value, string $field): string
    {
        if (!is_string($value) || '' === trim($value) || mb_strlen(trim($value)) > 100) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, $field.' is invalid.');
        }

        return trim($value);
    }
}
// Had Controller pour avoir les informations duser connecte
// final bloque une autre class de faire extend
// abstract method methode jahiza dial json
// #[Route('/api/v1/auth/me', name: 'api_v1_auth_me', methods: ['GET'])]:
// attribute dial route li kaydir l'url li ghadi ykhdem biha had controller
// api:endpoint dyal api
// get :bach njibo les informations dyal l'utilisateur li kayn connecté
// public function :methode li kadir action dyal controller
// invoke:Smiya spéciale f PHP. Symfony y9der y3ayet l had méthode directement fach kaywsel l route.
// #[OA\Get(:means this methode uses the http get
// path: '/api/v1/auth/me',:give swagger ladresse dendpoint
// summary:description
// tags:katjma3 endpoint fcategory dial swagger
// security: [['Bearer' => []]],:kat3lem swagger blli had endpoint kay7taj bearer token bach ykhdem(jwt)
// responses: kat7eded les reponses li yemken endpoint yrjae3
// 200: kay3ni l'utilisateur kayn connecté w kaymchi yjib les informations dyalo
// - new: kancréiw objet jdide.
// OA\Response: kanwessfo réponse li endpoint y9der yrje3.
// response: 'default': kat3ni ay réponse HTTP d'erreur ma t7ddedch b status spécifique f had documentation.
// content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
// kat7eded chno ghaykune dakhel response erreur

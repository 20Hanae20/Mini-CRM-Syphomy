<?php

namespace App\Auth\Controller;

use App\Entity\User;
use App\Shared\Exception\ApiException;
use App\Shared\Normalizer\UserNormalizer;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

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

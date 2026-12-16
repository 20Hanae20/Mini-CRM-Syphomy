<?php

namespace App\Auth\Controller;

use App\User\DemoUserProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class MeController extends AbstractController
{
    #[Route('/api/v1/auth/me', name: 'api_v1_auth_me', methods: ['GET'])]//Api endpoint li kayjib les info dyal user li kayn f session
    public function __invoke(DemoUserProvider $users): JsonResponse
    {
        return $this->json($users->getCurrentUser());
    }
}

//kanimportiw class wajda smitha abstract fiha methodes wajdine b7al json
//Route hiya li katrbat URL (localhost) b méthode f Controller.
//Nzido méthode daba bghina Controller yjawb user b message.
//get:katjib les donnes
//donne a symphony les info du endpoint
///api/v1/auth/me	URL dyal API
//api_v1_auth_me	Nom unique dyal route
//invoke katkheli objet tsaref b7al fct
//DemoUserProvider $users:katjib les donnes dyal user li kayn f DemoUserProvider
//getCurrentUser():KATREJA3 LES DONNEES DYAL USER LI KAYN F DemoUserProvider


//MECONTROLLER:kat3ti user les info dial compte dialo menil kaytlabha men api(login)
//react:kaytlab les info dial user(GET /api/v1/auth/me)
//mecontrolleur kaytka9a request
//demouser kayjib les info duser l7ali
//ou men ba3d json response
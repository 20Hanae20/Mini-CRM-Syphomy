<?php

namespace App\Demo\Controller;

use App\Entity\User;
use App\Form\UserType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AccountDemoController extends AbstractController
{
    #[Route('/demo/comptes', name: 'demo_comptes', methods: ['GET'])]
    public function index(ManagerRegistry $doctrine, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);

        $users = $doctrine->getRepository(User::class)->findAll();

        return $this->render('demo/comptes.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/demo/comptes/new', name: 'demo_comptes_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);

        $user = new User();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $existing = $entityManager->getRepository(User::class)->findOneBy(
                ['emailNormalized' => $user->getEmailNormalized()],
            );

            if ($existing instanceof User) {
                $form->get('email')->addError(new FormError('Cette adresse email est déjà utilisée.'));
            } else {
                $user->setIsActive(true)->setApprovalStatus('ACTIVE');
                $user->setPasswordHash($passwordHasher->hashPassword($user, bin2hex(random_bytes(16))));
                $entityManager->persist($user);
                $entityManager->flush();
                $this->addFlash('success', sprintf('Le compte de %s %s a été ajouté.', $user->getFirstName(), $user->getLastName()));

                return $this->redirectToRoute('demo_comptes');
            }
        }

        return $this->render('demo/comptes/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/demo/comptes/edit/{id}', name: 'demo_comptes_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $entityManager, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);

        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $existing = $entityManager->getRepository(User::class)->findOneBy(
                ['emailNormalized' => $user->getEmailNormalized()],
            );

            if ($existing instanceof User && $existing->getId() !== $user->getId()) {
                $form->get('email')->addError(new FormError('Cette adresse email est déjà utilisée.'));
            } else {
                $entityManager->flush();
                $this->addFlash('success', sprintf('Le compte de %s %s a été modifié.', $user->getFirstName(), $user->getLastName()));

                return $this->redirectToRoute('demo_comptes');
            }
        }

        return $this->render('demo/comptes/edit.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/demo/comptes/delete/{id}', name: 'demo_comptes_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);

        if (!$this->isCsrfTokenValid('delete'.$user->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // La suppression désactive le compte (isActive = false), comme l'exige le cahier des charges.
        $user->setIsActive(false);
        if ('ACTIVE' === $user->getApprovalStatus()) {
            $user->setApprovalStatus('DISABLED');
        }
        $entityManager->flush();
        $this->addFlash('success', sprintf('Le compte de %s %s a été désactivé.', $user->getFirstName(), $user->getLastName()));

        return $this->redirectToRoute('demo_comptes');
    }

    private function assertDemoEnabled(KernelInterface $kernel): void
    {
        if ('prod' === $kernel->getEnvironment()) {
            throw new NotFoundHttpException();
        }
    }
}

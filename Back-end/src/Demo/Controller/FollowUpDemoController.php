<?php

namespace App\Demo\Controller;

use App\Entity\Task;
use App\Entity\User;
use App\Form\TaskType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;

final class FollowUpDemoController extends AbstractController
{
    #[Route('/demo/relances', name: 'demo_relances', methods: ['GET'])]
    public function index(ManagerRegistry $doctrine, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);

        return $this->render('demo/relances.html.twig', [
            'prenom' => 'Hanae',
            'tasks' => $doctrine->getRepository(Task::class)->findBy(
                ['deletedAt' => null],
                ['dueAt' => 'ASC'],
            ),
            'now' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
        ]);
    }

    #[Route('/demo/relances/new', name: 'demo_relances_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);

        $task = new Task();
        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $assignee = $entityManager->getRepository(User::class)->findOneBy([], ['id' => 'ASC']);

            if (!$assignee instanceof User) {
                $this->addFlash('warning', 'Aucun utilisateur en base : la tâche ne peut pas être assignée.');

                return $this->redirectToRoute('demo_relances');
            }

            $task->setAssignee($assignee);
            $this->syncCompletion($task);
            $entityManager->persist($task);
            $entityManager->flush();
            $this->addFlash('success', sprintf('La tâche « %s » a été ajoutée.', $task->getTitle()));

            return $this->redirectToRoute('demo_relances');
        }

        return $this->render('demo/relances_new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/demo/relances/edit/{id}', name: 'demo_relances_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Task $task, EntityManagerInterface $entityManager, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);

        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->syncCompletion($task);
            $entityManager->flush();
            $this->addFlash('success', sprintf('La tâche « %s » a été modifiée.', $task->getTitle()));

            return $this->redirectToRoute('demo_relances');
        }

        return $this->render('demo/relances_edit.html.twig', [
            'form' => $form,
            'task' => $task,
        ]);
    }

    #[Route('/demo/relances/delete/{id}', name: 'demo_relances_delete', methods: ['POST'])]
    public function delete(Request $request, Task $task, EntityManagerInterface $entityManager, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);

        if (!$this->isCsrfTokenValid('delete'.$task->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $task->setDeletedAt(new \DateTimeImmutable());
        $entityManager->flush();
        $this->addFlash('success', sprintf('La tâche « %s » a été supprimée.', $task->getTitle()));

        return $this->redirectToRoute('demo_relances');
    }

    private function syncCompletion(Task $task): void
    {
        if ($task->getStatus() === 'DONE') {
            $task->setCompletedAt($task->getCompletedAt() ?? new \DateTimeImmutable());
        } else {
            $task->setCompletedAt(null);
        }
    }

    private function assertDemoEnabled(KernelInterface $kernel): void
    {
        if ('prod' === $kernel->getEnvironment()) {
            throw new NotFoundHttpException();
        }
    }
}

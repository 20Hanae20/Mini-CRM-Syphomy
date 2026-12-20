<?php

namespace App\Demo\Controller;

use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Form\LeadType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;

final class LeadDemoController extends AbstractController
{
    #[Route('/demo/leads', name: 'demo_leads', methods: ['GET'])]
    public function index(EntityManagerInterface $em, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);
        $leads = $em->getRepository(Lead::class)->findBy(
            ['deletedAt' => null],
            ['id' => 'DESC'],
        );

        return $this->render('demo/leads.html.twig', [
            'leads' => $leads,
        ]);
    }

    #[Route('/demo/leads/new', name: 'demo_leads_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);
        $lead = new Lead();
        $stage = $em->getRepository(PipelineStage::class)->findOneBy(['position' => 1]);
        if (!$stage instanceof PipelineStage) {
            throw new NotFoundHttpException('Étape initiale introuvable.');
        }
        $lead->setStage($stage);

        $form = $this->createForm(LeadType::class, $lead);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $lead->setUpdatedAt(new \DateTimeImmutable());
            $em->persist($lead);
            $em->flush();
            $this->addFlash('success', 'Lead ajouté avec succès.');

            return $this->redirectToRoute('demo_leads');
        }

        return $this->render('demo/new.html.twig', ['form' => $form]);
    }

    #[Route('/demo/leads/edit/{id}', name: 'demo_leads_edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, EntityManagerInterface $em, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);
        $lead = $em->getRepository(Lead::class)->find($id);
        if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
            throw new NotFoundHttpException('Lead introuvable.');
        }

        $form = $this->createForm(LeadType::class, $lead);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $lead->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Lead modifié avec succès.');

            return $this->redirectToRoute('demo_leads');
        }

        return $this->render('demo/edit.html.twig', [
            'form' => $form,
            'lead' => $lead,
        ]);
    }

    #[Route('/demo/leads/delete/{id}', name: 'demo_leads_delete', methods: ['POST'])]
    public function delete(int $id, Request $request, EntityManagerInterface $em, KernelInterface $kernel): Response
    {
        $this->assertDemoEnabled($kernel);
        $lead = $em->getRepository(Lead::class)->find($id);
        if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
            throw new NotFoundHttpException('Lead introuvable.');
        }
        if (!$this->isCsrfTokenValid('delete-lead-'.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $now = new \DateTimeImmutable();
        $lead->setDeletedAt($now);
        $lead->setUpdatedAt($now);
        $em->flush();
        $this->addFlash('success', 'Lead supprimé avec succès.');

        return $this->redirectToRoute('demo_leads');
    }

    private function assertDemoEnabled(KernelInterface $kernel): void
    {
        if ('prod' === $kernel->getEnvironment()) {
            throw new NotFoundHttpException();
        }
    }
}

<?php

namespace App\Import\Controller;

use App\Entity\ImportBatch;
use App\Entity\ImportError;
use App\Entity\User;
use App\Import\Service\LeadCsvImporter;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Endpoints d'import CSV des leads (administration).
 *
 * Les droits sont appliqués par access_control (ROLE_ADMIN sur /api/v1/leads/import
 * et /api/v1/imports).
 */
final class ImportController extends AbstractController
{
    #[Route('/leads/import', name: 'api_v1_leads_import', methods: ['POST'])]
    public function import(Request $request, LeadCsvImporter $importer, Security $security): JsonResponse
    {
        $actor = $security->getUser();
        if (!$actor instanceof User) {
            throw new ApiException(401, 'Authentication required.');
        }

        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile) {
            throw new ApiException(422, 'Le champ file est obligatoire.');
        }

        return $this->json($importer->import($file, $actor));
    }

    #[Route('/leads/import/template', name: 'api_v1_leads_import_template', methods: ['GET'])]
    public function template(): Response
    {
        return new Response(LeadCsvImporter::TEMPLATE_CONTENT, Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="modele_import_leads_yallead.csv"',
        ]);
    }

    #[Route('/imports/{id}', name: 'api_v1_imports_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        $batch = $this->findBatch($id, $entityManager);

        return $this->json($this->serializeBatch($batch));
    }

    #[Route('/imports/{id}/errors', name: 'api_v1_imports_errors', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function errors(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        $batch = $this->findBatch($id, $entityManager);
        $errors = $entityManager->getRepository(ImportError::class)
            ->findBy(['batch' => $batch], ['rowNumber' => 'ASC', 'id' => 'ASC']);

        return $this->json([
            'importId' => (string) $batch->getId(),
            'total' => count($errors),
            'errors' => array_map($this->serializeError(...), $errors),
        ]);
    }

    private function findBatch(int $id, EntityManagerInterface $entityManager): ImportBatch
    {
        $batch = $entityManager->getRepository(ImportBatch::class)->find($id);
        if (!$batch instanceof ImportBatch) {
            throw new ApiException(404, 'Import introuvable.');
        }

        return $batch;
    }

    /** @return array<string, mixed> */
    private function serializeBatch(ImportBatch $batch): array
    {
        return [
            'id' => (string) $batch->getId(),
            'fileName' => $batch->getFileName(),
            'status' => $batch->getStatus(),
            'totalRows' => $batch->getTotalRows(),
            'importedCount' => $batch->getSuccessRows(),
            'rejectedCount' => $batch->getErrorRows(),
            'createdBy' => (string) $batch->getCreatedBy()->getId(),
            'createdAt' => $batch->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            'completedAt' => $batch->getCompletedAt()?->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    /** @return array{line: int, field: string, reason: string, raw: ?string} */
    private function serializeError(ImportError $error): array
    {
        $message = $error->getMessage();
        $decoded = json_decode($message, true);
        $field = is_array($decoded) ? (string) ($decoded['field'] ?? '') : '';
        $reason = is_array($decoded) ? (string) ($decoded['reason'] ?? $message) : $message;

        return [
            'line' => $error->getRowNumber(),
            'field' => $field,
            'reason' => $reason,
            'raw' => $error->getRawData(),
        ];
    }
}

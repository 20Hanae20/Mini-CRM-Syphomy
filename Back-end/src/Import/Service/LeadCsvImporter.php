<?php

namespace App\Import\Service;

use App\Entity\AppSettings;
use App\Entity\AssignmentSettings;
use App\Entity\ImportBatch;
use App\Entity\ImportError;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\User;
use App\Scoring\Service\LeadScoringService;
use App\Shared\Contract\PhoneNormalizerInterface;
use App\Shared\Contract\ScoringInterface;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Importe en lot des leads depuis un fichier CSV (réservé aux administrateurs).
 *
 * Chaque ligne est validée indépendamment : identité, contact, email/téléphone
 * marocain, montant et doublon. Les lignes acceptées sont assignées et scorées,
 * les lignes rejetées sont conservées dans import_error pour le rapport.
 */
final class LeadCsvImporter
{
    public const MAX_ROWS = 5000;
    public const MAX_FILE_SIZE = 5 * 1024 * 1024;

    public const TEMPLATE_HEADERS = [
        'prenom',
        'nom',
        'entreprise',
        'email',
        'telephone',
        'ville',
        'source',
        'montant_mad',
        'notes',
    ];

    public const TEMPLATE_CONTENT = "\u{FEFF}prenom;nom;entreprise;email;telephone;ville;source;montant_mad;notes\r\n"
        ."Amine;Tounsi;Atlas Logistique;amine.tounsi@atlaslog.ma;+212 6 61 44 55 66;Casablanca;Site web;45000;Besoin CRM 12 licences\r\n"
        ."Salima;Kabbaj;Rabat Digital;salima@rabatdigital.ma;+212 6 62 77 88 99;Rabat;LinkedIn;32000;Demande de devis rapide\r\n";

    /** Sources connues du CRM ; toute autre valeur devient « Import CSV ». */
    private const LEAD_SOURCES = [
        'Site web',
        'WhatsApp Business',
        'Recommandation',
        'LinkedIn',
        'Salon / Événement',
        'Import CSV',
        'Appel entrant',
    ];

    private const FLUSH_EVERY = 200;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CsvLeadParser $parser,
        private readonly ScoringInterface $scoring,
        private readonly PhoneNormalizerInterface $phoneNormalizer,
        private readonly ?LeadScoringService $mlScoring = null,
    ) {
    }

    /**
     * @return array{
     *     totalRows: int,
     *     importedCount: int,
     *     rejectedCount: int,
     *     errors: list<array{line: int, field: string, reason: string, raw: string}>,
     *     importId: string
     * }
     */
    public function import(UploadedFile $file, User $actor): array
    {
        $content = $this->readFile($file);
        $parsed = $this->parser->parse($content);

        if ([] === $parsed['rows']) {
            throw new ApiException(422, 'Aucune ligne de données détectée après l’en-tête CSV.');
        }
        if (count($parsed['rows']) > self::MAX_ROWS) {
            throw new ApiException(422, sprintf('L’import est limité à %s lignes par lot.', number_format(self::MAX_ROWS, 0, ',', ' ')));
        }

        $stage = $this->entityManager->getRepository(PipelineStage::class)
            ->findOneBy([], ['position' => 'ASC']);
        if (!$stage instanceof PipelineStage) {
            throw new ApiException(422, 'L’étape initiale Nouveau est introuvable.');
        }

        $settings = $this->entityManager->getRepository(AppSettings::class)->findOneBy([], ['id' => 'ASC']);
        $threshold = $settings?->getScoreAmountThreshold() ?? 25000;

        $assignmentSettings = $this->entityManager->getRepository(AssignmentSettings::class)->find(1);
        $assignableUsers = $this->assignableUsers($assignmentSettings);
        $assignmentIndex = $this->nextAssignmentIndex($assignmentSettings, $assignableUsers);
        $lastAssigned = null;

        $existingEmails = $this->loadExistingValues('l.emailNormalized');
        $existingPhones = $this->loadExistingValues('l.phoneNormalized');

        $batch = (new ImportBatch())
            ->setFileName($file->getClientOriginalName())
            ->setCreatedBy($actor)
            ->setTotalRows(count($parsed['rows']))
            ->setStatus('PROCESSING');
        $this->entityManager->persist($batch);
        $this->entityManager->flush();

        $imported = 0;
        $errors = [];
        $pending = 0;

        try {
            foreach ($parsed['rows'] as $row) {
                $data = $row['data'];
                $firstName = $data['firstName'] ?? '';
                $lastName = $data['lastName'] ?? '';
                $company = $data['company'] ?? '';
                $email = '' !== ($data['email'] ?? '') ? strtolower($data['email']) : null;
                $phoneRaw = $data['phone'] ?? '';
                $phone = '' !== $phoneRaw ? $this->phoneNormalizer->normalize($phoneRaw) : null;
                $amount = $this->parseAmount($data['estimatedAmount'] ?? '');

                $error = $this->validateRow($firstName, $lastName, $company, $email, $phoneRaw, $data['estimatedAmount'] ?? '', $amount, $existingEmails, $existingPhones, $phone);
                if (null !== $error) {
                    $errors[] = [
                        'line' => $row['line'],
                        'field' => $error['field'],
                        'reason' => $error['reason'],
                        'raw' => $row['raw'],
                    ];
                    $this->entityManager->persist((new ImportError())
                        ->setBatch($batch)
                        ->setRowNumber($row['line'])
                        ->setRawData($row['raw'])
                        ->setMessage(json_encode(
                            ['field' => $error['field'], 'reason' => $error['reason']],
                            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                        )));

                    continue;
                }

                $source = trim($data['source'] ?? '');
                $city = trim($data['city'] ?? '');
                $notes = trim($data['notes'] ?? '');

                $lead = (new Lead())
                    ->setFirstName($firstName)
                    ->setLastName($lastName)
                    ->setCompany('' !== $company ? $company : null)
                    ->setEmail($email)
                    ->setPhone($phone)
                    ->setCity('' !== $city ? $city : 'Casablanca')
                    ->setCountry('Maroc')
                    ->setSource(in_array($source, self::LEAD_SOURCES, true) ? $source : 'Import CSV')
                    ->setEstimatedAmount($amount)
                    ->setNotes('' !== $notes ? $notes : null)
                    ->setStage($stage)
                    ->setOutboundCount(0);

                if ([] !== $assignableUsers) {
                    $assignee = $assignableUsers[$assignmentIndex % count($assignableUsers)];
                    $assignmentIndex = ($assignmentIndex + 1) % count($assignableUsers);
                    $lastAssigned = $assignee;
                    $lead->setAssignedTo($assignee);
                }

                if (null !== $this->mlScoring && $this->mlScoring->isConfigured()) {
                    $this->mlScoring->scoreLead($lead, $threshold);
                } else {
                    $score = $this->scoring->compute([
                        'phone' => $lead->getPhone(),
                        'company' => $lead->getCompany(),
                        'estimatedAmount' => $lead->getEstimatedAmount(),
                        'stageId' => $stage->getId(),
                        'outboundCount' => 0,
                        'scoreAmountThreshold' => $threshold,
                        'lastActivityAt' => (new \DateTimeImmutable())->format(\DATE_ATOM),
                    ]);
                    $lead->setScore((int) $score['score'])
                        ->setScoreCategory((string) $score['category']);
                }

                $this->entityManager->persist($lead);
                if (null !== $email) {
                    $existingEmails[$email] = true;
                }
                if (null !== $phone && '' !== $phone) {
                    $existingPhones[$phone] = true;
                }
                ++$imported;

                if (0 === ++$pending % self::FLUSH_EVERY) {
                    $this->entityManager->flush();
                }
            }

            $batch->setSuccessRows($imported)
                ->setErrorRows(count($errors))
                ->setStatus('COMPLETED')
                ->setCompletedAt(new \DateTimeImmutable());
            if ($lastAssigned instanceof User && $assignmentSettings instanceof AssignmentSettings) {
                $assignmentSettings->setLastAssignedUser($lastAssigned)
                    ->setUpdatedAt(new \DateTimeImmutable());
            }
            $this->entityManager->flush();
        } catch (\Throwable $exception) {
            $batch->setSuccessRows($imported)
                ->setErrorRows(count($errors))
                ->setStatus('FAILED')
                ->setCompletedAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            throw $exception;
        }

        return [
            'totalRows' => count($parsed['rows']),
            'importedCount' => $imported,
            'rejectedCount' => count($errors),
            'errors' => $errors,
            'importId' => (string) $batch->getId(),
        ];
    }

    private function readFile(UploadedFile $file): string
    {
        if (!$file->isValid()) {
            throw new ApiException(422, 'Le fichier CSV n’a pas pu être téléversé.');
        }
        if ('csv' !== strtolower($file->getClientOriginalExtension())) {
            throw new ApiException(422, 'Format non supporté : veuillez sélectionner un fichier .csv.');
        }
        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw new ApiException(422, sprintf('Fichier trop volumineux : %d Mo maximum.', intdiv(self::MAX_FILE_SIZE, 1024 * 1024)));
        }

        $content = (string) file_get_contents($file->getPathname());
        if ('' === trim($content)) {
            throw new ApiException(422, 'Le fichier CSV est vide.');
        }

        return $content;
    }

    /**
     * @param array<string, true> $existingEmails
     * @param array<string, true> $existingPhones
     *
     * @return array{field: string, reason: string}|null
     */
    private function validateRow(
        string $firstName,
        string $lastName,
        string $company,
        ?string $email,
        string $phoneRaw,
        string $amountRaw,
        ?float $amount,
        array $existingEmails,
        array $existingPhones,
        ?string $phone,
    ): ?array {
        if ('' === $firstName && '' === $lastName && '' === $company) {
            return ['field' => 'nom / entreprise', 'reason' => 'Identité du contact manquante'];
        }
        if (null === $email && '' === $phoneRaw) {
            return ['field' => 'email / telephone', 'reason' => 'Au moins un email ou un téléphone +212 est requis'];
        }
        if (null !== $email && false === filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['field' => 'email', 'reason' => sprintf('Email invalide (%s)', $email)];
        }
        if ('' !== $phoneRaw && !$this->isValidMoroccanPhone($phoneRaw)) {
            return ['field' => 'telephone', 'reason' => sprintf('Téléphone marocain invalide (%s)', $phoneRaw)];
        }
        if (null === $amount) {
            return ['field' => 'montant_mad', 'reason' => sprintf('Montant MAD invalide (%s)', $amountRaw)];
        }
        if ((null !== $email && isset($existingEmails[$email]))
            || (null !== $phone && '' !== $phone && isset($existingPhones[$phone]))) {
            return ['field' => 'doublon', 'reason' => 'Contact déjà existant dans le CRM (email ou téléphone)'];
        }

        return null;
    }

    private function isValidMoroccanPhone(string $phone): bool
    {
        $normalized = str_replace([' ', '.', '-'], '', $phone);

        return 1 === preg_match('/^(?:\+212|0)[5-7]\d{8}$/', $normalized);
    }

    private function parseAmount(string $raw): ?float
    {
        $raw = str_replace(["\u{00A0}", ' '], '', trim($raw));
        if ('' === $raw) {
            return 0.0;
        }

        $raw = str_replace(',', '.', $raw);
        if (!is_numeric($raw) || (float) $raw < 0) {
            return null;
        }

        return round((float) $raw, 2);
    }

    /** @return list<User> */
    private function assignableUsers(?AssignmentSettings $settings): array
    {
        if (!$settings instanceof AssignmentSettings || 'MANUAL' === $settings->getMode()) {
            return [];
        }

        return array_values($this->entityManager->getRepository(User::class)->findBy(
            ['isActive' => true, 'approvalStatus' => 'ACTIVE', 'role' => 'ROLE_COMMERCIAL'],
            ['id' => 'ASC'],
        ));
    }

    /** @param list<User> $users */
    private function nextAssignmentIndex(?AssignmentSettings $settings, array $users): int
    {
        $lastId = $settings?->getLastAssignedUser()?->getId();
        if (null === $lastId) {
            return 0;
        }

        foreach ($users as $index => $user) {
            if ($user->getId() === $lastId) {
                return ($index + 1) % count($users);
            }
        }

        return 0;
    }

    /** @return array<string, true> */
    private function loadExistingValues(string $field): array
    {
        /** @var list<array{value: string}> $result */
        $result = $this->entityManager
            ->createQuery(sprintf(
                'SELECT %s AS value FROM App\Entity\Lead l WHERE %s IS NOT NULL AND l.deletedAt IS NULL',
                $field,
                $field,
            ))
            ->getArrayResult();

        $values = [];
        foreach ($result as $row) {
            $values[$row['value']] = true;
        }

        return $values;
    }
}

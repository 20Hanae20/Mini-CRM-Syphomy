<?php

namespace App\PublicLead\Service;

use App\Entity\AppSettings;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\User;
use App\Scoring\Service\LeadScoringService;
use App\Shared\Contract\LeadAssignerInterface;
use App\Shared\Contract\NotifierInterface;
use App\Shared\Contract\ScoringInterface;
use Doctrine\ORM\EntityManagerInterface;

final class PublicLeadManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ScoringInterface $scoring,
        private readonly LeadAssignerInterface $assigner,
        private readonly NotifierInterface $notifier,
        private readonly ?LeadScoringService $mlScoring = null,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array{accepted: bool, reference: ?string, message: string}
     */
    public function process(array $input): array
    {
        $email = $input['email'] ?? null;
        $consent = $input['consentCndp'] ?? null;
        $website = $input['website'] ?? null;

        // Honeypot: si le champ website est rempli, c'est un spam → succès factice sans écriture.
        if (null !== $website && '' !== $website) {
            return [
                'accepted' => true,
                'reference' => null,
                'message' => 'Votre demande a été enregistrée. Nous vous contacterons bientôt.',
            ];
        }

        // Validation des champs obligatoires.
        if (!is_string($email) || '' === trim($email)) {
            return [
                'accepted' => false,
                'reference' => null,
                'message' => 'L\'adresse e-mail est requise.',
            ];
        }
        if (true !== $consent && 1 !== $consent && '1' !== $consent && 'true' !== $consent) {
            return [
                'accepted' => false,
                'reference' => null,
                'message' => 'Le consentement CNDP est requis.',
            ];
        }

        $email = strtolower(trim($email));
        $firstName = $input['firstName'] ?? null;
        $lastName = $input['lastName'] ?? null;
        $company = $input['company'] ?? null;
        $phone = $input['phone'] ?? null;
        $city = $input['city'] ?? null;
        $notes = $input['notes'] ?? null;

        // Validation téléphone +212 si fourni.
        if (null !== $phone && '' !== $phone) {
            $phone = (string) $phone;
            if (!str_starts_with($phone, '+212')) {
                return [
                    'accepted' => false,
                    'reference' => null,
                    'message' => 'Le numéro de téléphone doit commencer par +212.',
                ];
            }
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('Africa/Casablanca'));

        // Chercher un lead existant par email.
        $existingLead = $this->entityManager->getRepository(Lead::class)
            ->findOneBy(['emailNormalized' => $email]);

        if ($existingLead instanceof Lead) {
            // Contact connu : ajouter une note sans révéler l'existence du lead.
            $existingNotes = $existingLead->getNotes();
            $note = is_string($notes) && '' !== trim($notes) ? trim($notes) : 'Nouvelle demande via le site web.';
            $combined = null !== $existingNotes
                ? $existingNotes."\n[".$now->format('Y-m-d H:i').'] '.$note
                : '['.$now->format('Y-m-d H:i').'] '.$note;
            $existingLead->setNotes($combined)->setUpdatedAt($now);
            $this->entityManager->flush();

            return [
                'accepted' => true,
                'reference' => (string) $existingLead->getId(),
                'message' => 'Votre demande a été enregistrée. Nous vous contacterons bientôt.',
            ];
        }

        // Nouveau lead.
        $nouveauStage = $this->entityManager->getRepository(PipelineStage::class)->find(1);
        if (!$nouveauStage instanceof PipelineStage) {
            throw new \LogicException('Le stade Nouveau (id 1) n\'est pas configuré.');
        }

        $lead = (new Lead())
            ->setFirstName(is_string($firstName) ? trim($firstName) : '')
            ->setLastName(is_string($lastName) ? trim($lastName) : '')
            ->setCompany(is_string($company) ? trim($company) : null)
            ->setEmail($email)
            ->setPhone($phone)
            ->setCity(is_string($city) ? trim($city) : '')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setEstimatedAmount(null)
            ->setNotes(is_string($notes) && '' !== trim($notes) ? trim($notes) : null)
            ->setConsentGivenAt($now)
            ->setStage($nouveauStage)
            ->setScore(0)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0);

        // Assignation round-robin parmi les commerciaux actifs.
        $assigneeId = $this->assigner->pickNext([
            'email' => $email,
            'source' => 'Site web',
        ]);
        if (null !== $assigneeId) {
            $assignee = $this->entityManager->getRepository(User::class)->find((int) $assigneeId);
            if ($assignee instanceof User && $assignee->isActive()) {
                $lead->setAssignedTo($assignee);
            }
        }

        // Calcul du score initial : modèle ML actif si disponible, sinon règles.
        $settings = $this->entityManager->getRepository(AppSettings::class)->findOneBy([], ['id' => 'ASC']);
        $threshold = $settings?->getScoreAmountThreshold() ?? 25000;
        if (null !== $this->mlScoring && $this->mlScoring->isConfigured()) {
            $this->mlScoring->scoreLead($lead, $threshold);
        } else {
            $scoreResult = $this->scoring->compute([
                'phone' => $lead->getPhone(),
                'company' => $lead->getCompany(),
                'estimatedAmount' => $lead->getEstimatedAmount(),
                'stageId' => $lead->getStage()->getId(),
                'outboundCount' => 0,
                'lastActivityAt' => $lead->getCreatedAt()->format(\DATE_ATOM),
            ]);
            if (isset($scoreResult['score'], $scoreResult['category'])) {
                $lead->setScore((int) $scoreResult['score'])
                    ->setScoreCategory((string) $scoreResult['category']);
            }
        }

        $this->entityManager->persist($lead);
        $this->entityManager->flush();

        // Notification à l'assigné.
        if ($lead->getAssignedTo() instanceof User) {
            $this->notifier->notify(
                (string) $lead->getAssignedTo()->getId(),
                'Nouveau lead web : '.$lead->getFirstName().' '.$lead->getLastName(),
                ['leadId' => (string) $lead->getId(), 'email' => $email]
            );
        }

        return [
            'accepted' => true,
            'reference' => (string) $lead->getId(),
            'message' => 'Votre demande a été enregistrée. Nous vous contacterons bientôt.',
        ];
    }
}

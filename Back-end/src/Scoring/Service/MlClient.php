<?php

namespace App\Scoring\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Client HTTP du service de scoring ML.
 *
 * Toutes les méthodes renvoient null en cas d'indisponibilité (URL absente,
 * timeout, erreur HTTP, réponse invalide) : l'appelant retombe alors sur le
 * scoring par règles sans jamais bloquer la requête.
 */
class MlClient
{
    public function __construct(
        #[Autowire('%env(default::ML_SERVICE_URL)%')]
        private readonly ?string $baseUrl = null,
        #[Autowire('%env(default::ML_INTERNAL_KEY)%')]
        private readonly ?string $internalKey = null,
        private readonly float $timeout = 5.0,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== trim((string) $this->baseUrl);
    }

    /**
     * @param array<string, mixed> $features
     *
     * @return array{score: int, category: string, probability: float|null, modelVersion: string|null}|null
     */
    public function score(array $features): ?array
    {
        $data = $this->request('POST', '/score', $features);
        if (null === $data) {
            return null;
        }

        $raw = $data['score'] ?? null;
        $probability = null;
        if (is_numeric($raw)) {
            $score = (float) $raw;
        } elseif (isset($data['probability']) && is_numeric($data['probability'])) {
            $probability = (float) $data['probability'];
            $score = $probability * 100;
        } else {
            return null;
        }

        $score = (int) round(max(0, min(100, $score)));
        $category = is_string($data['category'] ?? null)
            ? strtoupper($data['category'])
            : ($score >= 70 ? 'CHAUD' : ($score >= 40 ? 'TIEDE' : 'FROID'));
        if (!in_array($category, ['CHAUD', 'TIEDE', 'FROID'], true)) {
            $category = $score >= 70 ? 'CHAUD' : ($score >= 40 ? 'TIEDE' : 'FROID');
        }

        $modelVersion = $data['modelVersion'] ?? $data['model_version'] ?? null;

        return [
            'score' => $score,
            'category' => $category,
            'probability' => $probability,
            'modelVersion' => is_scalar($modelVersion) ? (string) $modelVersion : null,
        ];
    }

    /**
     * Envoie un exemple (lead + issue) au service pour mettre à jour le modèle.
     *
     * @param array<string, mixed> $sample
     *
     * @return array<string, mixed>|null
     */
    public function learn(array $sample): ?array
    {
        return $this->request('POST', '/learn', $sample);
    }

    /** @return array<string, mixed>|null */
    public function retrain(): ?array
    {
        return $this->request('POST', '/retrain');
    }

    /** @return array<string, mixed>|null */
    public function activate(string $modelVersion): ?array
    {
        return $this->request('POST', '/models/'.rawurlencode($modelVersion).'/activate');
    }

    /**
     * @param array<string, mixed>|null $payload
     *
     * @return array<string, mixed>|null
     */
    protected function request(string $method, string $path, ?array $payload = null): ?array
    {
        if (!$this->isConfigured() || !\function_exists('curl_init')) {
            return null;
        }

        try {
            $handle = curl_init(rtrim((string) $this->baseUrl, '/').'/'.ltrim($path, '/'));
            if (false === $handle) {
                return null;
            }

            $timeoutMs = max(100, (int) round($this->timeout * 1000));
            $headers = ['Accept: application/json'];
            if (is_string($this->internalKey) && '' !== trim($this->internalKey)) {
                $headers[] = 'X-Internal-Key: '.$this->internalKey;
            }
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_CONNECTTIMEOUT_MS => min($timeoutMs, 1000),
                CURLOPT_TIMEOUT_MS => $timeoutMs,
                CURLOPT_FOLLOWLOCATION => false,
            ]);

            if (null !== $payload) {
                $headers[] = 'Content-Type: application/json';
                curl_setopt(
                    $handle,
                    CURLOPT_POSTFIELDS,
                    json_encode($payload, \JSON_THROW_ON_ERROR),
                );
            }
            curl_setopt($handle, CURLOPT_HTTPHEADER, $headers);

            $body = curl_exec($handle);
            $status = (int) curl_getinfo($handle, \CURLINFO_RESPONSE_CODE);
            curl_close($handle);

            if (!is_string($body) || $status < 200 || $status >= 300) {
                return null;
            }

            $data = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);

            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }
}

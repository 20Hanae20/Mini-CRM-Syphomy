<?php

namespace App\Import\Service;

/**
 * Découpe un fichier CSV de leads en en-têtes connus et lignes exploitables.
 *
 * Le format accepté reprend le modèle du front :
 * prenom;nom;entreprise;email;telephone;ville;source;montant_mad;notes
 */
final class CsvLeadParser
{
    /** Alias d'en-têtes acceptés (colonnes du modèle du front et variantes). */
    private const HEADER_ALIASES = [
        'prenom' => 'firstName',
        'firstname' => 'firstName',
        'first_name' => 'firstName',
        'nom' => 'lastName',
        'lastname' => 'lastName',
        'last_name' => 'lastName',
        'entreprise' => 'company',
        'company' => 'company',
        'email' => 'email',
        'e-mail' => 'email',
        'mail' => 'email',
        'telephone' => 'phone',
        'téléphone' => 'phone',
        'phone' => 'phone',
        'tel' => 'phone',
        'ville' => 'city',
        'city' => 'city',
        'source' => 'source',
        'montant_mad' => 'estimatedAmount',
        'montant' => 'estimatedAmount',
        'estimatedamount' => 'estimatedAmount',
        'estimated_amount' => 'estimatedAmount',
        'notes' => 'notes',
        'note' => 'notes',
    ];

    /**
     * @return array{
     *     headers: list<string>,
     *     rows: list<array{line: int, raw: string, data: array<string, string>}>
     * }
     */
    public function parse(string $content): array
    {
        $content = $this->toUtf8($content);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if ('' === trim($content)) {
            return ['headers' => [], 'rows' => []];
        }

        $stream = fopen('php://temp', 'r+');
        if (false === $stream) {
            throw new \RuntimeException('Impossible d\'analyser le fichier CSV.');
        }
        fwrite($stream, $content);
        rewind($stream);

        $delimiter = $this->detectDelimiter($content);
        $headers = [];
        $rows = [];
        $line = 0;

        while (false !== ($cells = fgetcsv($stream, 0, $delimiter, '"', ''))) {
            ++$line;
            $cells = array_map(static fn (?string $cell): string => trim((string) $cell), $cells);

            if ([] === array_filter($cells, static fn (string $cell): bool => '' !== $cell)) {
                continue;
            }

            if ([] === $headers) {
                $headers = array_map($this->mapHeader(...), $cells);

                continue;
            }

            $data = [];
            foreach ($headers as $index => $key) {
                if ('' === $key) {
                    continue;
                }
                $data[$key] = $cells[$index] ?? '';
            }

            $rows[] = [
                'line' => $line,
                'raw' => implode($delimiter, $cells),
                'data' => $data,
            ];
        }
        fclose($stream);

        return ['headers' => $headers, 'rows' => $rows];
    }

    private function detectDelimiter(string $content): string
    {
        $firstLine = strtok($content, "\r\n");

        return false !== $firstLine && str_contains($firstLine, ';') ? ';' : ',';
    }

    private function mapHeader(string $header): string
    {
        $normalized = strtolower(trim($header));
        $normalized = preg_replace('/\s+/', '_', $normalized) ?? $normalized;

        return self::HEADER_ALIASES[$normalized] ?? '';
    }

    private function toUtf8(string $content): string
    {
        if (mb_check_encoding($content, 'UTF-8')) {
            return $content;
        }

        return mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    }
}

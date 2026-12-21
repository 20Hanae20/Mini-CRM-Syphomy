<?php

namespace App\Tests\Import;

use App\Auth\Service\ApiTokenManager;
use App\Entity\AppSettings;
use App\Entity\AssignmentSettings;
use App\Entity\ImportBatch;
use App\Entity\ImportError;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\User;
use App\Import\Service\LeadCsvImporter;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ImportRoutesTest extends WebTestCase
{
    private function bootSchema(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $stage = (new PipelineStage())
            ->setName('Nouveau')
            ->setPosition(1)
            ->setIsActive(true);
        $admin = (new User())
            ->setFirstName('Admin')
            ->setLastName('CRM')
            ->setEmail('admin@crm.ma')
            ->setRole('ROLE_ADMIN')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $admin->setPasswordHash('test');
        $commercial = (new User())
            ->setFirstName('Commercial')
            ->setLastName('CRM')
            ->setEmail('commercial@crm.ma')
            ->setRole('ROLE_COMMERCIAL')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $commercial->setPasswordHash('test');

        $entityManager->persist($stage);
        $entityManager->persist($admin);
        $entityManager->persist($commercial);
        $entityManager->persist((new AppSettings())->setScoreAmountThreshold(25000)->setRetentionMonths(24));
        $entityManager->persist((new AssignmentSettings())->setMode('ROUND_ROBIN'));
        $entityManager->flush();
    }

    protected function tearDown(): void
    {
        try {
            $entityManager = static::getContainer()->get('doctrine')->getManager();
            $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
            (new SchemaTool($entityManager))->dropSchema($metadata);
        } catch (\Throwable) {
            // Le schéma a déjà pu être supprimé ; on ne bloque pas la suite.
        }
        parent::tearDown();
    }

    private function accessToken(string $email): string
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);

        return static::getContainer()->get(ApiTokenManager::class)->issuePair($user)['accessToken'];
    }

    /** @param list<list<string>> $rows */
    private function csv(array $rows): string
    {
        $lines = [implode(';', LeadCsvImporter::TEMPLATE_HEADERS)];
        foreach ($rows as $row) {
            $lines[] = implode(';', $row);
        }

        return "\u{FEFF}".implode("\r\n", $lines)."\r\n";
    }

    private function upload(string $content, string $name = 'leads.csv'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'c4_import_');
        self::assertNotFalse($path);
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, 'text/csv', null, true);
    }

    private function postImport(KernelBrowser $client, string $token, UploadedFile $file): void
    {
        $client->request(
            'POST',
            '/api/v1/leads/import',
            [],
            ['file' => $file],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$token],
        );
    }

    /** @return array<string, mixed> */
    private function jsonResponse(KernelBrowser $client): array
    {
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        return $body;
    }

    public function testT10ImportsNinetyRowsAndRejectsTen(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->accessToken('admin@crm.ma');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $stage = $entityManager->getRepository(PipelineStage::class)->findOneBy(['position' => 1]);
        self::assertInstanceOf(PipelineStage::class, $stage);
        $entityManager->persist(
            (new Lead())
                ->setFirstName('Existant')
                ->setLastName('Base')
                ->setEmail('existant@crm.ma')
                ->setCity('Rabat')
                ->setCountry('Maroc')
                ->setSource('Site web')
                ->setStage($stage),
        );
        $entityManager->flush();

        $rows = [];
        for ($i = 1; $i <= 90; ++$i) {
            $rows[] = [
                'Prénom'.$i,
                'Nom'.$i,
                'Entreprise '.$i,
                'import.'.$i.'@example.ma',
                0 === $i % 2 ? '+212 6 61 00 '.str_pad((string) $i, 2, '0', STR_PAD_LEFT).' '.str_pad((string) $i, 2, '0', STR_PAD_LEFT) : '',
                'Casablanca',
                'Salon / Événement',
                (string) (10000 + $i * 100),
                'Note '.$i,
            ];
        }
        // 10 lignes rejetées, une par motif.
        $rows[] = ['Bad', 'Email', 'Société', 'pas-un-email', '', 'Casablanca', '', '', ''];
        $rows[] = ['Bad', 'Email2', 'Société', 'bad2@', '', 'Casablanca', '', '', ''];
        $rows[] = ['Bad', 'Phone', 'Société', 'phone@example.ma', '12345', 'Casablanca', '', '', ''];
        $rows[] = ['Bad', 'Phone2', 'Société', '', '06 12', 'Casablanca', '', '', ''];
        $rows[] = ['Sans', 'Contact', 'Société', '', '', 'Casablanca', '', '', ''];
        $rows[] = ['Sans', 'Contact2', 'Société', '', '', 'Casablanca', '', '', ''];
        $rows[] = ['', '', '', 'identite@example.ma', '', '', '', '', ''];
        $rows[] = ['Montant', 'Invalide', 'Société', 'montant@example.ma', '', 'Casablanca', '', 'abc', ''];
        $rows[] = ['Doublon', 'Base', 'Société', 'existant@crm.ma', '', 'Casablanca', '', '', ''];
        $rows[] = ['Doublon', 'Fichier', 'Société', 'import.1@example.ma', '', 'Casablanca', '', '', ''];

        $this->postImport($client, $token, $this->upload($this->csv($rows)));

        self::assertResponseIsSuccessful();
        $body = $this->jsonResponse($client);
        self::assertSame(100, $body['totalRows']);
        self::assertSame(90, $body['importedCount']);
        self::assertSame(10, $body['rejectedCount']);
        self::assertCount(10, $body['errors']);
        self::assertArrayHasKey('importId', $body);
        foreach ($body['errors'] as $error) {
            self::assertArrayHasKey('line', $error);
            self::assertArrayHasKey('field', $error);
            self::assertArrayHasKey('reason', $error);
            self::assertArrayHasKey('raw', $error);
        }

        $entityManager->clear();
        self::assertCount(91, $entityManager->getRepository(Lead::class)->findAll());

        $batch = $entityManager->getRepository(ImportBatch::class)->findOneBy([], ['id' => 'DESC']);
        self::assertInstanceOf(ImportBatch::class, $batch);
        self::assertSame(100, $batch->getTotalRows());
        self::assertSame(90, $batch->getSuccessRows());
        self::assertSame(10, $batch->getErrorRows());
        self::assertSame('COMPLETED', $batch->getStatus());
        self::assertCount(10, $entityManager->getRepository(ImportError::class)->findBy(['batch' => $batch]));

        $imported = $entityManager->getRepository(Lead::class)->findOneBy(['emailNormalized' => 'import.2@example.ma']);
        self::assertInstanceOf(Lead::class, $imported);
        self::assertSame('Salon / Événement', $imported->getSource());
        self::assertSame('Casablanca', $imported->getCity());
        self::assertNotNull($imported->getAssignedTo());
        self::assertContains($imported->getScoreCategory(), ['CHAUD', 'TIEDE', 'FROID']);
    }

    public function testTemplateEndpointReturnsFrontModelHeaders(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->accessToken('admin@crm.ma');

        $client->request('GET', '/api/v1/leads/import/template', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

        self::assertResponseIsSuccessful();
        $content = (string) $client->getResponse()->getContent();
        self::assertStringStartsWith("\u{FEFF}", $content);
        self::assertStringContainsString('prenom;nom;entreprise;email;telephone;ville;source;montant_mad;notes', $content);
    }

    public function testImportReportEndpointsExposeBatchAndErrors(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->accessToken('admin@crm.ma');

        $this->postImport($client, $token, $this->upload($this->csv([
            ['Amina', 'Test', 'Acme', 'amina@example.ma', '', 'Rabat', '', '5000', ''],
            ['Invalide', 'Email', 'Acme', 'pas-un-email', '', 'Rabat', '', '', ''],
            ['Bad', 'Phone', 'Acme', '', '000', 'Rabat', '', '', ''],
        ])));

        self::assertResponseIsSuccessful();
        $body = $this->jsonResponse($client);
        self::assertSame(3, $body['totalRows']);
        self::assertSame(1, $body['importedCount']);
        self::assertSame(2, $body['rejectedCount']);
        $importId = (string) $body['importId'];

        $client->request('GET', '/api/v1/imports/'.$importId, server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
        self::assertResponseIsSuccessful();
        $report = $this->jsonResponse($client);
        self::assertSame($importId, $report['id']);
        self::assertSame('leads.csv', $report['fileName']);
        self::assertSame('COMPLETED', $report['status']);
        self::assertSame(3, $report['totalRows']);
        self::assertSame(1, $report['importedCount']);
        self::assertSame(2, $report['rejectedCount']);
        self::assertNotNull($report['completedAt']);

        $client->request('GET', '/api/v1/imports/'.$importId.'/errors', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
        self::assertResponseIsSuccessful();
        $errors = $this->jsonResponse($client);
        self::assertSame($importId, $errors['importId']);
        self::assertSame(2, $errors['total']);
        self::assertCount(2, $errors['errors']);
        self::assertSame([3, 4], array_column($errors['errors'], 'line'));
        self::assertSame(['email', 'telephone'], array_column($errors['errors'], 'field'));

        $client->request('GET', '/api/v1/imports/999999', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testImportEndpointsAreRestrictedToAdmins(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->accessToken('commercial@crm.ma');

        $this->postImport($client, $token, $this->upload($this->csv([
            ['Amina', 'Test', 'Acme', 'amina2@example.ma', '', 'Rabat', '', '', ''],
        ])));
        self::assertResponseStatusCodeSame(403);

        $client->request('GET', '/api/v1/imports/1', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testImportRejectsMoreThanFiveThousandRows(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->accessToken('admin@crm.ma');

        $rows = array_fill(0, LeadCsvImporter::MAX_ROWS + 1, ['A', 'B', 'C', 'limite@example.ma', '', '', '', '', '']);
        $this->postImport($client, $token, $this->upload($this->csv($rows)));

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('5 000', (string) $client->getResponse()->getContent());
    }

    public function testImportRejectsOversizedFiles(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->accessToken('admin@crm.ma');

        $this->postImport($client, $token, $this->upload(str_repeat('a', LeadCsvImporter::MAX_FILE_SIZE + 10)));

        self::assertResponseStatusCodeSame(422);
    }

    public function testImportsFiveThousandRowsInLessThanSixtySeconds(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->accessToken('admin@crm.ma');

        $rows = [];
        for ($i = 1; $i <= LeadCsvImporter::MAX_ROWS; ++$i) {
            $rows[] = ['Perf'.$i, 'Nom'.$i, 'Entreprise '.$i, 'perf.'.$i.'@example.ma', '', 'Casablanca', 'Import CSV', '25000', ''];
        }

        $start = microtime(true);
        $this->postImport($client, $token, $this->upload($this->csv($rows)));
        $elapsed = microtime(true) - $start;

        self::assertResponseIsSuccessful();
        $body = $this->jsonResponse($client);
        self::assertSame(LeadCsvImporter::MAX_ROWS, $body['importedCount']);
        self::assertLessThan(60.0, $elapsed, sprintf('Import de 5 000 lignes en %.1f s.', $elapsed));
    }
}

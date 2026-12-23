<?php

namespace App\Tests\Scoring;

use App\DataFixtures\AppFixtures;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class MlRetrainCommandTest extends KernelTestCase
{
    public function testFailsCleanlyWhenMlServiceIsUnavailable(): void
    {
        $kernel = self::bootKernel();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        (new AppFixtures($hasher))->load($entityManager);

        $application = new Application($kernel);
        $tester = new CommandTester($application->find('app:ml:retrain'));
        $tester->execute([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('Service ML indisponible', $tester->getDisplay());
    }
}

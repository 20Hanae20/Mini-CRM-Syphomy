<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LeadPipelineRoutesTest extends WebTestCase
{
    public function testDemoLeadsPageRendersTwigTemplate(): void
    {
        $client = static::createClient();
        $client->request('GET', '/demo/leads');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'hello Nouhail');
    }

    public function testLeadsReturnsFixedList(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/leads');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(['items', 'total', 'page', 'limit', 'totalPages', 'users'], array_keys($data));
        self::assertCount(3, $data['items']);
        self::assertSame(3, $data['total']);
        self::assertSame(1, $data['page']);
        self::assertSame(20, $data['limit']);
        self::assertSame(1, $data['totalPages']);
        self::assertSame('Sara', $data['items'][0]['firstName']);
        self::assertCount(2, $data['users']);
    }

    public function testPipelineStagesReturnsSixStages(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/pipeline/stages');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $stages = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertCount(6, $stages);
        self::assertSame('NOUVEAU', $stages[0]['key']);
        self::assertSame('CONTACTE', $stages[1]['key']);
        self::assertSame('QUALIFICATION', $stages[2]['key']);
        self::assertSame('PROPOSITION', $stages[3]['key']);
        self::assertSame('GAGNE', $stages[4]['key']);
        self::assertSame('PERDU', $stages[5]['key']);
        self::assertSame([1, 2, 3, 4, 5, 6], array_column($stages, 'id'));
    }
}

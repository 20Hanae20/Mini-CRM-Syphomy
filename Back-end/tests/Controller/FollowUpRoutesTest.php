<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class FollowUpRoutesTest extends WebTestCase
{
    public function testRelancesPageRendersTwigTemplate(): void
    {
        $client = static::createClient();
        $client->request('GET', '/demo/relances');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'hello Hanae');
    }

    public function testFollowUpsReturnsFixedData(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/follow-ups');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(['followUps', 'tasks', 'leads'], array_keys($data));
        self::assertSame('fu-1', $data['followUps'][0]['id']);
        self::assertSame('task-1', $data['tasks'][0]['id']);
        self::assertSame('lead-1', $data['leads'][0]['id']);
    }

    public function testNotificationsReturnsTwoFixedNotifications(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/notifications');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $notifications = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertCount(2, $notifications);
        self::assertSame('notif-1', $notifications[0]['id']);
        self::assertSame('notif-2', $notifications[1]['id']);
    }
}

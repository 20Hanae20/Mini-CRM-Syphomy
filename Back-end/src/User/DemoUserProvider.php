<?php

namespace App\User;

final class DemoUserProvider
{
    public function getCurrentUser(): array
    {
        return $this->getUsers()[0];
    }

    public function getUsers(): array
    {
        return [
            [
                'id' => 'usr-1',
                'firstName' => 'Kawtar',
                'lastName' => 'Saydi',
                'email' => 'admin@crm.ma',
                'role' => 'ROLE_ADMIN',
                'phone' => '+212 6 61 10 20 30',
                'city' => 'Casablanca',
                'isActive' => true,
                'createdAt' => '2026-01-10T09:00:00Z',
                'leadsCount' => 0,
                'activeLeadsCount' => 0,
            ],
            [
                'id' => 'usr-2',
                'firstName' => 'Salma',
                'lastName' => 'El Fassi',
                'email' => 'commercial@crm.ma',
                'role' => 'ROLE_COMMERCIAL',
                'phone' => '+212 6 62 21 32 43',
                'city' => 'Casablanca',
                'isActive' => true,
                'createdAt' => '2026-01-15T09:00:00Z',
                'leadsCount' => 25,
                'activeLeadsCount' => 20,
            ],
            [
                'id' => 'usr-3',
                'firstName' => 'Youssef',
                'lastName' => 'Amrani',
                'email' => 'youssef.amrani@crm.ma',
                'role' => 'ROLE_COMMERCIAL',
                'phone' => '+212 6 63 34 45 56',
                'city' => 'Rabat',
                'isActive' => true,
                'createdAt' => '2026-01-18T09:00:00Z',
                'leadsCount' => 25,
                'activeLeadsCount' => 19,
            ],
            [
                'id' => 'usr-4',
                'firstName' => 'Nadia',
                'lastName' => 'Tazi',
                'email' => 'nadia.tazi@crm.ma',
                'role' => 'ROLE_COMMERCIAL',
                'phone' => '+212 6 64 45 56 67',
                'city' => 'Marrakech',
                'isActive' => true,
                'createdAt' => '2026-02-01T09:00:00Z',
                'leadsCount' => 25,
                'activeLeadsCount' => 19,
            ],
            [
                'id' => 'usr-5',
                'firstName' => 'Karim',
                'lastName' => 'Bennani',
                'email' => 'karim.bennani@crm.ma',
                'role' => 'ROLE_COMMERCIAL',
                'phone' => '+212 6 65 56 67 78',
                'city' => 'Tanger',
                'isActive' => false,
                'createdAt' => '2026-02-10T09:00:00Z',
                'leadsCount' => 0,
                'activeLeadsCount' => 0,
            ],
        ];
    }
}

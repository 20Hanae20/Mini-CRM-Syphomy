<?php

namespace App\Notification\Event;

use App\Entity\Lead;
use App\Entity\User;

/**
 * Événement métier déclenché lorsqu'un lead est assigné à un utilisateur.
 */
final class LeadAssigned
{
    public function __construct(
        public readonly Lead $lead,
        public readonly User $assignee,
    ) {
    }
}

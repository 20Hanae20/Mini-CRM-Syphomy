<?php

namespace App\Assignment\Message;

/**
 * Message Messenger publié quand un lead reçoit un commercial.
 */
final readonly class LeadAssignedMessage
{
    public function __construct(
        public readonly int $leadId,
        public readonly int $assigneeId,
    ) {
    }
}

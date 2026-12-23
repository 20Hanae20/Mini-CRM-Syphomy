<?php

namespace App\Scoring\Message;

/**
 * Message Messenger envoyé quand un lead est gagné ou perdu.
 */
final readonly class LeadClosedMessage
{
    public function __construct(
        public int $leadId,
        public bool $won,
    ) {
    }
}

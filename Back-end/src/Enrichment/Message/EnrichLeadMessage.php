<?php

namespace App\Enrichment\Message;

/**
 * Message Messenger published after a lead creation,
 * to trigger the asynchronous enrichment.
 */
final readonly class EnrichLeadMessage
{
    public function __construct(
        public readonly int $leadId,
    ) {
    }
}

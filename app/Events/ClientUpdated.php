<?php

namespace App\Events;

use App\Domain\Client\Models\Client;

class ClientUpdated extends WebhookEvent
{
    public function __construct(Client $client)
    {
        parent::__construct('client.updated', $client);
    }
}

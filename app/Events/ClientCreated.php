<?php

namespace App\Events;

use App\Domain\Client\Models\Client;

class ClientCreated extends WebhookEvent
{
    public function __construct(Client $client)
    {
        parent::__construct('client.created', $client);
    }
}

<?php

namespace App\Observers;

use App\Domain\Client\Models\Client;
use App\Domain\Shared\Models\Activity;

class ClientObserver
{
    public function created(Client $client): void
    {
        Activity::create([
            'type' => 'created',
            'subject_type' => Client::class,
            'subject_id' => $client->id,
            'causer_id' => auth()->id(),
            'description' => "Client '{$client->name}' was created",
            'properties' => [
                'attributes' => $client->toArray(),
            ],
        ]);
    }

    public function updated(Client $client): void
    {
        Activity::create([
            'type' => 'updated',
            'subject_type' => Client::class,
            'subject_id' => $client->id,
            'causer_id' => auth()->id(),
            'description' => "Client '{$client->name}' was updated",
            'properties' => [
                'old' => $client->getOriginal(),
                'attributes' => $client->getChanges(),
            ],
        ]);
    }

    public function deleted(Client $client): void
    {
        Activity::create([
            'type' => 'deleted',
            'subject_type' => Client::class,
            'subject_id' => $client->id,
            'causer_id' => auth()->id(),
            'description' => "Client '{$client->name}' was deleted",
        ]);
    }
}

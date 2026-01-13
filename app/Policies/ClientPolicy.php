<?php

namespace App\Policies;

use App\Domain\Client\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /**
     * Determine if the user can view any clients.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine if the user can view the client.
     */
    public function view(User $user, Client $client): bool
    {
        // User can view if they created it or have access via projects
        return $client->created_by === $user->id
            || $client->projects()->accessibleTo($user)->exists();
    }

    /**
     * Determine if the user can create clients.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine if the user can update the client.
     */
    public function update(User $user, Client $client): bool
    {
        return $client->created_by === $user->id
            || $client->projects()->accessibleTo($user)->exists();
    }

    /**
     * Determine if the user can delete the client.
     */
    public function delete(User $user, Client $client): bool
    {
        return $client->created_by === $user->id
            || $client->projects()->accessibleTo($user)->exists();
    }

    /**
     * Determine if the user can restore the client.
     */
    public function restore(User $user, Client $client): bool
    {
        return $client->created_by === $user->id
            || $client->projects()->accessibleTo($user)->exists();
    }
}

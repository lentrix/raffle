<?php

namespace App\Policies;

use App\Models\Raffle;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Users can only see and manage the raffles they created. Prizes, entries
 * and draws are reached through their raffle, so this policy covers them.
 *
 * Other users' raffles respond with 404 rather than 403, so that their
 * existence is not revealed.
 */
class RafflePolicy
{
    public function view(User $user, Raffle $raffle): Response
    {
        return $this->owns($user, $raffle);
    }

    public function update(User $user, Raffle $raffle): Response
    {
        return $this->owns($user, $raffle);
    }

    public function delete(User $user, Raffle $raffle): Response
    {
        return $this->owns($user, $raffle);
    }

    private function owns(User $user, Raffle $raffle): Response
    {
        return $raffle->user()->is($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}

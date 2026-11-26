<?php

namespace App\Policies;

use App\Models\Sighting;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SightingPolicy
{
    /** Answers 404, so other users cannot tell that a sighting exists. */
    public function view(User $user, Sighting $sighting): Response
    {
        return $sighting->user()->is($user) ? Response::allow() : Response::denyAsNotFound();
    }
}

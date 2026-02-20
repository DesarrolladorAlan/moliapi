<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passport\Client as PassportClient;

class OAuthClient extends PassportClient
{
    /**
     * Determine if the client should skip the authorization prompt.
     *
     * First-party clients (no owner) auto-approve to simplify the flow.
     *
     * @param  \Laravel\Passport\Scope[]  $scopes
     */
    public function skipsAuthorization(Authenticatable $user, array $scopes): bool
    {
        return $this->firstParty();
    }
}

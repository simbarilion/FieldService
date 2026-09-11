<?php

namespace App\Services\Push;

use App\Models\User;

class NullPushTransport implements PushTransport
{
    public function send(User $user, string $title, string $body, string $url): void
    {
        //
    }
}

<?php

namespace App\Services\Push;

use App\Models\User;

interface PushTransport
{
    public function send(User $user, string $title, string $body, string $url): void;
}

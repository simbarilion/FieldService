<?php

namespace App\Services\Push;

use App\Models\User;

class RecordingPushTransport implements PushTransport
{
    /**
     * @var list<array{user_id: int, title: string, body: string, url: string}>
     */
    public array $sent = [];

    public function send(User $user, string $title, string $body, string $url): void
    {
        $this->sent[] = [
            'user_id' => $user->id,
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ];
    }
}

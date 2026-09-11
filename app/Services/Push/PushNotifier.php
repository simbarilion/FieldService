<?php

namespace App\Services\Push;

use App\Models\PushSubscription;
use App\Models\Ticket;
use Illuminate\Support\Facades\Log;
use Throwable;

class PushNotifier
{
    public function __construct(private PushTransport $transport) {}

    public function notifyAssigned(Ticket $ticket): void
    {
        $ticket->loadMissing(['client', 'site', 'specialist']);

        if ($ticket->specialist === null) {
            return;
        }

        if (! PushSubscription::query()->where('user_id', $ticket->specialist_id)->exists()) {
            return;
        }

        $title = 'Новый заказ №'.$ticket->number;
        $body = $ticket->client->name."\n".$ticket->site->address."\n".$ticket->planned_at->format('d.m.Y H:i');

        try {
            $this->transport->send($ticket->specialist, $title, $body, '/field/today');
        } catch (Throwable $e) {
            Log::warning('Не удалось отправить push о назначении заявки '.$ticket->number.': '.$e->getMessage());
        }
    }
}

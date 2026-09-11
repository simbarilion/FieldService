<?php

namespace App\Services;

use App\Enums\PhotoKind;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Services\Push\PushNotifier;
use DomainException;
use Illuminate\Support\Facades\DB;

class TicketStatusService
{
    /**
     * @var list<TicketStatus>
     */
    private const FORWARD_CHAIN = [
        TicketStatus::New,
        TicketStatus::Assigned,
        TicketStatus::EnRoute,
        TicketStatus::Arrived,
        TicketStatus::InProgress,
        TicketStatus::AwaitingAct,
    ];

    public function __construct(
        private GeoDistance $geoDistance,
        private PushNotifier $pushNotifier,
    ) {}

    public function assign(Ticket $ticket, User $actor, User $specialist): void
    {
        if (! $actor->role->isOffice()) {
            throw new DomainException('Назначить специалиста может только диспетчер или руководитель.');
        }

        if ($ticket->status->isTerminal()) {
            throw new DomainException('Нельзя назначать закрытую или отменённую заявку.');
        }

        if ($specialist->role !== UserRole::Specialist || ! $specialist->is_active) {
            throw new DomainException('Можно назначить только активного специалиста.');
        }

        $from = $ticket->status;
        $to = $from === TicketStatus::AwaitingAct
            ? TicketStatus::AwaitingAct
            : TicketStatus::Assigned;

        DB::transaction(function () use ($ticket, $actor, $specialist, $from, $to): void {
            $ticket->specialist_id = $specialist->id;
            $ticket->status = $to;
            $ticket->save();

            $this->recordEvent(
                $ticket,
                $actor,
                $from,
                $to,
                note: 'Назначен '.$specialist->name,
            );
        });

        $this->pushNotifier->notifyAssigned($ticket->fresh(['client', 'site', 'specialist']));
    }

    public function cancel(Ticket $ticket, User $actor): void
    {
        if (! $actor->role->isOffice()) {
            throw new DomainException('Отменить заявку может только диспетчер или руководитель.');
        }

        if ($ticket->status === TicketStatus::Closed) {
            throw new DomainException('Нельзя отменить закрытую заявку.');
        }

        $this->transition($ticket, $actor, TicketStatus::Cancelled);
    }

    public function close(Ticket $ticket, User $actor): void
    {
        $allowed = $actor->role->isOffice()
            || ($actor->role === UserRole::Specialist && (int) $ticket->specialist_id === (int) $actor->id);

        if (! $allowed) {
            throw new DomainException('Закрыть заявку может только назначенный специалист или офис.');
        }

        if ($ticket->status !== TicketStatus::AwaitingAct) {
            throw new DomainException('Закрыть можно только заявку в статусе «ожидает акт».');
        }

        $missing = $this->missingCloseRequirements($ticket);

        if ($missing !== []) {
            throw new DomainException('Нельзя закрыть: '.implode('; ', $missing));
        }

        $from = $ticket->status;

        DB::transaction(function () use ($ticket, $actor, $from): void {
            $ticket->status = TicketStatus::Closed;
            $ticket->closed_at = now();
            $ticket->closed_by = $actor->id;
            $ticket->save();

            $this->recordEvent($ticket, $actor, $from, TicketStatus::Closed);
        });
    }

    /**
     * @return list<string>
     */
    public function missingCloseRequirements(Ticket $ticket): array
    {
        $ticket->loadMissing(['photos', 'report']);

        $missing = [];

        if (! $ticket->photos->contains(fn ($photo): bool => $photo->kind === PhotoKind::Before)) {
            $missing[] = 'нет фото до';
        }

        if (! $ticket->photos->contains(fn ($photo): bool => $photo->kind === PhotoKind::After)) {
            $missing[] = 'нет фото после';
        }

        if (! filled($ticket->report?->comment)) {
            $missing[] = 'нет комментария';
        }

        if (! $ticket->photos->contains(fn ($photo): bool => $photo->kind === PhotoKind::Act)) {
            $missing[] = 'нет фото акта';
        }

        return $missing;
    }

    public function transition(
        Ticket $ticket,
        User $actor,
        TicketStatus $to,
        ?float $lat = null,
        ?float $lng = null,
    ): void {
        if ($ticket->status === $to) {
            return;
        }

        if (! $this->canTransition($ticket, $actor, $to)) {
            throw new DomainException('Этот переход статуса запрещён.');
        }

        if ($to === TicketStatus::AwaitingAct && ! filled($ticket->report?->comment)) {
            throw new DomainException('Сначала заполните отчёт');
        }

        $from = $ticket->status;

        DB::transaction(function () use ($ticket, $actor, $from, $to, $lat, $lng): void {
            $geo = $this->arrivalGeo($ticket, $to, $lat, $lng);

            $ticket->status = $to;
            $ticket->save();

            $this->recordEvent(
                $ticket,
                $actor,
                $from,
                $to,
                $geo['lat'],
                $geo['lng'],
                $geo['distance_m'],
            );
        });
    }

    public function canTransition(Ticket $ticket, User $actor, TicketStatus $to): bool
    {
        if ($to === TicketStatus::Closed) {
            return false;
        }

        if ($actor->role->isOffice()) {
            if ($to === TicketStatus::Cancelled) {
                return $ticket->status !== TicketStatus::Closed;
            }

            return $this->isForward($ticket->status, $to);
        }

        if ($actor->role !== UserRole::Specialist) {
            return false;
        }

        if ((int) $ticket->specialist_id !== (int) $actor->id || $ticket->status->isTerminal()) {
            return false;
        }

        $allowed = [
            TicketStatus::Assigned->value => TicketStatus::EnRoute,
            TicketStatus::EnRoute->value => TicketStatus::Arrived,
            TicketStatus::Arrived->value => TicketStatus::InProgress,
            TicketStatus::InProgress->value => TicketStatus::AwaitingAct,
        ];

        return ($allowed[$ticket->status->value] ?? null) === $to;
    }

    private function isForward(TicketStatus $from, TicketStatus $to): bool
    {
        $fromIndex = $this->chainIndex($from);
        $toIndex = $this->chainIndex($to);

        return $fromIndex !== null && $toIndex !== null && $toIndex > $fromIndex;
    }

    private function chainIndex(TicketStatus $status): ?int
    {
        foreach (self::FORWARD_CHAIN as $index => $item) {
            if ($item === $status) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @return array{lat: ?float, lng: ?float, distance_m: ?int}
     */
    private function arrivalGeo(Ticket $ticket, TicketStatus $to, ?float $lat, ?float $lng): array
    {
        if ($to !== TicketStatus::Arrived || $lat === null || $lng === null) {
            return ['lat' => null, 'lng' => null, 'distance_m' => null];
        }

        $site = $ticket->site;
        $distance = null;

        if ($site?->lat !== null && $site->lng !== null) {
            $distance = $this->geoDistance->meters($lat, $lng, (float) $site->lat, (float) $site->lng);
        }

        return ['lat' => $lat, 'lng' => $lng, 'distance_m' => $distance];
    }

    private function recordEvent(
        Ticket $ticket,
        User $actor,
        TicketStatus $from,
        TicketStatus $to,
        ?float $lat = null,
        ?float $lng = null,
        ?int $distanceM = null,
        ?string $note = null,
    ): void {
        TicketEvent::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $actor->id,
            'from_status' => $from,
            'to_status' => $to,
            'lat' => $lat,
            'lng' => $lng,
            'distance_m' => $distanceM,
            'note' => $note,
        ]);
    }
}

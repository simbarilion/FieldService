<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Site;
use App\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SiteHistoryQuery
{
    public const PER_PAGE = 20;

    public function paginate(Site $site, SiteHistoryFilters $filters, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        $visitAt = $this->visitAtSql();

        $query = Ticket::query()
            ->where('tickets.site_id', $site->id)
            ->where('tickets.status', TicketStatus::Closed)
            ->with(['workType', 'specialist', 'report', 'events'])
            ->when($filters->from, fn (Builder $q) => $q->whereRaw("date({$visitAt}) >= ?", [$filters->from]))
            ->when($filters->to, fn (Builder $q) => $q->whereRaw("date({$visitAt}) <= ?", [$filters->to]))
            ->when($filters->q, function (Builder $q) use ($filters): void {
                $q->where(function (Builder $group) use ($filters): void {
                    $this->whereLike($group, 'tickets.number', $filters->q);
                    $group->orWhereHas('workType', fn (Builder $work) => $this->whereLike($work, 'name', $filters->q));
                    $group->orWhereHas('specialist', fn (Builder $user) => $this->whereLike($user, 'name', $filters->q));
                });
            })
            ->orderByRaw("{$visitAt} {$filters->sort}")
            ->orderBy('tickets.id', $filters->sort);

        $page = $query->paginate($perPage);
        $page->setCollection(
            $page->getCollection()->map(fn (Ticket $ticket) => SiteHistoryEntry::fromTicket($ticket))
        );

        return $page;
    }

    private function visitAtSql(): string
    {
        return "COALESCE((select min(created_at) from ticket_events where ticket_events.ticket_id = tickets.id and ticket_events.to_status = 'arrived'), tickets.closed_at)";
    }

    private function whereLike(Builder $query, string $column, string $term): Builder
    {
        $pattern = '%'.$term.'%';

        if (DB::connection()->getDriverName() === 'sqlite') {
            return $query->whereRaw('mb_lower('.$column.') like ?', ['%'.mb_strtolower($term, 'UTF-8').'%']);
        }

        return $query->where($column, 'like', $pattern);
    }
}

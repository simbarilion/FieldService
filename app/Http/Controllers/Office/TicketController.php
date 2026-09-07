<?php

namespace App\Http\Controllers\Office;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkType;
use App\Services\TicketStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->with(['client', 'site', 'workType', 'specialist'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('specialist_id'), fn ($query) => $query->where('specialist_id', $request->integer('specialist_id')))
            ->when($request->filled('date'), fn ($query) => $query->whereDate('planned_at', $request->string('date')))
            ->when($request->boolean('overdue'), function ($query): void {
                $query->where('planned_at', '<', now())
                    ->whereNotIn('status', [TicketStatus::Closed->value, TicketStatus::Cancelled->value]);
            })
            ->orderBy('planned_at')
            ->get();

        return view('office.tickets.index', [
            'tickets' => $tickets,
            'specialists' => User::query()
                ->where('role', UserRole::Specialist)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'statuses' => TicketStatus::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        return view('office.tickets.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Ticket::class);

        $data = $this->validated($request);

        $ticket = Ticket::query()->create([
            ...$data,
            'status' => TicketStatus::New,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('tickets.show', $ticket);
    }

    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'client',
            'site',
            'workType',
            'specialist',
            'events' => fn ($query) => $query->latest(),
            'events.user',
            'photos',
            'materials',
            'report',
        ]);

        return view('office.tickets.show', [
            'ticket' => $ticket,
            'specialists' => User::query()
                ->where('role', UserRole::Specialist)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'forwardStatuses' => array_values(array_filter(
                TicketStatus::cases(),
                fn (TicketStatus $status): bool => app(TicketStatusService::class)
                    ->canTransition($ticket, request()->user(), $status),
            )),
            'missingCloseRequirements' => app(TicketStatusService::class)->missingCloseRequirements($ticket),
        ]);
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);

        $ticket->update($request->validate([
            'description' => ['required', 'string'],
            'planned_at' => ['required', 'date'],
        ]));

        return redirect()->route('tickets.show', $ticket);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $clientId = $request->integer('client_id');

        return $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'site_id' => [
                'required',
                Rule::exists('sites', 'id')->where(fn ($query) => $query->where('client_id', $clientId)),
            ],
            'work_type_id' => ['required', 'exists:work_types,id'],
            'description' => ['required', 'string'],
            'planned_at' => ['required', 'date'],
        ]);
    }

    /**
     * @return array{clients: \Illuminate\Database\Eloquent\Collection<int, Client>, workTypes: \Illuminate\Database\Eloquent\Collection<int, WorkType>, sites: \Illuminate\Database\Eloquent\Collection<int, Site>}
     */
    private function formData(): array
    {
        return [
            'clients' => Client::query()->orderBy('name')->get(),
            'sites' => Site::query()->with('client')->orderBy('address')->get(),
            'workTypes' => WorkType::query()->orderBy('name')->get(),
        ];
    }
}

<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Site;
use App\Services\SiteHistoryFilters;
use App\Services\SiteHistoryQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Client::class);

        return view('office.clients.index', [
            'clients' => Client::query()->orderBy('name')->withCount('sites')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Client::class);

        return view('office.clients.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Client::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $client = Client::query()->create($data);

        return redirect()->route('clients.edit', $client);
    }

    public function edit(Request $request, Client $client, SiteHistoryQuery $history): View
    {
        $this->authorize('update', $client);

        $client->load(['sites' => fn ($query) => $query->orderBy('address')]);
        $filters = SiteHistoryFilters::fromRequest($request);
        $site = $this->selectedSite($client, $request);

        if ($request->boolean('fragment')) {
            abort_unless($site instanceof Site, 404);

            $entries = $history->paginate($site, $filters);

            return view('office.clients.partials.history-entries', [
                'client' => $client,
                'site' => $site,
                'entries' => $entries,
                'filters' => $filters,
                'nextUrl' => $this->historyNextUrl($client, $site, $filters, $entries),
            ]);
        }

        $entries = $site ? $history->paginate($site, $filters) : null;

        return view('office.clients.edit', [
            'client' => $client,
            'selectedSite' => $site,
            'entries' => $entries,
            'filters' => $filters,
            'nextUrl' => $site && $entries ? $this->historyNextUrl($client, $site, $filters, $entries) : null,
        ]);
    }

    private function selectedSite(Client $client, Request $request): ?Site
    {
        $siteId = $request->integer('site_id');

        if ($siteId > 0) {
            $match = $client->sites->firstWhere('id', $siteId);
            if ($match instanceof Site) {
                return $match;
            }
        }

        return $client->sites->first();
    }

    private function historyNextUrl(
        Client $client,
        Site $site,
        SiteHistoryFilters $filters,
        LengthAwarePaginator $entries,
    ): ?string {
        if (! $entries->hasMorePages()) {
            return null;
        }

        return route('clients.edit', array_merge(
            ['client' => $client],
            $filters->queryParams($site->id),
            ['page' => $entries->currentPage() + 1, 'fragment' => 1],
        ));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $client->update($data);

        return redirect()->route('clients.edit', $client);
    }
}

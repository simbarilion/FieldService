<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function store(Request $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $data = $this->validated($request);
        $client->sites()->create($data);

        return redirect()->route('clients.edit', $client);
    }

    public function edit(Site $site): View
    {
        $this->authorize('update', $site->client);

        return view('office.sites.edit', [
            'site' => $site,
        ]);
    }

    public function update(Request $request, Site $site): RedirectResponse
    {
        $this->authorize('update', $site->client);

        $site->update($this->validated($request));

        return redirect()->route('clients.edit', $site->client);
    }

    /**
     * @return array{address: string, lat: ?string, lng: ?string, notes: ?string}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'address' => ['required', 'string', 'max:500'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}

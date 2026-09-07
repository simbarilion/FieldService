<?php

namespace App\Http\Controllers\Shared;

use App\Enums\MaterialUnit;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketMaterialController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('recordWork', $ticket);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric'],
            'unit' => ['required', Rule::enum(MaterialUnit::class)],
        ]);

        $ticket->materials()->create($data);

        return back();
    }

    public function destroy(Ticket $ticket, TicketMaterial $material): RedirectResponse
    {
        $this->authorize('recordWork', $ticket);
        abort_unless((int) $material->ticket_id === (int) $ticket->id, 404);

        $material->delete();

        return back();
    }
}

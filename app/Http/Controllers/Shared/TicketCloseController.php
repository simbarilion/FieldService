<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketStatusService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketCloseController extends Controller
{
    public function store(Request $request, Ticket $ticket, TicketStatusService $statuses): JsonResponse|RedirectResponse
    {
        $this->authorize('close', $ticket);

        try {
            $statuses->close($ticket, $request->user());
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'missing' => $statuses->missingCloseRequirements($ticket),
                ], 422);
            }

            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back();
    }
}

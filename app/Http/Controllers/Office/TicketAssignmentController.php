<?php

namespace App\Http\Controllers\Office;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketStatusService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketAssignmentController extends Controller
{
    public function store(Request $request, Ticket $ticket, TicketStatusService $statuses): RedirectResponse
    {
        $this->authorize('assign', $ticket);

        $data = $request->validate([
            'specialist_id' => ['required', 'exists:users,id'],
        ]);

        $specialist = User::query()->findOrFail($data['specialist_id']);

        $hasOtherJob = Ticket::query()
            ->where('specialist_id', $specialist->id)
            ->whereDate('planned_at', $ticket->planned_at->toDateString())
            ->whereNotIn('status', [TicketStatus::Closed->value, TicketStatus::Cancelled->value])
            ->where('id', '!=', $ticket->id)
            ->exists();

        try {
            $statuses->assign($ticket, $request->user(), $specialist);
        } catch (DomainException $e) {
            return back()->withErrors(['specialist_id' => $e->getMessage()]);
        }

        if ($hasOtherJob) {
            return back()->with('warning', 'У специалиста уже есть незакрытая заявка на этот день');
        }

        return back();
    }
}

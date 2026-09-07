<?php

namespace App\Http\Controllers\Shared;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\ActPdfGenerator;
use DomainException;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketActController extends Controller
{
    public function show(Ticket $ticket, ActPdfGenerator $generator): StreamedResponse
    {
        $this->authorize('view', $ticket);

        if ($ticket->status === TicketStatus::Cancelled) {
            abort(403);
        }

        try {
            $path = $generator->generate($ticket);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return Storage::disk('local')->download($path, 'act-'.$ticket->number.'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketActScanController extends Controller
{
    public function show(Ticket $ticket): StreamedResponse
    {
        $this->authorize('view', $ticket);

        $path = $ticket->report?->signed_pdf_path;

        abort_unless(filled($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'act-'.$ticket->number.'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('uploadSignedAct', $ticket);

        $request->validate([
            'scan' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $path = $request->file('scan')->storeAs(
            'tickets/'.$ticket->id,
            'act-signed-'.$ticket->number.'.pdf',
            'local',
        );

        $report = $ticket->report ?? $ticket->report()->create(['comment' => '']);
        $report->update([
            'signed_pdf_path' => $path,
            'signed_pdf_uploaded_at' => now(),
            'signed_pdf_uploaded_by' => $request->user()->id,
        ]);

        return back();
    }
}

<?php

namespace App\Http\Controllers\Shared;

use App\Enums\PhotoKind;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketPhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketPhotoController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if ($user->role === UserRole::Specialist && (int) $ticket->specialist_id !== (int) $user->id) {
            abort(403, 'Заявка переназначена');
        }

        $this->authorize('recordWork', $ticket);

        $data = $request->validate([
            'kind' => ['required', Rule::enum(PhotoKind::class)],
            'photo' => ['required', 'file', 'image', 'max:10240', 'mimes:jpeg,jpg,png,webp'],
        ], [
            'photo.image' => 'Файл слишком большой или это не изображение',
            'photo.max' => 'Файл слишком большой или это не изображение',
            'photo.mimes' => 'Файл слишком большой или это не изображение',
        ]);

        $kind = PhotoKind::from($data['kind']);
        $path = $request->file('photo')->storeAs(
            'tickets/'.$ticket->id.'/'.$kind->value,
            (string) Str::uuid().'.jpg',
            'local',
        );

        $ticket->photos()->create([
            'kind' => $kind,
            'path' => $path,
            'uploaded_by' => $user->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function show(Ticket $ticket, TicketPhoto $photo): StreamedResponse
    {
        $this->authorize('view', $ticket);
        abort_unless((int) $photo->ticket_id === (int) $ticket->id, 404);

        return Storage::disk('local')->response($photo->path);
    }
}

@if ($entry->hasSignedPdf)
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
        <a href="{{ route('tickets.act-scan', $entry->ticket) }}" class="link">✓ Акт № {{ $entry->ticket->number }}</a>
        @can('uploadSignedAct', $entry->ticket)
            <form method="POST" action="{{ route('tickets.act-scan.store', $entry->ticket) }}" enctype="multipart/form-data">
                @csrf
                <label class="link cursor-pointer">
                    Заменить
                    <input type="file" name="scan" accept="application/pdf" class="sr-only" onchange="this.form.submit()">
                </label>
            </form>
        @endcan
    </div>
@else
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
        <span>Акт № {{ $entry->ticket->number }}</span>
        @can('uploadSignedAct', $entry->ticket)
            <form method="POST" action="{{ route('tickets.act-scan.store', $entry->ticket) }}" enctype="multipart/form-data">
                @csrf
                <label class="link cursor-pointer">
                    Загрузить PDF
                    <input type="file" name="scan" accept="application/pdf" class="sr-only" onchange="this.form.submit()">
                </label>
            </form>
        @endcan
    </div>
@endif

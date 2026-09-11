@php
    $scanInputId = 'act-scan-'.$entry->ticket->id;
@endphp

@if ($entry->hasSignedPdf)
    <div class="text-sm" style="display:flex;flex-wrap:wrap;align-items:center;column-gap:1.25rem;row-gap:0.25rem;">
        <a href="{{ route('tickets.act-scan', $entry->ticket) }}" class="link">✓ Акт № {{ $entry->ticket->number }}</a>
        @can('uploadSignedAct', $entry->ticket)
            <form method="POST" action="{{ route('tickets.act-scan.store', $entry->ticket) }}" enctype="multipart/form-data">
                @csrf
                <label for="{{ $scanInputId }}" class="link cursor-pointer">Заменить</label>
                <input
                    id="{{ $scanInputId }}"
                    type="file"
                    name="scan"
                    accept="application/pdf"
                    class="hidden"
                    onchange="this.form.submit()"
                >
            </form>
        @endcan
    </div>
@else
    <div class="text-sm" style="display:flex;flex-wrap:wrap;align-items:center;column-gap:1.25rem;row-gap:0.25rem;">
        <span>Акт № {{ $entry->ticket->number }}</span>
        @can('uploadSignedAct', $entry->ticket)
            <form method="POST" action="{{ route('tickets.act-scan.store', $entry->ticket) }}" enctype="multipart/form-data">
                @csrf
                <label for="{{ $scanInputId }}" class="link cursor-pointer">Загрузить PDF</label>
                <input
                    id="{{ $scanInputId }}"
                    type="file"
                    name="scan"
                    accept="application/pdf"
                    class="hidden"
                    onchange="this.form.submit()"
                >
            </form>
        @endcan
    </div>
@endif

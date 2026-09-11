@if (isset($nextUrl))
    <div data-history-next="{{ $nextUrl }}" hidden></div>
@endif

@foreach ($entries as $entry)
    @include('office.clients.partials.history-entry', ['entry' => $entry])
@endforeach

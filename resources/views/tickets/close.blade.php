@if ($ticket->status === \App\Enums\TicketStatus::AwaitingAct)
    <div class="bg-white shadow-sm sm:rounded-lg p-5 space-y-3">
        <h3 class="font-medium">Закрытие</h3>
        <ul class="text-sm space-y-1">
            <li>{{ in_array('нет фото до', $missingCloseRequirements, true) ? '☐' : '☑' }} Фото до</li>
            <li>{{ in_array('нет фото после', $missingCloseRequirements, true) ? '☐' : '☑' }} Фото после</li>
            <li>{{ in_array('нет комментария', $missingCloseRequirements, true) ? '☐' : '☑' }} Комментарий</li>
            <li>{{ in_array('нет фото акта', $missingCloseRequirements, true) ? '☐' : '☑' }} Фото акта</li>
        </ul>
        @can('close', $ticket)
            <form method="POST" action="{{ route('tickets.close', $ticket) }}">
                @csrf
                <button
                    type="submit"
                    class="w-full rounded-lg bg-indigo-600 text-white text-xl font-semibold py-4 px-4 disabled:bg-gray-300 disabled:text-gray-500"
                    @disabled(count($missingCloseRequirements) > 0)
                >Закрыть заявку</button>
            </form>
        @endcan
    </div>
@endif

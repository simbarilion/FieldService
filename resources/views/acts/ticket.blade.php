<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Акт №{{ $ticket->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12pt; color: #111; }
        h1 { font-size: 18pt; margin: 12px 0; }
        p { margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: left; }
        .signatures { margin-top: 40px; }
        .muted { color: #444; }
    </style>
</head>
<body>
    <p>{{ $company }}</p>
    <h1>Акт №{{ $ticket->number }}</h1>
    <p>Дата: {{ now()->format('d.m.Y') }}</p>
    <p>Клиент: {{ $ticket->client->name }}</p>
    <p>Адрес: {{ $ticket->site->address }}</p>
    <p>Тип работ: {{ $ticket->workType->name }}</p>
    <p>Специалист: {{ $ticket->specialist?->name ?? 'не назначен' }}</p>

    <p>Комментарий:</p>
    <p>{{ $ticket->report->comment }}</p>

    <p>Материалы:</p>
    <table>
        <thead>
            <tr>
                <th>Название</th>
                <th>Количество</th>
                <th>Ед.</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ticket->materials as $material)
                <tr>
                    <td>{{ $material->name }}</td>
                    <td>{{ $material->quantity }}</td>
                    <td>{{ $material->unit->label() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">Материалы не указаны</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted">Создана: {{ $times['created']?->format('d.m.Y H:i') ?? '—' }}</p>
    <p class="muted">Назначена: {{ $times['assigned']?->format('d.m.Y H:i') ?? '—' }}</p>
    <p class="muted">Прибыл: {{ $times['arrived']?->format('d.m.Y H:i') ?? '—' }}</p>
    <p class="muted">Завершена: {{ $times['finished']?->format('d.m.Y H:i') ?? '—' }}</p>

    <p class="signatures">Подпись клиента ________</p>
    <p>Подпись специалиста ________</p>
</body>
</html>

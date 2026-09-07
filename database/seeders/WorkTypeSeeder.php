<?php

namespace Database\Seeders;

use App\Models\WorkType;
use Illuminate\Database\Seeder;

class WorkTypeSeeder extends Seeder
{
    public function run(): void
    {
        WorkType::query()->updateOrCreate(['code' => 'ventilation'], ['name' => 'Вентиляция']);
        WorkType::query()->updateOrCreate(['code' => 'heating'], ['name' => 'Отопление']);
        WorkType::query()->updateOrCreate(['code' => 'conditioning'], ['name' => 'Кондиционирование']);
        WorkType::query()->updateOrCreate(['code' => 'installation'], ['name' => 'Монтаж']);
        WorkType::query()->updateOrCreate(['code' => 'service'], ['name' => 'Сервисное обслуживание']);
    }
}

<?php

namespace App\Models;

use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'client_id',
        'address',
        'lat',
        'lng',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function yandexRouteUrl(): string
    {
        if ($this->lat !== null && $this->lng !== null) {
            return 'https://yandex.ru/maps/?rtext=~'.$this->formatCoord($this->lat).','.$this->formatCoord($this->lng).'&rtt=auto';
        }

        return 'https://yandex.ru/maps/?text='.rawurlencode((string) $this->address);
    }

    private function formatCoord(float $value): string
    {
        return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
    }
}

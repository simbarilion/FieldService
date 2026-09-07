<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Services\TicketNumberGenerator;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'number',
        'client_id',
        'site_id',
        'work_type_id',
        'description',
        'specialist_id',
        'status',
        'planned_at',
        'created_by',
        'closed_at',
        'closed_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'planned_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket): void {
            if (! $ticket->number) {
                $ticket->number = app(TicketNumberGenerator::class)->next();
            }
        });
    }

    public function isOverdue(?Carbon $now = null): bool
    {
        $now ??= now();

        return $this->planned_at->lt($now) && ! $this->status->isTerminal();
    }

    /**
     * @return HasMany<TicketEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<WorkType, $this>
     */
    public function workType(): BelongsTo
    {
        return $this->belongsTo(WorkType::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function specialist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'specialist_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return HasMany<TicketPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(TicketPhoto::class);
    }

    /**
     * @return HasMany<TicketMaterial, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(TicketMaterial::class);
    }

    /**
     * @return HasOne<TicketReport, $this>
     */
    public function report(): HasOne
    {
        return $this->hasOne(TicketReport::class);
    }
}

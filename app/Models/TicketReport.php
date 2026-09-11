<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketReport extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'ticket_id',
        'comment',
        'pdf_path',
        'pdf_generated_at',
        'signed_pdf_path',
        'signed_pdf_uploaded_at',
        'signed_pdf_uploaded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pdf_generated_at' => 'datetime',
            'signed_pdf_uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}

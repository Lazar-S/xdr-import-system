<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfConfirmationRecord extends Model
{
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'success' => 'boolean',

        'ticket_timestamp' => 'datetime',
        'session_creation_timestamp' => 'datetime',

        'billing_period_start_date' => 'datetime',
        'billing_period_end_date' => 'datetime',
        'subscriber_activation_date' => 'datetime',
        'subscriber_expiry_date' => 'datetime',
    ];

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CdrCallChargeRecord extends Model
{
    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'success' => 'boolean',
        'clip_suppress_number' => 'boolean',
        'roaming' => 'boolean',
        'charge_free_action' => 'boolean',
        'ticket_timestamp' => 'datetime',
        'session_creation_timestamp' => 'datetime',
        'answer_time' => 'datetime',
        'additional_rating_info' => 'array'
    ];

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}

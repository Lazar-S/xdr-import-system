<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $fillable = [
        'type',
        'original_filename',
        'stored_path',
        'file_hash',
        'delimiter',
        'total_rows',
        'successful_rows',
        'failed_rows',
        'status',
        'started_at',
        'finished_at',
        'failure_reason'
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime'
    ];

    public function cdrRecords(): HasMany
    {
        return $this->hasMany(CdrCallChargeRecord::class);
    }

    public function failures(): HasMany
    {
        return $this->hasMany(ImportFailure::class);
    }

    public function confRecords(): HasMany
    {
        return $this->hasMany(ConfConfirmationRecord::class);
    }
}

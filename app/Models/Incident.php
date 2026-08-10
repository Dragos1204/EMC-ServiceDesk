<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    use HasFactory;

    protected $table = 'incidents';

    public $timestamps = false;

    protected $fillable = [
        'protocol',
        'requester_id',
        'technician_id',
        'title',
        'description',
        'priority',
        'status',
        'mtta_deadline',
        'mttr_deadline',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function aiTriageLogs(): HasMany
    {
        return $this->hasMany(AiTriageLog::class);
    }
}

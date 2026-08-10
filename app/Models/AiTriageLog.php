<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTriageLog extends Model
{
    use HasFactory;

    protected $table = 'ai_triage_logs';

    public $timestamps = false;

    protected $fillable = [
        'incident_id',
        'raw_response_json',
        'suggested_root_cause',
        'created_at',
    ];

    protected $casts = [
        'raw_response_json' => 'array',
    ];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}

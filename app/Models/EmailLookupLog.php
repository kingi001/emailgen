<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLookupLog extends Model
{
    protected $fillable = [
        'student_email_record_id',
        'admission_number',
        'ip_address',
        'user_agent',
        'outcome',
    ];

    public function studentEmailRecord(): BelongsTo
    {
        return $this->belongsTo(StudentEmailRecord::class);
    }
}
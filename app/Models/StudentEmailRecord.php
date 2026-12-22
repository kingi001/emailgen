<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentEmailRecord extends Model
{
    protected $fillable = [
        'admission_number',
        'first_name',
        'last_name',
        'last_name_hash',
        'email_address',
        'org_unit_path',
        'initial_password_encrypted',
        'recovery_email',
        'recovery_phone',
        'employee_type',
        'source_batch',
        'imported_at',
    ];
    protected $hidden = [
        'last_name_hash',
        'initial_password_encrypted',
    ];
    protected $casts = [
        'imported_at' => 'datetime',
    ];
    public function lookupLogs(): HasMany
    {
        return $this->hasMany(EmailLookupLog::class);
    }
}

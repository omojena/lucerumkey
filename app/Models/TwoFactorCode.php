<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class TwoFactorCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'code',
        'type',
        'expires_at',
        'used',
        'used_at'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
        'used' => 'boolean'
    ];

    /**
     * User relationship
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for valid codes (not expired and not used)
     */
    public function scopeValid($query)
    {
        return $query->where('expires_at', '>', Carbon::now())
                    ->where('used', false);
    }

    /**
     * Scope for codes by type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Mark code as used
     */
    public function markAsUsed()
    {
        $this->update([
            'used' => true,
            'used_at' => Carbon::now()
        ]);
    }

    /**
     * Check if code has expired
     */
    public function isExpired()
    {
        return $this->expires_at->isPast();
    }

    /**
     * Check if code is valid
     */
    public function isValid()
    {
        return !$this->used && !$this->isExpired();
    }
}

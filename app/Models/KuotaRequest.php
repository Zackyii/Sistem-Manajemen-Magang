<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KuotaRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'bidang_id',
        'mentor_id',
        'requested_addition',
        'approved_addition',
        'reason',
        'status',
        'decided_by',
        'decision_note',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_addition' => 'integer',
            'approved_addition' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Bidang, $this> */
    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    /** @return BelongsTo<Mentor, $this> */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(Mentor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}

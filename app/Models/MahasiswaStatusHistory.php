<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MahasiswaStatusHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'mahasiswa_id',
        'changed_by',
        'action',
        'old_status',
        'new_status',
        'old_bidang_id',
        'new_bidang_id',
        'old_mentor_id',
        'new_mentor_id',
        'reason',
    ];

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    /** @return BelongsTo<User, $this> */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /** @return BelongsTo<Bidang, $this> */
    public function oldBidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'old_bidang_id');
    }

    /** @return BelongsTo<Bidang, $this> */
    public function newBidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'new_bidang_id');
    }

    /** @return BelongsTo<Mentor, $this> */
    public function oldMentor(): BelongsTo
    {
        return $this->belongsTo(Mentor::class, 'old_mentor_id');
    }

    /** @return BelongsTo<Mentor, $this> */
    public function newMentor(): BelongsTo
    {
        return $this->belongsTo(Mentor::class, 'new_mentor_id');
    }
}

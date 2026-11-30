<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalPembayaran extends Model
{
    protected $table = 'approval_pembayaran';

    public $timestamps = false;

    protected $fillable = [
        'pembayaran_id',
        'tahap',
        'revisi_ke',
        'keputusan',
        'alasan',
        'memo_dokumen_id',
        'actor_id',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function Pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }

    public function Memo(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'memo_dokumen_id');
    }

    public function Actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

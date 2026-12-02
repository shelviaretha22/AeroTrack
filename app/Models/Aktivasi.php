<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aktivasi extends Model
{
    protected $table = 'aktivasis';

    protected $fillable = [
        'kerja_sama_id',
        'tenant_id',
        'nomor_pengajuan',
        'tanggal_pengajuan',
        'surat_pengajuan_path',
        'status',
        'tanggal_keputusan',
        'catatan',
        'dokumen_path',
        'ttd_commercial_path',
        'ttd_type',
        'nama_penandatangan',
        'jabatan_penandatangan',
        'surat_pengajuan_sha256',
        'dokumen_sha256',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'tanggal_keputusan' => 'date',
        'catatan' => 'encrypted',
    ];

    public function kerjaSama(): BelongsTo
    {
        return $this->belongsTo(KerjaSama::class);
    }

    /** Aktivasi berjalan per tenant. */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}

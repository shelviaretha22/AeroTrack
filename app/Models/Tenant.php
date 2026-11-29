<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Tenant extends Model
{
    protected $fillable = [
        'kerja_sama_id', 'brand_id', 'tanggal_pengajuan', 'tanggal_mulai', 'tanggal_berakhir',
        'mitra_usaha', 'nama_tenant', 'jenis_usaha', 'bentuk_kerja_sama',
        'gto', 'revenue_sharing', 'npwp', 'nib', 'bentuk_badan_usaha', 'alamat_perusahaan',
        'nama_pic', 'jabatan_pic', 'no_hp_pic', 'email_pic',
        'berita_acara_path', 'berita_acara_final_path', 'berita_acara_final_uploaded_at', 'berita_acara_content',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'tanggal_mulai' => 'date',
        'tanggal_berakhir' => 'date',
        'berita_acara_final_uploaded_at' => 'datetime',
    ];

    public function kerjaSama(): BelongsTo
    {
        return $this->belongsTo(KerjaSama::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function lokasi(): HasOne
    {
        return $this->hasOne(Lokasi::class);
    }

    public function kontraks()
    {
        return $this->hasMany(Kontrak::class);
    }

    public function kontrakTerbaru()
    {
        return $this->hasOne(Kontrak::class)->latestOfMany();
    }

    public function baFinalTersedia(): bool
    {
        return $this->berita_acara_final_path
            && Storage::disk('local')->exists($this->berita_acara_final_path);
    }
}

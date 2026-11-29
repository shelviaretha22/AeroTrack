<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\KerjaSama;
use App\Models\Tenant;
use App\Models\Lokasi;

class Kontrak extends Model
{
    protected $table = 'kontraks';

    protected $fillable = [

        // RELASI DAN NOMOR KONTRAK
        'nomor_kontrak',
        'nomor_kontrak_mitra',
        'kerja_sama_id',
        'tenant_id',
        'lokasi_id',

        // INFORMASI DOKUMEN KONTRAK
        'tanggal_pengajuan',
        'tanggal_dokumen',
        'logo_mitra_path',
        'periode_evaluasi_tarif',
        'satuan_evaluasi_tarif',
        'klausul_kepemilikan_fasilitas',
        'konfirmasi_dokumen',
        'progress_tahap',
        'nama_mitra_snapshot',

        // SNAPSHOT IDENTITAS DAN KONTAK MITRA
        'nama_pic_mitra_snapshot',
        'jabatan_pic_mitra_snapshot',
        'alamat_mitra_snapshot',
        'domisili_mitra_snapshot',
        'telepon_mitra_snapshot',
        'fax_mitra_snapshot',
        'email_mitra_snapshot',

        // SNAPSHOT PENANDATANGAN MITRA
        'nama_penandatangan_mitra',
        'jabatan_penandatangan_mitra',

        // SNAPSHOT KERJA SAMA DAN LOKASI
        'data_kerja_sama_snapshot',
        'data_lokasi_snapshot',

        // PILIHAN LAMPIRAN PERJANJIAN
        'lampiran_perjanjian',

        // FIELD KONTRAK LAMA
        'tanggal_acc',
        'ba_path',
        'ttd_commercial_path',
        'ttd_type',
        'nama_commercial',
        'jabatan_commercial',
        'final_pdf_path',
        'final_pdf_hash',
        'final_uploaded_at',
        'final_signature_confirmed',
        'status',
        'status_perpanjangan',
        'tanggal_konfirmasi',
        'klausul_tambahan',

        // PENGAKHIRAN KONTRAK
        'tanggal_pengajuan_pengakhiran',
        'tanggal_pengakhiran',
        'alasan_pengakhiran',
        'diakhiri_oleh',

        // WORKFLOW PENGAKHIRAN KONTRAK
        'tanggal_pengajuan_pengakhiran',
        'status_pengakhiran',
        'ttd_pengakhiran_path',
        'surat_pengajuan_pengakhiran_path',
        'dokumen_pengakhiran_path',
        'tanggal_keputusan_pengakhiran',
        'dokumen_keputusan_pengakhiran_path',
        'catatan_keputusan_pengakhiran',
        'diputuskan_oleh',
    ];

    protected $casts = [
        'tanggal_pengajuan_pengakhiran' => 'date',

        // TANGGAL
        'tanggal_pengajuan' => 'date',
        'tanggal_dokumen' => 'date',
        'tanggal_acc' => 'date',
        'tanggal_konfirmasi' => 'date',
        'tanggal_pengajuan_pengakhiran' => 'date',
        'tanggal_pengakhiran' => 'date',
        'tanggal_keputusan_pengakhiran' => 'date',

        // WAKTU UPLOAD
        'final_uploaded_at' => 'datetime',

        // BOOLEAN
        'final_signature_confirmed' => 'boolean',
        'konfirmasi_dokumen' => 'boolean',

        // ANGKA
        'periode_evaluasi_tarif' => 'integer',

        // JSON
        'data_kerja_sama_snapshot' => 'array',
        'data_lokasi_snapshot' => 'array',
        'lampiran_perjanjian' => 'array',
    ];

    // RELASI MODEL

    public function kerjaSama()
    {
        return $this->belongsTo(KerjaSama::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class);
    }

    /**
     * Memeriksa ketersediaan dokumen kontrak final.
     */
    public function finalTersedia(): bool
    {
        return !empty($this->final_pdf_path)
            && \Illuminate\Support\Facades\Storage::disk('local')
                ->exists($this->final_pdf_path);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Tenant extends Model
{
    protected $fillable = [
        'kerja_sama_id', 'nomor_kerja_sama', 'brand_id', 'tanggal_pengajuan', 'tanggal_mulai', 'tanggal_berakhir',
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

    /**
     * Nama tenant selalu mengikuti nama brand yang didaftarkan di menu
     * Kerja Sama (satu nama saja, tidak diketik ulang di menu Tenant).
     */
    /**
     * Kalimat kegiatan usaha untuk dokumen kontrak, diturunkan dari jenis usaha.
     * Contoh: "F&B" -> "penjualan makanan dan minuman (restoran/kafe)".
     */
    public const KEGIATAN_USAHA = [
        'f&b' => 'penjualan makanan dan minuman (restoran/kafe)',
        'retail' => 'penjualan barang ritel',
        'service' => 'penyediaan jasa layanan',
        'lounge' => 'pengelolaan lounge dan layanan bagi penumpang',
        'duty free' => 'penjualan barang bebas bea',
        'umkm' => 'penjualan produk usaha mikro, kecil, dan menengah',
    ];

    public function getKegiatanUsahaAttribute(): string
    {
        $jenis = trim((string) ($this->jenis_usaha ?: $this->brand?->jenis_usaha));

        if ($jenis === '') {
            return '-';
        }

        return self::KEGIATAN_USAHA[mb_strtolower($jenis)] ?? mb_strtolower($jenis);
    }

    public function getNamaTampilanAttribute(): string
    {
        return $this->brand?->nama_brand ?: (string) $this->nama_tenant;
    }

    /**
     * Data tenant dianggap lengkap bila periode, legalitas, dan PIC sudah diisi
     * lewat menu Tenant.
     */
    public function dataLengkap(): bool
    {
        return filled($this->tanggal_mulai)
            && filled($this->tanggal_berakhir)
            && filled($this->npwp)
            && filled($this->nib)
            && filled($this->bentuk_badan_usaha)
            && filled($this->alamat_perusahaan)
            && filled($this->nama_pic)
            && filled($this->no_hp_pic)
            && $this->gto !== null
            && $this->revenue_sharing !== null;
    }

    // ---------------------------------------------------------------
    // Aktivasi: setiap tenant punya pengajuan, progres, dan nomor
    // konsumen sendiri (walaupun mitra / PT-nya sama).
    // ---------------------------------------------------------------

    public const POSISI_KONTRAK_FISIK = [
        'BA Belum Dibuat',
        'BA Belum TTD',
        'BA Selesai',
        'Kontrak Dalam Proses',
        'Kontrak Selesai',
    ];

    public const STATUS_KONTRAK_SISTEM = ['Belum Aktif', 'Aktif', 'Nonaktif'];

    public const STATUS_AKTIVASI = [
        'Menunggu BA',
        'Belum Diajukan',
        'Menunggu Keputusan',
        'Disetujui',
        'Ditolak',
    ];

    /** Seluruh pengajuan aktivasi milik tenant ini. */
    public function aktivasis(): HasMany
    {
        return $this->hasMany(Aktivasi::class);
    }

    /** Pengajuan aktivasi terbaru milik tenant ini. */
    public function aktivasi(): HasOne
    {
        return $this->hasOne(Aktivasi::class)->latestOfMany();
    }

    /** Catatan kontrak fisik dan nomor konsumen tenant ini. */
    public function progres(): HasOne
    {
        return $this->hasOne(AktivasiProgres::class);
    }

    public function aktivasiRiwayats(): HasMany
    {
        return $this->hasMany(AktivasiRiwayat::class)->latest();
    }

    /** Label tunggal "Mitra - Brand" untuk daftar/tabel. */
    public function getLabelLengkapAttribute(): string
    {
        return trim(($this->mitra_usaha ?: $this->kerjaSama?->mitra_usaha) . ' - ' . $this->nama_tampilan, ' -');
    }

    /** Nomor kerja sama tenant; jatuh ke nomor mitra untuk data yang belum terisi. */
    public function getNomorKerjaSamaTampilAttribute(): string
    {
        return $this->nomor_kerja_sama
            ?: ($this->kerjaSama?->nomor_kerja_sama ?: '-');
    }

    /** Berita Acara tenant ini sudah dibuat. Setiap tenant punya BA sendiri. */
    public function baTersedia(): bool
    {
        return (bool) ($this->berita_acara_path
            && Storage::disk('local')->exists($this->berita_acara_path));
    }

    /** BA final (sudah TTD) milik tenant ini sudah diunggah. */
    public function baFinalTersedia(): bool
    {
        return (bool) ($this->berita_acara_final_path
            && Storage::disk('local')->exists($this->berita_acara_final_path));
    }

    /** Alasan BA tenant belum bisa dibuat (null bila sudah siap). */
    public function alasanBaTerkunci(): ?string
    {
        if (!$this->dataLengkap()) {
            return 'Lengkapi data tenant terlebih dahulu.';
        }

        if (!$this->lokasi) {
            return 'Pilih lokasi tenant terlebih dahulu.';
        }

        return null;
    }

    public function statusBa(): string
    {
        if (!$this->baTersedia()) {
            return 'BA Belum Dibuat';
        }

        return $this->baFinalTersedia() ? 'BA Selesai' : 'BA Belum TTD';
    }

    /** Kontrak tenant ini selesai bila ada kontrak dengan PDF final. */
    public function kontrakSelesai(): bool
    {
        return $this->kontraks->contains(fn ($k) => $k->finalTersedia());
    }

    public function posisiKontrakFisik(): string
    {
        if ($this->baFinalTersedia() && $this->kontraks->isNotEmpty()) {
            return $this->kontrakSelesai() ? 'Kontrak Selesai' : 'Kontrak Dalam Proses';
        }

        return $this->statusBa();
    }

    public function statusKontrakSistem(): string
    {
        if ($this->aktivasi?->status !== 'Disetujui') {
            return 'Belum Aktif';
        }

        // Masa kerja sama habis -> otomatis Nonaktif; datanya tetap tersimpan
        // sebagai riwayat (aktivasi, kontrak, BA, tagihan).
        if ($this->tanggal_berakhir && $this->tanggal_berakhir->copy()->endOfDay()->lt(now())) {
            return 'Nonaktif';
        }

        return 'Aktif';
    }

    public function statusAktivasi(): string
    {
        if ($this->aktivasi) {
            return $this->aktivasi->status;
        }

        return $this->baFinalTersedia() ? 'Belum Diajukan' : 'Menunggu BA';
    }

    /**
     * Begitu BA final (sudah TTD) diunggah, aktivasi boleh diajukan. Kontrak
     * berjalan sendiri sehingga boleh lebih dulu maupun sesudahnya.
     */
    public function bisaAjukanAktivasi(): bool
    {
        return $this->baTersedia() && $this->baFinalTersedia();
    }

    public function alasanAktivasiTerkunci(): ?string
    {
        if ($this->bisaAjukanAktivasi()) {
            return null;
        }

        return $this->baTersedia()
            ? 'Unggah Berita Acara final yang sudah ditandatangani terlebih dahulu.'
            : 'Buat Berita Acara terlebih dahulu.';
    }

    /** Status kontrak tenant: Belum Dibuat | Dalam Proses | Selesai. */
    public function statusKontrakDokumen(): string
    {
        if ($this->kontraks->isEmpty()) {
            return 'Belum Dibuat';
        }

        return $this->kontrakSelesai() ? 'Selesai' : 'Dalam Proses';
    }

    /**
     * Urutan proses 1-5:
     * 1 BA dibuat -> 2 BA ditandatangani -> 3 Kontrak -> 4 Aktivasi diajukan
     * -> 5 Sistem aktif.
     * Kontrak (3) dan Aktivasi (4) berjalan paralel: aktivasi tidak menunggu
     * kontrak selesai. status: done | proses | todo | rejected
     */
    public function tahapProgres(): array
    {
        $aktivasi = $this->statusAktivasi();
        $baDibuat = $this->baTersedia();
        $baTtd = $baDibuat && $this->baFinalTersedia();
        $ya = fn (bool $ok) => $ok ? 'done' : 'todo';

        $kontrak = $this->statusKontrakDokumen();

        return [
            ['label' => 'BA dibuat', 'status' => $ya($baDibuat)],
            ['label' => 'BA ditandatangani', 'status' => $ya($baTtd)],
            [
                'label' => 'Kontrak ' . strtolower($kontrak),
                'status' => match ($kontrak) {
                    'Selesai' => 'done',
                    'Dalam Proses' => 'proses',
                    default => 'todo',
                },
            ],
            [
                'label' => 'Aktivasi diajukan',
                'status' => $ya(in_array($aktivasi, ['Menunggu Keputusan', 'Disetujui', 'Ditolak'], true)),
            ],
            [
                'label' => 'Sistem aktif',
                'status' => $aktivasi === 'Disetujui'
                    ? 'done'
                    : ($aktivasi === 'Ditolak' ? 'rejected' : 'todo'),
            ],
        ];
    }

    /**
     * Nomor tahap (1-5) yang sedang dikerjakan; 6 bila semua selesai.
     * Kontrak (3) tidak menahan aktivasi: bila BA sudah ditandatangani,
     * tahap berjalan dihitung dari aktivasi, sedangkan kontrak ditampilkan
     * lewat labelnya sendiri.
     */
    public function tahapBerjalan(): int
    {
        $tahap = $this->tahapProgres();

        foreach ([0, 1, 3, 4] as $i) {
            if ($tahap[$i]['status'] !== 'done') {
                return $i + 1;
            }
        }

        return $tahap[2]['status'] === 'done' ? 6 : 3;
    }

    public function jumlahTahap(): int
    {
        return count($this->tahapProgres());
    }
}

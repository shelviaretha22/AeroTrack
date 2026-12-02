<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Tenant;
use App\Models\Lokasi;
use App\Models\Aktivasi;
use Illuminate\Support\Facades\Storage;

class KerjaSama extends Model
{
    protected $fillable = [
        'nomor_kerja_sama',
        'mitra_usaha',
        'brand',
        'jenis_usaha',
        'bentuk_kerja_sama',
        'tanggal_pengajuan',
        'status',
        'tanggal_mulai',
        'tanggal_berakhir',
        'pic_commercial',
        'jabatan_pic_commercial',
        'catatan',
        'berita_acara_path',
        'berita_acara_final_path',
        'berita_acara_final_uploaded_at',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'tanggal_mulai' => 'date',
        'tanggal_berakhir' => 'date',
        'berita_acara_final_uploaded_at' => 'datetime',
    ];

    /** Relasi baru: satu kerja sama induk memiliki banyak Brand. */
    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class);
    }

    /** Semua tenant lintas brand pada kerja sama induk. */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    /**
     * Kompatibilitas modul lama: mengambil tenant pertama.
     * Modul baru harus menggunakan tenants() atau brands.tenants.
     */
    public function tenant()
    {
        return $this->hasOne(Tenant::class);
    }

    /**
     * Mengakses lokasi melalui Tenant milik Kerja Sama.
     */
    public function lokasi()
    {
        return $this->hasOneThrough(
            Lokasi::class,
            Tenant::class,
            'kerja_sama_id',
            'tenant_id',
            'id',
            'id'
        );
    }

    /** Seluruh lokasi milik semua tenant dalam mitra ini. */
    public function lokasis()
    {
        return $this->hasManyThrough(
            Lokasi::class,
            Tenant::class,
            'kerja_sama_id',
            'tenant_id',
            'id',
            'id'
        );
    }

    /** Seluruh kontrak (satu per tenant) dalam mitra ini. */
    public function kontraks(): HasMany
    {
        return $this->hasMany(Kontrak::class);
    }

    /**
     * Seluruh pengajuan aktivasi dari semua tenant mitra ini.
     * Aktivasi sendiri berjalan per tenant (lihat Tenant::aktivasi()).
     */
    public function aktivasis(): HasMany
    {
        return $this->hasMany(Aktivasi::class);
    }

    /** Progres per tenant (nomor konsumen, catatan kontrak fisik). */
    public function progresTenants(): HasMany
    {
        return $this->hasMany(AktivasiProgres::class);
    }

    /** Riwayat perubahan Aktivasi seluruh tenant mitra ini. */
    public function aktivasiRiwayats(): HasMany
    {
        return $this->hasMany(AktivasiRiwayat::class)->latest();
    }

    /**
     * Kontrak terbaru milik Kerja Sama (dirujuk, tidak disalin).
     */
    public function kontrakTerbaru(): HasOne
    {
        return $this->hasOne(Kontrak::class)->latestOfMany();
    }

    // ---------------------------------------------------------------
    // Status turunan untuk menu Aktivasi (dihitung dari data, bukan
    // diisi manual).
    // ---------------------------------------------------------------

    // Status Aktivasi dihitung PER TENANT (lihat Tenant). Konstanta ini
    // dipertahankan sebagai alias agar kode lama tetap berjalan.
    public const POSISI_KONTRAK_FISIK = Tenant::POSISI_KONTRAK_FISIK;

    public const STATUS_KONTRAK_SISTEM = Tenant::STATUS_KONTRAK_SISTEM;

    public const STATUS_AKTIVASI = Tenant::STATUS_AKTIVASI;

    /** Periode kerja sama mengikuti tenant (kolom lama di mitra bisa kosong). */
    public function getTanggalMulaiEfektifAttribute()
    {
        return $this->tanggal_mulai ?? $this->tenants->pluck('tanggal_mulai')->filter()->min();
    }

    /** Tanggal berakhir paling awal di antara tenant mitra ini. */
    public function getTanggalBerakhirEfektifAttribute()
    {
        return $this->tanggal_berakhir ?? $this->tenants->pluck('tanggal_berakhir')->filter()->min();
    }

    public function baTersedia(): bool
    {
        return $this->berita_acara_path
            && Storage::disk('local')->exists($this->berita_acara_path);
    }

    public function baFinalTersedia(): bool
    {
        return $this->berita_acara_final_path
            && Storage::disk('local')->exists($this->berita_acara_final_path);
    }

    /** Status BA: belum dibuat, belum TTD, atau final (sudah TTD). */
    public function statusBa(): string
    {
        if (!$this->baTersedia()) {
            return 'BA Belum Dibuat';
        }

        return $this->baFinalTersedia() ? 'BA Selesai' : 'BA Belum TTD';
    }

    /** Semua tenant sudah punya data lengkap dan lokasi (syarat membuat BA). */
    public function siapDibuatkanBa(): bool
    {
        $tenants = $this->tenants;

        return $tenants->isNotEmpty()
            && $tenants->every(fn ($t) => $t->dataLengkap() && $t->lokasi);
    }

    /** Alasan BA belum bisa dibuat (null bila sudah siap). */
    public function alasanBaTerkunci(): ?string
    {
        $tenants = $this->tenants;

        if ($tenants->isEmpty()) {
            return 'Belum ada tenant pada mitra ini.';
        }

        $belumData = $tenants->reject(fn ($t) => $t->dataLengkap());
        if ($belumData->isNotEmpty()) {
            return 'Data tenant belum lengkap: '
                . $belumData->map(fn ($t) => $t->nama_tampilan)->implode(', ') . '.';
        }

        $belumLokasi = $tenants->reject(fn ($t) => $t->lokasi);
        if ($belumLokasi->isNotEmpty()) {
            return 'Lokasi belum dipilih: '
                . $belumLokasi->map(fn ($t) => $t->nama_tampilan)->implode(', ') . '.';
        }

        return null;
    }

    /** Ringkasan untuk satu mitra: berapa tenant yang sistemnya sudah aktif. */
    public function jumlahTenantAktif(): int
    {
        return $this->tenants->filter(fn ($t) => $t->statusKontrakSistem() === 'Aktif')->count();
    }

    /**
     * Nomor kerja sama berikutnya untuk tenant baru pada mitra ini.
     * Awalan sama dengan nomor mitra, akhiran berbeda: KS-001-01, KS-001-02, ...
     */
    public function nomorKerjaSamaTenantBerikutnya(): string
    {
        $awalan = $this->nomor_kerja_sama ?: sprintf('KS-%03d', $this->id);

        $terakhir = Tenant::where('kerja_sama_id', $this->id)
            ->whereNotNull('nomor_kerja_sama')
            ->pluck('nomor_kerja_sama')
            ->map(fn ($n) => preg_match('/-(\d+)$/', (string) $n, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return $awalan . '-' . str_pad((string) ($terakhir + 1), 2, '0', STR_PAD_LEFT);
    }
}

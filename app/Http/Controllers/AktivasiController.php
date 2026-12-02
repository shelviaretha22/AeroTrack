<?php

namespace App\Http\Controllers;

use App\Rules\AmanDariMalware;
use App\Services\IntegritasDokumen;
use App\Models\Aktivasi;
use App\Models\AktivasiProgres;
use App\Models\AktivasiRiwayat;
use App\Models\AuditLog;
use App\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AktivasiController extends Controller
{
    /**
     * Daftar Aktivasi. Satu baris = satu TENANT. Dua tenant dari PT yang
     * sama tampil sebagai dua aktivasi terpisah dan berjalan masing-masing.
     */
    public function index(Request $request)
    {
        $semuaData = Tenant::with([
            'kerjaSama',
            'brand',
            'lokasi',
            'aktivasi',
            'progres',
            'kontraks',
        ])
            ->latest()
            ->get();

        $dataAktivasi = $semuaData;

        if ($request->filled('search')) {
            $keyword = mb_strtolower(trim($request->search));

            $dataAktivasi = $dataAktivasi->filter(function (Tenant $tenant) use ($keyword) {
                $dataCari = [
                    $tenant->aktivasi?->nomor_pengajuan,
                    $tenant->kerjaSama?->mitra_usaha,
                    $tenant->nama_tampilan,
                    $tenant->nomor_kerja_sama,
                    $tenant->kerjaSama?->nomor_kerja_sama,
                    $tenant->progres?->nomor_konsumen,
                ];

                foreach ($dataCari as $nilai) {
                    if ($nilai !== null && str_contains(mb_strtolower((string) $nilai), $keyword)) {
                        return true;
                    }
                }

                return false;
            });
        }

        if ($request->filled('kontrak_fisik')) {
            $dataAktivasi = $dataAktivasi->filter(
                fn ($t) => $t->posisiKontrakFisik() === $request->kontrak_fisik
            );
        }

        if ($request->filled('kontrak_sistem')) {
            $dataAktivasi = $dataAktivasi->filter(
                fn ($t) => $t->statusKontrakSistem() === $request->kontrak_sistem
            );
        }

        if ($request->filled('status')) {
            $dataAktivasi = $dataAktivasi->filter(
                fn ($t) => $t->statusAktivasi() === $request->status
            );
        }

        /*
         * DATA DIAGRAM
         * Dihitung dari seluruh tenant, tidak terpengaruh filter tabel.
         */
        $perAktivasi = collect(Tenant::STATUS_AKTIVASI)->mapWithKeys(
            fn ($status) => [
                $status => $semuaData->filter(fn ($t) => $t->statusAktivasi() === $status)->count(),
            ]
        );

        $perKontrakFisik = collect(Tenant::POSISI_KONTRAK_FISIK)->mapWithKeys(
            fn ($posisi) => [
                $posisi => $semuaData->filter(fn ($t) => $t->posisiKontrakFisik() === $posisi)->count(),
            ]
        );

        // Setiap tenant dihitung satu kali di terminal tempat lokasinya berada.
        $perTerminal = $semuaData
            ->groupBy(fn (Tenant $t) => $t->lokasi?->terminal ?: 'Belum ada lokasi')
            ->map(fn ($grup) => [
                'total' => $grup->count(),
                'aktif' => $grup->filter(fn ($t) => $t->statusKontrakSistem() === 'Aktif')->count(),
                'menunggu' => $grup->filter(fn ($t) => $t->statusAktivasi() === 'Menunggu Keputusan')->count(),
            ])
            ->sortKeys();

        // Tenant yang sudah aktif dan masa kerja samanya berakhir dalam 90 hari
        // (atau sudah lewat), diurutkan dari yang paling mendesak.
        $segeraBerakhir = $semuaData
            ->filter(fn (Tenant $t) => $t->tanggal_berakhir
                && $t->statusAktivasi() === 'Disetujui'
                && $t->tanggal_berakhir->lte(now()->addDays(90)))
            ->sortBy('tanggal_berakhir')
            ->take(5)
            ->values();

        return view('aktivasi.index', [
            'perAktivasi' => $perAktivasi,
            'perKontrakFisik' => $perKontrakFisik,
            'perTerminal' => $perTerminal,
            'segeraBerakhir' => $segeraBerakhir,
            'dataAktivasi' => $dataAktivasi->values(),
            'totalAktivasi' => $semuaData->count(),
            'menunggu' => $semuaData->filter(fn ($t) => $t->statusAktivasi() === 'Menunggu Keputusan')->count(),
            'disetujui' => $semuaData->filter(fn ($t) => $t->statusAktivasi() === 'Disetujui')->count(),
            'sistemAktif' => $semuaData->filter(fn ($t) => $t->statusKontrakSistem() === 'Aktif')->count(),
            'opsiKontrakFisik' => Tenant::POSISI_KONTRAK_FISIK,
            'opsiKontrakSistem' => Tenant::STATUS_KONTRAK_SISTEM,
            'opsiAktivasi' => Tenant::STATUS_AKTIVASI,
        ]);
    }

    /**
     * Halaman Detail Aktivasi satu tenant.
     */
    public function show(Tenant $tenant)
    {
        $tenant->load([
            'kerjaSama',
            'brand',
            'lokasi',
            'aktivasi',
            'aktivasis' => fn ($q) => $q->orderByDesc('id'),
            'progres',
            'kontraks',
            'aktivasiRiwayats.user',
        ]);

        $saudara = Tenant::with(['brand', 'aktivasi'])
            ->where('kerja_sama_id', $tenant->kerja_sama_id)
            ->where('id', '!=', $tenant->id)
            ->orderBy('id')
            ->get();

        return view('aktivasi.show', [
            'tenant' => $tenant,
            'kerjaSama' => $tenant->kerjaSama,
            'saudara' => $saudara,
            'progres' => $tenant->progres,
            'kontrak' => $tenant->kontraks->sortByDesc('id')->first(),
            'tahapBerjalan' => $tenant->tahapBerjalan(),
        ]);
    }

    /**
     * Catatan perkembangan Kontrak Fisik satu tenant.
     * Posisi BA/kontrak dihitung otomatis dari data.
     */
    public function updateKontrakFisik(Request $request, Tenant $tenant)
    {
        $tenant->loadMissing('kerjaSama');

        if (!$tenant->baTersedia()) {
            return back()->with(
                'error',
                'Belum dapat diproses. Buat Berita Acara (tahap 1) terlebih dahulu.'
            );
        }

        $validated = $request->validate([
            'kontrak_fisik_catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($tenant, $validated) {
            $progres = AktivasiProgres::firstOrNew(['tenant_id' => $tenant->id]);
            $progres->kerja_sama_id = $tenant->kerja_sama_id;
            $progres->kontrak_fisik_catatan = $validated['kontrak_fisik_catatan'] ?? null;
            $progres->kontrak_fisik_updated_at = now();
            $progres->save();

            $this->catatRiwayat($tenant, 'Kontrak Fisik', 'Catatan perkembangan diperbarui.');
        });

        return redirect()
            ->route('aktivasi.show', $tenant->id)
            ->with('success', 'Catatan Kontrak Fisik berhasil disimpan.');
    }

    private function catatRiwayat(Tenant $tenant, string $komponen, string $keterangan): void
    {
        AktivasiRiwayat::create([
            'kerja_sama_id' => $tenant->kerja_sama_id,
            'tenant_id' => $tenant->id,
            'user_id' => Auth::id(),
            'komponen' => $komponen,
            'keterangan' => '[' . ($tenant->nomor_kerja_sama ?: $tenant->nama_tampilan) . '] ' . $keterangan,
        ]);

        // Salinan ke audit log pusat (ikut IP dan perangkat).
        AuditLog::catat('Aktivasi', 'Perubahan ' . $komponen, $tenant->nama_tampilan . ': ' . $keterangan);
    }

    /**
     * Menyimpan tanda tangan PIC Commercial (gambar langsung / unggah).
     */
    private function simpanTtd(Request $request): string
    {
        if ($request->ttd_type === 'upload') {
            return $request->file('ttd_file')
                ->store('aktivasi/ttd', 'local');
        }

        $data = (string) $request->ttd_draw;

        if (!preg_match('#^data:image/png;base64,#', $data)) {
            throw new \RuntimeException('Tanda tangan tidak valid.');
        }

        $biner = base64_decode(
            substr($data, strpos($data, ',') + 1),
            true
        );

        if (
            $biner === false ||
            strlen($biner) > 2 * 1024 * 1024 ||
            @getimagesizefromstring($biner) === false
        ) {
            throw new \RuntimeException('Tanda tangan tidak valid.');
        }

        $path = 'aktivasi/ttd/' . uniqid('ttd_', true) . '.png';
        Storage::disk('local')->put($path, $biner);

        return $path;
    }

    /**
     * Membuat pengajuan aktivasi baru untuk SATU tenant dan PDF-nya.
     * Syaratnya hanya BA final (sudah ditandatangani) sudah diunggah; kontrak
     * boleh diselesaikan lebih dulu maupun sesudahnya.
     */
    public function requestAktivasi(Request $request, $tenantId)
    {
        $validated = $request->validate([
            'nama_penandatangan' => ['required', 'string', 'max:150'],
            'jabatan_penandatangan' => ['required', 'string', 'max:150'],
            'ttd_type' => ['required', 'in:draw,upload'],
            'ttd_draw' => ['required_if:ttd_type,draw', 'nullable', 'string'],
            'ttd_file' => [
                'required_if:ttd_type,upload',
                'nullable',
                'file',
                'mimes:png,jpg,jpeg',
                new AmanDariMalware('Aktivasi'),
                'max:2048',
            ],
        ], [
            'nama_penandatangan.required' => 'Nama penandatangan wajib diisi.',
            'jabatan_penandatangan.required' => 'Jabatan penandatangan wajib diisi.',
            'ttd_draw.required_if' => 'Tanda tangan wajib digambar.',
            'ttd_file.required_if' => 'File tanda tangan wajib diunggah.',
            'ttd_file.mimes' => 'Tanda tangan harus berupa PNG atau JPG.',
            'ttd_file.max' => 'Ukuran tanda tangan maksimal 2 MB.',
        ]);

        $aktivasi = null;
        $pathSurat = null;
        $pathTtd = null;

        try {
            $pathTtd = $this->simpanTtd($request);

            $aktivasi = DB::transaction(function () use (
                $tenantId,
                $validated,
                $pathTtd
            ) {
                $tenant = Tenant::with(['kerjaSama', 'brand', 'lokasi'])
                    ->lockForUpdate()
                    ->findOrFail($tenantId);

                if (!$tenant->baTersedia()) {
                    throw new \RuntimeException(
                        'Belum dapat diajukan: Berita Acara belum dibuat.'
                    );
                }

                if (!$tenant->baFinalTersedia()) {
                    throw new \RuntimeException(
                        'Belum dapat diajukan: BA yang sudah ditandatangani belum diunggah.'
                    );
                }

                if (!$tenant->lokasi) {
                    throw new \RuntimeException(
                        'Lokasi tenant belum dipilih.'
                    );
                }

                $pengajuanTerakhir = Aktivasi::where('tenant_id', $tenant->id)
                    ->orderByDesc('id')
                    ->first();

                if ($pengajuanTerakhir && $pengajuanTerakhir->status === 'Menunggu Keputusan') {
                    throw new \RuntimeException('Pengajuan aktivasi masih menunggu keputusan.');
                }

                if ($pengajuanTerakhir && $pengajuanTerakhir->status === 'Disetujui') {
                    throw new \RuntimeException('Pengajuan sudah disetujui dan tidak dapat diajukan ulang.');
                }

                if ($pengajuanTerakhir && $pengajuanTerakhir->status !== 'Ditolak') {
                    throw new \RuntimeException('Status pengajuan sebelumnya belum memungkinkan pengajuan baru.');
                }

                $aktivasi = Aktivasi::create([
                    'kerja_sama_id' => $tenant->kerja_sama_id,
                    'tenant_id' => $tenant->id,
                    'tanggal_pengajuan' => now()->toDateString(),
                    'status' => 'Menunggu Keputusan',
                    'ttd_commercial_path' => $pathTtd,
                    'ttd_type' => $validated['ttd_type'],
                    'nama_penandatangan' => $validated['nama_penandatangan'],
                    'jabatan_penandatangan' => $validated['jabatan_penandatangan'],
                ]);

                $aktivasi->nomor_pengajuan = sprintf(
                    'ACT/JUANDA/%s/%04d',
                    now()->format('Y'),
                    $aktivasi->id
                );

                $aktivasi->save();

                return $aktivasi;
            });

            $tenant = Tenant::with(['kerjaSama', 'brand', 'lokasi'])->findOrFail($tenantId);

            $pdf = Pdf::loadView(
                'aktivasi.surat-pengajuan-pdf',
                [
                    'aktivasi' => $aktivasi,
                    'kerjaSama' => $tenant->kerjaSama,
                    'tenant' => $tenant,
                    'tenants' => collect([$tenant]),
                    'ttdDataUri' => $this->ttdDataUri($aktivasi),
                ]
            );

            $pathSurat = 'aktivasi/pengajuan/'
                . $aktivasi->id
                . '-surat.pdf';

            Storage::disk('local')->put(
                $pathSurat,
                $pdf->output()
            );

            $aktivasi->surat_pengajuan_path = $pathSurat;
            $aktivasi->surat_pengajuan_sha256 = IntegritasDokumen::hash($pathSurat);
            $aktivasi->save();

            $this->catatRiwayat(
                $tenant,
                'Aktivasi',
                'Pengajuan ' . $aktivasi->nomor_pengajuan
                    . ' dibuat dengan status "Menunggu Keputusan".'
            );

            return redirect()
                ->route('aktivasi.show', $tenant->id)
                ->with(
                    'success',
                    'Pengajuan aktivasi berhasil dibuat dan surat PDF sudah tersedia.'
                );
        } catch (Throwable $e) {
            report($e);

            if ($pathSurat) {
                Storage::disk('local')->delete($pathSurat);
            }

            // Jika surat gagal dibuat, batalkan pengajuan agar tidak
            // tersisa data "Menunggu Keputusan" tanpa surat.
            if ($aktivasi && !$aktivasi->surat_pengajuan_path) {
                $aktivasi->delete();
            }

            if ($pathTtd) {
                Storage::disk('local')->delete($pathTtd);
            }

            if ($e instanceof \RuntimeException) {
                return back()->with('error', $e->getMessage());
            }

            $kolomHilang = $e instanceof \Illuminate\Database\QueryException
                && (
                    str_contains($e->getMessage(), 'no column')
                    || str_contains($e->getMessage(), 'Unknown column')
                    || str_contains($e->getMessage(), 'no such column')
                );

            $penyebab = $kolomHilang
                ? 'Kolom database belum ada. Jalankan "php artisan migrate" lalu coba lagi.'
                : \Illuminate\Support\Str::limit($e->getMessage(), 300);

            return back()->with(
                'error',
                'Pengajuan gagal dibuat. Penyebab: ' . $penyebab
            );
        }
    }

    /**
     * Mencatat keputusan resmi dari kantor pusat.
     */
    public function catatKeputusan(
        Request $request,
        Aktivasi $aktivasi
    ) {
        if ($aktivasi->status !== 'Menunggu Keputusan') {
            return back()->with(
                'error',
                'Keputusan hanya dapat dicatat untuk pengajuan yang masih menunggu.'
            );
        }

        $validated = $request->validate([
            'status' => [
                'required',
                'in:Disetujui,Ditolak',
            ],
            'tanggal_keputusan' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'dokumen_keputusan' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                new AmanDariMalware('Aktivasi'),
                'max:5120',
            ],
            'catatan' => [
                'nullable',
                'required_if:status,Ditolak',
                'string',
                'max:2000',
            ],
            // Keputusan tidak bisa diubah setelah disimpan, jadi password
            // diminta ulang untuk memastikan yang menekan tombol adalah pemilik akun.
            'password_konfirmasi' => ['required', 'current_password'],
        ], [
            'password_konfirmasi.required' =>
                'Masukkan password Anda untuk mengonfirmasi keputusan.',
            'password_konfirmasi.current_password' =>
                'Password yang dimasukkan tidak sesuai.',
            'catatan.required_if' =>
                'Catatan / alasan wajib diisi jika pengajuan ditolak.',
            'tanggal_keputusan.required' =>
                'Tanggal keputusan wajib diisi.',
            'tanggal_keputusan.before_or_equal' =>
                'Tanggal keputusan tidak boleh melewati hari ini.',
            'dokumen_keputusan.required' =>
                'Dokumen keputusan resmi wajib diunggah.',
            'dokumen_keputusan.mimes' =>
                'Dokumen harus berupa PDF, JPG, JPEG, atau PNG.',
            'dokumen_keputusan.max' =>
                'Ukuran dokumen maksimal 5 MB.',
        ]);

        $pathDokumen = null;

        try {
            $pathDokumen = $request->file('dokumen_keputusan')
                ->store('aktivasi/keputusan', 'local');

            DB::transaction(function () use (
                $aktivasi,
                $validated,
                $pathDokumen
            ) {
                $data = Aktivasi::whereKey($aktivasi->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($data->status !== 'Menunggu Keputusan') {
                    throw new \RuntimeException(
                        'Keputusan pengajuan ini sudah pernah dicatat.'
                    );
                }

                $data->status = $validated['status'];
                $data->tanggal_keputusan = $validated['tanggal_keputusan'];
                $data->dokumen_path = $pathDokumen;
                $data->dokumen_sha256 = IntegritasDokumen::hash($pathDokumen);
                $data->catatan = $validated['catatan'] ?? null;
                $data->save();

                // Nomor konsumen terbit otomatis saat kontrak sistem aktif.
                if ($data->status === 'Disetujui') {
                    AktivasiProgres::terbitkanNomorKonsumen((int) $data->tenant_id);
                }
            });

            $tenant = Tenant::findOrFail($aktivasi->tenant_id);

            $this->catatRiwayat(
                $tenant,
                'Aktivasi',
                'Keputusan pengajuan ' . $aktivasi->nomor_pengajuan
                    . ' dicatat: ' . $validated['status'] . '.'
            );

            return redirect()
                ->route('aktivasi.show', $tenant->id)
                ->with(
                    'success',
                    'Keputusan resmi berhasil dicatat.'
                );
        } catch (Throwable $e) {
            if ($pathDokumen) {
                Storage::disk('local')->delete($pathDokumen);
            }

            if ($e instanceof \RuntimeException) {
                return back()->with('error', $e->getMessage());
            }

            report($e);

            return back()->with(
                'error',
                'Keputusan gagal disimpan. Silakan periksa kembali.'
            );
        }
    }

    /**
     * Menampilkan surat pengajuan dalam format PDF.
     */
    public function lihatSurat(Aktivasi $aktivasi)
    {
        abort_unless(
            $aktivasi->surat_pengajuan_path &&
            Storage::disk('local')->exists(
                $aktivasi->surat_pengajuan_path
            ),
            404
        );

        $this->pastikanUtuh($aktivasi, 'surat');

        return response()->file(
            Storage::disk('local')->path(
                $aktivasi->surat_pengajuan_path
            ),
            [
                'X-Content-SHA256' => (string) $aktivasi->surat_pengajuan_sha256,
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'
                    . $aktivasi->nomor_pengajuan
                    . '.pdf"',
            ]
        );
    }

    /**
     * Mengunduh dokumen keputusan resmi.
     */
    public function lihatDokumenKeputusan(Aktivasi $aktivasi)
    {
        abort_unless(
            $aktivasi->dokumen_path &&
            Storage::disk('local')->exists($aktivasi->dokumen_path),
            404
        );

        $this->pastikanUtuh($aktivasi, 'dokumen');

        return Storage::disk('local')->download(
            $aktivasi->dokumen_path,
            null,
            ['X-Content-SHA256' => (string) $aktivasi->dokumen_sha256]
        );
    }

    /**
     * Status keutuhan dokumen (JSON) untuk satu pengajuan.
     */
    public function integritas(Aktivasi $aktivasi)
    {
        $ringkas = fn (?string $path, ?string $hash) => IntegritasDokumen::periksa($path, $hash);

        return response()->json([
            'nomor_pengajuan'   => $aktivasi->nomor_pengajuan,
            'algoritma'         => 'SHA-256',
            'surat_pengajuan'   => $ringkas($aktivasi->surat_pengajuan_path, $aktivasi->surat_pengajuan_sha256),
            'dokumen_keputusan' => $ringkas($aktivasi->dokumen_path, $aktivasi->dokumen_sha256),
        ]);
    }

    /**
     * Cek hash dokumen sebelum dibuka. Jika isi file berbeda dari saat
     * disimpan, akses ditolak dan kejadian dicatat sebagai peringatan.
     * Dokumen lama tanpa hash dicatat hash-nya saat pertama dibuka.
     */
    private function pastikanUtuh(Aktivasi $aktivasi, string $jenis): void
    {
        [$kolomPath, $kolomHash, $label] = $jenis === 'surat'
            ? ['surat_pengajuan_path', 'surat_pengajuan_sha256', 'Surat pengajuan']
            : ['dokumen_path', 'dokumen_sha256', 'Dokumen keputusan'];

        $hasil = IntegritasDokumen::periksa($aktivasi->{$kolomPath}, $aktivasi->{$kolomHash});

        if ($hasil['status'] === 'belum-tercatat') {
            Aktivasi::whereKey($aktivasi->id)->update([$kolomHash => $hasil['dihitung']]);
            $aktivasi->{$kolomHash} = $hasil['dihitung'];

            AuditLog::catat(
                'Aktivasi',
                'Hash dokumen dicatat',
                "{$label} {$aktivasi->nomor_pengajuan}: hash awal dicatat (dokumen lama).",
                $aktivasi
            );

            return;
        }

        if ($hasil['status'] === 'berubah') {
            AuditLog::catat(
                'Aktivasi',
                'Integritas dokumen gagal',
                "{$label} {$aktivasi->nomor_pengajuan}: hash SHA-256 tidak cocok dengan yang tersimpan.",
                $aktivasi,
                'peringatan'
            );

            abort(409, 'Dokumen tidak dapat dibuka karena isinya berbeda dari saat disimpan (pemeriksaan integritas gagal).');
        }
    }

    private function ttdDataUri(Aktivasi $aktivasi): ?string
    {
        $path = $aktivasi->ttd_commercial_path;

        if (!$path || !Storage::disk('local')->exists($path)) {
            return null;
        }

        $mime = Storage::disk('local')->mimeType($path) ?: 'image/png';

        return 'data:' . $mime . ';base64,'
            . base64_encode(Storage::disk('local')->get($path));
    }
}

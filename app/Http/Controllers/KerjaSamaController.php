<?php

namespace App\Http\Controllers;

use App\Models\KerjaSama;
use App\Models\Tenant;
use App\Models\Brand;
use Illuminate\Validation\ValidationException;
use App\Models\Lokasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\MasterPerusahaan;
use App\Services\BeritaAcaraDokumen;
use PhpOffice\PhpWord\IOFactory;

class KerjaSamaController extends Controller
{
    /**
     * Menentukan status berdasarkan kelengkapan data
     * dan keberadaan file Berita Acara.
     */
    private function tentukanStatus(KerjaSama $kerjaSama): string
    {
        // Pertahankan kategori status lama, tetapi hitung kelengkapan
        // secara agregat untuk seluruh tenant di bawah kerja sama induk.
        $baLegacyTersedia = $kerjaSama->berita_acara_path
            && Storage::disk('local')->exists($kerjaSama->berita_acara_path);
        $baTenantTersedia = $kerjaSama->tenants->contains(function ($tenant) {
            return $tenant->berita_acara_path
                && Storage::disk('local')->exists($tenant->berita_acara_path);
        });
        if ($baLegacyTersedia || $baTenantTersedia) {
            return 'Aktivasi';
        }

        $tenants = $kerjaSama->tenants;
        if ($tenants->isEmpty()) {
            return 'Draft';
        }

        $tenantIds = $tenants->pluck('id');
        $lokasiTerisi = Lokasi::whereIn('tenant_id', $tenantIds)->count();
        if ($lokasiTerisi === 0 || $lokasiTerisi < $tenants->count()) {
            return 'Proses';
        }

        return 'Pengajuan BA';
    }

    /** Dashboard induk: Mitra -> Brand -> Tenant. */
    public function index()
    {
        $kerjaSamas = KerjaSama::with([
            'tenants.brand', 'tenants.lokasi',
        ])->latest()->get();

        foreach ($kerjaSamas as $kerjaSama) {
            $kerjaSama->status_otomatis = $this->tentukanStatus($kerjaSama);
        }

        return view('kerja-sama.index', compact('kerjaSamas'));
    }

    public const JENIS_USAHA = ['F&B', 'Retail', 'Service', 'Lounge', 'Duty Free', 'UMKM'];

    /**
     * Form tambah Kerja Sama.
     * PT yang sudah pernah terdaftar dicari lewat kolom pencarian, sehingga
     * tenant baru ditambahkan ke PT yang sama (tanpa membuat PT ganda).
     */
    public function create(Request $request)
    {
        $last = KerjaSama::whereNotNull('nomor_kerja_sama')->pluck('nomor_kerja_sama')
            ->map(fn ($n) => preg_match('/^KS-(\d+)$/', (string) $n, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;
        $nomorKerjaSamaBerikutnya = 'KS-' . str_pad($last + 1, 3, '0', STR_PAD_LEFT);

        $mitraList = KerjaSama::withCount('tenants')->orderBy('mitra_usaha')->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'nomor' => $k->nomor_kerja_sama ?: 'KS-' . str_pad($k->id, 3, '0', STR_PAD_LEFT),
                'nama' => $k->mitra_usaha,
                'pic' => $k->pic_commercial,
                'jabatan' => $k->jabatan_pic_commercial,
                'tenant' => $k->tenants_count,
            ])->values();

        $mitraTerpilih = $request->filled('kerja_sama_id')
            ? $mitraList->firstWhere('id', (int) $request->kerja_sama_id)
            : null;

        $jenisUsaha = self::JENIS_USAHA;

        return view('kerja-sama.create', compact('nomorKerjaSamaBerikutnya', 'mitraList', 'mitraTerpilih', 'jenisUsaha'));
    }

    /** Aturan validasi daftar tenant (nama brand = nama tenant). */
    private function aturanTenant(): array
    {
        return [
            'tenants' => ['required', 'array', 'min:1'],
            'tenants.*.nama' => ['required', 'string', 'max:255'],
            'tenants.*.jenis_usaha' => ['required', 'in:' . implode(',', self::JENIS_USAHA)],
            'tenants.*.keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    private const PESAN_TENANT = [
        'tenants.required' => 'Tambahkan minimal satu tenant.',
        'tenants.min' => 'Tambahkan minimal satu tenant.',
        'tenants.*.nama.required' => 'Nama tenant/brand wajib diisi.',
        'tenants.*.jenis_usaha.required' => 'Jenis usaha tenant wajib dipilih.',
        'tenants.*.jenis_usaha.in' => 'Jenis usaha tidak valid.',
    ];

    /**
     * Membuat satu Brand + satu Tenant (kerangka) per entri.
     * Nama tenant = nama brand. Data lengkap tenant diisi di menu Tenant.
     */
    private function buatTenantKerangka(KerjaSama $ks, array $daftar): int
    {
        $sudahAda = Brand::where('kerja_sama_id', $ks->id)->pluck('nama_brand')
            ->map(fn ($n) => mb_strtolower(trim($n)))->all();

        $dibuat = 0;
        foreach (array_values($daftar) as $i => $row) {
            $nama = trim($row['nama']);
            $kunci = mb_strtolower($nama);

            if (in_array($kunci, $sudahAda, true)) {
                throw ValidationException::withMessages([
                    "tenants.$i.nama" => 'Tenant "' . $nama . '" sudah terdaftar pada mitra ini.',
                ]);
            }
            $sudahAda[] = $kunci;

            $brand = Brand::create([
                'kerja_sama_id' => $ks->id,
                'nama_brand' => $nama,
                'jenis_usaha' => $row['jenis_usaha'],
                'keterangan' => $row['keterangan'] ?? null,
            ]);

            // Kolom wajib lama (PIC) diisi kosong; belum dianggap "lengkap".
            // Setiap tenant punya nomor kerja sama sendiri: awalan sama dengan
            // nomor mitra, akhiran berbeda (KS-001-01, KS-001-02, ...).
            Tenant::create([
                'kerja_sama_id' => $ks->id,
                'nomor_kerja_sama' => $ks->nomorKerjaSamaTenantBerikutnya(),
                'brand_id' => $brand->id,
                'tanggal_pengajuan' => $ks->tanggal_pengajuan ?: now()->toDateString(),
                'mitra_usaha' => $ks->mitra_usaha,
                'nama_tenant' => $nama,
                'jenis_usaha' => $row['jenis_usaha'],
                'bentuk_kerja_sama' => 'Revenue Sharing',
                'nama_pic' => '',
                'no_hp_pic' => '',
            ]);

            $dibuat++;
        }

        return $dibuat;
    }

    /**
     * Menyimpan Kerja Sama: PT baru, atau menambah tenant ke PT yang sudah ada.
     */
    public function store(Request $request)
    {
        $aturan = array_merge($this->aturanTenant(), [
            'kerja_sama_id' => ['nullable', 'integer', 'exists:kerja_samas,id'],
            'mitra_usaha' => ['required_without:kerja_sama_id', 'nullable', 'string', 'max:255'],
            'pic_commercial' => ['required_without:kerja_sama_id', 'nullable', 'string', 'max:255'],
            'jabatan_pic_commercial' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string'],
            'tanggal_pengajuan' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $validated = $request->validate($aturan, self::PESAN_TENANT + [
            'mitra_usaha.required_without' => 'Pilih PT yang sudah ada atau isi nama PT baru.',
            'pic_commercial.required_without' => 'PIC Commercial wajib diisi untuk PT baru.',
        ]);

        $ks = DB::transaction(function () use ($validated) {
            $ks = null;

            if (!empty($validated['kerja_sama_id'])) {
                $ks = KerjaSama::lockForUpdate()->findOrFail($validated['kerja_sama_id']);
            } else {
                // Nama PT yang sama persis (tanpa beda huruf besar/kecil) dipakai ulang.
                $ks = KerjaSama::whereRaw('LOWER(TRIM(mitra_usaha)) = ?', [mb_strtolower(trim($validated['mitra_usaha']))])
                    ->lockForUpdate()->first();
            }

            if (!$ks) {
                $last = KerjaSama::whereNotNull('nomor_kerja_sama')
                    ->lockForUpdate()->pluck('nomor_kerja_sama')
                    ->map(fn ($n) => preg_match('/^KS-(\d+)$/', (string) $n, $m) ? (int) $m[1] : 0)
                    ->max() ?? 0;

                $ks = new KerjaSama();
                $ks->nomor_kerja_sama = 'KS-' . str_pad($last + 1, 3, '0', STR_PAD_LEFT);
                $ks->mitra_usaha = trim($validated['mitra_usaha']);
                // Kolom legacy NOT NULL dipertahankan untuk kompatibilitas modul lama.
                $ks->brand = null;
                $ks->jenis_usaha = 'Belum ditentukan';
                $ks->bentuk_kerja_sama = 'Revenue Sharing';
                $ks->tanggal_pengajuan = $validated['tanggal_pengajuan'] ?? now()->toDateString();
                $ks->pic_commercial = $validated['pic_commercial'];
                $ks->jabatan_pic_commercial = $validated['jabatan_pic_commercial'] ?? null;
                $ks->catatan = $validated['catatan'] ?? null;
                $ks->status = 'Draft';
                $ks->save();
            }

            $this->buatTenantKerangka($ks, $validated['tenants']);

            return $ks;
        });

        return redirect()->route('kerja-sama')->with(
            'success',
            'Tenant berhasil ditambahkan pada ' . $ks->mitra_usaha
                . '. Lengkapi data tenant di menu Tenant, lalu pilih lokasinya.'
        );
    }

    /** Tambah tenant baru ke mitra yang sudah ada (dari halaman detail). */
    public function tambahTenant(Request $request, $id)
    {
        $ks = KerjaSama::findOrFail($id);
        $validated = $request->validate($this->aturanTenant(), self::PESAN_TENANT);

        DB::transaction(fn () => $this->buatTenantKerangka($ks, $validated['tenants']));

        return redirect()->route('kerja-sama.show', $ks->id)
            ->with('success', 'Tenant berhasil ditambahkan.');
    }

    /** Mengubah nama / jenis usaha tenant (brand) dari menu Kerja Sama. */
    public function ubahTenant(Request $request, $id, Brand $brand)
    {
        abort_unless((int) $brand->kerja_sama_id === (int) $id, 404);

        $data = $request->validate([
            'nama_brand' => ['required', 'string', 'max:255'],
            'jenis_usaha' => ['required', 'in:' . implode(',', self::JENIS_USAHA)],
        ]);

        $dobel = Brand::where('kerja_sama_id', $id)->where('id', '!=', $brand->id)
            ->whereRaw('LOWER(nama_brand) = ?', [mb_strtolower(trim($data['nama_brand']))])->exists();
        if ($dobel) {
            return back()->withErrors(['nama_brand' => 'Nama tenant tersebut sudah terdaftar pada mitra ini.']);
        }

        DB::transaction(function () use ($brand, $data) {
            $brand->update(['nama_brand' => trim($data['nama_brand']), 'jenis_usaha' => $data['jenis_usaha']]);
            $brand->tenants()->update([
                'nama_tenant' => trim($data['nama_brand']),
                'jenis_usaha' => $data['jenis_usaha'],
            ]);
        });

        return back()->with('success', 'Data tenant berhasil diperbarui.');
    }

    /** Menghapus tenant (brand) selama belum punya kontrak / BA final. */
    public function hapusTenant($id, Brand $brand)
    {
        abort_unless((int) $brand->kerja_sama_id === (int) $id, 404);

        $tenantIds = $brand->tenants()->pluck('id');
        $adaKontrak = DB::table('kontraks')->whereIn('tenant_id', $tenantIds)->exists()
            || DB::table('aktivasis')->whereIn('tenant_id', $tenantIds)->exists();
        $adaBaFinal = $brand->tenants()->whereNotNull('berita_acara_final_path')->exists()
            || (KerjaSama::whereKey($id)->whereNotNull('berita_acara_final_path')->exists());

        if ($adaKontrak || $adaBaFinal) {
            return back()->with('error', 'Tenant tidak dapat dihapus karena sudah memiliki Berita Acara final, kontrak, atau riwayat aktivasi.');
        }

        DB::transaction(function () use ($brand, $tenantIds) {
            Lokasi::whereIn('tenant_id', $tenantIds)->update(['tenant_id' => null, 'status' => 'Kosong']);
            $brand->tenants()->delete();
            $brand->delete();
        });

        return back()->with('success', 'Tenant berhasil dihapus.');
    }

    /**
     * Detail Kerja Sama.
     */
    public function show($id)
    {
        $kerjaSama = KerjaSama::with(['brands.tenants.lokasi', 'tenants.lokasi', 'tenant', 'lokasi'])
            ->findOrFail($id);

        $kerjaSama->status_otomatis =
            $this->tentukanStatus($kerjaSama);

        $jenisUsaha = self::JENIS_USAHA;

        return view('kerja-sama.show', compact('kerjaSama', 'jenisUsaha'));
    }

    /**
     * Form edit Kerja Sama.
     */
    public function edit($id)
    {
        $kerjaSama = KerjaSama::findOrFail($id);

        return view('kerja-sama.edit', compact('kerjaSama'));
    }

    /**
     * Memperbarui Kerja Sama.
     */
    public function update(Request $request, $id)
    {
        $ks = KerjaSama::findOrFail($id);
        $validated = $request->validate([
            'mitra_usaha' => ['required', 'string', 'max:255'],
            'tanggal_pengajuan' => ['nullable', 'date', 'before_or_equal:today'],
            'pic_commercial' => ['required', 'string', 'max:255'],
            'jabatan_pic_commercial' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string'],
        ]);
        $ks->mitra_usaha = $validated['mitra_usaha'];
        $ks->tanggal_pengajuan = $validated['tanggal_pengajuan'] ?? $ks->tanggal_pengajuan;
        $ks->pic_commercial = $validated['pic_commercial'];
        $ks->jabatan_pic_commercial = $validated['jabatan_pic_commercial'] ?? null;
        $ks->catatan = $validated['catatan'] ?? null;
        $ks->save();

        return redirect()->route('kerja-sama')->with('success', 'Data Kerja Sama Induk berhasil diperbarui.');
    }

    /**
     * Membuat PDF jika belum tersedia
     * dan menampilkan halaman editor BA.
     */
    public function beritaAcara($id)
    {
        $kerjaSama = KerjaSama::with(['tenants.lokasi', 'tenants.brand'])
            ->findOrFail($id);

        // BA dibuat per mitra: semua tenant harus sudah lengkap dan punya lokasi.
        if ($alasan = $kerjaSama->alasanBaTerkunci()) {
            return redirect()
                ->route('kerja-sama')
                ->with('error', 'BA belum dapat dibuat. ' . $alasan);
        }

        $path = $kerjaSama->berita_acara_path;

        // Generate PDF awal jika belum tersedia.
        if (
            !$path ||
            !Storage::disk('local')->exists($path)
        ) {
            $konten = $this->kontenBeritaAcara($kerjaSama);

            try {
                $path = $this->simpanPdfBeritaAcara($kerjaSama, $konten);
            } catch (\Throwable $e) {
                report($e);
                $path = null;
            }

            if (!$path || !Storage::disk('local')->exists($path)) {
                return redirect()
                    ->route('kerja-sama')
                    ->with(
                        'error',
                        'PDF BA gagal disimpan. Status belum diubah.'
                    );
            }

            $kerjaSama->berita_acara_path = $path;
            $kerjaSama->status = 'Aktivasi';
            $kerjaSama->save();
        } elseif ($kerjaSama->status !== 'Aktivasi') {
            $kerjaSama->status = 'Aktivasi';
            $kerjaSama->save();
        }

        // Konten editor: hasil simpan, atau template jika belum pernah disimpan.
        $editorContent = $this->kontenBeritaAcara($kerjaSama);

        return view(
            'kerja-sama.berita-acara-preview',
            compact('kerjaSama', 'editorContent')
        );
    }

    /**
     * Menampilkan PDF BA di browser.
     */
    public function lihatPdfBeritaAcara($id)
    {
        $kerjaSama = KerjaSama::findOrFail($id);
        $path = $kerjaSama->berita_acara_path;

        abort_unless(
            $path && Storage::disk('local')->exists($path),
            404,
            'File Berita Acara tidak ditemukan.'
        );

        return response()->file(
            Storage::disk('local')->path($path),
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="Berita-Acara-KS-'
                    . $kerjaSama->id
                    . '.pdf"',
            ]
        );
    }

    /**
     * Mengunduh PDF BA.
     */
    public function downloadBeritaAcara($id)
    {
        $kerjaSama = KerjaSama::findOrFail($id);
        $path = $kerjaSama->berita_acara_path;

        abort_unless(
            $path && Storage::disk('local')->exists($path),
            404,
            'File Berita Acara tidak ditemukan.'
        );

        return Storage::disk('local')->download(
            $path,
            'Berita-Acara-KS-' . $kerjaSama->id . '.pdf'
        );
    }

    /**
     * Mengunggah BA final yang sudah ditandatangani.
     */
    public function unggahBeritaAcaraFinal(Request $request, $id)
    {
        $kerjaSama = KerjaSama::findOrFail($id);

        if (!$kerjaSama->baTersedia()) {
            return back()->with(
                'error',
                'Buat Berita Acara terlebih dahulu sebelum mengunggah BA final.'
            );
        }

        if ($kerjaSama->baFinalTersedia()) {
            return back()->with(
                'error',
                'BA final sudah diunggah dan tidak dapat diganti.'
            );
        }

        $request->validate([
            'berita_acara_final' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
        ], [
            'berita_acara_final.required' => 'Pilih file BA final terlebih dahulu.',
            'berita_acara_final.mimes' => 'BA final harus berupa PDF, JPG, JPEG, atau PNG.',
            'berita_acara_final.max' => 'Ukuran BA final maksimal 10 MB.',
        ]);

        $pathBaru = $request->file('berita_acara_final')
            ->store('berita-acara/final', 'local');

        if (!$pathBaru) {
            return back()->with('error', 'File BA final gagal disimpan.');
        }

        $kerjaSama->berita_acara_final_path = $pathBaru;
        $kerjaSama->berita_acara_final_uploaded_at = now();
        $kerjaSama->save();

        // Satu BA berlaku untuk seluruh tenant mitra; tiap tenant memakai BA yang
        // sama agar kontrak per tenant dapat dibuat di menu Kontrak.
        Tenant::where('kerja_sama_id', $kerjaSama->id)
            ->whereNull('berita_acara_final_path')
            ->update([
                'berita_acara_final_path' => $pathBaru,
                'berita_acara_final_uploaded_at' => now(),
            ]);

        return back()->with('success', 'BA final berhasil diunggah.');
    }

    /**
     * Menampilkan BA final.
     */
    public function lihatBeritaAcaraFinal($id)
    {
        $kerjaSama = KerjaSama::findOrFail($id);

        abort_unless(
            $kerjaSama->baFinalTersedia(),
            404,
            'BA final belum diunggah.'
        );

        return response()->file(
            Storage::disk('local')->path(
                $kerjaSama->berita_acara_final_path
            )
        );
    }

    /**
     * Konten BA: hasil edit yang tersimpan, atau template bila belum ada.
     */
    private function kontenBeritaAcara(KerjaSama $kerjaSama): string
    {
        if (!empty($kerjaSama->berita_acara_content)) {
            return $kerjaSama->berita_acara_content;
        }

        $kerjaSama->loadMissing(['tenants.lokasi', 'tenants.brand']);

        return view('kerja-sama.berita-acara-editor-content', [
            'kerjaSama'   => $kerjaSama,
            'tenants'     => $kerjaSama->tenants,
            'tenant'      => $kerjaSama->tenants->first(),
            'lokasi'      => $kerjaSama->tenants->first()?->lokasi,
            'perusahaan'  => MasterPerusahaan::first(),
        ])->render();
    }

    /**
     * Membuat PDF dari konten BA dan menyimpannya di disk lokal.
     * Mengembalikan path file, atau null jika gagal.
     */
    private function simpanPdfBeritaAcara(KerjaSama $kerjaSama, string $konten): ?string
    {
        $pdf = Pdf::loadView('kerja-sama.berita-acara-dokumen-pdf', [
            'konten' => $konten,
        ])->setPaper('a4', 'portrait');

        $path = $kerjaSama->berita_acara_path
            ?: 'berita-acara/BA-KS-' . $kerjaSama->id . '.pdf';

        $tersimpan = Storage::disk('local')->put($path, $pdf->output());

        return $tersimpan ? $path : null;
    }

    /**
     * Menyimpan hasil edit Berita Acara.
     */
    public function simpanBeritaAcara(Request $request, $id)
    {
        $request->validate([
            'content' => ['required', 'string', 'max:2000000'],
        ]);

        $kerjaSama = KerjaSama::findOrFail($id);

        if ($kerjaSama->baFinalTersedia()) {
            return back()->with(
                'error',
                'BA final sudah diunggah, isi Berita Acara tidak dapat diubah lagi.'
            );
        }

        $content = BeritaAcaraDokumen::bersihkanHtml(
            $request->input('content')
        );

        if (trim(strip_tags($content)) === '') {
            return back()->with(
                'error',
                'Isi Berita Acara tidak boleh kosong.'
            );
        }

        $kerjaSama->berita_acara_content = $content;
        $kerjaSama->save();

        // PDF disinkronkan agar "Unduh PDF" memuat hasil edit terbaru.
        try {
            $path = $this->simpanPdfBeritaAcara($kerjaSama, $content);

            if ($path && $kerjaSama->berita_acara_path !== $path) {
                $kerjaSama->berita_acara_path = $path;
                $kerjaSama->save();
            }
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('kerja-sama.berita-acara', $id)
                ->with(
                    'error',
                    'Perubahan tersimpan, tetapi PDF gagal diperbarui: '
                        . $e->getMessage()
                );
        }

        return redirect()
            ->route('kerja-sama.berita-acara', $id)
            ->with('success', 'Berita Acara berhasil disimpan.');
    }

    /**
     * Mengunduh Berita Acara dalam format Word.
     */
    public function downloadBeritaAcaraWord($id)
    {
        $kerjaSama = KerjaSama::with(['tenants.lokasi', 'tenants.brand'])->findOrFail($id);

        if ($alasan = $kerjaSama->alasanBaTerkunci()) {
            return redirect()
                ->route('kerja-sama')
                ->with('error', 'BA belum dapat dibuat. ' . $alasan);
        }

        $tempFile = null;

        try {
            $phpWord = BeritaAcaraDokumen::buatWord(
                $this->kontenBeritaAcara($kerjaSama)
            );

            $tempFile = tempnam(sys_get_temp_dir(), 'aerotrack_ba_');

            if ($tempFile === false) {
                throw new \RuntimeException('Gagal membuat file sementara.');
            }

            IOFactory::createWriter($phpWord, 'Word2007')->save($tempFile);

            return response()
                ->download(
                    $tempFile,
                    'Berita-Acara-KS-' . $kerjaSama->id . '.docx'
                )
                ->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            report($e);

            if ($tempFile && is_file($tempFile)) {
                @unlink($tempFile);
            }

            return redirect()
                ->route('kerja-sama.berita-acara', $id)
                ->with(
                    'error',
                    'Gagal membuat dokumen Word: ' . $e->getMessage()
                );
        }
    }

    /**
     * Menghapus Kerja Sama dan melepaskan lokasi dari Tenant.
     */
    public function destroy($id)
    {
        $ks = KerjaSama::with(['brands.tenants', 'tenants'])->findOrFail($id);

        $hasFinalBa = $ks->berita_acara_final_path
            || $ks->tenants->contains(fn ($t) => !empty($t->berita_acara_final_path));
        $hasContract = DB::table('kontraks')->where('kerja_sama_id', $ks->id)->exists();
        $hasActivation = DB::table('aktivasis')->where('kerja_sama_id', $ks->id)->exists();

        if ($hasFinalBa || $hasContract || $hasActivation) {
            return back()->with('error', 'Kerja Sama tidak dapat dihapus karena sudah memiliki Berita Acara final, kontrak, atau riwayat aktivasi. Gunakan mekanisme pengakhiran/penonaktifan.');
        }

        $tenantFilePaths = $ks->tenants->flatMap(fn ($tenant) => [$tenant->berita_acara_path, $tenant->berita_acara_final_path])->filter()->values();

        DB::transaction(function () use ($ks) {
            foreach ($ks->tenants as $tenant) {
                Lokasi::where('tenant_id', $tenant->id)->update(['tenant_id' => null, 'status' => 'Kosong']);
                $tenant->delete();
            }
            $ks->brands()->delete();
            $ks->delete();
        });

        foreach (collect([$ks->berita_acara_path, $ks->berita_acara_final_path])->merge($tenantFilePaths) as $path) {
            if ($path && Storage::disk('local')->exists($path)) Storage::disk('local')->delete($path);
        }

        return redirect()->route('kerja-sama')->with('success', 'Kerja Sama Induk beserta Brand dan Tenant yang belum memiliki dokumen final berhasil dihapus.');
    }

}
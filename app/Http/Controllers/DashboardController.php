<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use App\Models\Tenant;
use App\Models\PendapatanTagihan;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Dashboard monitoring kontrak tenant.
 *
 * Satuan "kontrak" di dashboard = satu TENANT (sama dengan menu Aktivasi),
 * sehingga angkanya selalu sejalan dengan menu tersebut.
 * Semua card, chart, dan tabel dihitung dari SATU kumpulan data yang
 * sudah difilter, jadi selalu konsisten satu sama lain.
 */
class DashboardController extends Controller
{
    /** Urutan dan nama tampilan status kontrak di dashboard. */
    public const STATUS = [
        'Aktif',
        'Proses Pusat',
        'Proses Cabang',
        'Negosiasi',
    ];

    /** Kunci jenis_usaha (tersimpan di database) => nama tampilan. */
    public const KATEGORI = [
        'F&B'       => 'Food & Beverage',
        'Service'   => 'Services',
        'Retail'    => 'Retail',
        'Lounge'    => 'Lounge',
        'Duty Free' => 'Duty Free',
        'UMKM'      => 'UMKM',
    ];

    public const PERIODE = ['Lintas', 'Perpanjangan'];

    private const PER_HALAMAN = 8;

    public function index(Request $request)
    {
        $filter = [
            'terminal' => (string) $request->query('terminal', ''),
            'lokasi'   => (string) $request->query('lokasi', ''),
            'kategori' => (string) $request->query('kategori', ''),
            'status'   => (string) $request->query('status', ''),
            'periode'  => (string) $request->query('periode', ''),
        ];

        // Tagihan yang invoicenya sudah diberikan = pendapatan yang sudah diterima
        // (sama dengan definisi di menu Pendapatan).
        $diterimaPerKs = PendapatanTagihan::query()
            ->where('status_invoice', true)
            ->selectRaw('tenant_id, SUM(jumlah_tagihan) as total')
            ->groupBy('tenant_id')
            ->pluck('total', 'tenant_id');

        $semua = Tenant::with([
            'kerjaSama',
            'brand',
            'lokasi',
            'aktivasi',
            'progres',
            'kontrakTerbaru',
        ])->get()->map(fn (Tenant $t) => $this->susunBaris($t, (float) ($diterimaPerKs[$t->id] ?? 0)));

        // ---- Filter (berlaku untuk seluruh bagian dashboard) ----
        $data = $semua->filter(function (array $b) use ($filter) {
            return ($filter['terminal'] === '' || $b['terminal'] === $filter['terminal'])
                && ($filter['lokasi'] === '' || $b['lokasi'] === $filter['lokasi'])
                && ($filter['kategori'] === '' || $b['kategori'] === $filter['kategori'])
                && ($filter['status'] === '' || $b['status'] === $filter['status'])
                && ($filter['periode'] === '' || $b['periode'] === $filter['periode']);
        })->values();

        $total = $data->count();
        $aktif = $data->where('aktif', true)->count();

        // ---- 1. Ringkasan ----
        $opsiTerminal = Lokasi::query()
            ->whereNotNull('terminal')->where('terminal', '<>', '')
            ->distinct()->orderBy('terminal')->pluck('terminal');

        $perTerminal = $opsiTerminal->take(4)->mapWithKeys(function ($t) use ($data) {
            $g = $data->where('terminal', $t);

            return [$t => ['total' => $g->count(), 'aktif' => $g->where('aktif', true)->count()]];
        });

        // ---- 2. Distribusi lokasi (pie) ----
        $distribusiLokasi = $data
            ->groupBy(fn ($b) => $b['terminal'] ?: 'Belum ada lokasi')
            ->map->count()
            ->sortKeys();

        // ---- 3. Per kategori ----
        $perKategori = collect(self::KATEGORI)->map(function ($label, $kunci) use ($data) {
            $g = $data->where('kategori', $kunci);

            return [
                'label' => $label,
                'total' => $g->count(),
                'aktif' => $g->where('aktif', true)->count(),
            ];
        });

        // ---- 4. Informasi status ----
        $perStatus = collect(self::STATUS)->mapWithKeys(fn ($s) => [$s => $data->where('status', $s)->count()]);

        $info = [
            'belumAktif'     => $total - $aktif,
            'pusat'          => $perStatus['Proses Pusat'],
            'prosesAktivasi' => $perStatus['Proses Pusat'] + $perStatus['Proses Cabang'],
            'noKontrak'      => $data->filter(fn ($b) => filled($b['nomor_kontrak']))->count(),
            'noKonsumen'     => $data->filter(fn ($b) => filled($b['no_konsumen']))->count(),
        ];

        // ---- 6. Tabel status: nomor kontrak per status ----
        $tabelStatus = collect(self::STATUS)->map(function ($s) use ($data) {
            $nomor = $data->where('status', $s)->pluck('nomor_kontrak')->filter()->values();

            return ['status' => $s, 'nomor' => $nomor, 'jumlah' => $data->where('status', $s)->count()];
        });

        // ---- 7. Periode ----
        $perPeriode = collect(self::PERIODE)->mapWithKeys(fn ($p) => [$p => $data->where('periode', $p)->count()]);

        // ---- 5. Potensi pendapatan per bulan (GTO x revenue sharing) ----
        $potensi = $data
            ->filter(fn ($b) => $b['potensi'] !== null)
            ->sortByDesc('potensi')
            ->values();

        $grandTotalPotensi = $potensi->sum('potensi');
        $grandTotalDiterima = $data->sum('diterima');

        return view('dashboard', [
            'filter'            => $filter,
            'adaFilter'         => collect($filter)->contains(fn ($v) => $v !== ''),
            'opsiTerminal'      => $opsiTerminal,
            'opsiLokasi'        => Lokasi::query()->whereNotNull('lokasi')->where('lokasi', '<>', '')
                                        ->distinct()->orderBy('lokasi')->pluck('lokasi'),
            'opsiKategori'      => self::KATEGORI,
            'opsiStatus'        => self::STATUS,
            'opsiPeriode'       => self::PERIODE,

            'total'             => $total,
            'aktif'             => $aktif,
            'perTerminal'       => $perTerminal,
            'distribusiLokasi'  => $distribusiLokasi,
            'perKategori'       => $perKategori,
            'info'              => $info,
            'perStatus'         => $perStatus,
            'tabelStatus'       => $tabelStatus,
            'perPeriode'        => $perPeriode,

            'potensi'           => $this->paginasi($potensi, $request, 'hal_potensi', 'tbl-potensi'),
            'grandTotalPotensi' => $grandTotalPotensi,
            'grandTotalDiterima' => $grandTotalDiterima,
            'jumlahPotensi'     => $potensi->count(),
            'detail'            => $this->paginasi($data, $request, 'hal_detail', 'tbl-detail'),
        ]);
    }

    /**
     * Mengubah satu Tenant menjadi baris data dashboard.
     */
    private function susunBaris(Tenant $tenant, float $diterima = 0): array
    {
        $lokasi = $tenant->lokasi;

        $potensi = ($tenant->gto !== null && $tenant->revenue_sharing !== null)
            ? round(((float) $tenant->gto * (float) $tenant->revenue_sharing) / 100, 2)
            : null;

        return [
            'id'            => $tenant->id,
            'mitra'         => $tenant->kerjaSama?->mitra_usaha ?: ($tenant->mitra_usaha ?: '-'),
            'brand'         => $tenant->nama_tampilan,
            'nomor_ks'      => $tenant->nomor_kerja_sama_tampil,
            'terminal'      => (string) ($lokasi->terminal ?? ''),
            'lokasi'        => (string) ($lokasi->lokasi ?? ''),
            // Kode tampilan sesuai jenis usaha (mis. FB-01-001), sama seperti di halaman Lokasi.
            'kode_ruang'    => $lokasi
                                ? $lokasi->kodeTampilanUntuk($tenant->jenis_usaha ?: $tenant->brand?->jenis_usaha)
                                : null,
            'kategori'      => $tenant->jenis_usaha ?: $tenant->brand?->jenis_usaha,
            'status'        => $this->tentukanStatus($tenant),
            'aktif'         => $tenant->statusKontrakSistem() === 'Aktif',
            // Lintas = kontrak baru; Perpanjangan = tenant memilih memperpanjang.
            'periode'       => $tenant->kontrakTerbaru?->status_perpanjangan === 'Ingin Memperpanjang'
                                ? 'Perpanjangan'
                                : 'Lintas',
            'nomor_kontrak' => $tenant->kontrakTerbaru?->nomor_kontrak,
            'no_konsumen'   => $tenant->progres?->nomor_konsumen,
            'potensi'       => $potensi,
            'diterima'      => $diterima,
        ];
    }

    /**
     * Status kontrak untuk dashboard, diturunkan dari data yang sudah ada
     * (tidak ada input manual terpisah):
     *
     *  Aktif          pengajuan aktivasi disetujui Commercial Pusat
     *  Proses Pusat   aktivasi diajukan, menunggu keputusan pusat
     *  Proses Cabang  BA sudah ada, pengajuan aktivasi belum dikirim
     *  Negosiasi      selain di atas (kerja sama/BA/kontrak masih disiapkan,
     *                 atau kerja sama/aktivasi ditolak dan perlu dinegosiasikan ulang)
     */
    private function tentukanStatus(Tenant $tenant): string
    {
        return match ($tenant->statusAktivasi()) {
            'Disetujui'          => 'Aktif',
            'Menunggu Keputusan' => 'Proses Pusat',
            'Belum Diajukan'     => 'Proses Cabang',
            default              => 'Negosiasi',
        };
    }

    private function paginasi($koleksi, Request $request, string $namaHalaman, string $jangkar): LengthAwarePaginator
    {
        $halaman = max(1, (int) $request->query($namaHalaman, 1));

        return (new LengthAwarePaginator(
            $koleksi->forPage($halaman, self::PER_HALAMAN)->values(),
            $koleksi->count(),
            self::PER_HALAMAN,
            $halaman,
            ['path' => $request->url(), 'pageName' => $namaHalaman]
        ))->appends($request->query())->fragment($jangkar);
    }
}

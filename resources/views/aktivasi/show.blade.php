@extends('layouts.app')

@section('page-title', 'Detail Aktivasi')

@section('content')
@php
    $aktivasi = $tenant->aktivasi;
    $statusAktivasi = $tenant->statusAktivasi();
    $posisiFisik = $tenant->posisiKontrakFisik();
    $statusSistem = $tenant->statusKontrakSistem();
    $baTersedia = $tenant->baTersedia();
    $baFinal = $tenant->baFinalTersedia();

    $statusKontrakDok = !$kontrak
        ? 'Belum Dibuat'
        : ($tenant->kontrakSelesai() ? 'Selesai (final diunggah)' : 'Dalam Proses');

    $inputClass = 'w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-100';
    $btnPrimary = 'rounded-xl bg-[#365F65] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#294b50]';
    $btnOutline = 'rounded-xl border border-[#365F65] px-4 py-2.5 text-sm font-semibold text-[#365F65] transition hover:bg-[#EEF6F3]';
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-sm text-gray-500">
                <a href="{{ route('aktivasi') }}" class="hover:underline">Management / Aktivasi</a> / Detail
            </p>
            <h1 class="mt-1 text-2xl font-bold text-gray-800">
                {{ $tenant->nama_tampilan }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ $kerjaSama->mitra_usaha ?: '-' }}
                · No. Kerja Sama {{ $tenant->nomor_kerja_sama_tampil }}
            </p>
        </div>

        <a href="{{ route('aktivasi') }}"
            class="rounded-xl border border-gray-200 px-4 py-2.5 text-center text-sm font-medium text-gray-600 hover:bg-gray-50">
            &larr; Kembali
        </a>
    </div>

    {{-- Notifikasi --}}
    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold">Data belum berhasil disimpan.</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Progres keseluruhan --}}
    @php
        $tahapProgres = $tenant->tahapProgres();
        $tahapSelesai = collect($tahapProgres)->where('status', 'done')->count();
        $indeksSekarang = collect($tahapProgres)->search(fn ($t) => $t['status'] === 'todo');
        $bisaAjukan = $tenant->bisaAjukanAktivasi();
    @endphp
    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" aria-label="Progres aktivasi">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-bold uppercase tracking-wide text-[#365F65]">Progres Aktivasi</h2>
                <p class="mt-1 text-sm text-gray-500">Aktivasi tenant ini berjalan sendiri. Begitu BA final yang sudah ditandatangani diunggah, aktivasi bisa langsung diajukan; kontrak boleh dikerjakan lebih dulu maupun sesudahnya.</p>
            </div>
            <span class="text-sm font-semibold text-[#527D82]">{{ $tahapSelesai }} dari {{ count($tahapProgres) }} tahap selesai</span>
        </div>

        <ol class="mt-6 grid grid-cols-5">
            @foreach ($tahapProgres as $i => $t)
                @php
                    $selesai = $t['status'] === 'done';
                    $ditolak = $t['status'] === 'rejected';
                    $proses = $t['status'] === 'proses';
                    $sekarang = $indeksSekarang === $i;
                @endphp
                <li class="relative flex flex-col items-center px-1 text-center" @if ($sekarang) aria-current="step" @endif>
                    @if ($i > 0)
                        <span class="absolute -left-1/2 top-4 h-0.5 w-full {{ $selesai ? 'bg-[#365F65]' : ($ditolak ? 'bg-red-300' : 'bg-[#E2EBE9]') }}" aria-hidden="true"></span>
                    @endif

                    @php
                        $terkunci = !$selesai && !$ditolak && !$proses && match ($i) {
                            0 => false,
                            1 => !$tenant->baTersedia(),
                            2, 3 => !$tenant->bisaAjukanAktivasi(),
                            default => !in_array($statusAktivasi, ['Menunggu Keputusan', 'Disetujui', 'Ditolak'], true),
                        };
                        $sekarang = !$selesai && !$ditolak && !$proses && !$terkunci;
                    @endphp
                    <span class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold
                        {{ $selesai ? 'bg-[#365F65] text-white'
                            : ($ditolak ? 'bg-red-500 text-white'
                            : ($proses ? 'bg-amber-100 text-amber-700 ring-2 ring-amber-400'
                            : ($sekarang ? 'bg-white text-[#365F65] ring-2 ring-[#527D82]'
                            : 'bg-[#E7EFEC] text-[#8BA5A2]'))) }}">
                        @if ($selesai)
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                        @elseif ($ditolak)
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="m7 7 10 10M17 7 7 17"/></svg>
                        @elseif ($terkunci)
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </span>

                    <span class="mt-2 text-xs font-semibold leading-tight
                        {{ $selesai ? 'text-[#365F65]' : ($ditolak ? 'text-red-600' : ($proses ? 'text-amber-700' : ($sekarang ? 'text-[#527D82]' : 'text-[#8BA5A2]'))) }}">
                        {{ $t['label'] }}
                    </span>

                    @if ($proses)
                        <span class="mt-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">Dalam proses</span>
                    @elseif ($sekarang)
                        <span class="mt-1 rounded-full bg-[#EAF2F1] px-2 py-0.5 text-xs font-semibold text-[#365F65]">Sedang dikerjakan</span>
                    @elseif ($terkunci)
                        <span class="mt-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-400">Terkunci</span>
                    @elseif ($ditolak)
                        <span class="mt-1 rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-600">Ditolak</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Identitas, kerja sama, lokasi --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold uppercase tracking-wide text-[#365F65]">Tenant</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div><dt class="text-xs text-gray-400">Nama tenant / brand</dt><dd class="font-semibold text-gray-800">{{ $tenant->nama_tampilan }}</dd></div>
                <div><dt class="text-xs text-gray-400">PIC</dt><dd class="text-gray-800">{{ $tenant->nama_pic ?: '-' }}@if ($tenant->no_hp_pic) · {{ $tenant->no_hp_pic }}@endif</dd></div>
            </dl>

            @if ($saudara->isNotEmpty())
                <div class="mt-4 border-t border-gray-100 pt-3">
                    <p class="text-xs font-semibold text-gray-400">Tenant lain di PT yang sama (aktivasi terpisah)</p>
                    <ul class="mt-2 space-y-2 text-sm">
                        @foreach ($saudara as $lain)
                            <li class="flex items-center justify-between gap-2">
                                <a href="{{ route('aktivasi.show', $lain->id) }}" class="min-w-0 truncate font-medium text-[#365F65] hover:underline">{{ $lain->nama_tampilan }}</a>
                                <x-status-badge :status="$lain->statusAktivasi()" :lebar="false" />
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold uppercase tracking-wide text-[#365F65]">Kerja Sama</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div><dt class="text-xs text-gray-400">Nomor kerja sama</dt><dd class="font-semibold text-gray-800">{{ $tenant->nomor_kerja_sama_tampil }}</dd></div>
                <div><dt class="text-xs text-gray-400">Mitra usaha</dt><dd class="text-gray-800">{{ $kerjaSama->mitra_usaha ?: '-' }}</dd></div>
                <div><dt class="text-xs text-gray-400">Bentuk kerja sama</dt><dd class="text-gray-800">{{ $tenant->bentuk_kerja_sama ?: ($kerjaSama->bentuk_kerja_sama ?: '-') }}</dd></div>
                <div>
                    <dt class="text-xs text-gray-400">Masa berlaku</dt>
                    <dd class="text-gray-800">
                        @if ($tenant->tanggal_mulai && $tenant->tanggal_berakhir)
                            {{ $tenant->tanggal_mulai->format('d M Y') }} – {{ $tenant->tanggal_berakhir->format('d M Y') }}
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div><dt class="text-xs text-gray-400">PIC Commercial</dt><dd class="text-gray-800">{{ $kerjaSama->pic_commercial ?: '-' }}</dd></div>
            </dl>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold uppercase tracking-wide text-[#365F65]">Lokasi</h2>
            @if ($tenant->lokasi)
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="text-xs text-gray-400">Terminal / kode ruang</dt><dd class="text-gray-800">{{ $tenant->lokasi->terminal ?: '-' }} · {{ $tenant->lokasi->kode_tampilan ?: '-' }}</dd></div>
                    <div><dt class="text-xs text-gray-400">Nomor RO</dt><dd class="text-gray-800">{{ $tenant->lokasi->nomor_ro ?: '-' }}</dd></div>
                    <div><dt class="text-xs text-gray-400">Area</dt><dd class="text-gray-800">{{ $tenant->lokasi->lokasi ?: '-' }}@if ($tenant->lokasi->luas_area) · {{ $tenant->lokasi->luas_area }} m²@endif</dd></div>
                </dl>
            @else
                <p class="mt-3 text-sm text-gray-400">Belum ada lokasi</p>
            @endif
        </div>
    </div>

    <div class="rounded-xl bg-[#EEF6F3] px-4 py-3 text-sm text-[#365F65]">
        Posisi Kontrak Fisik dihitung otomatis dari data BA dan Kontrak. Kontrak Sistem otomatis Aktif setelah Commercial Pusat menyetujui pengajuan aktivasi.
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        {{-- A. KONTRAK FISIK --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">A. Kontrak Fisik</h2>
                    <p class="mt-1 text-sm text-gray-500">Posisi BA dan kontrak (otomatis dari data).</p>
                </div>
                <x-status-badge :status="$posisiFisik" />
            </div>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-400">Berita Acara (BA)</dt>
                    <dd class="font-medium {{ $baFinal ? 'text-green-700' : 'text-amber-700' }}">
                        {{ $baTersedia ? ($baFinal ? 'Selesai (final diunggah)' : 'Dibuat, belum TTD') : 'Belum dibuat' }}
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-400">Kontrak</dt>
                    <dd class="font-medium text-gray-800">{{ $statusKontrakDok }}</dd>
                </div>
            </dl>

            <div class="mt-4 space-y-2 border-t border-gray-100 pt-4 text-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Dokumen</p>

                {{-- BERITA ACARA: tampilkan hanya yang ada. Final menggantikan draf. --}}
                @if ($baFinal)
                    <a href="{{ route('tenant.ba.final', $tenant->id) }}" target="_blank" rel="noopener"
                        class="block font-semibold text-[#365F65] underline">Lihat BA final</a>
                @elseif ($baTersedia)
                    <a href="{{ route('tenant.ba.draft', $tenant->id) }}" target="_blank" rel="noopener"
                        class="block font-semibold text-[#365F65] underline">Lampiran: Berita Acara (draf, belum TTD)</a>
                    <a href="{{ route('tenant.ba.create', $tenant->id) }}" class="block text-xs font-semibold text-gray-600 underline">Unggah BA final</a>
                @else
                    <p class="text-xs text-gray-400">Berita Acara tenant ini belum dibuat.</p>
                    <a href="{{ route('kerja-sama') }}" class="block text-xs font-semibold text-gray-600 underline">Buat BA di menu Kerja Sama</a>
                @endif

                {{-- KONTRAK tenant ini (berjalan paralel, tidak menahan aktivasi) --}}
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-gray-50 px-3 py-2">
                    <span class="text-xs font-semibold text-gray-700">Kontrak {{ $tenant->nama_tampilan }}</span>
                    @if ($kontrak?->final_pdf_path)
                        <a href="{{ route('kontrak.finalPdf', $kontrak->id) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-[#365F65] underline">Kontrak final</a>
                    @elseif ($kontrak)
                        <span class="flex gap-3 text-xs">
                            <a href="{{ route('kontrak.show', $kontrak->id) }}" class="font-semibold text-gray-600 underline">Buka kontrak (draf)</a>
                            <a href="{{ route('kontrak.uploadFinal', $kontrak->id) }}" class="font-semibold text-gray-600 underline">Unggah final</a>
                        </span>
                    @elseif ($baFinal)
                        <a href="{{ route('kontrak') }}" class="text-xs font-semibold text-gray-600 underline">Buat di menu Kontrak</a>
                    @else
                        <span class="text-xs text-gray-400">Menunggu BA ditandatangani</span>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('aktivasi.kontrak-fisik', $tenant->id) }}"
                class="mt-4 space-y-3 border-t border-gray-100 pt-4">
                @csrf
                <label for="kontrak_fisik_catatan" class="block text-sm font-semibold text-gray-700">Catatan perkembangan</label>
                <fieldset @disabled(!$baTersedia) class="space-y-3 {{ $baTersedia ? '' : 'opacity-60' }}">
                    <textarea id="kontrak_fisik_catatan" name="kontrak_fisik_catatan" rows="3" maxlength="2000"
                        class="{{ $inputClass }}">{{ old('kontrak_fisik_catatan', $progres?->kontrak_fisik_catatan) }}</textarea>
                    <p class="text-xs text-gray-400">Diperbarui: {{ $progres?->kontrak_fisik_updated_at?->format('d M Y H:i') ?? 'Belum pernah' }}</p>
                    <button type="submit" class="{{ $btnPrimary }} disabled:cursor-not-allowed disabled:opacity-60">Simpan Catatan</button>
                </fieldset>
                @unless ($baTersedia)
                    <p class="text-xs font-semibold text-amber-700">🔒 Terkunci: buat Berita Acara (tahap 1) terlebih dahulu.</p>
                @endunless
            </form>
        </section>

        {{-- B. KONTRAK SISTEM --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">B. Kontrak Sistem</h2>
                   <p class="mt-1 text-sm text-gray-500">Kondisi kontrak di sistem operasional bandara.</p>
                </div>
                <x-status-badge :status="$statusSistem" />
            </div>

            @if ($statusSistem === 'Aktif')
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-400">Aktif sesuai tanggal kerja sama</dt>
                        <dd class="text-gray-800">
                            {{ $tenant->tanggal_mulai?->format('d M Y') ?? '-' }}
                            @if ($tenant->tanggal_berakhir)
                                – {{ $tenant->tanggal_berakhir->format('d M Y') }}
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-400">Disetujui pada</dt>
                        <dd class="text-gray-800">{{ $aktivasi->tanggal_keputusan?->format('d M Y') ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-400">Dasar</dt>
                        <dd class="text-gray-800">{{ $aktivasi->nomor_pengajuan }}</dd>
                    </div>
                </dl>
                @if ($aktivasi->dokumen_path)
                    <a href="{{ route('aktivasi.dokumen-keputusan', $aktivasi->id) }}"
                        class="mt-3 inline-block text-sm font-semibold text-green-700 underline">Unduh dokumen persetujuan</a>
                @endif
            @else
                <div class="mt-4 rounded-xl bg-gray-50 p-4 text-sm text-gray-600">
                    @if ($statusAktivasi === 'Menunggu Keputusan')
                        Menunggu keputusan Commercial Pusat. Status berubah menjadi <strong>Aktif</strong> otomatis setelah pengajuan disetujui.
                    @elseif (!$bisaAjukan)
                        Terkunci. {{ $tenant->alasanAktivasiTerkunci() }}
                    @elseif ($statusAktivasi === 'Ditolak')
                        Pengajuan ditolak. Ajukan ulang agar kontrak dapat diaktifkan.
                    @else
                        Belum ada pengajuan aktivasi. Status menjadi <strong>Aktif</strong> otomatis setelah Commercial Pusat menyetujui.
                    @endif
                </div>
            @endif

            {{-- Nomor konsumen: terbit otomatis saat aktivasi disetujui --}}
            <div class="mt-4 border-t border-gray-100 pt-4">
                <p class="text-xs font-semibold text-gray-500">No Konsumen Sistem</p>
                @if ($progres?->nomor_konsumen)
                    <p class="mt-1 text-sm font-bold text-gray-800">{{ $progres->nomor_konsumen }}</p>
                @else
                    <p class="mt-1 text-sm text-gray-400">Terbit otomatis setelah aktivasi disetujui Commercial Pusat.</p>
                @endif
            </div>
        </section>

        {{-- C. AKTIVASI --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">C. Aktivasi</h2>
                    <p class="mt-1 text-sm text-gray-500">Pengajuan ke Commercial Pusat dan keputusannya.</p>
                </div>
                <x-status-badge :status="$statusAktivasi" />
            </div>

            @if ($aktivasi)
                <dl class="mt-3 space-y-1 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-gray-400">Nomor pengajuan</dt><dd class="text-gray-800">{{ $aktivasi->nomor_pengajuan ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-400">Tanggal pengajuan</dt><dd class="text-gray-800">{{ $aktivasi->tanggal_pengajuan?->format('d M Y') ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-400">Penandatangan</dt><dd class="text-right text-gray-800">{{ $aktivasi->nama_penandatangan ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-400">Tanggal keputusan</dt><dd class="text-gray-800">{{ $aktivasi->tanggal_keputusan?->format('d M Y') ?? '-' }}</dd></div>
                </dl>

                @if ($aktivasi->catatan)
                    <p class="mt-2 rounded-lg bg-gray-50 p-3 text-sm text-gray-600">
                        <span class="font-semibold">Catatan keputusan:</span> {{ $aktivasi->catatan }}
                    </p>
                @endif

                <div class="mt-3 flex flex-wrap gap-4 text-sm">
                    @if ($aktivasi->surat_pengajuan_path)
                        <a href="{{ route('aktivasi.surat', $aktivasi->id) }}" target="_blank" rel="noopener"
                            class="font-semibold text-[#365F65] underline">Lihat surat pengajuan</a>
                    @endif
                    @if ($aktivasi->dokumen_path)
                        <a href="{{ route('aktivasi.dokumen-keputusan', $aktivasi->id) }}"
                            class="font-semibold text-green-700 underline">Unduh dokumen keputusan</a>
                    @endif
                </div>
            @else
                <p class="mt-3 text-sm text-gray-500">Belum ada pengajuan aktivasi untuk tenant ini.</p>
            @endif

            <div class="mt-4 border-t border-gray-100 pt-4">
                @if (!$bisaAjukan && (!$aktivasi || $statusAktivasi === 'Ditolak'))
                    <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-4 text-sm text-gray-600">
                        <p class="font-semibold text-gray-700">🔒 Pengajuan aktivasi terkunci</p>
                        <p class="mt-1">{{ $tenant->alasanAktivasiTerkunci() }}</p>
                    </div>
                    <button type="button" disabled class="mt-3 cursor-not-allowed rounded-xl bg-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-400">Ajukan Aktivasi</button>
                @elseif (!$aktivasi || $statusAktivasi === 'Ditolak')
                    <p class="mb-3 text-xs text-gray-500">
                        Surat pengajuan ditandatangani PIC Commercial di sistem, dengan kolom kosong untuk tanda tangan Commercial Pusat.
                        Pengiriman ke Commercial Pusat dilakukan di luar aplikasi.
                    </p>
                    <button type="button" onclick="document.getElementById('ajukan-modal').showModal()" class="{{ $btnPrimary }}">
                        {{ $statusAktivasi === 'Ditolak' ? 'Ajukan Ulang' : 'Ajukan Aktivasi' }}
                    </button>
                @elseif ($statusAktivasi === 'Menunggu Keputusan')
                    <button type="button" onclick="document.getElementById('keputusan-modal').showModal()"
                        class="{{ $btnOutline }}">Catat Keputusan Commercial Pusat</button>
                @else
                    <span class="inline-flex whitespace-nowrap rounded-lg bg-green-50 px-3 py-2 text-xs font-semibold text-green-700">
                        Keputusan terkunci
                    </span>
                    <p class="mt-2 text-xs text-gray-500">Kontrak Sistem otomatis Aktif karena pengajuan disetujui.</p>
                @endif
            </div>

            @if ($tenant->aktivasis->count() > 1)
                <div class="mt-4 border-t border-gray-100 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Riwayat pengajuan</p>
                    <ul class="mt-2 space-y-1 text-sm text-gray-600">
                        @foreach ($tenant->aktivasis as $item)
                            <li>{{ $item->nomor_pengajuan }} · {{ $item->status }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    </div>

    {{-- Riwayat perubahan --}}
    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
        <h2 class="text-base font-bold text-gray-800">Riwayat Perubahan</h2>
        <div class="mt-3 divide-y divide-gray-100">
            @forelse ($tenant->aktivasiRiwayats as $riwayat)
                <div class="flex flex-col gap-1 py-3 text-sm sm:flex-row sm:items-start sm:gap-4">
                    <span class="w-40 shrink-0 text-xs text-gray-400">{{ $riwayat->created_at->format('d M Y H:i') }}</span>
                    <span class="w-32 shrink-0 font-semibold text-[#365F65]">{{ $riwayat->komponen }}</span>
                    <span class="flex-1 text-gray-700">{{ $riwayat->keterangan }}</span>
                    <span class="text-xs text-gray-400">{{ $riwayat->user?->name ?? '-' }}</span>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-gray-400">Belum ada perubahan tercatat.</p>
            @endforelse
        </div>
    </section>

    {{-- Modal pengajuan + tanda tangan PIC Commercial --}}
    @if ($bisaAjukan && (!$aktivasi || $statusAktivasi === 'Ditolak'))
        <dialog id="ajukan-modal"
            class="w-[calc(100%-2rem)] max-w-xl rounded-2xl p-0 shadow-2xl backdrop:bg-gray-900/40">
            <form method="POST" action="{{ route('aktivasi.request', $tenant->id) }}"
                enctype="multipart/form-data" id="form-ajukan">
                @csrf

                <div class="flex items-start justify-between border-b border-gray-100 p-5 sm:p-6">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">Ajukan Aktivasi</h2>
                        <p class="mt-1 text-sm text-gray-500">Tanda tangan PIC Commercial pada surat pengajuan.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('ajukan-modal').close()"
                        class="rounded-lg px-3 py-1 text-xl text-gray-400 hover:bg-gray-100" aria-label="Tutup">&times;</button>
                </div>

                <div class="max-h-[65vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                    <div>
                        <label for="nama_penandatangan" class="mb-2 block text-sm font-semibold text-gray-700">Nama Penandatangan <span class="text-red-500">*</span></label>
                        <input id="nama_penandatangan" name="nama_penandatangan" required maxlength="150"
                            value="{{ old('nama_penandatangan', $kerjaSama->pic_commercial) }}" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="jabatan_penandatangan" class="mb-2 block text-sm font-semibold text-gray-700">Jabatan <span class="text-red-500">*</span></label>
                        <input id="jabatan_penandatangan" name="jabatan_penandatangan" required maxlength="150"
                            value="{{ old('jabatan_penandatangan', $kerjaSama->jabatan_pic_commercial) }}" class="{{ $inputClass }}">
                    </div>

                    <div>
                        <p class="mb-2 text-sm font-semibold text-gray-700">Tanda Tangan <span class="text-red-500">*</span></p>
                        <div class="mb-3 flex gap-4 text-sm">
                            <label class="flex items-center gap-2"><input type="radio" name="ttd_type" value="draw" checked onchange="ttdMode()"> Gambar langsung</label>
                            <label class="flex items-center gap-2"><input type="radio" name="ttd_type" value="upload" onchange="ttdMode()"> Unggah gambar</label>
                        </div>

                        <div id="ttd-draw">
                            <canvas id="ttd-canvas" width="500" height="180"
                                class="w-full touch-none rounded-xl border border-dashed border-gray-300 bg-white"></canvas>
                            <button type="button" onclick="ttdClear()" class="mt-2 text-xs font-semibold text-gray-500 underline">Hapus tanda tangan</button>
                            <input type="hidden" name="ttd_draw" id="ttd-draw-data">
                        </div>

                        <div id="ttd-upload" class="hidden">
                            <input type="file" name="ttd_file" accept=".png,.jpg,.jpeg"
                                class="block w-full rounded-xl border border-gray-200 p-3 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-[#EEF6F3] file:px-3 file:py-2 file:font-semibold file:text-[#365F65]">
                            <p class="mt-1 text-sm text-gray-500">PNG atau JPG, maksimal 2 MB.</p>
                        </div>
                    </div>

                    <p class="rounded-xl bg-gray-50 p-3 text-xs text-gray-600">
                        Kolom tanda tangan Commercial Pusat dibiarkan kosong pada surat dan diisi saat dokumen diproses di luar aplikasi.
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-gray-100 p-5 sm:flex-row sm:justify-end sm:p-6">
                    <button type="button" onclick="document.getElementById('ajukan-modal').close()"
                        class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 hover:bg-gray-50">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#365F65] px-5 py-3 text-sm font-semibold text-white hover:bg-[#294b50]">Buat Pengajuan</button>
                </div>
            </form>
        </dialog>

        <script>
            (function () {
                const canvas = document.getElementById('ttd-canvas');
                const ctx = canvas.getContext('2d');
                let drawing = false, dirty = false;
                ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.lineWidth = 2.5; ctx.lineCap = 'round'; ctx.strokeStyle = '#111';

                function pos(e) {
                    const r = canvas.getBoundingClientRect();
                    return { x: (e.clientX - r.left) * canvas.width / r.width, y: (e.clientY - r.top) * canvas.height / r.height };
                }
                canvas.addEventListener('pointerdown', e => { drawing = true; const p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); canvas.setPointerCapture(e.pointerId); });
                canvas.addEventListener('pointermove', e => { if (!drawing) return; const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); dirty = true; });
                ['pointerup', 'pointercancel'].forEach(ev => canvas.addEventListener(ev, () => drawing = false));

                window.ttdClear = function () { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height); dirty = false; };
                window.ttdMode = function () {
                    const upload = document.querySelector('input[name=ttd_type]:checked').value === 'upload';
                    document.getElementById('ttd-draw').classList.toggle('hidden', upload);
                    document.getElementById('ttd-upload').classList.toggle('hidden', !upload);
                };

                document.getElementById('form-ajukan').addEventListener('submit', function (e) {
                    const mode = document.querySelector('input[name=ttd_type]:checked').value;
                    if (mode === 'draw') {
                        if (!dirty) { e.preventDefault(); alert('Silakan gambar tanda tangan terlebih dahulu.'); return; }
                        document.getElementById('ttd-draw-data').value = canvas.toDataURL('image/png');
                    }
                });

                @if ($errors->any() && old('ttd_type') !== null)
                    document.getElementById('ajukan-modal').showModal();
                @endif
            })();
        </script>
    @endif

    {{-- Modal pencatatan keputusan --}}
    @if ($aktivasi && $statusAktivasi === 'Menunggu Keputusan')
        <dialog id="keputusan-modal"
            class="w-[calc(100%-2rem)] max-w-xl rounded-2xl p-0 shadow-2xl backdrop:bg-gray-900/40">
            <form method="POST" action="{{ route('aktivasi.keputusan', $aktivasi->id) }}" enctype="multipart/form-data">
                @csrf

                <div class="flex items-start justify-between border-b border-gray-100 p-5 sm:p-6">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">Catat Keputusan Aktivasi</h2>
                        <p class="mt-1 text-sm text-gray-500">{{ $aktivasi->nomor_pengajuan }}</p>
                    </div>
                    <button type="button" onclick="document.getElementById('keputusan-modal').close()"
                        class="rounded-lg px-3 py-1 text-xl text-gray-400 hover:bg-gray-100" aria-label="Tutup">&times;</button>
                </div>

                <div class="max-h-[65vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                    <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
                        Masukkan keputusan sesuai dokumen resmi dari kantor pusat.
                        Status tidak dapat diedit kembali setelah disimpan.
                    </div>

                    <div>
                        <label for="status-keputusan" class="mb-2 block text-sm font-semibold text-gray-700">
                            Hasil Keputusan <span class="text-red-500">*</span>
                        </label>
                        <select id="status-keputusan" name="status" required class="{{ $inputClass }}">
                            <option value="">Pilih keputusan</option>
                            <option value="Disetujui">Disetujui</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                    </div>

                    <div>
                        <label for="tanggal-keputusan" class="mb-2 block text-sm font-semibold text-gray-700">
                            Tanggal Keputusan <span class="text-red-500">*</span>
                        </label>
                        <input id="tanggal-keputusan" type="date" name="tanggal_keputusan" required
                            max="{{ now()->toDateString() }}" class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="dokumen-keputusan" class="mb-2 block text-sm font-semibold text-gray-700">
                            Dokumen Keputusan Resmi <span class="text-red-500">*</span>
                        </label>
                        <input id="dokumen-keputusan" type="file" name="dokumen_keputusan" required
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full rounded-xl border border-gray-200 p-3 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-[#EEF6F3] file:px-3 file:py-2 file:font-semibold file:text-[#365F65]">
                        <p class="mt-1 text-sm text-gray-500">PDF, JPG, JPEG, atau PNG. Maksimal 5 MB.</p>
                    </div>

                    <div>
                        <label for="catatan-keputusan" class="mb-2 block text-sm font-semibold text-gray-700">Catatan / alasan</label>
                        <textarea id="catatan-keputusan" name="catatan" rows="3" maxlength="2000"
                            placeholder="Wajib diisi jika ditolak..."
                            class="{{ $inputClass }}"></textarea>
                    </div>

                    <div>
                        <label for="password-konfirmasi" class="mb-2 block text-sm font-semibold text-gray-700">Konfirmasi dengan password Anda</label>
                        <input id="password-konfirmasi" type="password" name="password_konfirmasi"
                            autocomplete="current-password" required
                            placeholder="Password akun yang sedang login"
                            class="{{ $inputClass }}">
                        <p class="mt-1 text-sm text-gray-500">Diminta karena keputusan tidak dapat diedit setelah disimpan.</p>
                        @error('password_konfirmasi')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-gray-100 p-5 sm:flex-row sm:justify-end sm:p-6">
                    <button type="button" onclick="document.getElementById('keputusan-modal').close()"
                        class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 hover:bg-gray-50">Batal</button>
                    <button type="submit"
                        onclick="return confirm('Pastikan keputusan dan dokumen resmi sudah benar. Keputusan tidak dapat diedit setelah disimpan.');"
                        class="rounded-xl bg-[#365F65] px-5 py-3 text-sm font-semibold text-white hover:bg-[#294b50]">Simpan Keputusan</button>
                </div>
            </form>
        </dialog>

        @if ($errors->has('password_konfirmasi'))
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    var modal = document.getElementById('keputusan-modal');
                    if (modal && typeof modal.showModal === 'function') { modal.showModal(); }
                });
            </script>
        @endif
    @endif

</div>
@endsection

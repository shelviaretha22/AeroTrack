@extends('layouts.app')

@section('page-title', 'Input Data Kerja Sama')

@section('content')
@php
    $inputClass = 'w-full rounded-xl border border-[#DCE6E4] bg-[#F9FBFA] px-4 py-3 text-sm text-[#365F65] placeholder:text-[#A7B9B7] focus:border-[#365F65] focus:ring-2 focus:ring-[#B8CECA]/50 outline-none transition';
    $tenantAwal = old('tenants', [['nama' => '', 'jenis_usaha' => '', 'keterangan' => '']]);
    $tenantAwal = collect($tenantAwal)->map(fn ($t) => [
        'nama' => $t['nama'] ?? '',
        'jenis_usaha' => $t['jenis_usaha'] ?? '',
        'keterangan' => $t['keterangan'] ?? '',
    ])->values();
    $terpilihAwal = old('kerja_sama_id')
        ? $mitraList->firstWhere('id', (int) old('kerja_sama_id'))
        : $mitraTerpilih;
@endphp

<div class="py-2"
     x-data="kerjaSamaForm(@js($mitraList), @js($terpilihAwal), @js(old('mitra_usaha', '')), @js($tenantAwal))">
    <div class="mx-auto max-w-6xl">

        <div class="mb-6">
            <h1 class="text-2xl font-bold text-[#365F65]">Input Data Kerja Sama</h1>
            <p class="mt-1 text-sm text-[#8BA5A2]">
                Pilih PT yang sudah terdaftar (cukup dicari), atau isi PT baru, lalu tambahkan tenant/brand-nya di sini.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
                <p class="mb-2 font-semibold text-red-700">Terdapat kesalahan:</p>
                <ul class="list-inside list-disc space-y-1 text-sm text-red-600">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('kerja-sama.store') }}" method="POST">
            @csrf
            <input type="hidden" name="kerja_sama_id" :value="terpilih ? terpilih.id : ''">

            {{-- 1. MITRA / PT --}}
            <div class="mb-6 rounded-2xl border border-[#DCE6E4] bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#E8F0EF] text-sm font-bold text-[#365F65]">1</div>
                    <div>
                        <h2 class="text-base font-bold text-[#365F65]">Mitra Usaha (PT)</h2>
                        <p class="text-xs text-[#8BA5A2]">Ketik nama PT. Jika sudah pernah terdaftar, pilih dari daftar agar tidak dobel.</p>
                    </div>
                </div>

                {{-- PT terpilih --}}
                <template x-if="terpilih">
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#BFDCD6] bg-[#EDF6F4] p-4">
                        <div>
                            <div class="font-bold text-[#365F65]" x-text="terpilih.nama"></div>
                            <div class="mt-1 text-xs text-[#527D82]">
                                <span x-text="terpilih.nomor"></span> ·
                                <span x-text="terpilih.tenant"></span> tenant sudah terdaftar ·
                                PIC: <span x-text="terpilih.pic || '-'"></span>
                            </div>
                            <p class="mt-2 text-xs text-[#527D82]">PT ini sudah terdaftar. Tenant yang Anda isi di bawah akan ditambahkan ke PT yang sama.</p>
                        </div>
                        <button type="button" @click="lepas()" class="rounded-lg border border-[#DCE6E4] bg-white px-3 py-2 text-xs font-semibold text-[#365F65]">Ganti / PT baru</button>
                    </div>
                </template>

                {{-- Pencarian PT --}}
                <div x-show="!terpilih" class="relative" @click.outside="buka = false">
                    <label for="mitra_usaha" class="mb-2 block text-sm font-semibold text-[#365F65]">
                        Nama PT <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="mitra_usaha" name="mitra_usaha" x-model="kata" autocomplete="off"
                           @focus="buka = true" @input="buka = true"
                           :required="!terpilih"
                           placeholder="Cari PT yang sudah ada, atau ketik nama PT baru"
                           class="{{ $inputClass }}">

                    <div x-show="buka && hasil.length" x-cloak
                         class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-[#DCE6E4] bg-white shadow-lg">
                        <template x-for="m in hasil" :key="m.id">
                            <button type="button" @click="pilih(m)"
                                    class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left text-sm hover:bg-[#F3F6F5]">
                                <span>
                                    <span class="block font-semibold text-[#365F65]" x-text="m.nama"></span>
                                    <span class="block text-xs text-[#8BA5A2]"><span x-text="m.nomor"></span> · PIC <span x-text="m.pic || '-'"></span></span>
                                </span>
                                <span class="whitespace-nowrap rounded-full bg-[#EDF6F4] px-2.5 py-1 text-xs font-semibold text-[#365F65]"><span x-text="m.tenant"></span> tenant</span>
                            </button>
                        </template>
                    </div>

                    <p class="mt-2 text-xs text-[#8BA5A2]" x-show="kata.trim() && !hasil.length">
                        PT belum terdaftar — akan dibuat sebagai PT baru dengan nomor
                        <strong class="text-[#365F65]">{{ $nomorKerjaSamaBerikutnya }}</strong>.
                    </p>
                </div>
            </div>

            {{-- Data PT baru (hanya bila bukan PT yang sudah ada) --}}
            <div x-show="!terpilih" class="mb-6 rounded-2xl border border-[#DCE6E4] bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#E8F0EF] text-sm font-bold text-[#365F65]">2</div>
                    <div>
                        <h2 class="text-base font-bold text-[#365F65]">PIC Commercial &amp; Pengajuan</h2>
                        <p class="text-xs text-[#8BA5A2]">Hanya diisi sekali untuk PT baru.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="tanggal_pengajuan" class="mb-2 block text-sm font-semibold text-[#365F65]">Tanggal Pengajuan <span class="text-red-500">*</span></label>
                        <input type="date" id="tanggal_pengajuan" name="tanggal_pengajuan"
                               value="{{ old('tanggal_pengajuan', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}"
                               :disabled="!!terpilih" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="pic_commercial" class="mb-2 block text-sm font-semibold text-[#365F65]">PIC dari Pihak Commercial <span class="text-red-500">*</span></label>
                        <input type="text" id="pic_commercial" name="pic_commercial" value="{{ old('pic_commercial') }}"
                               placeholder="Contoh: Andi Pratama" :required="!terpilih" :disabled="!!terpilih" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="jabatan_pic_commercial" class="mb-2 block text-sm font-semibold text-[#365F65]">Jabatan PIC Commercial</label>
                        <input type="text" id="jabatan_pic_commercial" name="jabatan_pic_commercial" value="{{ old('jabatan_pic_commercial') }}"
                               placeholder="Contoh: Manager Commercial" :disabled="!!terpilih" class="{{ $inputClass }}">
                    </div>
                    <div class="md:col-span-2">
                        <label for="catatan" class="mb-2 block text-sm font-semibold text-[#365F65]">Catatan / Keterangan</label>
                        <textarea id="catatan" name="catatan" rows="3" placeholder="Catatan terkait kerja sama (opsional)..."
                                  :disabled="!!terpilih" class="{{ $inputClass }}">{{ old('catatan') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- 3. TENANT / BRAND --}}
            <div class="mb-6 rounded-2xl border border-[#DCE6E4] bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#E8F0EF] text-sm font-bold text-[#365F65]" x-text="terpilih ? 2 : 3"></div>
                        <div>
                            <h2 class="text-base font-bold text-[#365F65]">Tenant (Brand)</h2>
                            <p class="text-xs text-[#8BA5A2]">Satu nama = satu tenant. Nama ini yang dipakai di seluruh menu; tidak perlu diisi ulang di menu Tenant.</p>
                        </div>
                    </div>
                    <button type="button" @click="tambah()" class="rounded-xl border border-[#DCE6E4] px-4 py-2.5 text-sm font-semibold text-[#365F65] hover:bg-[#F3F6F5]">+ Tambah Tenant</button>
                </div>

                <div class="space-y-4">
                    <template x-for="(t, i) in tenants" :key="i">
                        <div class="rounded-xl border border-[#E4ECEA] bg-[#F9FBFA] p-4">
                            <div class="mb-3 flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wide text-[#8BA5A2]">Tenant <span x-text="i + 1"></span></span>
                                <button type="button" x-show="tenants.length > 1" @click="hapus(i)" class="text-xs font-semibold text-red-500">Hapus</button>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-[#365F65]">Nama Tenant / Brand <span class="text-red-500">*</span></label>
                                    <input type="text" required :name="`tenants[${i}][nama]`" x-model="t.nama" placeholder="Contoh: Roti O"
                                           class="{{ $inputClass }} bg-white">
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-[#365F65]">Jenis Usaha <span class="text-red-500">*</span></label>
                                    <select required :name="`tenants[${i}][jenis_usaha]`" x-model="t.jenis_usaha" class="{{ $inputClass }} bg-white">
                                        <option value="">Pilih jenis usaha</option>
                                        @foreach ($jenisUsaha as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-2 block text-sm font-semibold text-[#365F65]">Keterangan</label>
                                    <input type="text" :name="`tenants[${i}][keterangan]`" x-model="t.keterangan" placeholder="Opsional"
                                           class="{{ $inputClass }} bg-white">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
                <p class="mt-4 text-xs text-[#8BA5A2]">Setelah disimpan, lengkapi data tiap tenant di menu <strong>Tenant</strong>, lalu pilih lokasinya di menu <strong>Lokasi</strong>.</p>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('kerja-sama') }}" class="rounded-xl border border-[#DCE6E4] bg-white px-5 py-3 text-sm font-semibold text-[#365F65] transition hover:bg-[#F3F6F5]">Batal</a>
                <button type="submit" class="rounded-xl bg-[#365F65] px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#2D5055]">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script>
    function kerjaSamaForm(daftar, terpilih, kataAwal, tenantAwal) {
        return {
            daftar,
            terpilih: terpilih || null,
            kata: kataAwal || '',
            buka: false,
            tenants: tenantAwal && tenantAwal.length ? tenantAwal : [{ nama: '', jenis_usaha: '', keterangan: '' }],
            get hasil() {
                const k = this.kata.trim().toLowerCase();
                if (!k) return this.daftar.slice(0, 8);
                return this.daftar.filter(m => (m.nama || '').toLowerCase().includes(k)
                    || (m.nomor || '').toLowerCase().includes(k)).slice(0, 8);
            },
            pilih(m) { this.terpilih = m; this.kata = m.nama; this.buka = false; },
            lepas() { this.terpilih = null; this.kata = ''; },
            tambah() { this.tenants.push({ nama: '', jenis_usaha: '', keterangan: '' }); },
            hapus(i) { this.tenants.splice(i, 1); },
        };
    }

    (function () {
        const input = document.getElementById('tanggal_pengajuan');
        if (!input) return;
        const today = new Date();
        const localToday = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        input.max = localToday;
        if (input.value && input.value > localToday) input.value = localToday;
    })();
</script>
<style>[x-cloak]{display:none !important}</style>
@endsection

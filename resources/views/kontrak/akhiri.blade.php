
@extends('layouts.app')

@section('page-title', 'Akhiri Kontrak')

@section('content')
<div class="mx-auto max-w-[1500px] space-y-6">

    {{-- HEADER UTAMA --}}
    <div>
        <h1 class="text-2xl font-bold text-[#365F65]">
            Akhiri Kontrak
        </h1>
        <p class="mt-1 text-sm text-gray-500">
            Pengajuan Akhiri Kontrak · Keputusan Commercial Pusat
        </p>
    </div>

    {{-- INFORMASI KONTRAK --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5">
        <h2 class="mb-4 text-sm font-bold text-[#365F65]">
            Informasi Kontrak
        </h2>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-xs text-gray-500">Nomor Kontrak</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $kontrak->nomor_kontrak ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Mitra Usaha</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $kontrak->kerjaSama->mitra_usaha ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Tenant</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $kontrak->tenant->nama_tenant ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Status Kontrak</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $kontrak->status ?? '-' }}
                </p>
            </div>
        </div>
    </div>

    {{-- ERROR VALIDASI --}}
    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-2 font-semibold">Terdapat kesalahan:</p>
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 items-stretch gap-6 xl:grid-cols-2">

        {{-- ================================================= --}}
        {{-- SECTION 1: PENGAJUAN PENGAKHIRAN --}}
        {{-- ================================================= --}}
        <section class="flex h-full flex-col gap-4">

            <div class="rounded-2xl border border-blue-100 bg-[#EFF6FF] p-5">
    <h2 class="text-lg font-bold text-gray-900">
        Pengajuan Pengakhiran
    </h2>
</div>
            {{-- FORM SECTION 1 --}}
            <form
                method="POST"
                action="{{ route('kontrak.akhiri.pengajuan', $kontrak->id) }}"
                enctype="multipart/form-data"
                class="flex flex-1 flex-col space-y-5 rounded-2xl border border-gray-200 bg-white p-6"
            >
                @csrf

                @if($bolehAjukan)
                    <div class="rounded-xl border border-blue-200 bg-blue-50 p-3 text-sm text-blue-700">
                        Silakan lengkapi pengajuan Akhiri Kontrak. Setelah tombol Ajukan berhasil diproses, data pengajuan tidak dapat diubah kembali.
                    </div>
                @else
                    <div class="rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-700">
                        <p class="font-semibold">Pengajuan sudah berhasil disimpan.</p>
                        <p class="mt-1">Data pengajuan telah dikunci dan tidak dapat diubah kembali.</p>
                    </div>
                @endif

                <fieldset
                    @disabled(!$bolehAjukan)
                    class="{{ $bolehAjukan ? '' : 'opacity-70' }} flex flex-1 flex-col space-y-5"
                >

                <div>
                    <h3 class="text-base font-bold text-gray-800">
                        Form Pengajuan
                    </h3>
                    <p class="mt-1 text-xs text-gray-500">
                        Lengkapi data untuk mengajukan pengakhiran kontrak.
                    </p>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">
                        Tanggal Pengajuan <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="date"
                        name="tanggal_pengajuan_pengakhiran"
                        value="{{ old('tanggal_pengajuan_pengakhiran', $kontrak->tanggal_pengajuan_pengakhiran?->format('Y-m-d') ?? now()->toDateString()) }}"
                        max="{{ now()->toDateString() }}"
                        required
                        class="w-full rounded-xl border border-gray-200 px-4 py-3
                               text-sm text-gray-700 outline-none transition
                               focus:border-[#365F65] focus:ring-2 focus:ring-[#365F65]/10"
                    >

                    <p class="text-xs text-gray-400">
                        Tanggal tidak boleh melebihi hari ini.
                    </p>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">
                        Alasan Pengakhiran <span class="text-red-500">*</span>
                    </label>

                    <textarea
                        name="alasan_pengakhiran"
                        rows="4"
                        minlength="10"
                        maxlength="5000"
                        required
                        placeholder="Masukkan alasan pengakhiran..."
                        class="w-full resize-y rounded-xl border border-gray-200 px-4 py-3
                               text-sm outline-none transition
                               focus:border-[#365F65] focus:ring-2 focus:ring-[#365F65]/10"
                    >{{ old('alasan_pengakhiran', $kontrak->alasan_pengakhiran) }}</textarea>
                </div>

                {{-- TANDA TANGAN --}}
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">
                        Tanda Tangan <span class="text-red-500">*</span>
                    </label>

                    <div class="overflow-hidden rounded-xl border border-gray-200">
                        <div class="flex items-center justify-between border-b border-gray-100
                                    bg-gray-50 px-4 py-3">
                            <span class="text-xs font-medium text-gray-600">
                                Tanda tangan digital
                            </span>

                            <button
                                type="button"
                                id="clearSignature"
                                class="text-xs font-semibold text-red-500 hover:text-red-700"
                            >
                                Hapus tanda tangan
                            </button>
                        </div>

                        <div class="bg-white p-2">
                            <canvas
                                id="signatureCanvas"
                                class="h-40 w-full touch-none {{ !$bolehAjukan ? 'pointer-events-none' : '' }}"
                            ></canvas>
                        </div>

                        <div class="border-t border-gray-100 p-3">
                            <p class="mb-2 text-center text-xs text-gray-400">
                                Gambar tanda tangan pada area di atas atau unggah file tanda tangan.
                            </p>

                            <input
                                type="file"
                                name="ttd_pengakhiran"
                                id="signatureUpload"
                                accept=".png,.jpg,.jpeg,image/png,image/jpeg"
                                class="block w-full text-xs text-gray-500
                                       file:mr-3 file:rounded-lg file:border-0
                                       file:bg-gray-100 file:px-3 file:py-2
                                       file:text-xs file:font-semibold file:text-gray-700"
                            >
                        </div>
                    </div>

                    <input
                        type="hidden"
                        name="ttd_canvas"
                        id="signatureData"
                    >
                </div>

                {{-- PASSWORD --}}
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">
                        Password Sistem <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password akun"
                        class="w-full rounded-xl border border-gray-200 px-4 py-3
                               text-sm outline-none transition
                               focus:border-[#365F65] focus:ring-2 focus:ring-[#365F65]/10"
                    >
                    <p class="text-xs text-gray-400">
                        Password digunakan untuk memverifikasi pengajuan.
                    </p>
                </div>

                <button
                    type="submit"
                    @disabled(!$bolehAjukan)
                    class="mt-auto w-full rounded-xl bg-[#365F65] px-5 py-3.5
                        text-sm font-bold text-white transition
                        hover:bg-[#29494E]
                        disabled:cursor-not-allowed disabled:bg-gray-400"
                >
                    {{ $bolehAjukan ? 'Ajukan' : 'Pengajuan Sudah Dikirim' }}
                </button>

                                        </fieldset>
                </form>

                {{-- DOKUMEN SURAT PENGAJUAN --}}
                @if(
                    $kontrak->surat_pengajuan_pengakhiran_path &&
                    \Illuminate\Support\Facades\Storage::disk('local')->exists(
                        $kontrak->surat_pengajuan_pengakhiran_path
                    )
                )
                    <div class="rounded-2xl border border-green-200 bg-white p-5">
                        <div class="mb-4">
                            <h3 class="text-sm font-bold text-gray-800">
                                Surat Pengajuan Pengakhiran
                            </h3>
                            <p class="mt-1 text-xs text-gray-500">
                                Surat pengajuan berhasil dibuat dan tersimpan dalam sistem.
                            </p>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row">
                            <a
                                href="{{ route('kontrak.suratPengajuanPengakhiran', $kontrak->id) }}"
                                target="_blank"
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-[#365F65] px-4 py-3 text-sm font-semibold text-[#365F65] transition hover:bg-[#F0F7F7]"
                            >
                                <i class="fas fa-eye"></i>
                                Lihat Surat
                            </a>

                            <a
                                href="{{ route('kontrak.suratPengajuanPengakhiran.download', $kontrak->id) }}"
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#365F65] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#29494E]"
                            >
                                <i class="fas fa-download"></i>
                                Unduh Surat
                            </a>
                        </div>
                    </div>
                @endif

        </section>

        {{-- ================================================= --}}
        {{-- SECTION 2: KEPUTUSAN PENGAKHIRAN --}}
        {{-- ================================================= --}}
        <section class="flex h-full flex-col gap-4">

            <div class="rounded-2xl border border-emerald-100 bg-[#ECFDF5] p-5">
    <h2 class="text-lg font-bold text-gray-900">
        Keputusan Pengakhiran
    </h2>
</div>
            {{-- FORM SECTION 2 --}}
            <form
                method="POST"
                action="{{ route('kontrak.akhiri.keputusan', $kontrak->id) }}"
                enctype="multipart/form-data"
                class="flex flex-1 flex-col space-y-5 rounded-2xl border border-gray-200 bg-white p-6"
            >
                @csrf

                @if(!$bolehCatatKeputusan)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-700">
                        @if($keputusanSudahDicatat)
                            <p class="font-semibold">Keputusan sudah dicatat.</p>
                            <p class="mt-1">
                                Keputusan: {{ $kontrak->status_pengakhiran }}.
                                Form tidak dapat diubah kembali.
                            </p>
                        @else
                            <p class="font-semibold">Form keputusan belum tersedia.</p>
                            <p class="mt-1">
                                Selesaikan pengajuan Akhiri Kontrak pada bagian kiri terlebih dahulu untuk membuka form ini.
                            </p>
                        @endif
                    </div>
                @else
                    <div class="rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-700">
                        Pengajuan sudah berhasil disimpan. Silakan catat keputusan resmi Commercial Pusat.
                    </div>
                @endif

                <fieldset
                    @disabled(!$bolehCatatKeputusan)
                    class="{{ $bolehCatatKeputusan ? '' : 'opacity-70' }} flex flex-1 flex-col space-y-5"
                >
                <div>
                    <h3 class="text-base font-bold text-gray-800">
                        Form Keputusan
                    </h3>
                    <p class="mt-1 text-xs text-gray-500">
                        Catat hasil keputusan resmi Commercial Pusat.
                    </p>
                </div>

                {{-- KEPUTUSAN --}}
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">
                        Keputusan <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="keputusan_pengakhiran"
                        id="decisionSelect"
                        required
                        class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3
                            text-sm text-gray-700 outline-none transition
                            focus:border-[#365F65] focus:ring-2 focus:ring-[#365F65]/10"
                    >
                        <option value="">Pilih keputusan</option>

                        <option value="Disetujui"
                            {{ old('keputusan_pengakhiran', $kontrak->status_pengakhiran) === 'Disetujui' ? 'selected' : '' }}>
                            Disetujui
                        </option>

                        <option value="Ditolak"
                            {{ old('keputusan_pengakhiran', $kontrak->status_pengakhiran) === 'Ditolak' ? 'selected' : '' }}>
                            Ditolak
                        </option>
                    </select>
                </div>

                {{-- TANGGAL KEPUTUSAN --}}
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">
                        Tanggal Keputusan <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="date"
                        name="tanggal_keputusan_pengakhiran"
                        value="{{ old('tanggal_keputusan_pengakhiran', $kontrak->tanggal_keputusan_pengakhiran?->format('Y-m-d') ?? now()->toDateString()) }}"
                        max="{{ now()->toDateString() }}"
                        required
                        class="w-full rounded-xl border border-gray-200 px-4 py-3
                               text-sm text-gray-700 outline-none transition
                               focus:border-[#365F65] focus:ring-2 focus:ring-[#365F65]/10"
                    >

                    <p class="text-xs text-gray-400">
                        Tanggal tidak boleh melebihi hari ini.
                    </p>
                </div>

                {{-- DOKUMEN KEPUTUSAN --}}
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">
                        Dokumen Keputusan <span class="text-red-500">*</span>
                    </label>

                    <label
                        for="decisionDocument"
                        class="flex min-h-40 cursor-pointer flex-col items-center
                               justify-center rounded-xl border-2 border-dashed
                               border-gray-300 bg-gray-50 px-5 py-6 text-center
                               transition hover:border-[#365F65] hover:bg-[#F5FAF9]"
                    >
                        <i class="fas fa-file-pdf mb-3 text-3xl text-[#365F65]"></i>

                        <span class="text-sm font-semibold text-gray-700">
                            Unggah PDF resmi
                        </span>

                        <span class="mt-1 text-xs text-gray-400">
                            Klik untuk memilih dokumen PDF (maks. 10 MB)
                        </span>

                        <span
                            id="decisionFileName"
                            class="mt-3 break-all text-xs font-medium text-[#365F65]"
                        >
                            Belum ada file dipilih
                        </span>
                        
                        @if($kontrak->dokumen_keputusan_pengakhiran_path)
                            <p class="text-xs font-medium text-green-700">
                                <i class="fas fa-check-circle mr-1"></i>
                                Dokumen keputusan sudah tersimpan.
                            </p>
                        @endif

                        <input
                            type="file"
                            name="dokumen_keputusan_pengakhiran"
                            id="decisionDocument"
                            accept=".pdf,application/pdf"
                            required
                            class="hidden"
                        >
                    </label>
                </div>

                {{-- CATATAN PENOLAKAN --}}
                <div
                    id="rejectionNoteWrapper"
                    class="hidden space-y-2"
                >
                    <label class="block text-sm font-semibold text-gray-700">
                        Catatan Penolakan
                        <span class="text-xs font-normal text-red-500">
                            (Wajib jika Ditolak)
                        </span>
                    </label>

                    <textarea
                        name="catatan_keputusan_pengakhiran"
                        id="rejectionNote"
                        rows="3"
                        maxlength="5000"
                        placeholder="Wajib jika Ditolak"
                        class="w-full resize-y rounded-xl border border-gray-200 px-4 py-3
                               text-sm outline-none transition
                               focus:border-[#365F65] focus:ring-2 focus:ring-[#365F65]/10"
                    >{{ old('catatan_keputusan_pengakhiran', $kontrak->catatan_keputusan_pengakhiran) }}</textarea>
                </div>

                {{-- PASSWORD --}}
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">
                        Password Sistem <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password akun"
                        class="w-full rounded-xl border border-gray-200 px-4 py-3
                               text-sm outline-none transition
                               focus:border-[#365F65] focus:ring-2 focus:ring-[#365F65]/10"
                    >

                    <p class="text-xs text-gray-400">
                        Password digunakan untuk memverifikasi pencatatan keputusan.
                    </p>
                </div>

                <button
                    type="submit"
                    @disabled(!$bolehCatatKeputusan)
                    class="mt-auto w-full rounded-xl bg-[#365F65] px-5 py-3.5
                        text-sm font-bold text-white transition
                        hover:bg-[#29494E]
                        disabled:cursor-not-allowed disabled:bg-gray-400"
                >
                    {{ $bolehCatatKeputusan ? 'Simpan Keputusan' : 'Keputusan Belum Dapat Dicatat' }}
                </button>

                    </fieldset>
                </form>
        </section>
    </div>

</div>

{{-- SCRIPT INTERAKSI --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // 1. TANDA TANGAN DIGITAL
    // =====================================

    const canvas = document.getElementById('signatureCanvas');
    const context = canvas.getContext('2d');
    const signatureData = document.getElementById('signatureData');
    const clearButton = document.getElementById('clearSignature');
    const signatureUpload = document.getElementById('signatureUpload');

    let drawing = false;
    let hasSignature = false;

    function resizeCanvas() {
        const rect = canvas.getBoundingClientRect();
        const imageData = hasSignature
            ? canvas.toDataURL()
            : null;

        canvas.width = rect.width;
        canvas.height = 160;

        context.lineWidth = 2;
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.strokeStyle = '#365F65';

        if (imageData) {
            const image = new Image();
            image.onload = function () {
                context.drawImage(image, 0, 0, canvas.width, canvas.height);
            };
            image.src = imageData;
        }
    }

    resizeCanvas();

    window.addEventListener('resize', resizeCanvas);

    function getPosition(event) {
        const rect = canvas.getBoundingClientRect();

        return {
            x: event.clientX - rect.left,
            y: event.clientY - rect.top
        };
    }

    canvas.addEventListener('pointerdown', function (event) {
        drawing = true;
        hasSignature = true;

        const position = getPosition(event);

        context.beginPath();
        context.moveTo(position.x, position.y);

        canvas.setPointerCapture(event.pointerId);
    });

    canvas.addEventListener('pointermove', function (event) {
        if (!drawing) return;

        const position = getPosition(event);

        context.lineTo(position.x, position.y);
        context.stroke();
    });

    function stopDrawing() {
        if (!drawing) return;

        drawing = false;
        signatureData.value = canvas.toDataURL('image/png');
    }

    canvas.addEventListener('pointerup', stopDrawing);
    canvas.addEventListener('pointercancel', stopDrawing);

    clearButton.addEventListener('click', function () {
        context.clearRect(0, 0, canvas.width, canvas.height);
        signatureData.value = '';
        hasSignature = false;
        signatureUpload.value = '';
    });

    signatureUpload.addEventListener('change', function () {
        if (this.files.length > 0) {
            context.clearRect(0, 0, canvas.width, canvas.height);
            signatureData.value = '';
            hasSignature = false;
        }
    });

    // =====================================
    // 2. KEPUTUSAN DITOLAK / DISETUJUI
    // =====================================

    const decisionSelect = document.getElementById('decisionSelect');
    const rejectionWrapper = document.getElementById('rejectionNoteWrapper');
    const rejectionNote = document.getElementById('rejectionNote');

    function updateDecisionField() {
        const isRejected = decisionSelect.value === 'Ditolak';

        rejectionWrapper.classList.toggle('hidden', !isRejected);
        rejectionNote.required = isRejected;

        if (!isRejected) {
            rejectionNote.value = '';
        }
    }

    decisionSelect.addEventListener('change', updateDecisionField);
    updateDecisionField();

    // =====================================
    // 3. NAMA FILE DOKUMEN
    // =====================================

    const decisionDocument = document.getElementById('decisionDocument');
    const decisionFileName = document.getElementById('decisionFileName');

    decisionDocument.addEventListener('change', function () {
        decisionFileName.textContent = this.files.length
            ? this.files[0].name
            : 'Belum ada file dipilih';
    });

});
</script>
@endsection

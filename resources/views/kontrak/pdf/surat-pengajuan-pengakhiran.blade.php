
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pengajuan Pengakhiran Kontrak</title>

    <style>
        @page {
            size: A4;
            margin: 25px 35px;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            color: #222;
            line-height: 1.45;
        }

        .header {
            text-align: center;
            padding-bottom: 12px;
            border-bottom: 1.5px solid #365F65;
        }

        .header .brand {
            font-size: 16px;
            font-weight: bold;
            color: #365F65;
            letter-spacing: 1px;
        }

        .header .subtitle {
            font-size: 9px;
            margin-top: 2px;
        }

        .document-title {
            text-align: center;
            margin-top: 18px;
            margin-bottom: 14px;
        }

        .document-title h2 {
            font-size: 13px;
            margin: 0 0 4px;
            text-transform: uppercase;
        }

        .document-title p {
            font-size: 9px;
            margin: 0;
            color: #555;
        }

        .opening {
            margin-bottom: 12px;
        }

        .opening p {
            margin: 0 0 5px;
        }

        .description {
            margin: 10px 0;
            text-align: justify;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 12px;
        }

        th {
            text-align: left;
            font-weight: bold;
            border-bottom: 1px solid #bbb;
            padding: 6px 5px;
        }

        td {
            padding: 5px;
            border-bottom: 1px solid #e5e5e5;
            vertical-align: top;
        }

        td:first-child {
            width: 52%;
        }

        .reason-title {
            font-weight: bold;
            margin-top: 12px;
            margin-bottom: 5px;
        }

        .reason-content {
            text-align: justify;
            min-height: 35px;
            margin-bottom: 12px;
            white-space: pre-wrap;
        }

        .closing {
            text-align: justify;
            margin-top: 8px;
        }

        .signature-table {
            width: 100%;
            margin-top: 22px;
            border-collapse: collapse;
        }

        .signature-table td {
            width: 50%;
            border: none;
            text-align: center;
            vertical-align: top;
            padding: 0 10px;
        }

        .signature-heading {
            height: 18px;
        }

        .signature-space {
            height: 65px;
            vertical-align: middle;
        }

        .signature-space img {
            max-width: 150px;
            max-height: 55px;
        }

        .signature-line {
            border-bottom: 1px solid #aaa;
            margin-top: 5px;
            margin-bottom: 7px;
        }

        .signature-name {
            font-weight: bold;
        }

        .signature-position {
            font-size: 9px;
        }

        .date-label {
            font-size: 9px;
            margin-top: 3px;
        }

        .footer {
            border-top: 1px solid #ddd;
            margin-top: 18px;
            padding-top: 9px;
            font-size: 8px;
            color: #777;
            text-align: left;
        }
    </style>
</head>

<body>

    {{-- KOP SURAT --}}
    <div class="header">
        <div class="brand">AEROTRACK</div>
        <div class="subtitle">
            Sistem Monitoring Kerja Sama dan Persewaan Tenant
        </div>
        <div class="subtitle">
            Bandar Internasional Juanda
        </div>
    </div>

    {{-- JUDUL SURAT --}}
    <div class="document-title">
        <h2>Surat Pengajuan Pengakhiran Kontrak</h2>
        <p>Nomor: {{ $nomorSurat }}</p>
    </div>

    {{-- PEMBUKA --}}
    <div class="opening">
        <p>Kepada Yth.</p>
        <p>Pihak yang Berwenang</p>
        <p>di Tempat</p>
        <p style="margin-top: 8px;">Dengan hormat,</p>
    </div>

    <div class="description">
        Sehubungan dengan pelaksanaan kerja sama persewaan tenant
        di Bandar Internasional Juanda, bersama ini kami mengajukan
        permohonan pengakhiran kontrak berdasarkan data berikut:
    </div>

    {{-- INFORMASI KONTRAK --}}
    <table>
        <thead>
            <tr>
                <th>Keterangan</th>
                <th>Data</th>
            </tr>
        </thead>

        <tbody>
            <tr>
                <td>Mitra Usaha</td>
                <td>{{ $kontrak->kerjaSama->mitra_usaha ?? '-' }}</td>
            </tr>

            <tr>
                <td>Nomor Kerja Sama</td>
                <td>{{ $kontrak->kerjaSama->nomor_kerja_sama ?? '-' }}</td>
            </tr>

            <tr>
                <td>Brand</td>
                <td>
                    {{ $kontrak->tenant?->brand?->nama_brand
                        ?? $kontrak->kerjaSama->brand
                        ?? '-' }}
                </td>
            </tr>

            <tr>
                <td>Jenis Usaha</td>
                <td>
                    {{ $kontrak->tenant->jenis_usaha
                        ?? $kontrak->kerjaSama->jenis_usaha
                        ?? '-' }}
                </td>
            </tr>

            <tr>
                <td>Nama Tenant</td>
                <td>{{ $kontrak->tenant->nama_tenant ?? '-' }}</td>
            </tr>

            <tr>
                <td>Lokasi Tenant</td>
                <td>{{ $kontrak->lokasi->lokasi ?? '-' }}</td>
            </tr>

            <tr>
                <td>Nomor Kontrak</td>
                <td>{{ $kontrak->nomor_kontrak ?? '-' }}</td>
            </tr>

            <tr>
                <td>Periode Kontrak</td>
                <td>
                    {{ $tanggalMulai ?? '-' }}
                    s.d.
                    {{ $tanggalBerakhir ?? '-' }}
                </td>
            </tr>

            <tr>
                <td>Tanggal Pengajuan</td>
                <td>{{ $tanggalPengajuan }}</td>
            </tr>
        </tbody>
    </table>

    {{-- ALASAN PENGAKHIRAN --}}
    <div class="reason-title">
        Alasan Pengakhiran
    </div>

    <div class="reason-content">
        {{ $kontrak->alasan_pengakhiran }}
    </div>

    {{-- PENUTUP --}}
    <div class="closing">
        Demikian permohonan ini kami sampaikan untuk dapat ditinjau
        dan ditindaklanjuti sesuai ketentuan yang berlaku. Atas
        perhatian dan kerja samanya, kami mengucapkan terima kasih.
    </div>

    {{-- TANDA TANGAN --}}
    <table class="signature-table">
        <tr>
            <td class="signature-heading">
                Menyetujui,
                <br>
                Commercial Pusat
            </td>

            <td class="signature-heading">
                Hormat kami,
                <br>
                Commercial
            </td>
        </tr>

        <tr>
            <td class="signature-space">
                {{-- Area tanda tangan Commercial Pusat tetap kosong --}}
            </td>

            <td class="signature-space">
                @if(!empty($ttdBase64))
                    <img src="{{ $ttdBase64 }}" alt="Tanda Tangan Pengaju">
                @endif
            </td>
        </tr>

        <tr>
            <td>
                <div class="signature-line"></div>
                <div>Nama / Jabatan</div>
                <div class="date-label">Tanggal: __________</div>
            </td>

            <td>
                <div class="signature-line"></div>
                <div class="signature-name">{{ $pengajuNama }}</div>
                <div class="signature-position">{{ $pengajuJabatan }}</div>
            </td>
        </tr>
    </table>

    {{-- CATATAN --}}
    <div class="footer">
        Dokumen ini merupakan pengajuan pengakhiran kontrak.
        Keputusan resmi dicatat setelah diterima dari Commercial Pusat.
    </div>

</body>
</html>

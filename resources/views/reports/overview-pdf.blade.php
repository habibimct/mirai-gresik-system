<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <title>Laporan Terpadu LPK Mirai Gresik</title>

    <style>
        @page {
            margin: 25px 28px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #222;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .header h1 {
            font-size: 17px;
            margin: 0 0 5px;
        }

        .header h2 {
            font-size: 12px;
            margin: 0 0 5px;
            font-weight: normal;
        }

        .meta {
            width: 100%;
            margin-bottom: 12px;
        }

        .meta td {
            padding: 3px;
            vertical-align: top;
        }

        .section-title {
            font-size: 11px;
            font-weight: bold;
            background: #e9ecef;
            padding: 7px;
            margin-top: 14px;
            margin-bottom: 6px;
            border-left: 4px solid #343a40;
        }

        table.report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #bfc5ca;
            padding: 5px 6px;
        }

        .report-table th {
            background: #f0f2f4;
            font-weight: bold;
            text-align: center;
        }

        .report-table tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }

        .muted {
            color: #666;
        }

        .note {
            font-size: 8px;
            line-height: 1.5;
            margin-top: 5px;
        }

        .page-break {
            page-break-before: always;
        }

        .no-border td {
            border: none;
        }

        .footer {
            margin-top: 16px;
            padding-top: 6px;
            border-top: 1px solid #999;
            font-size: 8px;
            color: #666;
            text-align: center;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }
    </style>
</head>

<body>

    @php
        $selectedProgram = $programs->firstWhere('id', request('program_id'));
        $selectedWave = $waves->firstWhere('id', request('wave_id'));
        $selectedClass = $classrooms->firstWhere('id', request('classroom_id'));

        $formatNumber = function ($value) {
            return number_format((float) $value, 2, ',', '.');
        };

        $formatCurrency = function ($value) {
            return 'Rp ' . number_format((float) $value, 0, ',', '.');
        };
    @endphp

    {{-- HEADER --}}
    <div class="header">
        <h1>LAPORAN TERPADU</h1>
        <h2>LEMBAGA PELATIHAN KERJA MIRAI GRESIK</h2>
        <div class="muted">
            Ringkasan Peserta, Pendidikan, Kehadiran, Akademik, Sikap, dan Pembayaran
        </div>
    </div>

    {{-- INFORMASI FILTER --}}
    <table class="meta">
        <tr>
            <td width="15%">Periode</td>
            <td width="35%">
                :
                {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}
                s.d.
                {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
            </td>

            <td width="15%">Program</td>
            <td width="35%">
                : {{ $selectedProgram->name ?? 'Semua Program' }}
            </td>
        </tr>

        <tr>
            <td>Gelombang</td>
            <td>: {{ $selectedWave->name ?? 'Semua Gelombang' }}</td>

            <td>Kelas</td>
            <td>: {{ $selectedClass->name ?? 'Semua Kelas' }}</td>
        </tr>

        <tr>
            <td>Dicetak</td>
            <td colspan="3">
                : {{ $generatedAt->format('d/m/Y H:i:s') }} WIB
            </td>
        </tr>
    </table>

    {{-- 1. RINGKASAN UTAMA --}}
    <div class="section-title">I. RINGKASAN KESELURUHAN</div>

    <table class="report-table">
        <thead>
            <tr>
                <th width="25%">Bidang</th>
                <th width="35%">Indikator</th>
                <th width="20%">Nilai</th>
                <th width="20%">Keterangan</th>
            </tr>
        </thead>

        <tbody>
            <tr>
                <td rowspan="4">Peserta dan Pendaftaran</td>
                <td>Total Peserta</td>
                <td class="text-right">{{ number_format($totalParticipants, 0, ',', '.') }}</td>
                <td>Individu unik</td>
            </tr>

            <tr>
                <td>Total Pendaftaran Program</td>
                <td class="text-right">{{ number_format($totalRegistrations, 0, ',', '.') }}</td>
                <td>Seluruh registrasi</td>
            </tr>

            <tr>
                <td>Peserta Baru</td>
                <td class="text-right">{{ number_format($newParticipants, 0, ',', '.') }}</td>
                <td>Dalam periode terpilih</td>
            </tr>

            <tr>
                <td>Pendaftaran Baru</td>
                <td class="text-right">{{ number_format($newRegistrations, 0, ',', '.') }}</td>
                <td>Dalam periode terpilih</td>
            </tr>

            <tr>
                <td rowspan="4">Program dan Pendidikan</td>
                <td>Program Aktif</td>
                <td class="text-right">{{ number_format($totalPrograms, 0, ',', '.') }}</td>
                <td>Program</td>
            </tr>

            <tr>
                <td>Gelombang Aktif</td>
                <td class="text-right">{{ number_format($totalWaves, 0, ',', '.') }}</td>
                <td>Gelombang</td>
            </tr>

            <tr>
                <td>Total Kelas</td>
                <td class="text-right">{{ number_format($totalClassrooms, 0, ',', '.') }}</td>
                <td>Kelas</td>
            </tr>

            <tr>
                <td>Total Pertemuan</td>
                <td class="text-right">{{ number_format($totalMeetings, 0, ',', '.') }}</td>
                <td>Dalam periode</td>
            </tr>

            <tr>
                <td rowspan="3">Kehadiran dan Akademik</td>
                <td>Rasio Kehadiran</td>
                <td class="text-right">
                    {{ $averageAttendance !== null ? $formatNumber($averageAttendance) . '%' : 'â€”' }}
                </td>
                <td>Catatan presensi</td>
            </tr>

            <tr>
                <td>Rata-rata Nilai Akademik</td>
                <td class="text-right">
                    {{ $averageScore !== null ? $formatNumber($averageScore) : 'â€”' }}
                </td>
                <td>Rata-rata komponen</td>
            </tr>

            <tr>
                <td>Rata-rata Nilai Sikap</td>
                <td class="text-right">
                    {{ $averageAttitude !== null ? $formatNumber($averageAttitude) : 'â€”' }}
                </td>
                <td>Rata-rata komponen</td>
            </tr>

            <tr>
                <td rowspan="3">Pembayaran Peserta</td>
                <td>Total Tagihan Dibuat</td>
                <td class="text-right">{{ $formatCurrency($totalInvoice) }}</td>
                <td>Pendidikan + asrama, dibuat dalam periode</td>
            </tr>

            <tr>
                <td>Penerimaan Pembayaran</td>
                <td class="text-right">{{ $formatCurrency($totalPaid) }}</td>
                <td>Pendidikan + asrama berdasarkan tanggal transaksi</td>
            </tr>

            <tr>
                <td>Sisa Piutang Saat Ini</td>
                <td class="text-right">{{ $formatCurrency($totalRemaining) }}</td>
                <td>Saldo pendidikan + asrama saat dicetak</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">I-A. RINGKASAN KEUANGAN BERDASARKAN JENIS TAGIHAN</div>
    <table class="report-table">
        <thead>
            <tr>
                <th>Jenis Tagihan</th>
                <th>Tagihan Dibuat dalam Periode</th>
                <th>Penerimaan dalam Periode</th>
                <th>Sisa Piutang Saat Ini</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Pendidikan</td>
                <td class="text-right">{{ $formatCurrency($totalInvoiceEducation) }}</td>
                <td class="text-right">{{ $formatCurrency($totalPaidEducation) }}</td>
                <td class="text-right">{{ $formatCurrency($totalRemainingEducation) }}</td>
            </tr>
            <tr>
                <td>Asrama</td>
                <td class="text-right">{{ $formatCurrency($totalInvoiceDormitory) }}</td>
                <td class="text-right">{{ $formatCurrency($totalPaidDormitory) }}</td>
                <td class="text-right">{{ $formatCurrency($totalRemainingDormitory) }}</td>
            </tr>
            <tr class="bold">
                <td>Total Gabungan</td>
                <td class="text-right">{{ $formatCurrency($totalInvoice) }}</td>
                <td class="text-right">{{ $formatCurrency($totalPaid) }}</td>
                <td class="text-right">{{ $formatCurrency($totalRemaining) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- 2. PESERTA --}}
    <div class="section-title">II. RINCIAN PESERTA PER PROGRAM DAN GELOMBANG</div>

    <table class="report-table">
        <thead>
            <tr>
                <th width="8%">No.</th>
                <th>Program</th>
                <th>Gelombang</th>
                <th width="20%">Peserta Unik</th>
                <th width="20%">Pendaftaran</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($participantBreakdown as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row->program_name }}</td>
                    <td>{{ $row->wave_name }}</td>
                    <td class="text-right">{{ number_format($row->total_participants, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($row->total_registrations, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center">Tidak ada data peserta.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- STATUS PESERTA --}}
    <div class="section-title">III. REKAPITULASI STATUS PESERTA</div>

    <table class="report-table">
        <thead>
            <tr>
                <th>Status Peserta</th>
                <th width="25%">Jumlah Peserta Unik</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($participantStatusBreakdown as $statusRow)
                <tr>
                    <td>{{ $statusRow->participant_status }}</td>
                    <td class="text-right">{{ number_format($statusRow->total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="bold">
                <td>Total Peserta</td>
                <td class="text-right">{{ number_format($participantStatusBreakdown->sum('total'), 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    {{-- RINCIAN KEMAMPUAN BAHASA --}}
    <div class="section-title">IV. DATA KEMAMPUAN BAHASA PESERTA</div>

    <table class="report-table">
        <thead>
            <tr>
                <th width="7%">No.</th>
                <th>Nama Peserta</th>
                <th width="23%">Status Peserta</th>
                <th width="48%">Kemampuan Bahasa</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($languageAbilityParticipants as $index => $languageParticipant)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $languageParticipant->name }}</td>
                    <td>{{ $languageParticipant->status ?: '-' }}</td>
                    <td>{!! nl2br(e($languageParticipant->language_abilities)) !!}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">Belum ada data kemampuan bahasa yang diisi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- 3. KELAS --}}
    <div class="section-title">V. RINCIAN KELAS DAN KAPASITAS</div>

    <table class="report-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Program</th>
                <th>Gelombang</th>
                <th>Kelas</th>
                <th>Kapasitas</th>
                <th>Peserta Unik</th>
                <th>Data Keikutsertaan Kelas</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($classBreakdown as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row->program_name }}</td>
                    <td>{{ $row->wave_name }}</td>
                    <td>{{ $row->classroom_name }}</td>
                    <td class="text-right">{{ number_format($row->capacity ?? 0, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($row->total_participants, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($row->total_enrollments, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">Tidak ada data kelas.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 4. KEHADIRAN --}}
    <div class="section-title">VI. REKAPITULASI KEHADIRAN</div>

    <table class="report-table">
        <thead>
            <tr>
                <th width="10%">No.</th>
                <th>Status Kehadiran</th>
                <th width="30%">Jumlah Catatan</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($attendanceBreakdown as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row->attendance_status }}</td>
                    <td class="text-right">{{ number_format($row->total_records, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center">Tidak ada data kehadiran.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">
        Rasio kehadiran pada ringkasan dihitung dari catatan presensi berstatus Hadir
        dibandingkan seluruh catatan presensi yang tercatat pada periode laporan.
        Baris sesi tanpa catatan tidak dihitung sebagai catatan presensi.
    </div>

    {{-- 5. AKADEMIK --}}
    <div class="section-title">VII. REKAPITULASI NILAI AKADEMIK PER KELAS</div>

    <table class="report-table">
        <thead>
            <tr>
                <th width="8%">No.</th>
                <th>Nama Kelas</th>
                <th width="25%">Peserta yang Dinilai</th>
                <th width="25%">Rata-rata Nilai</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($classScoreBreakdown as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row->classroom_name }}</td>
                    <td class="text-right">
                        {{ number_format($row->total_assessed_participants, 0, ',', '.') }}
                    </td>
                    <td class="text-right">{{ $formatNumber($row->average_score) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center">Belum ada nilai akademik pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 6. SIKAP --}}
    <div class="section-title">VIII. REKAPITULASI PENILAIAN SIKAP PER KELAS</div>

    <table class="report-table">
        <thead>
            <tr>
                <th width="8%">No.</th>
                <th>Nama Kelas</th>
                <th width="25%">Peserta yang Dinilai</th>
                <th width="25%">Rata-rata Sikap</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($classAttitudeBreakdown as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row->classroom_name }}</td>
                    <td class="text-right">
                        {{ number_format($row->total_assessed_participants, 0, ',', '.') }}
                    </td>
                    <td class="text-right">{{ $formatNumber($row->average_score) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center">Belum ada penilaian sikap pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 7. TAGIHAN --}}
    <div class="section-title">IX. POSISI TAGIHAN PENDIDIKAN PER PROGRAM DAN GELOMBANG</div>

    <table class="report-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Program</th>
                <th>Gelombang</th>
                <th>Jumlah Tagihan</th>
                <th>Total Tagihan</th>
                <th>Sudah Dibayar</th>
                <th>Sisa Piutang</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($invoiceBreakdown as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row->program_name }}</td>
                    <td>{{ $row->wave_name }}</td>
                    <td class="text-right">{{ number_format($row->total_invoices, 0, ',', '.') }}</td>
                    <td class="text-right">{{ $formatCurrency($row->total_invoice) }}</td>
                    <td class="text-right">{{ $formatCurrency($row->total_paid) }}</td>
                    <td class="text-right">{{ $formatCurrency($row->total_remaining) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">Tidak ada tagihan final.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 8. TAGIHAN ASRAMA --}}
    <div class="section-title">X. POSISI TAGIHAN ASRAMA PER PROGRAM DAN GELOMBANG</div>

    <table class="report-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Program</th>
                <th>Gelombang</th>
                <th>Jumlah Tagihan</th>
                <th>Total Tagihan</th>
                <th>Sudah Dibayar</th>
                <th>Sisa Piutang</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dormitoryBreakdown as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row->program_name }}</td>
                    <td>{{ $row->wave_name }}</td>
                    <td class="text-right">{{ number_format($row->total_charges, 0, ',', '.') }}</td>
                    <td class="text-right">{{ $formatCurrency($row->total_amount) }}</td>
                    <td class="text-right">{{ $formatCurrency($row->total_paid) }}</td>
                    <td class="text-right">{{ $formatCurrency($row->total_remaining) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">Tidak ada tagihan asrama.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 9. PEMBAYARAN --}}
    <div class="section-title">XI. PENERIMAAN BERDASARKAN JENIS DAN KANAL PEMBAYARAN</div>

    <table class="report-table">
        <thead>
            <tr>
                <th width="8%">No.</th>
                <th>Jenis Pembayaran</th>
                <th>Kanal Pembayaran</th>
                <th>Jumlah Transaksi</th>
                <th>Total Penerimaan</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($paymentBreakdown as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row->payment_type }}</td>
                    <td>{{ $row->payment_channel }}</td>
                    <td class="text-right">{{ number_format($row->total_transactions, 0, ',', '.') }}</td>
                    <td class="text-right">{{ $formatCurrency($row->total_amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center">Tidak ada pembayaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- CATATAN --}}
    <div class="section-title">XII. CATATAN LAPORAN</div>

    <div class="note">
        1. Total peserta merupakan jumlah individu unik. Total pendaftaran merupakan jumlah registrasi program.

        <br>
        2. Status peserta dan kemampuan bahasa diambil dari identitas utama peserta. Status Lulus yang masih muncul merupakan data lama yang dipertahankan.

        <br>
        3. Nilai akademik dan sikap dihitung berdasarkan rata-rata komponen nilai per peserta.

        <br>
        4. Total tagihan mencakup tagihan pendidikan final dan tagihan asrama bulanan yang tidak dibatalkan. Penerimaan mencakup pembayaran pendidikan dan asrama berdasarkan tanggal transaksi.

        <br>
        5. Rincian tagihan pendidikan dan asrama dipisahkan agar dapat diaudit; total ringkasan merupakan gabungan keduanya. Sisa piutang menunjukkan posisi saat laporan dicetak, bukan saldo historis pada akhir periode.

        <br>
        6. Laporan ini merupakan laporan operasional dan pembayaran peserta. Laporan ini tidak mencakup pengeluaran lembaga, laba rugi, kas, maupun bank.
    </div>

    <div class="footer">
        LPK Mirai Gresik | Laporan Terpadu | Dicetak {{ $generatedAt->format('d/m/Y H:i:s') }}
    </div>

</body>
</html>

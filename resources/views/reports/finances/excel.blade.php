<table>
    <tr>
        <td colspan="11" align="center"><strong>LAPORAN KEUANGAN PESERTA</strong></td>
    </tr>
    <tr>
        <td colspan="11" align="center"><strong>LPK MIRAI GRESIK</strong></td>
    </tr>
    <tr></tr>
    <tr><td><strong>Identitas</strong></td></tr>
    <tr><td></td><td>Program</td><td colspan="3">: {{ $program?->name ?? 'Semua Program' }}</td></tr>
    <tr><td></td><td>Gelombang</td><td colspan="3">: {{ $wave?->name ?? 'Semua Gelombang' }}</td></tr>
    <tr><td></td><td>Kelas</td><td colspan="3">: {{ $classroom?->name ?? 'Semua Kelas' }}</td></tr>
    <tr><td></td><td>Tanggal Cetak</td><td colspan="3">: {{ now()->format('d-m-Y H:i') }}</td></tr>
    <tr></tr>

    <tr><td colspan="11"><strong>A. DAFTAR TAGIHAN PENDIDIKAN</strong></td></tr>
    <tr>
        <th>No</th><th>Nama Peserta</th><th>Program</th><th>Gelombang</th><th>Kelas</th>
        <th>Total Tagihan</th><th>Total Dibayar</th><th>Sisa Tagihan</th><th>Status</th>
    </tr>
    @forelse ($invoices as $invoice)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $invoice->participantClassroom?->participantWaveProgram?->participant?->user?->name ?? '-' }}</td>
            <td>{{ $invoice->participantClassroom?->participantWaveProgram?->waveProgram?->program?->name ?? '-' }}</td>
            <td>{{ $invoice->participantClassroom?->classroom?->waveProgram?->wave?->name ?? '-' }}</td>
            <td>{{ $invoice->participantClassroom?->classroom?->name ?? '-' }}</td>
            <td>{{ (float) $invoice->total_amount }}</td>
            <td>{{ (float) $invoice->paid_amount }}</td>
            <td>{{ max(0, (float) $invoice->total_amount - (float) $invoice->paid_amount) }}</td>
            <td>{{ $invoice->status }}</td>
        </tr>
    @empty
        <tr><td colspan="9">Tidak ada data tagihan pendidikan.</td></tr>
    @endforelse
    <tr></tr>

    <tr><td colspan="11"><strong>B. DAFTAR TAGIHAN ASRAMA</strong></td></tr>
    <tr>
        <th>No</th><th>No. Tagihan</th><th>Nama Peserta</th><th>Periode</th><th>Program</th>
        <th>Kelas</th><th>Jenis Biaya</th><th>Total Tagihan</th><th>Total Dibayar</th><th>Sisa Tagihan</th><th>Status</th>
    </tr>
    @forelse ($dormitoryCharges as $charge)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $charge->invoice_number }}</td>
            <td>{{ $charge->participant?->user?->name ?? '-' }}</td>
            <td>{{ \Carbon\Carbon::createFromDate((int) $charge->billing_year, (int) $charge->billing_month, 1)->translatedFormat('F Y') }}</td>
            <td>{{ $charge->participantWaveProgram?->waveProgram?->program?->name ?? '-' }}</td>
            <td>{{ $charge->participantWaveProgram?->participantClassroom?->classroom?->name ?? '-' }}</td>
            <td>{{ $charge->fee_name }}</td>
            <td>{{ (float) $charge->amount }}</td>
            <td>{{ (float) $charge->paid_amount }}</td>
            <td>{{ max(0, (float) $charge->amount - (float) $charge->paid_amount) }}</td>
            <td>{{ $charge->status }}</td>
        </tr>
    @empty
        <tr><td colspan="11">Tidak ada data tagihan asrama.</td></tr>
    @endforelse
    <tr></tr>

    <tr><td colspan="10"><strong>C. REKAP TAGIHAN TIAP PESERTA (PENDIDIKAN + ASRAMA)</strong></td></tr>
    <tr>
        <th>No</th><th>Nama Peserta</th><th>Tagihan Pendidikan</th><th>Dibayar Pendidikan</th>
        <th>Tagihan Asrama</th><th>Dibayar Asrama</th><th>Total Tagihan</th><th>Total Dibayar</th><th>Sisa Tagihan</th><th>Status</th>
    </tr>
    @forelse ($participantSummaries as $summary)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $summary['participant']->user?->name ?? '-' }}</td>
            <td>{{ $summary['total_tagihan_pendidikan'] }}</td>
            <td>{{ $summary['total_dibayar_pendidikan'] }}</td>
            <td>{{ $summary['total_tagihan_asrama'] }}</td>
            <td>{{ $summary['total_dibayar_asrama'] }}</td>
            <td>{{ $summary['total_tagihan'] }}</td>
            <td>{{ $summary['total_dibayar'] }}</td>
            <td>{{ $summary['sisa_tagihan'] }}</td>
            <td>{{ $summary['status'] }}</td>
        </tr>
    @empty
        <tr><td colspan="10">Tidak ada data rekap peserta.</td></tr>
    @endforelse
    <tr></tr>

    <tr><td colspan="8"><strong>D. RIWAYAT PEMBAYARAN PENDIDIKAN</strong></td></tr>
    <tr>
        <th>No</th><th>Tanggal</th><th>Nama Peserta</th><th>Jenis</th><th>Metode</th>
        <th>Nominal</th><th>Petugas</th><th>Referensi</th>
    </tr>
    @forelse ($payments as $payment)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('d-m-Y') }}</td>
            <td>{{ $payment->invoice?->participantClassroom?->participantWaveProgram?->participant?->user?->name ?? '-' }}</td>
            <td>{{ $payment->payment_type ?? 'Pendidikan' }}</td>
            <td>{{ $payment->payment_channel ?? '-' }}</td>
            <td>{{ (float) $payment->amount }}</td>
            <td>{{ $payment->receiver?->name ?? '-' }}</td>
            <td>{{ $payment->reference_number ?? '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="8">Tidak ada riwayat pembayaran pendidikan.</td></tr>
    @endforelse
    <tr></tr>

    <tr><td colspan="9"><strong>E. RIWAYAT PEMBAYARAN ASRAMA</strong></td></tr>
    <tr>
        <th>No</th><th>Tanggal</th><th>Nama Peserta</th><th>Periode</th><th>Jenis Biaya</th>
        <th>Metode</th><th>Nominal</th><th>Petugas</th><th>Referensi</th>
    </tr>
    @forelse ($dormitoryPayments as $payment)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('d-m-Y') }}</td>
            <td>{{ $payment->charge?->participant?->user?->name ?? '-' }}</td>
            <td>
                @if ($payment->charge)
                    {{ \Carbon\Carbon::createFromDate((int) $payment->charge->billing_year, (int) $payment->charge->billing_month, 1)->translatedFormat('F Y') }}
                @else
                    -
                @endif
            </td>
            <td>{{ $payment->charge?->fee_name ?? 'Asrama' }}</td>
            <td>{{ $payment->payment_method ?? '-' }}</td>
            <td>{{ (float) $payment->amount }}</td>
            <td>{{ $payment->receiver?->name ?? '-' }}</td>
            <td>{{ $payment->reference ?? '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="9">Tidak ada riwayat pembayaran asrama.</td></tr>
    @endforelse
    <tr></tr>

    <tr><td colspan="3"><strong>F. RINGKASAN KEUANGAN</strong></td></tr>
    <tr><td></td><td>Total Tagihan Pendidikan</td><td>{{ $totalEducationInvoice }}</td></tr>
    <tr><td></td><td>Total Tagihan Asrama</td><td>{{ $totalDormitoryInvoice }}</td></tr>
    <tr><td></td><td><strong>Total Seluruh Tagihan</strong></td><td><strong>{{ $totalInvoice }}</strong></td></tr>
    <tr><td></td><td>Total Dibayar Pendidikan</td><td>{{ $totalEducationPaid }}</td></tr>
    <tr><td></td><td>Total Dibayar Asrama</td><td>{{ $totalDormitoryPaid }}</td></tr>
    <tr><td></td><td><strong>Total Seluruh Pembayaran</strong></td><td><strong>{{ $totalPaid }}</strong></td></tr>
    <tr><td></td><td>Sisa Tagihan Pendidikan</td><td>{{ $totalEducationRemaining }}</td></tr>
    <tr><td></td><td>Sisa Tagihan Asrama</td><td>{{ $totalDormitoryRemaining }}</td></tr>
    <tr><td></td><td><strong>Total Sisa Tagihan</strong></td><td><strong>{{ $totalRemaining }}</strong></td></tr>
</table>

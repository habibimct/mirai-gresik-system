@extends('adminlte::page')

@section('title', 'Manajemen Asrama')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-1"><i class="fas fa-bed text-primary mr-2"></i>Manajemen Asrama</h1>
            <p class="text-muted mb-0">Kelola penghuni, check-in, check-out, dan tagihan bulanan Asrama.</p>
        </div>
        <button type="button" class="btn btn-primary mt-2" data-toggle="modal" data-target="#checkInModal">
            <i class="fas fa-sign-in-alt mr-1"></i> Check-in Peserta
        </button>
    </div>
@stop

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle mr-1"></i>{{ session('success') }}<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>
    @endif
    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show">{{ session('warning') }}<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-3 col-6"><div class="small-box bg-info"><div class="inner"><h3>{{ number_format($summary['occupants'], 0, ',', '.') }}</h3><p>Penghuni Aktif</p></div><div class="icon"><i class="fas fa-users"></i></div></div></div>
        <div class="col-lg-3 col-6"><div class="small-box bg-primary"><div class="inner"><h3>{{ number_format($summary['charges'], 0, ',', '.') }}</h3><p>Tagihan {{ $periodLabel }}</p></div><div class="icon"><i class="fas fa-file-invoice"></i></div></div></div>
        <div class="col-lg-3 col-6"><div class="small-box bg-success"><div class="inner"><h3 style="font-size:1.45rem">Rp {{ number_format($summary['paid'], 0, ',', '.') }}</h3><p>Pembayaran Diterima</p></div><div class="icon"><i class="fas fa-wallet"></i></div></div></div>
        <div class="col-lg-3 col-6"><div class="small-box bg-warning"><div class="inner"><h3 style="font-size:1.45rem">Rp {{ number_format($summary['outstanding'], 0, ',', '.') }}</h3><p>Sisa Tagihan</p></div><div class="icon"><i class="fas fa-hourglass-half"></i></div></div></div>
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-users mr-2"></i>Penghuni Asrama Aktif</h3><div class="card-tools"><span class="badge badge-success">{{ $activeStays->count() }} Aktif</span></div></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="thead-light"><tr><th>Peserta</th><th>Program</th><th>Jenis Biaya</th><th>Tanggal Masuk</th><th class="text-right">Tarif / Bulan</th><th class="text-center">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($activeStays as $stay)
                        <tr>
                            <td><strong>{{ optional($stay->participant->user)->name ?? 'Nama tidak tersedia' }}</strong></td>
                            <td>{{ optional(optional($stay->participantWaveProgram->waveProgram)->program)->name ?? '-' }}</td>
                            <td>{{ $stay->fee_name }}<small class="d-block text-muted">Berulang · Bulanan</small></td>
                            <td>{{ $stay->checked_in_at->format('d/m/Y') }}</td>
                            <td class="text-right">Rp {{ number_format((float) (optional($stay->participantFeeItem)->amount ?? $stay->monthly_amount), 0, ',', '.') }}</td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger js-checkout" data-toggle="modal" data-target="#checkOutModal" data-action="{{ route('finance.dormitory.check-out', $stay) }}" data-min-date="{{ $stay->checked_in_at->toDateString() }}" data-name="{{ optional($stay->participant->user)->name }}"><i class="fas fa-sign-out-alt mr-1"></i>Check-out</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada penghuni aktif. Lakukan check-in setelah peserta memiliki penerapan biaya Asrama berulang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div></div>
    </div>

    <div class="card card-outline card-success">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-file-invoice-dollar mr-2"></i>Tagihan Asrama Bulanan</h3>
            <div class="card-tools"><form method="GET" action="{{ route('finance.dormitory.index') }}" class="form-inline"><input type="month" name="period" value="{{ $period->format('Y-m') }}" class="form-control form-control-sm mr-2"><button class="btn btn-sm btn-outline-secondary"><i class="fas fa-filter mr-1"></i>Tampilkan</button></form></div>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                <div><strong>Periode: {{ $periodLabel }}</strong><small class="text-muted d-block">Tarif satu bulan penuh. Satu peserta maksimal satu tagihan Asrama untuk satu bulan.</small></div>
                <form method="POST" action="{{ route('finance.dormitory.generate') }}" class="mt-2">@csrf<input type="hidden" name="period" value="{{ $period->format('Y-m') }}"><button class="btn btn-sm btn-outline-success"><i class="fas fa-sync-alt mr-1"></i>Proses Tagihan Periode Ini</button></form>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light"><tr><th>No. Tagihan</th><th>Peserta</th><th>Jenis</th><th class="text-right">Tagihan</th><th class="text-right">Dibayar</th><th class="text-right">Sisa</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($charges as $charge)
                            @php $remaining = max(0, (float) $charge->amount - (float) $charge->paid_amount); @endphp
                            <tr>
                                <td><strong>{{ $charge->invoice_number }}</strong><small class="d-block text-muted">{{ $periodLabel }}</small></td>
                                <td>{{ optional($charge->participant->user)->name ?? 'Nama tidak tersedia' }}</td>
                                <td>{{ $charge->fee_name }}</td>
                                <td class="text-right">Rp {{ number_format((float) $charge->amount, 0, ',', '.') }}</td>
                                <td class="text-right">Rp {{ number_format((float) $charge->paid_amount, 0, ',', '.') }}</td>
                                <td class="text-right">Rp {{ number_format($remaining, 0, ',', '.') }}</td>
                                <td>
                                    @if ($charge->status === 'Lunas')<span class="badge badge-success">Lunas</span>@elseif ($charge->status === 'Sebagian')<span class="badge badge-warning">Sebagian</span>@else<span class="badge badge-danger">Belum Bayar</span>@endif
                                    <button type="button" class="btn btn-xs btn-link d-block p-0" data-toggle="modal" data-target="#paymentHistory{{ $charge->id }}">Riwayat pembayaran</button>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center align-items-center flex-wrap" style="gap: .35rem;">
                                        @if ($remaining > 0)
                                            <button type="button" class="btn btn-sm btn-success js-payment" data-toggle="modal" data-target="#paymentModal" data-action="{{ route('finance.dormitory.payments.store', $charge) }}" data-name="{{ optional($charge->participant->user)->name }}" data-invoice="{{ $charge->invoice_number }}" data-remaining="{{ $remaining }}">
                                                <i class="fas fa-money-bill-wave mr-1"></i>Bayar
                                            </button>
                                        @else
                                            <span class="text-muted small">Selesai</span>
                                        @endif

                                        @if ($charge->payments->isEmpty() && (float) $charge->paid_amount <= 0)
                                            <form method="POST" action="{{ route('finance.dormitory.charges.destroy', $charge) }}" onsubmit="return confirm('Hapus tagihan {{ $charge->invoice_number }} untuk {{ optional($charge->participant->user)->name ?? 'peserta ini' }}? Tagihan akan disembunyikan dari daftar dan tidak dibuat ulang untuk periode yang sama.');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="period" value="{{ $period->format('Y-m') }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-trash-alt mr-1"></i>Hapus
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge badge-secondary" title="Tagihan dengan pembayaran tidak dapat dihapus">
                                                <i class="fas fa-lock mr-1"></i>Terkunci
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada tagihan pada periode ini. Jalankan proses tagihan atau tunggu scheduler otomatis.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($charges->count())<tfoot class="bg-light"><tr><th colspan="3" class="text-right">Total</th><th class="text-right">Rp {{ number_format($summary['total'], 0, ',', '.') }}</th><th class="text-right">Rp {{ number_format($summary['paid'], 0, ',', '.') }}</th><th class="text-right">Rp {{ number_format($summary['outstanding'], 0, ',', '.') }}</th><th colspan="2"></th></tr></tfoot>@endif
                </table>
            </div>
            <div class="alert alert-info mt-3 mb-0"><i class="fas fa-info-circle mr-1"></i>Tagihan Asrama disimpan sebagai tagihan bulanan tersendiri dan tidak mengubah invoice pendidikan satu kali yang sudah ada. Pembayaran Asrama memiliki riwayat tersendiri. Tagihan tanpa pembayaran dapat dihapus dari daftar; catatan pembatalannya tetap disimpan dan tagihan tidak dibuat ulang untuk periode yang sama.</div>
        </div>
    </div>

    @foreach ($charges as $charge)
        <div class="modal fade" id="paymentHistory{{ $charge->id }}" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog" role="document"><div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Riwayat Pembayaran {{ $charge->invoice_number }}</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
                <div class="modal-body">
                    @forelse ($charge->payments as $payment)
                        <div class="border-bottom pb-2 mb-2"><strong>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong><span class="float-right">{{ $payment->payment_date->format('d/m/Y') }}</span><small class="d-block text-muted">{{ $payment->payment_method }} · {{ $payment->reference ?: 'Tanpa referensi' }}</small>@if($payment->notes)<small>{{ $payment->notes }}</small>@endif</div>
                    @empty<p class="text-muted mb-0">Belum ada pembayaran.</p>@endforelse
                </div>
            </div></div>
        </div>
    @endforeach

    <div class="card card-outline card-secondary">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-history mr-2"></i>Riwayat Check-out Terakhir</h3></div>
        <div class="card-body p-0"><div class="table-responsive"><table class="table table-sm table-striped mb-0">
            <thead><tr><th>Peserta</th><th>Program</th><th>Masuk</th><th>Keluar</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($recentClosedStays as $closedStay)
                    <tr><td>{{ optional($closedStay->participant->user)->name ?? '-' }}</td><td>{{ optional(optional($closedStay->participantWaveProgram->waveProgram)->program)->name ?? '-' }}</td><td>{{ $closedStay->checked_in_at->format('d/m/Y') }}</td><td>{{ optional($closedStay->checked_out_at)->format('d/m/Y') ?? '-' }}</td><td><span class="badge badge-secondary">Tidak Aktif</span></td></tr>
                @empty<tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat check-out.</td></tr>@endforelse
            </tbody>
        </table></div></div>
    </div>

    {{-- Modal Check-in --}}
    <div class="modal fade" id="checkInModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg" role="document"><div class="modal-content">
        <form method="POST" action="{{ route('finance.dormitory.check-in') }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-sign-in-alt mr-2"></i>Check-in Peserta Asrama</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <div class="alert alert-info"><small>Hanya peserta yang sudah menerima penerapan biaya bertipe <strong>Berulang · Bulanan · Manajemen Asrama</strong> yang dapat check-in.</small></div>
                <div class="form-group"><label>Pilih Peserta dan Penerapan Biaya Asrama</label>
                    <select name="participant_fee_item_id" class="form-control" required><option value="">-- Pilih penerapan biaya peserta --</option>
                        @foreach ($availableFeeItems as $feeItem)
                            @php $participantName = optional(optional($feeItem->participantWaveProgram->participant)->user)->name ?? 'Nama tidak tersedia'; @endphp
                            <option value="{{ $feeItem->id }}">{{ $participantName }} — {{ $feeItem->fee_name }} — Rp {{ number_format((float) $feeItem->amount, 0, ',', '.') }}/bulan ({{ optional(optional($feeItem->participantWaveProgram->waveProgram)->program)->name ?? 'Program' }})</option>
                        @endforeach
                    </select>
                    @if ($availableFeeItems->isEmpty())<small class="text-danger d-block mt-1">Belum ada penerapan biaya Asrama yang tersedia, atau semua pesertanya sudah aktif menghuni asrama.</small>@endif
                </div>
                <div class="form-group"><label>Tanggal Masuk Asrama</label><input type="date" name="checked_in_at" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
                <div class="form-group"><label>Catatan (opsional)</label><textarea name="notes" class="form-control" rows="2" maxlength="2000" placeholder="Keterangan kamar atau catatan awal tinggal"></textarea></div>
                <div class="alert alert-warning mb-0"><small>Tarif mengikuti nominal Asrama yang diterapkan kepada peserta. Setiap bulan kalender yang beririsan dengan masa tinggal ditagih satu bulan penuh, termasuk bulan masuk dan bulan check-out.</small></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary" @disabled($availableFeeItems->isEmpty())><i class="fas fa-check mr-1"></i>Simpan Check-in</button></div>
        </form>
    </div></div></div>

    {{-- Modal Check-out --}}
    <div class="modal fade" id="checkOutModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog" role="document"><div class="modal-content">
        <form id="checkOutForm" method="POST" action="#">
            @csrf @method('PATCH')
            <div class="modal-header"><h5 class="modal-title">Check-out Penghuni</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body"><p>Catat tanggal keluar untuk <strong id="checkOutParticipantName"></strong>.</p>
                <div class="form-group"><label>Tanggal Keluar</label><input id="checkOutDate" type="date" name="checked_out_at" class="form-control" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required></div>
                <div class="form-group"><label>Catatan (opsional)</label><textarea name="notes" class="form-control" rows="2" placeholder="Catatan kepulangan / alasan keluar"></textarea></div>
                <div class="alert alert-info mb-0"><small>Tagihan bulan check-out tetap berlaku satu bulan penuh. Tagihan bulan setelah tanggal keluar tidak dibuat.</small></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-danger"><i class="fas fa-sign-out-alt mr-1"></i>Konfirmasi Check-out</button></div>
        </form>
    </div></div></div>

    {{-- Modal Pembayaran --}}
    <div class="modal fade" id="paymentModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog" role="document"><div class="modal-content">
        <form id="paymentForm" method="POST" action="#">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Catat Pembayaran Asrama</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body"><p class="mb-1"><strong id="paymentParticipantName"></strong></p><p class="text-muted" id="paymentInvoiceNumber"></p>
                <div class="form-group"><label>Tanggal Pembayaran</label><input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                <div class="form-group"><label>Nominal Pembayaran</label><input id="paymentAmount" type="number" name="amount" class="form-control" min="1" required></div>
                <div class="form-group"><label>Metode</label><select name="payment_method" class="form-control" required><option value="Transfer">Transfer</option><option value="Tunai">Tunai</option><option value="Online">Online</option></select></div>
                <div class="form-group"><label>Referensi (opsional)</label><input name="reference" class="form-control" maxlength="100" placeholder="Nomor bukti transfer"></div>
                <div class="form-group"><label>Catatan (opsional)</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-success"><i class="fas fa-save mr-1"></i>Simpan Pembayaran</button></div>
        </form>
    </div></div></div>
@stop

@section('js')
<script>
    $(function () {
        $('.js-checkout').on('click', function () {
            const button = $(this);
            $('#checkOutForm').attr('action', button.data('action'));
            $('#checkOutParticipantName').text(button.data('name'));
            $('#checkOutDate').attr('min', button.data('min-date')).val('{{ now()->toDateString() }}');
        });

        $('.js-payment').on('click', function () {
            const button = $(this);
            const remaining = Number(button.data('remaining'));
            $('#paymentForm').attr('action', button.data('action'));
            $('#paymentParticipantName').text(button.data('name'));
            $('#paymentInvoiceNumber').text(button.data('invoice') + ' · Sisa Rp ' + remaining.toLocaleString('id-ID'));
            $('#paymentAmount').attr('max', remaining).val(remaining);
        });
    });
</script>
@stop

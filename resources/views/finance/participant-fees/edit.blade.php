@extends('adminlte::page')

@section('title', 'Rincian Biaya Peserta')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-1"><i class="fas fa-user-edit text-primary mr-2"></i>Rincian Biaya Peserta</h1>
            <p class="text-muted mb-0">Kelola jenis tagihan dan nominal khusus untuk satu peserta.</p>
        </div>
        <a href="{{ route('finance.participant-fees.index', ['wave_program_id' => $registration->wave_program_id]) }}" class="btn btn-outline-secondary mt-2 mt-md-0">
            <i class="fas fa-arrow-left mr-1"></i>Kembali ke Daftar Peserta
        </a>
    </div>
@stop

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong><i class="fas fa-exclamation-triangle mr-1"></i>Periksa kembali data.</strong>
            <ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    <div class="card card-outline card-primary">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <small class="text-muted d-block">PESERTA</small>
                    <h4 class="mb-2">{{ optional($registration->participant->user)->name ?? 'Nama tidak tersedia' }}</h4>
                    <div><strong>Program:</strong> {{ $registration->waveProgram->program->name }}</div>
                    <div><strong>Gelombang:</strong> {{ $registration->waveProgram->wave->name }}</div>
                </div>
                <div class="col-md-6 mt-3 mt-md-0">
                    <small class="text-muted d-block">STATUS</small>
                    @if ($hasFinalInvoice)
                        <span class="badge badge-success px-2 py-1">Invoice Final</span>
                    @elseif ($hasClassroom)
                        <span class="badge badge-warning px-2 py-1">Sudah memiliki kelas / invoice draft</span>
                    @else
                        <span class="badge badge-secondary px-2 py-1">Belum ditempatkan di kelas</span>
                    @endif
                    <p class="text-muted mt-2 mb-0">{{ $hasClassroom ? 'Perubahan rincian akan langsung memperbarui invoice draft.' : 'Biaya akan disimpan pada pendaftaran. Invoice dibuat otomatis setelah peserta ditempatkan di kelas.' }}</p>
                </div>
            </div>
        </div>
    </div>

    @if ($hasFinalInvoice)
        <div class="alert alert-warning">
            <i class="fas fa-lock mr-1"></i><strong>Rincian dikunci.</strong> Pendaftaran ini sudah memiliki invoice final. Perubahan setelah finalisasi harus menggunakan mekanisme penyesuaian terpisah agar riwayat tagihan dan pembayaran tetap terlindungi.
        </div>
    @endif

    <div class="card card-outline card-success">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-receipt mr-2"></i>Rincian Tagihan Peserta</h3></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Jenis Tagihan</th>
                            <th>Sumber</th>
                            <th class="text-right">Nominal</th>
                            <th class="text-center">Wajib</th>
                            <th>Catatan</th>
                            <th class="text-center" style="width:230px">Aksi / Penyesuaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($registration->participantFeeItems->sortBy('id') as $item)
                            <tr>
                                <td colspan="5" class="p-2">
                                    @if ($hasFinalInvoice)
                                        <strong>{{ $item->fee_name }}</strong>
                                        <small class="text-muted d-block">{{ $item->feeType->name ?? 'Biaya khusus / data lama' }} · {{ $item->assignment_mode === 'group' ? 'Diterapkan kelompok' : 'Diterapkan individu' }}</small>
                                        @if ($item->notes)<small class="text-muted">{{ $item->notes }}</small>@endif
                                    @else
                                        <form id="update-fee-{{ $item->id }}" method="POST" action="{{ route('finance.participant-fee-items.update', $item) }}" class="form-row align-items-center">
                                            @csrf @method('PUT')
                                            <div class="col-lg-4 col-md-12 mb-1">
                                                <input type="text" name="fee_name" value="{{ $item->fee_name }}" class="form-control form-control-sm" maxlength="100" required aria-label="Nama tagihan">
                                            </div>
                                            <div class="col-lg-3 col-md-12 mb-1">
                                                <select name="fee_type_id" class="form-control form-control-sm" aria-label="Master jenis tagihan">
                                                    <option value="">Biaya khusus / tanpa katalog</option>
                                                    @foreach ($feeTypes as $feeType)
                                                        <option value="{{ $feeType->id }}" @selected($item->fee_type_id == $feeType->id)>
                                                            {{ $feeType->name }}{{ $feeType->is_active ? '' : ' (Nonaktif)' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-3 col-md-8 mb-1">
                                                <input type="number" name="amount" value="{{ $item->amount }}" class="form-control form-control-sm text-right" step="1000" required aria-label="Nominal tagihan">
                                            </div>
                                            <div class="col-lg-2 col-md-4 mb-1">
                                                <label class="mb-0 small"><input type="checkbox" name="is_required" value="1" @checked($item->is_required)> Wajib</label>
                                            </div>
                                            <div class="col-12 mt-1">
                                                <input type="text" name="notes" value="{{ $item->notes }}" class="form-control form-control-sm" placeholder="Catatan (opsional)">
                                                <small class="text-muted">{{ $item->assignment_mode === 'group' ? 'Diterapkan kelompok' : 'Diterapkan individu' }}</small>
                                            </div>
                                        </form>
                                    @endif
                                </td>
                                <td class="text-right align-middle">
                                    <strong>Rp {{ number_format($item->amount, 0, ',', '.') }}</strong>
                                    @unless ($hasFinalInvoice)
                                        <div class="btn-group btn-group-sm mt-2">
                                            <button type="submit" form="update-fee-{{ $item->id }}" class="btn btn-primary" title="Simpan perubahan"><i class="fas fa-save"></i></button>
                                            <form method="POST" action="{{ route('finance.participant-fee-items.destroy', $item) }}" onsubmit="return confirm('Hapus jenis tagihan ini dari peserta? Invoice draft akan dihitung ulang.')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </div>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada rincian biaya untuk peserta ini.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($registration->participantFeeItems->count())
                        <tfoot class="bg-light">
                            <tr><th colspan="5" class="text-right">Total Biaya</th><th class="text-right">Rp {{ number_format($registration->participantFeeItems->sum('amount'), 0, ',', '.') }}</th></tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    @unless ($hasFinalInvoice)
        <div class="row">
            <div class="col-lg-6">
                <div class="card card-outline card-primary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-graduation-cap mr-1"></i>Tambah Biaya Program</h3></div>
                    <div class="card-body">
                        @if ($programRates->count())
                            <form method="POST" action="{{ route('finance.participant-fees.store-program', $registration) }}" class="rate-form">
                                @csrf
                                <div class="form-group">
                                    <label>Jenis Tagihan</label>
                                    <select name="fee_setting_id" class="form-control rate-select" required>
                                        <option value="">-- Pilih biaya program --</option>
                                        @foreach ($programRates as $rate)
                                            <option value="{{ $rate->id }}" data-amount="{{ $rate->amount }}">{{ $rate->fee_name }} — Rp {{ number_format($rate->amount, 0, ',', '.') }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group"><label>Nominal untuk peserta ini</label><input type="number" name="amount" class="form-control rate-amount" min="0" step="1000" required></div>
                                <div class="form-group"><label>Catatan</label><input type="text" name="notes" class="form-control" maxlength="2000" placeholder="Opsional"></div>
                                <button class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Tambahkan ke Peserta</button>
                            </form>
                        @else
                            <p class="text-muted mb-0">Belum ada tarif program aktif yang diizinkan untuk penerapan individu.</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card card-outline card-warning">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-layer-group mr-1"></i>Tambah Biaya Gelombang</h3></div>
                    <div class="card-body">
                        @if ($isWaveFeeOwner && $waveRates->count())
                            <form method="POST" action="{{ route('finance.participant-fees.store-wave', $registration) }}" class="rate-form">
                                @csrf
                                <div class="form-group">
                                    <label>Jenis Tagihan</label>
                                    <select name="wave_fee_setting_id" class="form-control rate-select" required>
                                        <option value="">-- Pilih biaya gelombang --</option>
                                        @foreach ($waveRates as $rate)
                                            <option value="{{ $rate->id }}" data-amount="{{ $rate->amount }}">{{ $rate->fee_name }} — Rp {{ number_format($rate->amount, 0, ',', '.') }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group"><label>Nominal untuk peserta ini</label><input type="number" name="amount" class="form-control rate-amount" min="0" step="1000" required></div>
                                <div class="form-group"><label>Catatan</label><input type="text" name="notes" class="form-control" maxlength="2000" placeholder="Opsional"></div>
                                <button class="btn btn-warning"><i class="fas fa-plus mr-1"></i>Tambahkan ke Peserta</button>
                            </form>
                        @elseif (! $isWaveFeeOwner)
                            <div class="alert alert-info mb-0">Biaya gelombang dipusatkan pada pendaftaran program utama peserta di gelombang ini: <strong>{{ optional($waveFeeOwner->waveProgram->program)->name }}</strong>. Untuk mengubah biaya gelombang, buka <a href="{{ route('finance.participant-fees.edit', $waveFeeOwner) }}">rincian pendaftaran utama</a> tersebut.</div>
                        @else
                            <p class="text-muted mb-0">Belum ada tarif gelombang aktif yang diizinkan untuk penerapan individu.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-outline card-secondary">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-sliders-h mr-1"></i>Biaya Khusus / Diskon Individual</h3></div>
            <div class="card-body">
                <p class="text-muted">Gunakan untuk tagihan satu kali yang tidak terdapat pada tarif program/gelombang. Nominal negatif dapat digunakan untuk mencatat diskon.</p>
                <form method="POST" action="{{ route('finance.participant-fees.store-manual', $registration) }}" class="form-row align-items-end">
                    @csrf
                    <div class="form-group col-md-5"><label>Nama Tagihan / Penyesuaian</label><input type="text" name="fee_name" class="form-control" maxlength="100" required placeholder="Contoh: Diskon khusus peserta"></div>
                    <div class="form-group col-md-3"><label>Nominal (negatif = diskon)</label><input type="number" name="amount" class="form-control" step="1000" required placeholder="0"></div>
                    <div class="form-group col-md-2"><label>Catatan</label><input type="text" name="notes" class="form-control" maxlength="2000" placeholder="Opsional"></div>
                    <div class="form-group col-md-2"><button class="btn btn-secondary btn-block"><i class="fas fa-plus mr-1"></i>Tambah</button></div>
                </form>
            </div>
        </div>
    @endunless
@stop

@section('js')
    <script>
        $(function () {
            $('.rate-form').each(function () {
                const form = $(this);
                const select = form.find('.rate-select');
                const amount = form.find('.rate-amount');
                const updateAmount = function () {
                    const option = select.find(':selected');
                    if (option.length && option.data('amount') !== undefined && option.val()) {
                        amount.val(option.data('amount'));
                    }
                };
                select.on('change', updateAmount);
                updateAmount();
            });
        });
    </script>
@stop

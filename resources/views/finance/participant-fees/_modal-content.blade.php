<div class="modal-content">
    <div class="modal-header bg-primary">
        <div>
            <h5 class="modal-title mb-1">
                <i class="fas fa-receipt mr-2"></i>Rincian Biaya Peserta
            </h5>
            <div class="small text-white-50">
                {{ optional($registration->participant->user)->name ?? 'Nama tidak tersedia' }}
                <span class="mx-1">&bull;</span>
                {{ $registration->waveProgram->program->name }}
                <span class="mx-1">&bull;</span>
                {{ $registration->waveProgram->wave->name }}
            </div>
        </div>
        <button type="button" class="close text-white ml-3" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>

    <div class="modal-body fee-modal-body">
        <div class="modal-feedback" aria-live="polite"></div>

        <div class="row mb-3">
            <div class="col-md-7">
                <div class="border rounded p-3 h-100">
                    <small class="text-muted d-block">IDENTITAS PENDAFTARAN</small>
                    <div class="font-weight-bold">{{ optional($registration->participant->user)->name ?? 'Nama tidak tersedia' }}</div>
                    <div class="small text-muted mt-1">
                        Program: {{ $registration->waveProgram->program->name }}<br>
                        Gelombang: {{ $registration->waveProgram->wave->name }}
                    </div>
                </div>
            </div>
            <div class="col-md-5 mt-2 mt-md-0">
                <div class="border rounded p-3 h-100">
                    <small class="text-muted d-block">STATUS TAGIHAN</small>
                    @if ($hasFinalInvoice)
                        <span class="badge badge-success px-2 py-1"><i class="fas fa-lock mr-1"></i>Invoice Final</span>
                    @elseif ($hasClassroom)
                        <span class="badge badge-warning px-2 py-1">Invoice Draft / Sudah di kelas</span>
                    @else
                        <span class="badge badge-secondary px-2 py-1">Belum ditempatkan di kelas</span>
                    @endif
                    <div class="small text-muted mt-2">
                        {{ $hasClassroom ? 'Biaya sekali bayar akan memperbarui invoice draft. Biaya Asrama berulang dikelola terpisah dan tidak masuk invoice pendidikan.' : 'Biaya disimpan pada pendaftaran. Invoice pendidikan dibuat setelah peserta ditempatkan di kelas; biaya Asrama berulang dikelola terpisah.' }}
                    </div>
                </div>
            </div>
        </div>

        @if ($hasFinalInvoice)
            <div class="alert alert-warning py-2">
                <i class="fas fa-lock mr-1"></i>
                <strong>Invoice pendidikan sudah final.</strong> Item sekali bayar terkunci. Penerapan Asrama berulang tersedia melalui bagian terpisah dan tidak mengubah invoice final.
            </div>
        @endif

        <div class="card card-outline card-success mb-3">
            <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-list-ul mr-2"></i>Daftar Rincian Tagihan</h3>
                <div class="card-tools">
                    <span class="badge badge-light">{{ $registration->participantFeeItems->count() }} item</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="min-width:190px">Jenis Tagihan</th>
                                <th style="min-width:125px" class="text-right">Nominal</th>
                                <th class="text-center" style="width:70px">Wajib</th>
                                <th style="min-width:150px">Catatan</th>
                                @unless ($hasFinalInvoice)
                                    <th class="text-center" style="width:95px">Aksi</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($registration->participantFeeItems->sortBy('id') as $item)
                                <tr>
                                    <td>
                                        @if ($hasFinalInvoice)
                                            <strong>{{ $item->fee_name }}</strong>
                                            <small class="d-block text-muted">{{ $item->feeType->name ?? 'Biaya khusus / data lama' }}</small>
                                            @if ($item->feeType && $item->feeType->isDormitoryRecurring())
                                                <span class="badge badge-info mt-1">Berulang · Bulanan · Manajemen Asrama</span>
                                            @endif
                                        @else
                                            <form id="update-fee-{{ $item->id }}" method="POST" action="{{ route('finance.participant-fee-items.update', $item) }}" data-modal-ajax="true">
                                                @csrf
                                                @method('PUT')
                                                <input type="text" name="fee_name" value="{{ $item->fee_name }}" class="form-control form-control-sm mb-1" maxlength="100" required aria-label="Nama tagihan">
                                                <select name="fee_type_id" class="form-control form-control-sm" aria-label="Katalog jenis tagihan">
                                                    <option value="">Biaya khusus / tanpa katalog</option>
                                                    @foreach ($feeTypes as $feeType)
                                                        <option value="{{ $feeType->id }}" @selected($item->fee_type_id == $feeType->id)>
                                                            {{ $feeType->name }}{{ $feeType->isDormitoryRecurring() ? ' (Berulang/Bulanan - Asrama)' : '' }}{{ $feeType->is_active ? '' : ' (Nonaktif)' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </form>
                                            <small class="text-muted">{{ $item->assignment_mode === 'group' ? 'Diterapkan kelompok' : 'Diterapkan individu' }}</small>
                                            @if ($item->feeType && $item->feeType->isDormitoryRecurring())
                                                <span class="badge badge-info mt-1">Berulang · Bulanan · Manajemen Asrama</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="text-right align-middle">
                                        @if ($hasFinalInvoice)
                                            <strong>Rp {{ number_format($item->amount, 0, ',', '.') }}</strong>
                                        @else
                                            <input type="number" form="update-fee-{{ $item->id }}" name="amount" value="{{ $item->amount }}" class="form-control form-control-sm text-right" step="1000" required aria-label="Nominal tagihan">
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        @if ($hasFinalInvoice)
                                            @if ($item->is_required)<span class="badge badge-info">Ya</span>@else<span class="text-muted">Tidak</span>@endif
                                        @else
                                            <input type="checkbox" form="update-fee-{{ $item->id }}" name="is_required" value="1" @checked($item->is_required) aria-label="Wajib ditagihkan">
                                        @endif
                                    </td>
                                    <td class="align-middle">
                                        @if ($hasFinalInvoice)
                                            {{ $item->notes ?: '-' }}
                                        @else
                                            <input type="text" form="update-fee-{{ $item->id }}" name="notes" value="{{ $item->notes }}" class="form-control form-control-sm" maxlength="2000" placeholder="Catatan (opsional)">
                                        @endif
                                    </td>
                                    @unless ($hasFinalInvoice)
                                        <td class="text-center align-middle">
                                            <div class="btn-group btn-group-sm">
                                                <button type="submit" form="update-fee-{{ $item->id }}" class="btn btn-primary" title="Simpan perubahan">
                                                    <i class="fas fa-save"></i>
                                                </button>
                                                <form method="POST" action="{{ route('finance.participant-fee-items.destroy', $item) }}" data-modal-ajax="true" data-confirm="Hapus jenis tagihan ini dari peserta? Invoice draft akan dihitung ulang.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $hasFinalInvoice ? 4 : 5 }}" class="text-center text-muted py-4">
                                        <i class="fas fa-receipt fa-2x d-block mb-2"></i>
                                        Belum ada rincian biaya untuk peserta ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($registration->participantFeeItems->count())
                            <tfoot class="bg-light">
                                <tr>
                                    <th colspan="{{ $hasFinalInvoice ? 1 : 1 }}" class="text-right">Total rincian diterapkan (termasuk biaya berulang)</th>
                                    <th class="text-right">Rp {{ number_format($registration->participantFeeItems->sum('amount'), 0, ',', '.') }}</th>
                                    <th colspan="{{ $hasFinalInvoice ? 2 : 3 }}"></th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        @unless ($hasFinalInvoice)
            <div class="row">
                <div class="col-lg-6">
                    <div class="card card-outline card-primary h-100">
                        <div class="card-header py-2">
                            <h3 class="card-title"><i class="fas fa-graduation-cap mr-1"></i>Tambah Biaya Program</h3>
                        </div>
                        <div class="card-body">
                            @if ($programRates->count())
                                <form method="POST" action="{{ route('finance.participant-fees.store-program', $registration) }}" class="rate-form" data-modal-ajax="true">
                                    @csrf
                                    <div class="form-group">
                                        <label>Jenis Tagihan</label>
                                        <select name="fee_setting_id" class="form-control rate-select" required>
                                            <option value="">-- Pilih biaya program --</option>
                                            @foreach ($programRates as $rate)
                                                <option value="{{ $rate->id }}" data-amount="{{ $rate->amount }}">{{ $rate->fee_name }}{{ $rate->feeType?->isDormitoryRecurring() ? ' (Berulang/Bulanan - Asrama)' : '' }} — Rp {{ number_format($rate->amount, 0, ',', '.') }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Nominal untuk peserta ini</label>
                                        <input type="number" name="amount" class="form-control rate-amount" min="0" step="1000" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <input type="text" name="notes" class="form-control" maxlength="2000" placeholder="Opsional">
                                    </div>
                                    <button class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Tambahkan</button>
                                </form>
                            @else
                                <p class="text-muted mb-0">Belum ada tarif program aktif yang diizinkan untuk penerapan individu.</p>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card card-outline card-warning h-100">
                        <div class="card-header py-2">
                            <h3 class="card-title"><i class="fas fa-layer-group mr-1"></i>Tambah Biaya Gelombang</h3>
                        </div>
                        <div class="card-body">
                            @if ($isWaveFeeOwner && $waveRates->count())
                                <form method="POST" action="{{ route('finance.participant-fees.store-wave', $registration) }}" class="rate-form" data-modal-ajax="true">
                                    @csrf
                                    <div class="form-group">
                                        <label>Jenis Tagihan</label>
                                        <select name="wave_fee_setting_id" class="form-control rate-select" required>
                                            <option value="">-- Pilih biaya gelombang --</option>
                                            @foreach ($waveRates as $rate)
                                                <option value="{{ $rate->id }}" data-amount="{{ $rate->amount }}">{{ $rate->fee_name }}{{ $rate->feeType?->isDormitoryRecurring() ? ' (Berulang/Bulanan - Asrama)' : '' }} — Rp {{ number_format($rate->amount, 0, ',', '.') }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Nominal untuk peserta ini</label>
                                        <input type="number" name="amount" class="form-control rate-amount" min="0" step="1000" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <input type="text" name="notes" class="form-control" maxlength="2000" placeholder="Opsional">
                                    </div>
                                    <button class="btn btn-warning"><i class="fas fa-plus mr-1"></i>Tambahkan</button>
                                </form>
                            @elseif (! $isWaveFeeOwner)
                                <div class="alert alert-info mb-0">
                                    Biaya gelombang dipusatkan pada pendaftaran program utama peserta: <strong>{{ optional($waveFeeOwner->waveProgram->program)->name }}</strong>.
                                    <a href="{{ route('finance.participant-fees.edit', $waveFeeOwner) }}" class="js-open-participant-fee-modal">Buka rincian pendaftaran utama</a>.
                                </div>
                            @else
                                <p class="text-muted mb-0">Belum ada tarif gelombang aktif yang diizinkan untuk penerapan individu.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-outline card-secondary mb-0">
                <div class="card-header py-2">
                    <h3 class="card-title"><i class="fas fa-sliders-h mr-1"></i>Biaya Khusus / Diskon Individual</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small">Gunakan untuk tagihan satu kali yang tidak terdapat pada tarif program/gelombang. Nominal negatif dapat digunakan untuk mencatat diskon.</p>
                    <form method="POST" action="{{ route('finance.participant-fees.store-manual', $registration) }}" class="form-row align-items-end" data-modal-ajax="true">
                        @csrf
                        <div class="form-group col-md-5">
                            <label>Nama Tagihan / Penyesuaian</label>
                            <input type="text" name="fee_name" class="form-control" maxlength="100" required placeholder="Contoh: Diskon khusus peserta">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Nominal (negatif = diskon)</label>
                            <input type="number" name="amount" class="form-control" step="1000" required placeholder="0">
                        </div>
                        <div class="form-group col-md-2">
                            <label>Catatan</label>
                            <input type="text" name="notes" class="form-control" maxlength="2000" placeholder="Opsional">
                        </div>
                        <div class="form-group col-md-2">
                            <button class="btn btn-secondary btn-block"><i class="fas fa-plus mr-1"></i>Tambah</button>
                        </div>
                    </form>
                </div>
            </div>
        @endunless

        @if ($hasFinalInvoice)
            <div class="card card-outline card-info mt-3 mb-0">
                <div class="card-header py-2">
                    <h3 class="card-title"><i class="fas fa-bed mr-1"></i>Penerapan Biaya Asrama Berulang</h3>
                </div>
                <div class="card-body">
                    <p class="small text-muted">Invoice pendidikan peserta sudah final. Hanya jenis tagihan yang dikonfigurasi sebagai Berulang · Bulanan · Manajemen Asrama yang dapat diterapkan dari bagian ini. Tagihan ini tidak ditambahkan ke invoice pendidikan.</p>
                    <div class="row">
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('finance.participant-fees.store-program', $registration) }}" class="rate-form" data-modal-ajax="true">
                                @csrf
                                <div class="form-group">
                                    <label>Tarif Asrama Program</label>
                                    <select name="fee_setting_id" class="form-control rate-select" required>
                                        <option value="">-- Pilih tarif Asrama --</option>
                                        @foreach ($dormitoryProgramRates as $rate)
                                            <option value="{{ $rate->id }}" data-amount="{{ $rate->amount }}">{{ $rate->fee_name }} — Rp {{ number_format($rate->amount, 0, ',', '.') }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group"><label>Tarif bulanan peserta ini</label><input type="number" name="amount" class="form-control rate-amount" min="0" step="1000" required></div>
                                <div class="form-group"><label>Catatan</label><input type="text" name="notes" class="form-control" maxlength="2000" placeholder="Opsional"></div>
                                <button class="btn btn-info" {{ $dormitoryProgramRates->isEmpty() ? 'disabled' : '' }}><i class="fas fa-plus mr-1"></i>Terapkan Biaya Asrama</button>
                            </form>
                        </div>
                        <div class="col-lg-6">
                            @if (! $isWaveFeeOwner)
                                <div class="alert alert-info mb-0">
                                    Tarif Asrama dengan cakupan Gelombang dikelola pada pendaftaran program utama peserta.
                                    <a href="{{ route('finance.participant-fees.edit', $waveFeeOwner) }}" class="js-open-participant-fee-modal">Buka pendaftaran utama</a>.
                                </div>
                            @elseif ($dormitoryWaveRates->isNotEmpty())
                                <form method="POST" action="{{ route('finance.participant-fees.store-wave', $registration) }}" class="rate-form" data-modal-ajax="true">
                                    @csrf
                                    <div class="form-group">
                                        <label>Tarif Asrama Gelombang</label>
                                        <select name="wave_fee_setting_id" class="form-control rate-select" required>
                                            <option value="">-- Pilih tarif Asrama --</option>
                                            @foreach ($dormitoryWaveRates as $rate)
                                                <option value="{{ $rate->id }}" data-amount="{{ $rate->amount }}">{{ $rate->fee_name }} — Rp {{ number_format($rate->amount, 0, ',', '.') }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group"><label>Tarif bulanan peserta ini</label><input type="number" name="amount" class="form-control rate-amount" min="0" step="1000" required></div>
                                    <div class="form-group"><label>Catatan</label><input type="text" name="notes" class="form-control" maxlength="2000" placeholder="Opsional"></div>
                                    <button class="btn btn-info"><i class="fas fa-plus mr-1"></i>Terapkan Biaya Asrama</button>
                                </form>
                            @else
                                <div class="alert alert-light border mb-0">Tidak ada tarif Asrama gelombang yang dapat diterapkan pada pendaftaran ini.</div>
                            @endif
                        </div>
                    </div>
                    @if ($dormitoryProgramRates->isEmpty() && $dormitoryWaveRates->isEmpty())
                        <div class="alert alert-warning mt-2 mb-0">Belum ada tarif yang disiapkan sebagai tagihan Berulang · Bulanan · Manajemen Asrama. Atur jenis tagihannya di Pengaturan Biaya terlebih dahulu.</div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <div class="modal-footer justify-content-between">
        <small class="text-muted">Total rincian diterapkan: <strong>Rp {{ number_format($registration->participantFeeItems->sum('amount'), 0, ',', '.') }}</strong></small>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
    </div>
</div>

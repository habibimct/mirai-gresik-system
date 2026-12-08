<div class="card card-info card-outline mb-4">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-tags mr-2"></i>
            Katalog Jenis Tagihan
        </h3>
        <div class="card-tools">
            <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalCreateFeeType">
                <i class="fas fa-plus mr-1"></i> Tambah Jenis Tagihan
            </button>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted mb-3">
            Katalog ini menyimpan nama dan nominal standar. Setelah jenis tagihan dibuat, atur tarifnya pada gelombang atau program di bawah.
            Jenis yang dinonaktifkan tetap tersimpan untuk menjaga riwayat, tetapi tidak dapat dipilih untuk penerapan baru.
            Tagihan berulang Bulanan yang dikelola Manajemen Asrama tidak dimasukkan ke invoice pendidikan satu kali.
        </p>

        <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0">
                <thead class="thead-light">
                    <tr>
                        <th width="55" class="text-center">No.</th>
                        <th>Jenis Tagihan</th>
                        <th class="text-right">Nominal Standar</th>
                        <th>Cakupan</th>
                        <th>Penerapan</th>
                        <th>Pola Tagihan</th>
                        <th class="text-center">Wajib</th>
                        <th class="text-center">Status</th>
                        <th width="125" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($feeTypes as $feeType)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                <strong>{{ $feeType->name }}</strong>
                                @if ($feeType->sort_order > 0)
                                    <small class="text-muted d-block">Urutan: {{ $feeType->sort_order }}</small>
                                @endif
                            </td>
                            <td class="text-right font-weight-bold">Rp {{ number_format($feeType->default_amount, 0, ',', '.') }}</td>
                            <td>
                                @switch($feeType->charge_scope)
                                    @case('wave') Gelombang @break
                                    @case('program') Program @break
                                    @default Gelombang & Program
                                @endswitch
                            </td>
                            <td>
                                @switch($feeType->assignment_mode)
                                    @case('group') Kelompok @break
                                    @case('individual') Individu @break
                                    @default Kelompok & Individu
                                @endswitch
                            </td>
                            <td>
                                @if ($feeType->billing_type === 'recurring' && $feeType->billing_cycle === 'monthly' && $feeType->managed_by === 'dormitory')
                                    <span class="badge badge-info">Berulang · Bulanan</span>
                                    <small class="d-block text-muted">Manajemen Asrama</small>
                                @else
                                    <span class="badge badge-light">Sekali Bayar</span>
                                    <small class="d-block text-muted">Keuangan</small>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($feeType->is_required)
                                    <span class="badge badge-primary">Ya</span>
                                @else
                                    <span class="badge badge-light">Tidak</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($feeType->is_active)
                                    <span class="badge badge-success">Aktif</span>
                                @else
                                    <span class="badge badge-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                <button type="button" class="btn btn-warning btn-xs" data-toggle="modal"
                                    data-target="#modalEditFeeType{{ $feeType->id }}" title="Edit jenis tagihan">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="{{ route('finance.fee-types.toggle-active', $feeType) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-{{ $feeType->is_active ? 'secondary' : 'success' }} btn-xs"
                                        title="{{ $feeType->is_active ? 'Nonaktifkan' : 'Aktifkan kembali' }}"
                                        onclick="return confirm('Anda yakin ingin mengubah status jenis tagihan ini?')">
                                        <i class="fas fa-{{ $feeType->is_active ? 'ban' : 'check' }}"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                Belum ada jenis tagihan. Klik Tambah Jenis Tagihan untuk membuat katalog pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<x-adminlte-modal id="modalCreateFeeType" title="Tambah Jenis Tagihan" theme="info" icon="fas fa-plus">
    <form id="createFeeTypeForm" action="{{ route('finance.fee-types.store') }}" method="POST">
        @csrf
        <div class="form-group">
            <label>Nama Jenis Tagihan</label>
            <input type="text" name="name" class="form-control" maxlength="100" placeholder="Contoh: Seragam, Modul, Visa" required>
        </div>
        <div class="form-group">
            <label>Nominal Standar (Rp)</label>
            <input type="number" name="default_amount" class="form-control" min="0" step="1000" value="0" required>
            <small class="text-muted">Nominal ini menjadi nilai awal saat tarif dipasang pada gelombang/program.</small>
        </div>
        <div class="form-group">
            <label>Cakupan Biaya</label>
            <select name="charge_scope" class="form-control" required>
                <option value="both">Gelombang dan Program</option>
                <option value="wave">Gelombang saja</option>
                <option value="program">Program saja</option>
            </select>
        </div>
        <div class="form-group">
            <label>Metode Penerapan</label>
            <select name="assignment_mode" class="form-control" required>
                <option value="both">Kelompok dan Individu</option>
                <option value="group">Kelompok saja</option>
                <option value="individual">Individu saja</option>
            </select>
        </div>
        <div class="form-group">
            <label>Pola Tagihan</label>
            <select name="billing_type" class="form-control fee-billing-type" required>
                <option value="one_time" selected>Sekali Bayar</option>
                <option value="recurring">Berulang</option>
            </select>
            <small class="form-text text-muted">Pilih Berulang untuk jenis biaya yang ditagihkan berkala, bukan sebagai tagihan pendidikan satu kali.</small>
        </div>
        <div class="form-row align-items-end">
            <div class="form-group col-md-6 fee-recurring-cycle">
                <label>Periode Tagihan <small class="text-muted">(digunakan jika pola Berulang)</small></label>
                <select name="billing_cycle" class="form-control">
                    <option value="">-- Pilih Periode --</option>
                    <option value="monthly">Bulanan</option>
                </select>
            </div>
            <div class="form-group col-md-6">
                <label>Pengelola Tagihan</label>
                <select name="managed_by" class="form-control fee-managed-by" required>
                    <option value="finance" selected>Keuangan</option>
                    <option value="dormitory">Manajemen Asrama</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Urutan Tampilan</label>
            <input type="number" name="sort_order" class="form-control" min="0" value="0">
        </div>
        <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="createFeeTypeRequired" name="is_required" value="1">
            <label class="custom-control-label" for="createFeeTypeRequired">Tandai sebagai biaya wajib</label>
        </div>
    </form>
    <x-slot name="footerSlot">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="submit" form="createFeeTypeForm" class="btn btn-info"><i class="fas fa-save mr-1"></i>Simpan</button>
    </x-slot>
</x-adminlte-modal>

@foreach ($feeTypes as $feeType)
    <x-adminlte-modal id="modalEditFeeType{{ $feeType->id }}" title="Edit Jenis Tagihan" theme="warning" icon="fas fa-edit">
        <form id="editFeeTypeForm{{ $feeType->id }}" action="{{ route('finance.fee-types.update', $feeType) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="form-group">
                <label>Nama Jenis Tagihan</label>
                <input type="text" name="name" class="form-control" maxlength="100" value="{{ $feeType->name }}" required>
            </div>
            <div class="form-group">
                <label>Nominal Standar (Rp)</label>
                <input type="number" name="default_amount" class="form-control" min="0" step="1000" value="{{ $feeType->default_amount }}" required>
            </div>
            <div class="form-group">
                <label>Cakupan Biaya</label>
                <select name="charge_scope" class="form-control" required>
                    <option value="both" @selected($feeType->charge_scope === 'both')>Gelombang dan Program</option>
                    <option value="wave" @selected($feeType->charge_scope === 'wave')>Gelombang saja</option>
                    <option value="program" @selected($feeType->charge_scope === 'program')>Program saja</option>
                </select>
            </div>
            <div class="form-group">
                <label>Metode Penerapan</label>
                <select name="assignment_mode" class="form-control" required>
                    <option value="both" @selected($feeType->assignment_mode === 'both')>Kelompok dan Individu</option>
                    <option value="group" @selected($feeType->assignment_mode === 'group')>Kelompok saja</option>
                    <option value="individual" @selected($feeType->assignment_mode === 'individual')>Individu saja</option>
                </select>
            </div>
            <div class="form-group">
                <label>Pola Tagihan</label>
                <select name="billing_type" class="form-control fee-billing-type" required>
                    <option value="one_time" @selected($feeType->billing_type === 'one_time')>Sekali Bayar</option>
                    <option value="recurring" @selected($feeType->billing_type === 'recurring')>Berulang</option>
                </select>
                <small class="form-text text-muted">Pola ini menentukan apakah item masuk invoice pendidikan biasa atau ditangani terpisah oleh modul.</small>
            </div>
            <div class="form-row align-items-end">
                <div class="form-group col-md-6 fee-recurring-cycle">
                    <label>Periode Tagihan <small class="text-muted">(digunakan jika pola Berulang)</small></label>
                    <select name="billing_cycle" class="form-control">
                        <option value="">-- Pilih Periode --</option>
                        <option value="monthly" @selected($feeType->billing_cycle === 'monthly')>Bulanan</option>
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label>Pengelola Tagihan</label>
                    <select name="managed_by" class="form-control fee-managed-by" required>
                        <option value="finance" @selected($feeType->managed_by === 'finance')>Keuangan</option>
                        <option value="dormitory" @selected($feeType->managed_by === 'dormitory')>Manajemen Asrama</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Urutan Tampilan</label>
                <input type="number" name="sort_order" class="form-control" min="0" value="{{ $feeType->sort_order }}">
            </div>
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="editFeeTypeRequired{{ $feeType->id }}" name="is_required" value="1" @checked($feeType->is_required)>
                <label class="custom-control-label" for="editFeeTypeRequired{{ $feeType->id }}">Tandai sebagai biaya wajib</label>
            </div>
        </form>
        <x-slot name="footerSlot">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            <button type="submit" form="editFeeTypeForm{{ $feeType->id }}" class="btn btn-warning"><i class="fas fa-save mr-1"></i>Simpan Perubahan</button>
        </x-slot>
    </x-adminlte-modal>
@endforeach


@extends('adminlte::page')

@section('title', 'Penerapan Biaya Peserta')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-1"><i class="fas fa-users-cog text-primary mr-2"></i>Penerapan Biaya Peserta</h1>
            <p class="text-muted mb-0">Terapkan biaya ke beberapa peserta sekaligus, lalu sesuaikan nominal setiap peserta secara mandiri.</p>
        </div>
        <a href="{{ route('finance.participant-invoices.index') }}" class="btn btn-outline-secondary mt-2 mt-md-0">
            <i class="fas fa-file-invoice-dollar mr-1"></i> Daftar Invoice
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
            <strong><i class="fas fa-exclamation-triangle mr-1"></i>Periksa kembali data penerapan biaya.</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-filter mr-2"></i>Pilih Gelombang dan Program</h3></div>
        <div class="card-body">
            <form method="GET" action="{{ route('finance.participant-fees.index') }}">
                <div class="form-row align-items-end">
                    <div class="col-md-9">
                        <label for="wave_program_id">Kombinasi Program / Gelombang</label>
                        <select name="wave_program_id" id="wave_program_id" class="form-control" required>
                            <option value="">-- Pilih Program dan Gelombang --</option>
                            @foreach ($wavePrograms as $waveProgram)
                                <option value="{{ $waveProgram->id }}" @selected(optional($selectedWaveProgram)->id == $waveProgram->id)>
                                    {{ $waveProgram->wave->name }} — {{ $waveProgram->program->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mt-2 mt-md-0">
                        <button class="btn btn-primary btn-block"><i class="fas fa-search mr-1"></i>Tampilkan Peserta</button>
                    </div>
                </div>
                <small class="text-muted d-block mt-2">Pilih kombinasi program dan gelombang untuk menampilkan peserta yang terdaftar.</small>
            </form>
        </div>
    </div>

    @if ($selectedWaveProgram)
        <div class="row">
            <div class="col-md-6">
                <div class="small-box bg-primary">
                    <div class="inner"><h3>{{ $registrations->count() }}</h3><p>Peserta Terdaftar</p></div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="small-box bg-success">
                    <div class="inner"><h3>{{ $registrations->filter(fn ($row) => $row->participantFeeItems->count() > 0)->count() }}</h3><p>Peserta Sudah Memiliki Rincian Biaya</p></div>
                    <div class="icon"><i class="fas fa-receipt"></i></div>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('finance.participant-fees.apply-group') }}" id="groupFeeForm">
            @csrf
            <input type="hidden" name="wave_program_id" value="{{ $selectedWaveProgram->id }}">

            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-layer-group mr-2"></i>Penerapan Biaya Secara Kelompok</h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info py-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Pilih peserta dan jenis tagihan. Sistem membuat satu rincian biaya untuk setiap peserta yang dipilih. Nominal masing-masing peserta tetap dapat diedit setelah penerapan. Jenis Berulang · Bulanan · Manajemen Asrama disimpan sebagai penanda penghuni dan tidak masuk invoice pendidikan satu kali.
                    </div>
                    <div class="form-row">
                        <div class="form-group col-lg-6">
                            <label for="fee_setting_ids">Jenis Tagihan Program</label>
                            <select name="fee_setting_ids[]" id="fee_setting_ids" class="form-control" multiple size="5">
                                @forelse ($programRates as $rate)
                                    <option value="{{ $rate->id }}">
                                        {{ $rate->fee_name }}{{ $rate->feeType?->isDormitoryRecurring() ? ' (Berulang/Bulanan - Asrama)' : '' }} — Rp {{ number_format($rate->amount, 0, ',', '.') }}
                                    </option>
                                @empty
                                    <option value="" disabled>Belum ada tarif program yang dapat diterapkan secara kelompok.</option>
                                @endforelse
                            </select>
                            <small class="text-muted">Tekan Ctrl (Windows) untuk memilih lebih dari satu jenis tagihan.</small>
                        </div>
                        <div class="form-group col-lg-6">
                            <label for="wave_fee_setting_ids">Jenis Tagihan Gelombang</label>
                            <select name="wave_fee_setting_ids[]" id="wave_fee_setting_ids" class="form-control" multiple size="5">
                                @forelse ($waveRates as $rate)
                                    <option value="{{ $rate->id }}">
                                        {{ $rate->fee_name }}{{ $rate->feeType?->isDormitoryRecurring() ? ' (Berulang/Bulanan - Asrama)' : '' }} — Rp {{ number_format($rate->amount, 0, ',', '.') }}
                                    </option>
                                @empty
                                    <option value="" disabled>Belum ada tarif gelombang yang dapat diterapkan secara kelompok.</option>
                                @endforelse
                            </select>
                            <small class="text-muted">Biaya gelombang diberikan satu kali per peserta, melalui pendaftaran program utama peserta pada gelombang tersebut.</small>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                        <strong><i class="fas fa-users mr-1"></i>Pilih Peserta Penerima Tagihan</strong>
                        <div class="mt-2 mt-md-0">
                            <button type="button" class="btn btn-xs btn-outline-primary" id="selectAllParticipants">Pilih Semua</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="clearParticipants">Batalkan Pilihan</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover table-bordered mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th class="text-center" style="width:45px">Pilih</th>
                                    <th>Nama Peserta</th>
                                    <th>Kelas</th>
                                    <th class="text-center">Rincian Biaya</th>
                                    <th class="text-center">Invoice</th>
                                    <th class="text-center">Kelola</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($registrations as $registration)
                                    <tr data-registration-row="{{ $registration->id }}">
                                        <td class="text-center align-middle">
                                            @if ($registration->has_final_invoice)
                                                <i class="fas fa-lock text-secondary" title="Invoice final"></i>
                                            @else
                                                <input type="checkbox" class="participant-check" name="participant_wave_program_ids[]" value="{{ $registration->id }}">
                                            @endif
                                        </td>
                                        <td class="align-middle">
                                            <strong>{{ optional($registration->participant->user)->name ?? 'Nama tidak tersedia' }}</strong>
                                            @if ($registration->has_final_invoice)
                                                <small class="d-block text-muted">Invoice pendidikan final; biaya Asrama berulang tetap dapat diterapkan secara terpisah.</small>
                                            @endif
                                        </td>
                                        <td class="align-middle">{{ $registration->classroom_name ?: 'Belum ditempatkan di kelas' }}</td>
                                        <td class="text-center align-middle">
                                            <span class="badge badge-light fee-item-count" data-fee-count>{{ $registration->participantFeeItems->count() }}</span>
                                        </td>
                                        <td class="text-center align-middle">
                                            @if ($registration->has_final_invoice)
                                                <span class="badge badge-success">Final</span>
                                            @elseif ($registration->invoice_record)
                                                <span class="badge badge-warning">Draft</span>
                                            @else
                                                <span class="badge badge-secondary">Belum Ada</span>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">
                                            <a href="{{ route('finance.participant-fees.edit', $registration) }}"
                                               class="btn btn-xs btn-outline-primary js-open-participant-fee-modal"
                                               title="Lihat dan edit rincian biaya tanpa meninggalkan halaman">
                                                <i class="fas fa-edit mr-1"></i>Rincian / Edit
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada peserta pada kombinasi program dan gelombang ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if ($registrations->count())
                    <div class="card-footer text-right">
                        <button type="submit" class="btn btn-success" onclick="return confirm('Terapkan jenis tagihan yang dipilih kepada seluruh peserta yang dicentang?')">
                            <i class="fas fa-check mr-1"></i>Terapkan Biaya ke Peserta Terpilih
                        </button>
                    </div>
                @endif
            </div>
        </form>
    @else
        <div class="card card-body text-center text-muted py-5">
            <i class="fas fa-users fa-3x mb-3"></i>
            <h5>Pilih program dan gelombang terlebih dahulu</h5>
            <p class="mb-0">Setelah dipilih, daftar peserta dan pilihan jenis tagihan akan ditampilkan di sini.</p>
        </div>
    @endif

    {{-- Modal rincian biaya peserta: konten dimuat melalui AJAX dari route edit yang sama. --}}
    <div class="modal fade" id="participantFeeModal" tabindex="-1" role="dialog" aria-labelledby="participantFeeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-body text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-2x text-primary mb-3"></i>
                    <div class="text-muted">Memuat rincian biaya peserta...</div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        #participantFeeModal .fee-modal-body {
            max-height: calc(100vh - 190px);
            overflow-y: auto;
        }
        #participantFeeModal .modal-header .small {
            line-height: 1.5;
        }
        #participantFeeModal .table td,
        #participantFeeModal .table th {
            vertical-align: middle;
        }
    </style>
@stop

@section('js')
    <script>
        $(function () {
            const feeModal = $('#participantFeeModal');
            const feeModalDialog = feeModal.find('.modal-dialog');

            $('#selectAllParticipants').on('click', function () {
                $('.participant-check').prop('checked', true);
            });

            $('#clearParticipants').on('click', function () {
                $('.participant-check').prop('checked', false);
            });

            function loadingContent() {
                return '<div class="modal-content"><div class="modal-body text-center py-5">' +
                    '<i class="fas fa-spinner fa-spin fa-2x text-primary mb-3"></i>' +
                    '<div class="text-muted">Memuat rincian biaya peserta...</div></div></div>';
            }

            function showModalError(message) {
                const content = feeModal.find('.modal-content');
                let feedback = content.find('.modal-feedback');
                if (!feedback.length) {
                    content.find('.modal-body').prepend('<div class="modal-feedback"></div>');
                    feedback = content.find('.modal-feedback');
                }
                feedback.html('');
                const alert = $('<div>', { class: 'alert alert-danger alert-dismissible fade show' });
                alert.append($('<strong>').text('Tidak dapat memproses permintaan.'));
                alert.append($('<div>').text(message));
                alert.append('<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>');
                feedback.append(alert);
            }

            function showValidationErrors(errors) {
                const content = feeModal.find('.modal-content');
                let feedback = content.find('.modal-feedback');
                if (!feedback.length) {
                    content.find('.modal-body').prepend('<div class="modal-feedback"></div>');
                    feedback = content.find('.modal-feedback');
                }
                feedback.html('');
                const alert = $('<div>', { class: 'alert alert-danger alert-dismissible fade show' });
                alert.append($('<strong>').text('Periksa kembali data yang diisi.'));
                const list = $('<ul>', { class: 'mb-0 mt-2' });
                $.each(errors || {}, function (_, messages) {
                    $.each(messages, function (_, message) {
                        list.append($('<li>').text(message));
                    });
                });
                alert.append(list);
                alert.append('<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>');
                feedback.append(alert);
            }

            function openFeeModal(url, successMessage) {
                feeModalDialog.html(loadingContent());
                feeModal.data('edit-url', url);
                feeModal.modal('show');

                $.ajax({
                    url: url,
                    type: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).done(function (html) {
                    feeModalDialog.html(html);
                    if (successMessage) {
                        const alert = $('<div>', { class: 'alert alert-success alert-dismissible fade show' });
                        alert.append($('<i>', { class: 'fas fa-check-circle mr-1' }));
                        alert.append(document.createTextNode(successMessage));
                        alert.append('<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>');
                        feeModal.find('.modal-feedback').append(alert);
                    }
                }).fail(function (xhr) {
                    feeModalDialog.html('<div class="modal-content"><div class="modal-header bg-danger text-white">' +
                        '<h5 class="modal-title">Gagal memuat rincian</h5>' +
                        '<button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>' +
                        '<div class="modal-body"><p class="mb-0">' +
                        (xhr.status === 404 ? 'Data pendaftaran peserta tidak ditemukan.' : 'Terjadi kendala saat memuat rincian biaya. Silakan coba kembali.') +
                        '</p></div></div>');
                });
            }

            $(document).on('click', '.js-open-participant-fee-modal', function (event) {
                event.preventDefault();
                openFeeModal($(this).attr('href'));
            });

            // Isi nominal awal mengikuti tarif master, tetapi tetap bisa disesuaikan.
            $(document).on('change', '#participantFeeModal .rate-select', function () {
                const option = $(this).find(':selected');
                const amount = $(this).closest('form').find('.rate-amount');
                if (option.val() && option.data('amount') !== undefined) {
                    amount.val(option.data('amount'));
                }
            });

            // Seluruh proses tambah, edit, dan hapus dilakukan dari modal tanpa pindah halaman.
            $(document).on('submit', '#participantFeeModal form[data-modal-ajax="true"]', function (event) {
                event.preventDefault();
                const form = $(this);
                const confirmMessage = form.data('confirm');
                if (confirmMessage && !window.confirm(confirmMessage)) {
                    return;
                }

                const submitButtons = form.find(':submit');
                submitButtons.prop('disabled', true);

                // Formulir edit item memakai atribut HTML form="..." untuk
                // menghubungkan input di kolom tabel. Sertakan input eksternal itu.
                let serializedData = form.serialize();
                const formId = form.attr('id');
                if (formId) {
                    const externalFields = $('[form="' + formId + '"]').not(form.find('[form="' + formId + '"]'));
                    const externalData = externalFields.serialize();
                    if (externalData) {
                        serializedData += (serializedData ? '&' : '') + externalData;
                    }
                }

                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: serializedData,
                    dataType: 'json',
                    headers: { 'Accept': 'application/json' }
                }).done(function (response) {
                    const participantRow = $('[data-registration-row="' + response.registration_id + '"]');
                    participantRow.find('[data-fee-count]').text(response.item_count);
                    openFeeModal(response.edit_url, response.message);
                }).fail(function (xhr) {
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        showValidationErrors(xhr.responseJSON.errors);
                    } else {
                        const message = xhr.responseJSON && xhr.responseJSON.message
                            ? xhr.responseJSON.message
                            : (xhr.status === 419
                                ? 'Sesi telah berakhir. Muat ulang halaman lalu coba kembali.'
                                : 'Terjadi kesalahan saat menyimpan perubahan. Data belum dapat dipastikan tersimpan.');
                        showModalError(message);
                    }
                }).always(function () {
                    submitButtons.prop('disabled', false);
                });
            });
        });
    </script>
@stop

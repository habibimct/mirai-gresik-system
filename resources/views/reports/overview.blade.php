@extends('adminlte::page')

@section('title', 'Ringkasan Keseluruhan')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0">
                <i class="fas fa-tachometer-alt mr-2"></i>
                Ringkasan Keseluruhan
            </h1>
            <small class="text-muted">
                Dashboard laporan terpadu LPK Mirai Gresik
            </small>
        </div>
        <div>
            <div class="d-flex align-items-center mt-2">
                <a href="{{ route('reports.overview.export-pdf', request()->query()) }}" class="btn btn-danger">
                    <i class="fas fa-file-pdf mr-1"></i>
                    Download PDF
                </a>
            </div>
            <small class="text-muted mt-2 mt-md-0">
                <i class="far fa-calendar-alt mr-1"></i>
                Periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}
                s.d. {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
            </small>
        </div>
    </div>
@stop

@push('css')
    <style>
        .dashboard-kpi {
            border: 0;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .055);
            height: 100%;
        }

        .dashboard-kpi .card-body {
            padding: 18px;
        }

        .dashboard-kpi .kpi-label {
            color: #6c757d;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .dashboard-kpi .kpi-value {
            color: #343a40;
            font-size: 25px;
            font-weight: 700;
            margin-bottom: 5px;
            overflow-wrap: anywhere;
        }

        .dashboard-kpi .kpi-note {
            color: #89919a;
            font-size: 11px;
        }

        .dashboard-kpi .kpi-icon {
            font-size: 28px;
            opacity: .75;
        }

        .kpi-primary {
            border-left: 4px solid #007bff;
        }

        .kpi-success {
            border-left: 4px solid #28a745;
        }

        .kpi-info {
            border-left: 4px solid #17a2b8;
        }

        .kpi-warning {
            border-left: 4px solid #ffc107;
        }

        .kpi-danger {
            border-left: 4px solid #dc3545;
        }

        .kpi-purple {
            border-left: 4px solid #6f42c1;
        }

        .dashboard-section-title {
            font-size: 16px;
            font-weight: 700;
            margin: 15px 0;
            color: #343a40;
        }

        .report-link-card {
            border-radius: 9px;
            transition: .2s;
            height: 100%;
        }

        .report-link-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, .09);
        }

        @media (max-width: 576px) {
            .dashboard-kpi .kpi-value {
                font-size: 21px;
            }
        }
    </style>
@endpush

@section('content')

    {{-- PESAN VALIDASI --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FILTER --}}
    <x-adminlte-card title="Filter Dashboard" theme="primary" icon="fas fa-filter">
        <form method="GET" action="{{ route('reports.overview') }}">
            <div class="row">

                <div class="col-lg-2 col-md-4 col-6">
                    <label for="start_date">Tanggal Mulai</label>
                    <input type="date" name="start_date" id="start_date" class="form-control"
                        value="{{ $startDate }}">
                </div>

                <div class="col-lg-2 col-md-4 col-6">
                    <label for="end_date">Tanggal Akhir</label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate }}">
                </div>

                <div class="col-lg-2 col-md-4 col-6">
                    <label for="program_id">Program</label>
                    <select name="program_id" id="program_id" class="form-control">
                        <option value="">Semua Program</option>
                        @foreach ($programs as $program)
                            <option value="{{ $program->id }}" @selected(request('program_id') == $program->id)>
                                {{ $program->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-6">
                    <label for="wave_id">Gelombang</label>
                    <select name="wave_id" id="wave_id" class="form-control">
                        <option value="">Semua Gelombang</option>
                        @foreach ($waves as $wave)
                            <option value="{{ $wave->id }}" @selected(request('wave_id') == $wave->id)>
                                {{ $wave->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-6">
                    <label for="classroom_id">Kelas</label>
                    <select name="classroom_id" id="classroom_id" class="form-control">
                        <option value="">Semua Kelas</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected(request('classroom_id') == $classroom->id)>
                                {{ $classroom->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-12 d-flex align-items-end mt-3 mt-lg-0">
                    <button type="submit" class="btn btn-primary btn-block mr-1">
                        <i class="fas fa-search mr-1"></i>
                        Tampilkan
                    </button>
                    <a href="{{ route('reports.overview') }}" class="btn btn-secondary" title="Reset filter">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                </div>

            </div>
        </form>
    </x-adminlte-card>

    {{-- PENDAFTARAN DAN PESERTA --}}
    <h5 class="dashboard-section-title">
        <i class="fas fa-users text-primary mr-2"></i>
        Pendaftaran dan Peserta
    </h5>

    <div class="row">

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="kpi-label">Total Peserta</div>
                            <div class="kpi-value">{{ number_format($totalParticipants, 0, ',', '.') }}</div>
                            <div class="kpi-note">Individu unik sesuai filter</div>
                        </div>
                        <i class="fas fa-users kpi-icon text-primary"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="kpi-label">Total Pendaftaran</div>
                            <div class="kpi-value">{{ number_format($totalRegistrations, 0, ',', '.') }}</div>
                            <div class="kpi-note">Seluruh registrasi program</div>
                        </div>
                        <i class="fas fa-clipboard-list kpi-icon text-info"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="kpi-label">Peserta Baru</div>
                            <div class="kpi-value">{{ number_format($newParticipants, 0, ',', '.') }}</div>
                            <div class="kpi-note">Berdasarkan tanggal data peserta</div>
                        </div>
                        <i class="fas fa-user-plus kpi-icon text-success"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-purple">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="kpi-label">Pendaftaran Periode</div>
                            <div class="kpi-value">{{ number_format($newRegistrations, 0, ',', '.') }}</div>
                            <div class="kpi-note">Berdasarkan tanggal registrasi</div>
                        </div>
                        <i class="fas fa-file-signature kpi-icon text-purple"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- STATUS PESERTA --}}
    <h5 class="dashboard-section-title">
        <i class="fas fa-plane-departure text-primary mr-2"></i>
        Status Peserta
    </h5>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Status</th>
                            <th class="text-right" style="width: 180px;">Jumlah Peserta</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($participantStatusBreakdown as $statusRow)
                            <tr>
                                <td>{{ $statusRow->participant_status }}</td>
                                <td class="text-right font-weight-bold">
                                    {{ number_format($statusRow->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="font-weight-bold">
                        <tr>
                            <td>Total Peserta</td>
                            <td class="text-right">
                                {{ number_format($participantStatusBreakdown->sum('total'), 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    @if ($languageAbilityParticipants->isNotEmpty())
        <x-adminlte-card title="Kemampuan Bahasa Peserta" theme="info" icon="fas fa-language" collapsible>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Nama Peserta</th>
                            <th style="width: 190px;">Status</th>
                            <th>Kemampuan Bahasa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($languageAbilityParticipants->take(20) as $languageParticipant)
                            <tr>
                                <td>{{ $languageParticipant->name }}</td>
                                <td>{{ $languageParticipant->status ?: '-' }}</td>
                                <td>{!! nl2br(e($languageParticipant->language_abilities)) !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($languageAbilityParticipants->count() > 20)
                <small class="text-muted d-block mt-2">
                    Dashboard menampilkan 20 data pertama. PDF Laporan Terpadu memuat seluruh data kemampuan bahasa sesuai filter.
                </small>
            @endif
        </x-adminlte-card>
    @endif

    {{-- PROGRAM DAN KELAS --}}
    <h5 class="dashboard-section-title">
        <i class="fas fa-book-open text-primary mr-2"></i>
        Program dan Pendidikan
    </h5>

    <div class="row">

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-primary">
                <div class="card-body">
                    <div class="kpi-label">Program Aktif</div>
                    <div class="kpi-value">{{ number_format($totalPrograms, 0, ',', '.') }}</div>
                    <div class="kpi-note">Program sesuai filter</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-success">
                <div class="card-body">
                    <div class="kpi-label">Gelombang Aktif</div>
                    <div class="kpi-value">{{ number_format($totalWaves, 0, ',', '.') }}</div>
                    <div class="kpi-note">Gelombang sesuai filter</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-info">
                <div class="card-body">
                    <div class="kpi-label">Total Kelas</div>
                    <div class="kpi-value">{{ number_format($totalClassrooms, 0, ',', '.') }}</div>
                    <div class="kpi-note">Kelas sesuai filter</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-warning">
                <div class="card-body">
                    <div class="kpi-label">Pertemuan</div>
                    <div class="kpi-value">{{ number_format($totalMeetings, 0, ',', '.') }}</div>
                    <div class="kpi-note">Sesi dalam periode terpilih</div>
                </div>
            </div>
        </div>

    </div>

    {{-- KEHADIRAN DAN AKADEMIK --}}
    <h5 class="dashboard-section-title">
        <i class="fas fa-graduation-cap text-primary mr-2"></i>
        Kehadiran, Akademik, dan Sikap
    </h5>

    <div class="row">

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-success">
                <div class="card-body">
                    <div class="kpi-label">Rasio Kehadiran</div>
                    <div class="kpi-value">
                        {{ $averageAttendance !== null ? number_format($averageAttendance, 2, ',', '.') . '%' : 'Belum Dinilai' }}
                    </div>
                    <div class="kpi-note">
                        {{ number_format($totalPresent, 0, ',', '.') }}
                        Hadir dari
                        {{ number_format($totalAttendanceRecords, 0, ',', '.') }}
                        catatan presensi
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-primary">
                <div class="card-body">
                    <div class="kpi-label">Rata-rata Nilai Akademik</div>
                    <div class="kpi-value">
                        {{ $averageScore !== null ? number_format($averageScore, 2, ',', '.') : 'Belum Dinilai' }}
                    </div>
                    <div class="kpi-note">Rata-rata komponen per peserta</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-purple">
                <div class="card-body">
                    <div class="kpi-label">Rata-rata Nilai Sikap</div>
                    <div class="kpi-value">
                        {{ $averageAttitude !== null ? number_format($averageAttitude, 2, ',', '.') : 'Belum Dinilai' }}
                    </div>
                    <div class="kpi-note">Rata-rata komponen sikap per peserta</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-info">
                <div class="card-body">
                    <div class="kpi-label">Catatan Presensi</div>
                    <div class="kpi-value">
                        {{ number_format($totalAttendanceRecords, 0, ',', '.') }}
                    </div>
                    <div class="kpi-note">Seluruh catatan dalam periode</div>
                </div>
            </div>
        </div>

    </div>

    {{-- PEMBAYARAN PESERTA --}}
    <h5 class="dashboard-section-title">
        <i class="fas fa-wallet text-primary mr-2"></i>
        Pembayaran Peserta
    </h5>

    <div class="row">

        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-primary">
                <div class="card-body">
                    <div class="kpi-label">Total Tagihan Dibuat</div>
                    <div class="kpi-value">
                        Rp {{ number_format($totalInvoice, 0, ',', '.') }}
                    </div>
                    <div class="kpi-note">Pendidikan: Rp {{ number_format($totalInvoiceEducation, 0, ',', '.') }} · Asrama: Rp {{ number_format($totalInvoiceDormitory, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-success">
                <div class="card-body">
                    <div class="kpi-label">Penerimaan Pembayaran</div>
                    <div class="kpi-value">
                        Rp {{ number_format($totalPaid, 0, ',', '.') }}
                    </div>
                    <div class="kpi-note">Pendidikan: Rp {{ number_format($totalPaidEducation, 0, ',', '.') }} · Asrama: Rp {{ number_format($totalPaidDormitory, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card dashboard-kpi kpi-warning">
                <div class="card-body">
                    <div class="kpi-label">Sisa Piutang Saat Ini</div>
                    <div class="kpi-value">
                        Rp {{ number_format($totalRemaining, 0, ',', '.') }}
                    </div>
                    <div class="kpi-note">Pendidikan: Rp {{ number_format($totalRemainingEducation, 0, ',', '.') }} · Asrama: Rp {{ number_format($totalRemainingDormitory, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>

    </div>

    {{-- TAUTAN LAPORAN RINCI --}}
    <h5 class="dashboard-section-title">
        <i class="fas fa-folder-open text-primary mr-2"></i>
        Buka Laporan Rinci
    </h5>

    <div class="row">

        <div class="col-md-4 mb-3">
            <div class="card report-link-card">
                <div class="card-body">
                    <h5>
                        <i class="fas fa-users text-primary mr-2"></i>
                        Laporan Peserta
                    </h5>
                    <p class="text-muted small">
                        Melihat rincian peserta, pendaftaran, program, gelombang, dan kelas.
                    </p>
                    <a href="{{ route('reports.participants.index') }}" class="btn btn-outline-primary btn-sm">
                        Buka Laporan <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card report-link-card">
                <div class="card-body">
                    <h5>
                        <i class="fas fa-graduation-cap text-success mr-2"></i>
                        Laporan Akademik
                    </h5>
                    <p class="text-muted small">
                        Melihat rincian kehadiran, nilai akademik, dan penilaian sikap.
                    </p>
                    <a href="{{ route('reports.academics.index') }}" class="btn btn-outline-success btn-sm">
                        Buka Laporan <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card report-link-card">
                <div class="card-body">
                    <h5>
                        <i class="fas fa-wallet text-warning mr-2"></i>
                        Laporan Pembayaran
                    </h5>
                    <p class="text-muted small">
                        Melihat rincian tagihan, pembayaran, dan sisa piutang peserta.
                    </p>
                    <a href="{{ route('reports.finances.index') }}" class="btn btn-outline-warning btn-sm">
                        Buka Laporan <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>

    </div>

    <div class="alert alert-light border mt-2">
        <i class="fas fa-info-circle text-info mr-1"></i>
        <strong>Catatan:</strong>
        Laporan pembayaran mencakup tagihan pendidikan dan asrama. Penerimaan dihitung berdasarkan tanggal transaksi, sedangkan sisa piutang merupakan posisi saat laporan dibuka. Angka ini bukan laporan laba rugi atau keuntungan bersih lembaga.
    </div>

@stop

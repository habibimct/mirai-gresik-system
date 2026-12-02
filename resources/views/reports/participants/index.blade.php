@extends('adminlte::page')

@section('title', 'Laporan Peserta')

@section('content_header')

    <div class="d-flex justify-content-between align-items-center">

        <div>
            <h1 class="m-0">
                <i class="fas fa-users mr-2"></i>
                Laporan Peserta
            </h1>

            <small class="text-muted">
                Rekapitulasi data peserta LPK Mirai Gresik
            </small>
        </div>

    </div>

@stop


@section('content')

    {{-- =========================================================
         FILTER LAPORAN
    ========================================================== --}}

    <x-adminlte-card title="Filter Laporan" theme="primary" icon="fas fa-filter" collapsible>

        <form method="GET" action="{{ url()->current() }}">

            <div class="row">

                {{-- PROGRAM --}}
                <div class="col-md-2 col-sm-6">

                    <x-adminlte-select name="program_id" label="Program">

                        <option value="">
                            Semua Program
                        </option>

                        @foreach ($programs as $program)
                            <option value="{{ $program->id }}" @selected(request('program_id') == $program->id)>
                                {{ $program->name }}
                            </option>
                        @endforeach

                    </x-adminlte-select>

                </div>


                {{-- GELOMBANG --}}
                <div class="col-md-2 col-sm-6">

                    <x-adminlte-select name="wave_id" label="Gelombang">

                        <option value="">
                            Semua Gelombang
                        </option>

                        @foreach ($waves as $wave)
                            <option value="{{ $wave->id }}" @selected(request('wave_id') == $wave->id)>
                                {{ $wave->name }}
                            </option>
                        @endforeach

                    </x-adminlte-select>

                </div>


                {{-- KELAS --}}
                <div class="col-md-4 col-sm-6">

                    <x-adminlte-select name="classroom_id" label="Kelas">

                        <option value="">
                            Semua Kelas
                        </option>

                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected(request('classroom_id') == $classroom->id)>
                                {{ $classroom->name }}
                                @if ($classroom->waveProgram?->wave)
                                    â€” {{ $classroom->waveProgram->wave->name }}
                                @endif
                            </option>
                        @endforeach

                    </x-adminlte-select>

                </div>


                {{-- STATUS --}}
                <div class="col-md-2 col-sm-6">

                    <x-adminlte-select name="status" label="Status">

                        <option value="">
                            Semua Status
                        </option>

                        @foreach ([
                            'Aktif',
                            'Menunggu Berangkat',
                            'Sudah Berangkat',
                            'Nonaktif',
                            'Keluar',
                            'Lulus', // data lama
                        ] as $statusOption)
                            <option value="{{ $statusOption }}" @selected(request('status') == $statusOption)>
                                {{ $statusOption === 'Lulus' ? 'Lulus (Data Lama)' : $statusOption }}
                            </option>
                        @endforeach

                    </x-adminlte-select>

                </div>

                {{-- BUTTON FILTER --}}

                <div class="col-md-2 col-sm-6 d-flex align-items-end mb-3">

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search mr-1"></i>
                        
                    </button>


                    <a href="{{ url()->current() }}" class="btn btn-secondary">
                        <i class="fas fa-sync-alt mr-1"></i>
                        
                    </a>

                </div>

            </div>


        </form>

    </x-adminlte-card>



    {{-- =========================================================
         STATISTIK STATUS PESERTA (INDIVIDU UNIK)
    ========================================================== --}}

    <div class="row">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <x-adminlte-small-box title="{{ number_format($totalParticipant) }}" text="Total Peserta" icon="fas fa-users" theme="info" />
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <x-adminlte-small-box title="{{ number_format($totalActive) }}" text="Aktif" icon="fas fa-user-check" theme="success" />
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <x-adminlte-small-box title="{{ number_format($totalWaiting) }}" text="Menunggu Berangkat" icon="fas fa-clock" theme="warning" />
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <x-adminlte-small-box title="{{ number_format($totalDeparted) }}" text="Sudah Berangkat" icon="fas fa-plane-departure" theme="primary" />
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <x-adminlte-small-box title="{{ number_format($totalInactive) }}" text="Nonaktif" icon="fas fa-user-times" theme="secondary" />
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <x-adminlte-small-box title="{{ number_format($totalExited) }}" text="Keluar" icon="fas fa-sign-out-alt" theme="danger" />
        </div>
    </div>

    @if ($totalLegacyGraduate > 0)
        <div class="alert alert-light border py-2">
            <i class="fas fa-info-circle text-muted mr-1"></i>
            Status lama <strong>Lulus</strong> masih ditemukan pada {{ number_format($totalLegacyGraduate) }} peserta.
            Data ini dipertahankan dan tidak otomatis diubah ke status baru.
        </div>
    @endif


    {{-- =========================================================
         DATA PESERTA
    ========================================================== --}}

    <x-adminlte-card theme="info" icon="fas fa-table">

        {{-- HEADER --}}

        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">

            <div>
                <div class="font-weight-bold">
                    <i class="fas fa-users mr-1"></i>
                    Data Peserta
                </div>

                <div class="text-muted small mt-1">
                    Menampilkan
                    <strong>{{ $participants->count() }}</strong>
                    individu peserta
                </div>
            </div>


            {{-- EXPORT --}}

            <div class="mt-2 mt-md-0">

                <span class="text-muted mr-2 d-none d-md-inline">
                    Export:
                </span>


                <a href="{{ route('reports.participants.export', request()->query()) }}" class="btn btn-success btn-sm">

                    <i class="fas fa-file-excel mr-1"></i>
                    Excel

                </a>


                <a href="{{ route('reports.participants.export-pdf', request()->query()) }}" class="btn btn-danger btn-sm">

                    <i class="fas fa-file-pdf mr-1"></i>
                    PDF

                </a>

            </div>

        </div>


        {{-- GARIS PEMBATAS --}}

        <hr class="mt-0">


        {{-- =====================================================
             TABLE
        ====================================================== --}}

        <div class="table-responsive">

            <table class="table table-bordered table-hover table-sm mb-0">

                <thead class="thead-light text-center">

                    <tr>

                        <th width="55">
                            No
                        </th>

                        <th>
                            Nama Peserta
                        </th>

                        <th>
                            Program
                        </th>

                        <th>
                            Gelombang
                        </th>

                        <th>
                            Kelas
                        </th>

                        <th> Kemampuan Bahasa </th>

                        <th width="140">
                            Status
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @forelse($participants as $p)
                        @php

                            $participant = $p;
                            $user = $participant->user;

                            $programNames = $participant->participantWavePrograms
                                ->map(fn ($registration) => $registration->waveProgram?->program?->name)
                                ->filter()->unique()->implode(', ');

                            $waveNames = $participant->participantWavePrograms
                                ->map(fn ($registration) => $registration->waveProgram?->wave?->name)
                                ->filter()->unique()->implode(', ');

                            $classNames = $participant->participantClassrooms
                                ->map(fn ($enrollment) => $enrollment->classroom?->name)
                                ->filter()->unique()->implode(', ');

                            $status = $participant->status;
                            $languageAbilities = $participant->language_abilities;

                        @endphp


                        <tr>

                            {{-- NO --}}

                            <td class="text-center align-middle">

                                {{ $loop->iteration }}

                            </td>


                            {{-- NAMA --}}

                            <td class="align-middle">

                                <strong>
                                    {{ $user->name ?? '-' }}
                                </strong>

                            </td>


                            {{-- PROGRAM --}}

                            <td class="align-middle">

                                {{ $programNames ?: '-' }}

                            </td>


                            {{-- GELOMBANG --}}

                            <td class="align-middle">

                                {{ $waveNames ?: '-' }}

                            </td>


                            {{-- KELAS --}}

                            <td class="align-middle">

                                {{ $classNames ?: '-' }}

                            </td>


                            {{-- KEMAMPUAN BAHASA --}}
                            <td class="align-middle" style="min-width: 180px;">
                                @if ($languageAbilities)
                                    {!! nl2br(e($languageAbilities)) !!}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            {{-- STATUS IDENTITAS PESERTA --}}
                            <td class="text-center align-middle">

                                @php
                                    $statusBadge = match ($status) {
                                        'Aktif' => 'success',
                                        'Menunggu Berangkat' => 'warning',
                                        'Sudah Berangkat' => 'primary',
                                        'Nonaktif' => 'secondary',
                                        'Keluar' => 'danger',
                                        'Lulus' => 'info',
                                        default => 'dark',
                                    };
                                @endphp

                                <span class="badge badge-{{ $statusBadge }} px-2 py-1">
                                    {{ $status === 'Lulus' ? 'Lulus (Data Lama)' : ($status ?? '-') }}
                                </span>

                            </td>

                        </tr>


                        @empty

                            <tr>

                                <td colspan="7" class="text-center text-muted py-5">

                                    <i class="fas fa-users fa-2x mb-2"></i>

                                    <br>

                                    <strong>
                                        Tidak ada data peserta
                                    </strong>

                                    <br>

                                    <small>
                                        Silakan ubah filter laporan kemudian coba kembali.
                                    </small>

                                </td>

                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>


            {{-- =====================================================
             FOOTER TABLE
        ====================================================== --}}

            @if ($participants->count() > 0)
                <div class="d-flex justify-content-between align-items-center mt-3">

                    <small class="text-muted">

                        <i class="fas fa-info-circle mr-1"></i>

                        Total data:
                        <strong>
                            {{ $participants->count() }}
                        </strong>
                        individu peserta

                    </small>

                </div>
            @endif

        </x-adminlte-card>

    @stop

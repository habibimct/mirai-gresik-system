<table>

    <tr>
        <td colspan="15" align="center">
            <strong style="font-size:18px">
                LPK MIRAI GRESIK
            </strong>
        </td>
    </tr>

    <tr>
        <td colspan="15" align="center">
            <strong style="font-size:15px">
                LAPORAN DATA PESERTA
            </strong>
        </td>
    </tr>

    <tr>

        <td colspan="15" align="center">

            Nomor :
            LP/{{ now()->format('Ym') }}/{{ str_pad($total, 4, '0', STR_PAD_LEFT) }}

        </td>

    </tr>

</table>
<br>
<table>
    <tr>
        <td width="20%"><strong>Identitas</strong></td>
    </tr>
    <tr>
        <td></td>
        <td>Program</td>
        <td>
            : {{ $program?->name ?? 'Semua Program' }}
        </td>
    </tr>
    <tr>
        <td></td>
        <td>Gelombang</td>
        <td>
            : {{ $wave?->name ?? 'Semua Gelombang' }}
        </td>
    </tr>
    <tr>
        <td></td>
        <td>Kelas</td>
        <td>
            : {{ $classroom?->name ?? 'Semua Kelas' }}
        </td>
    </tr>
    <tr>
        <td></td>
        <td>Status</td>
        <td>
            : {{ $request->status ?? 'Semua Status' }}
        </td>
    </tr>
    <tr>
        <td></td>
        <td>Tanggal Cetak</td>
        <td>
            : {{ now()->format('d F Y H:i') }}
        </td>
    </tr>
</table>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Email</th>
            <th>No HP</th>
            <th>NIK</th>
            <th>JK</th>
            <th>Tempat Lahir</th>
            <th>Tanggal Lahir</th>
            <th>Pendidikan</th>
            <th>Pekerjaan</th>
            <th>Kemampuan Bahasa</th>
            <th>Program</th>
            <th>Gelombang</th>
            <th>Kelas</th>
            <th>Status</th>
        </tr>
    </thead>

    <tbody>
        @foreach ($participants as $p)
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
            @endphp

            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $user?->name }}</td>
                <td>{{ $user?->email }}</td>
                <td>{{ $user?->phone }}</td>
                <td>{{ $participant?->nik }}</td>
                <td>
                    {{ $participant?->gender == 'L' ? 'Laki-laki' : ($participant?->gender == 'P' ? 'Perempuan' : '-') }}
                </td>
                <td>{{ $participant?->birth_place }}</td>
                <td>
                    {{ $participant?->birth_date }}
                </td>
                <td>{{ $participant?->education }}</td>
                <td>{{ $participant?->job }}</td>
                <td>{{ $participant?->language_abilities }}</td>
                <td>
                    {{ $programNames ?: '-' }}
                </td>
                <td>
                    {{ $waveNames ?: '-' }}
                </td>
                <td>
                    {{ $classNames ?: '-' }}
                </td>
                <td>
                    {{ $participant?->status }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<table>
    <tr>
        <td>
            <strong>
                Total Peserta Unik :
                {{ $total }}
            </strong>
        </td>
    </tr>
    <tr>
        <td>
            <strong>Jumlah baris peserta : {{ $participants->count() }}</strong>
        </td>
    </tr>
</table>

<table>
    <tr>
        <td colspan="2">
            <strong>Ringkasan</strong>
        </td>
    </tr>
    <tr>
        <td></td>
        <td>Total Peserta</td>
        <td>: {{ $total }}</td>
    </tr>
    <tr><td></td><td>Peserta Aktif</td><td>: {{ $totalActive }}</td></tr>
    <tr><td></td><td>Menunggu Berangkat</td><td>: {{ $totalWaiting }}</td></tr>
    <tr><td></td><td>Sudah Berangkat</td><td>: {{ $totalDeparted }}</td></tr>
    <tr><td></td><td>Peserta Nonaktif</td><td>: {{ $totalInactive }}</td></tr>
    <tr><td></td><td>Peserta Keluar</td><td>: {{ $totalExited }}</td></tr>
    @if ($totalLegacyGraduate > 0)
        <tr><td></td><td>Lulus (Data Lama)</td><td>: {{ $totalLegacyGraduate }}</td></tr>
    @endif
</table>

<table width="100%">
    <tr>
        <td width="40%"></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td align="center">
            Gresik, {{ now()->translatedFormat('d F Y') }}
            <br>
            Mengetahui,
            <br><br><br><br><br>
            _______________________
        </td>
    </tr>
</table>

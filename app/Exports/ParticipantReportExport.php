<?php

namespace App\Exports;

use App\Models\Classroom;
use App\Models\Participant;
use App\Models\Program;
use App\Models\Wave;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ParticipantReportExport implements FromView, ShouldAutoSize, WithStyles, WithTitle
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Laporan Excel memakai identitas peserta sebagai tabel utama.
     * Satu peserta hanya muncul satu kali, meskipun memiliki beberapa pendaftaran.
     */
    private function baseQuery()
    {
        $query = Participant::query()->with([
            'user',
            'participantWavePrograms.waveProgram.program',
            'participantWavePrograms.waveProgram.wave',
            'participantClassrooms.classroom.waveProgram.wave',
        ]);

        if ($this->request->filled('program_id')) {
            $query->whereHas('participantWavePrograms.waveProgram', fn ($q) =>
                $q->where('program_id', $this->request->program_id)
            );
        }

        if ($this->request->filled('wave_id')) {
            $query->whereHas('participantWavePrograms.waveProgram', fn ($q) =>
                $q->where('wave_id', $this->request->wave_id)
            );
        }

        if ($this->request->filled('classroom_id')) {
            $query->whereHas('participantClassrooms', fn ($q) =>
                $q->where('classroom_id', $this->request->classroom_id)
            );
        }

        return $query;
    }

    public function title(): string
    {
        return 'Laporan Peserta';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 16]],
            2 => ['font' => ['bold' => true, 'size' => 13]],
            6 => ['font' => ['bold' => true]],
        ];
    }

    public function view(): View
    {
        $baseQuery = $this->baseQuery();
        $summaryParticipants = (clone $baseQuery)->get();
        $counts = $summaryParticipants->countBy('status');

        $statusSummary = [
            'Aktif' => (int) $counts->get('Aktif', 0),
            'Menunggu Berangkat' => (int) $counts->get('Menunggu Berangkat', 0),
            'Sudah Berangkat' => (int) $counts->get('Sudah Berangkat', 0),
            'Nonaktif' => (int) $counts->get('Nonaktif', 0),
            'Keluar' => (int) $counts->get('Keluar', 0),
        ];

        if ($counts->get('Lulus', 0) > 0) {
            $statusSummary['Lulus (Data Lama)'] = (int) $counts->get('Lulus', 0);
        }

        $query = clone $baseQuery;
        if ($this->request->filled('status')) {
            $query->where('status', $this->request->status);
        }

        $participants = $query->orderBy('id')->get();

        $program = $this->request->filled('program_id')
            ? Program::find($this->request->program_id)
            : null;
        $wave = $this->request->filled('wave_id')
            ? Wave::find($this->request->wave_id)
            : null;
        $classroom = $this->request->filled('classroom_id')
            ? Classroom::find($this->request->classroom_id)
            : null;

        return view('reports.participants.excel', [
            'participants' => $participants,
            'program' => $program,
            'wave' => $wave,
            'classroom' => $classroom,
            'total' => $summaryParticipants->count(),
            'totalActive' => $statusSummary['Aktif'],
            'totalWaiting' => $statusSummary['Menunggu Berangkat'],
            'totalDeparted' => $statusSummary['Sudah Berangkat'],
            'totalInactive' => $statusSummary['Nonaktif'],
            'totalExited' => $statusSummary['Keluar'],
            'totalLegacyGraduate' => $statusSummary['Lulus (Data Lama)'] ?? 0,
            'statusSummary' => $statusSummary,
            'request' => $this->request,
        ]);
    }
}

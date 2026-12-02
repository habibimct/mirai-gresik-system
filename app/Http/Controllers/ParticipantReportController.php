<?php

namespace App\Http\Controllers;

use App\Exports\ParticipantReportExport;
use App\Models\Classroom;
use App\Models\Participant;
use App\Models\Program;
use App\Models\Wave;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ParticipantReportController extends Controller
{
    /**
     * Query laporan langsung dari identitas peserta.
     * Satu peserta hanya menghasilkan satu baris laporan.
     */
    private function baseQuery(Request $request): Builder
    {
        $query = Participant::query()->with([
            'user',
            'participantWavePrograms.waveProgram.program',
            'participantWavePrograms.waveProgram.wave',
            'participantClassrooms.classroom.waveProgram.wave',
        ]);

        if ($request->filled('program_id')) {
            $query->whereHas('participantWavePrograms.waveProgram', function ($q) use ($request) {
                $q->where('program_id', $request->program_id);
            });
        }

        if ($request->filled('wave_id')) {
            $query->whereHas('participantWavePrograms.waveProgram', function ($q) use ($request) {
                $q->where('wave_id', $request->wave_id);
            });
        }

        if ($request->filled('classroom_id')) {
            $query->whereHas('participantClassrooms', function ($q) use ($request) {
                $q->where('classroom_id', $request->classroom_id);
            });
        }

        return $query;
    }

    private function summarizeParticipants($participants): array
    {
        $counts = $participants->countBy('status');

        $statusSummary = [
            'Aktif' => (int) $counts->get('Aktif', 0),
            'Menunggu Berangkat' => (int) $counts->get('Menunggu Berangkat', 0),
            'Sudah Berangkat' => (int) $counts->get('Sudah Berangkat', 0),
            'Nonaktif' => (int) $counts->get('Nonaktif', 0),
            'Keluar' => (int) $counts->get('Keluar', 0),
        ];

        // Pertahankan status historis dari data lama jika masih ditemukan.
        if ($counts->get('Lulus', 0) > 0) {
            $statusSummary['Lulus (Data Lama)'] = (int) $counts->get('Lulus', 0);
        }

        return [
            'totalParticipant' => $participants->count(),
            'statusSummary' => $statusSummary,
        ];
    }

    public function index(Request $request)
    {
        $programs = Program::orderBy('name')->get();
        $waves = Wave::orderBy('name')->get();

        $classroomQuery = Classroom::with(['waveProgram.wave', 'waveProgram.program']);

        if ($request->filled('wave_id')) {
            $classroomQuery->whereHas('waveProgram', function ($q) use ($request) {
                $q->where('wave_id', $request->wave_id);
            });
        }

        if ($request->filled('program_id')) {
            $classroomQuery->whereHas('waveProgram', function ($q) use ($request) {
                $q->where('program_id', $request->program_id);
            });
        }

        $classrooms = $classroomQuery->orderBy('name')->get();

        // Statistik dihitung pada ruang lingkup program/gelombang/kelas,
        // tetapi tidak dipersempit oleh filter status.
        $baseQuery = $this->baseQuery($request);
        $summaryParticipants = (clone $baseQuery)->get();
        $summary = $this->summarizeParticipants($summaryParticipants);

        $listQuery = clone $baseQuery;
        if ($request->filled('status')) {
            $listQuery->where('status', $request->status);
        }

        $participants = $listQuery->orderBy('id')->get();

        $statusSummary = $summary['statusSummary'];
        $totalParticipant = $summary['totalParticipant'];
        $totalActive = $statusSummary['Aktif'];
        $totalWaiting = $statusSummary['Menunggu Berangkat'];
        $totalDeparted = $statusSummary['Sudah Berangkat'];
        $totalInactive = $statusSummary['Nonaktif'];
        $totalExited = $statusSummary['Keluar'];
        $totalLegacyGraduate = $statusSummary['Lulus (Data Lama)'] ?? 0;

        return view('reports.participants.index', compact(
            'programs',
            'waves',
            'classrooms',
            'participants',
            'totalParticipant',
            'totalActive',
            'totalWaiting',
            'totalDeparted',
            'totalInactive',
            'totalExited',
            'totalLegacyGraduate',
            'statusSummary'
        ));
    }

    public function exportExcel(Request $request)
    {
        return Excel::download(
            new ParticipantReportExport($request),
            'Laporan Peserta.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $baseQuery = $this->baseQuery($request);
        $summaryParticipants = (clone $baseQuery)->get();
        $summary = $this->summarizeParticipants($summaryParticipants);

        $query = clone $baseQuery;
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $participants = $query->orderBy('id')->get();

        $program = $request->filled('program_id')
            ? Program::find($request->program_id)
            : null;
        $wave = $request->filled('wave_id')
            ? Wave::find($request->wave_id)
            : null;
        $classroom = $request->filled('classroom_id')
            ? Classroom::find($request->classroom_id)
            : null;

        $totalParticipant = $summary['totalParticipant'];
        $statusSummary = $summary['statusSummary'];

        $pdf = Pdf::loadView('reports.participants.pdf', compact(
            'participants',
            'program',
            'wave',
            'classroom',
            'totalParticipant',
            'statusSummary'
        ));

        $pdf->setPaper('A4', 'landscape');

        return $pdf->download('Laporan Peserta.pdf');
    }
}

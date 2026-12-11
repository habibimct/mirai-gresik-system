<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\WaveProgram;
use App\Models\ParticipantWaveProgram;
use App\Models\ParticipantClassroom;
use App\Models\ScoreType;
use App\Models\AttitudeType;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $classrooms = Classroom::with([
            'waveProgram.wave',
            'waveProgram.program',
        ])
            ->withCount('participantClassrooms')
            ->latest()
            ->paginate(10);

        $wavePrograms = WaveProgram::with([
            'wave',
            'program'
        ])->get();

        return view(
            'classrooms.index',
            compact('classrooms', 'wavePrograms')
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $wavePrograms = WaveProgram::with([
            'wave',
            'program'
        ])
            ->where('is_active', true)
            ->orderBy('wave_id')
            ->get();

        return view(
            'classrooms.create',
            compact('wavePrograms')
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([

            'wave_program_id' => 'required|exists:wave_programs,id',

            'code' => 'required|max:20|unique:classrooms',

            'name' => 'required|max:100',

            'capacity' => 'required|integer|min:1',

            'room' => 'nullable|max:100',

            'description' => 'nullable',

            'is_active' => 'required|boolean',

        ]);

        Classroom::create($request->all());

        return redirect()
            ->route('classrooms.index')
            ->with(
                'success',
                'Kelas berhasil ditambahkan.'
            );
    }


    /**
     * Display the specified resource.
     */
    public function show(Classroom $classroom)
    {
        // Memuat relasi utama kelas
        $classroom->load([

            'waveProgram.wave',
            'waveProgram.program',

            'participantClassrooms.participantWaveProgram.participant.user',
            'participantClassrooms.scores',
            'participantClassrooms.attendances',

        ]);

        // =====================================================
        // JADWAL KELAS - PAGINATION 10 DATA
        // Menggunakan parameter schedule_page agar tidak
        // bertabrakan dengan pagination $classrooms.
        // =====================================================

        $schedules = $classroom->schedules()
            ->withCount('attendanceSessions')
            ->orderBy('schedule_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->paginate(10, ['*'], 'schedule_page')
            ->withQueryString();


        // =====================================================
        // RIWAYAT ABSENSI - PAGINATION 10 PERTEMUAN
        // =====================================================

        $attendanceSessions = $classroom->attendanceSessions()
            ->with([
                'schedule',
                'attendances.participantClassroom.participantWaveProgram.participant.user',
            ])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'attendance_page')
            ->withQueryString();

        // =====================================================
        // PENILAIAN - PAGINATION 10 SESI
        // Parameter khusus: score_page
        // =====================================================

        $scoreSessions = $classroom->scoreSessions()
            ->with('sessionTypes.type')
            ->orderBy('week', 'asc')
            ->orderBy('assessment_date', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(10, ['*'], 'score_page')
            ->withQueryString();


        // =====================================================
        // PENILAIAN SIKAP - PAGINATION 10 SESI
        // Parameter khusus: attitude_page
        // =====================================================

        $attitudeSessions = $classroom->attitudeSessions()
            ->with([
                'sessionTypes.type',
                'scores',
            ])
            ->orderBy('week', 'asc')
            ->orderBy('assessment_date', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(10, ['*'], 'attitude_page')
            ->withQueryString();


        // =====================================================
        // SEMUA JADWAL UNTUK DROPDOWN ABSENSI
        // Tidak menggunakan pagination jadwal karena dropdown
        // harus menampilkan seluruh jadwal kelas.
        // =====================================================

        $allSchedules = $classroom->schedules()
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->get();

        // =====================================================
        // PESERTA YANG BELUM MASUK KELAS
        // =====================================================

        $participants = ParticipantWaveProgram::with([
            'participant.user',
        ])
            ->where('wave_program_id', $classroom->wave_program_id)
            ->doesntHave('participantClassroom')
            ->orderBy('id')
            ->get();


        // =====================================================
        // SCORE TYPE
        // =====================================================

        $scoreTypes = ScoreType::where(
            'wave_program_id',
            $classroom->wave_program_id
        )
            ->orderBy('name')
            ->get();


        // =====================================================
        // ATTITUDE TYPE
        // =====================================================

        $attitudeTypes = AttitudeType::where(
            'wave_program_id',
            $classroom->wave_program_id
        )
            ->where('is_active', true)
            ->orderBy('id')
            ->get();


        // =====================================================
        // DAFTAR KELAS
        // Pagination tetap menggunakan parameter page.
        // =====================================================

        $classrooms = Classroom::with([
            'waveProgram.wave',
            'waveProgram.program',
        ])
            ->withCount('participantClassrooms')
            ->latest()
            ->paginate(10);


        $wavePrograms = WaveProgram::with([
            'wave',
            'program'
        ])->get();


        // =====================================================
        // RETURN VIEW
        // =====================================================

        return view(
            'classrooms.show',
            compact(
                'classroom',
                'schedules',
                'allSchedules',
                'attendanceSessions',
                'scoreSessions',
                'attitudeSessions',
                'participants',
                'scoreTypes',
                'attitudeTypes',
                'classrooms',
                'wavePrograms'
            )
        );
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Classroom $classroom)
    {
        $wavePrograms = WaveProgram::with([
            'wave',
            'program',
        ])
            ->where('is_active', true)
            ->get();

        return view(
            'classrooms.edit',
            compact(
                'classroom',
                'wavePrograms'
            )
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Classroom $classroom)
    {
        $request->validate([
            'wave_program_id' => 'required|exists:wave_programs,id',
            'code' => 'required|max:20|unique:classrooms,code,' . $classroom->id,
            'name' => 'required|max:100',
            'capacity' => 'required|integer|min:1',
            'room' => 'nullable|max:100',
            'description' => 'nullable',
            'is_active' => 'required|boolean',
        ]);

        $classroom->update($request->all());

        return redirect()
            ->route('classrooms.index')
            ->with('success', 'Kelas berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Classroom $classroom)
    {
        // Kelas yang sudah memiliki peserta tidak boleh dihapus
        if ($classroom->participantClassrooms()->exists()) {

            return redirect()
                ->route('classrooms.index')
                ->with(
                    'error',
                    'Kelas tidak dapat dihapus karena sudah memiliki peserta.'
                );
        }

        // Kelas belum memiliki peserta → boleh dihapus
        $classroom->delete();

        return redirect()
            ->route('classrooms.index')
            ->with(
                'success',
                'Kelas berhasil dihapus.'
            );
    }

    /**
     * assignParticipants.
     */
    public function assignParticipants(
        Request $request,
        Classroom $classroom
    ) {
        $request->validate([

            'participants' => 'required|array',

        ]);

        foreach ($request->participants as $participant) {

            ParticipantClassroom::create([

                'participant_wave_program_id' => $participant,

                'classroom_id' => $classroom->id,

                'joined_at' => now(),

                'status' => 'Aktif',

            ]);
        }

        return back()->with(
            'success',
            'Peserta berhasil ditambahkan ke kelas.'
        );
    }

    /**
     * removeParticipant.
     */
    public function removeParticipant(
        Classroom $classroom,
        ParticipantClassroom $participantClassroom
    ) {
        // Pastikan peserta memang berasal dari kelas ini
        if ($participantClassroom->classroom_id != $classroom->id) {
            abort(404);
        }

        // Peserta yang sudah memiliki data attendance tidak boleh dikeluarkan
        if ($participantClassroom->attendances()->exists()) {

            return back()->with(
                'error',
                'Peserta tidak dapat dikeluarkan karena sudah memiliki data attendance.'
            );
        }

        // Belum memiliki attendance → boleh dikeluarkan
        $participantClassroom->delete();

        return back()->with(
            'success',
            'Peserta berhasil dikeluarkan dari kelas.'
        );
    }
}

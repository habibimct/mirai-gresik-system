<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\ScoreSession;
use App\Models\Score;
use App\Models\ScoreSessionType;
use Illuminate\Http\Request;

class ScoreSessionController extends Controller
{
    /**
     * Membuat sesi penilaian baru.
     */
    public function store(Request $request, Classroom $classroom)
    {
        $request->validate([
            'week' => 'required|integer|min:1',
            'assessment_date' => 'required|date',
            'title' => 'required|string|max:255',
            'score_types' => 'required|array|min:1',
            'score_types.*' => 'exists:score_types,id',
        ]);

        $session = ScoreSession::create([
            'classroom_id' => $classroom->id,
            'week' => $request->week,
            'assessment_date' => $request->assessment_date,
            'title' => $request->title,
            'is_active' => true,
        ]);

        foreach ($request->score_types as $type) {

            $session->sessionTypes()->create([
                'score_type_id' => $type,
            ]);
        }

        // Pertahankan halaman pagination
        $page = max(
            1,
            (int) $request->input('score_page', 1)
        );

        return redirect()
            ->route('classrooms.show', [
                'classroom' => $classroom->id,
                'score_page' => $page,
            ])
            ->with('activeTab', 'scores')
            ->with('success', 'Sesi penilaian berhasil dibuat.');
    }


    /**
     * Menyimpan nilai peserta.
     */
    public function saveScores(Request $request, ScoreSession $scoreSession)
    {
        $request->validate([
            'scores' => 'required|array',
        ]);

        foreach ($request->scores as $participantId => $types) {

            foreach ($types as $typeId => $value) {

                if ($value === null || $value === '') {
                    continue;
                }

                Score::updateOrCreate(
                    [
                        'score_session_id' => $scoreSession->id,
                        'participant_classroom_id' => $participantId,
                        'score_type_id' => $typeId,
                    ],
                    [
                        'score' => $value,
                    ]
                );
            }
        }

        // Pertahankan halaman pagination
        $page = max(
            1,
            (int) $request->input('score_page', 1)
        );

        return redirect()
            ->route('classrooms.show', [
                'classroom' => $scoreSession->classroom_id,
                'score_page' => $page,
            ])
            ->with('activeTab', 'scores')
            ->with('success', 'Nilai berhasil disimpan.');
    }


    /**
     * Menghapus sesi penilaian.
     */
    public function destroy(
        Request $request,
        Classroom $classroom,
        ScoreSession $scoreSession
    ) {
        // Pastikan sesi penilaian memang milik kelas ini
        if ($scoreSession->classroom_id != $classroom->id) {
            abort(404);
        }

        // Penilaian tidak boleh dihapus setelah 12 jam
        if ($scoreSession->created_at->diffInHours(now()) >= 12) {

            $page = max(
                1,
                (int) $request->input('score_page', 1)
            );

            return redirect()
                ->route('classrooms.show', [
                    'classroom' => $classroom->id,
                    'score_page' => $page,
                ])
                ->with('activeTab', 'scores')
                ->with(
                    'error',
                    'Penilaian tidak dapat dihapus karena sudah lebih dari 12 jam.'
                );
        }

        // Hapus nilai peserta
        Score::where(
            'score_session_id',
            $scoreSession->id
        )->delete();

        // Hapus jenis penilaian
        ScoreSessionType::where(
            'score_session_id',
            $scoreSession->id
        )->delete();

        // Hapus sesi penilaian
        $scoreSession->delete();

        // Hitung jumlah sesi penilaian tersisa
        $remaining = $classroom->scoreSessions()->count();

        // Hitung halaman terakhir
        $lastPage = max(
            1,
            (int) ceil($remaining / 10)
        );

        // Sesuaikan halaman tujuan
        $page = min(
            max(1, (int) $request->input('score_page', 1)),
            $lastPage
        );

        return redirect()
            ->route('classrooms.show', [
                'classroom' => $classroom->id,
                'score_page' => $page,
            ])
            ->with('activeTab', 'scores')
            ->with('success', 'Penilaian berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function store(Request $request, Classroom $classroom)
    {
        $request->validate([
            'schedule_id' => 'required|exists:schedules,id',
            'status' => 'required|array',
            'status.*' => 'required|in:Hadir,Izin,Sakit,Alpha',
        ]);

        DB::transaction(function () use ($request, $classroom) {

            $schedule = Schedule::findOrFail($request->schedule_id);

            // Pastikan jadwal milik kelas ini
            if ($schedule->classroom_id != $classroom->id) {
                abort(404);
            }

            // Gunakan sesi yang sudah ada jika kombinasi kelas,
            // jadwal, dan tanggalnya sudah terdaftar.
            $session = AttendanceSession::firstOrCreate([
                'classroom_id' => $classroom->id,
                'schedule_id' => $schedule->id,
                'attendance_date' => $schedule->schedule_date,
            ]);

            // Simpan atau perbarui absensi masing-masing peserta.
            foreach ($request->status as $participantClassroomId => $status) {

                // Pastikan peserta berasal dari kelas ini
                if (!$classroom->participantClassrooms()
                    ->where('id', $participantClassroomId)
                    ->exists()) {
                    abort(404);
                }

                Attendance::updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'participant_classroom_id' => $participantClassroomId,
                    ],
                    [
                        'status' => $status,
                    ]
                );
            }
        });

        // Pertahankan halaman pagination absensi
        $page = max(
            1,
            (int) $request->input('attendance_page', 1)
        );

        return redirect()
            ->route('classrooms.show', [
                'classroom' => $classroom->id,
                'attendance_page' => $page,
            ])
            ->with('success', 'Absensi berhasil disimpan.');
    }

    public function update(
        Request $request,
        Classroom $classroom,
        AttendanceSession $attendanceSession
    ) {
        // Pastikan sesi absensi memang milik kelas ini
        if ($attendanceSession->classroom_id != $classroom->id) {
            abort(404);
        }

        $request->validate([
            'schedule_id' => 'required|exists:schedules,id',
            'status' => 'required|array',
            'status.*' => 'required|in:Hadir,Izin,Sakit,Alpha',
        ]);

        $schedule = Schedule::findOrFail($request->schedule_id);

        // Pastikan jadwal milik kelas ini
        if ($schedule->classroom_id != $classroom->id) {
            abort(404);
        }

        DB::transaction(function () use (
            $request,
            $schedule,
            $attendanceSession
        ) {

            // Perbarui jadwal dan tanggal absensi
            $attendanceSession->update([
                'schedule_id' => $schedule->id,
                'attendance_date' => $schedule->schedule_date,
            ]);

            // Perbarui status kehadiran peserta
            foreach ($request->status as $attendanceId => $status) {

                Attendance::where('id', $attendanceId)
                    ->where('attendance_session_id', $attendanceSession->id)
                    ->firstOrFail()
                    ->update([
                        'status' => $status,
                    ]);
            }
        });

        // Pertahankan halaman pagination absensi
        $page = max(
            1,
            (int) $request->input('attendance_page', 1)
        );

        return redirect()
            ->route('classrooms.show', [
                'classroom' => $classroom->id,
                'attendance_page' => $page,
            ])
            ->with('success', 'Absensi berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        Classroom $classroom,
        AttendanceSession $attendanceSession
    ) {
        // Pastikan attendance session memang milik kelas ini
        if ($attendanceSession->classroom_id != $classroom->id) {
            abort(404);
        }

        // Absensi tidak boleh dihapus setelah 12 jam
        if ($attendanceSession->created_at->diffInHours(now()) >= 12) {

            $page = max(
                1,
                (int) $request->input('attendance_page', 1)
            );

            return redirect()
                ->route('classrooms.show', [
                    'classroom' => $classroom->id,
                    'attendance_page' => $page,
                ])
                ->with(
                    'error',
                    'Absensi tidak dapat dihapus karena sudah lebih dari 12 jam.'
                );
        }

        // Hapus sesi absensi
        $attendanceSession->delete();

        // Hitung jumlah sesi yang masih tersisa
        $remaining = $classroom->attendanceSessions()->count();

        // Tentukan halaman terakhir
        $lastPage = max(
            1,
            (int) ceil($remaining / 10)
        );

        // Sesuaikan halaman jika data terakhir dihapus
        $page = min(
            max(1, (int) $request->input('attendance_page', 1)),
            $lastPage
        );

        return redirect()
            ->route('classrooms.show', [
                'classroom' => $classroom->id,
                'attendance_page' => $page,
            ])
            ->with('success', 'Absensi berhasil dihapus.');
    }
}

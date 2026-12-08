<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ReportDashboardController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'start_date'  => ['nullable', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
            'program_id'  => ['nullable', 'integer', 'exists:programs,id'],
            'wave_id'     => ['nullable', 'integer', 'exists:waves,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $endDate = $validated['end_date'] ?? now()->toDateString();

        $startDate = $validated['start_date']
            ?? Carbon::parse($endDate)->startOfYear()->toDateString();

        if ($startDate > $endDate) {
            return back()
                ->withErrors(['start_date' => 'Tanggal awal tidak boleh melebihi tanggal akhir.'])
                ->withInput();
        }

        $startDateTime = $startDate . ' 00:00:00';
        $endDateTime   = $endDate . ' 23:59:59';

        /*
        |--------------------------------------------------------------------------
        | MASTER FILTER
        |--------------------------------------------------------------------------
        */

        $programs = DB::table('programs')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $waves = DB::table('waves')
            ->select('id', 'name')
            ->orderByDesc('year')
            ->orderBy('name')
            ->get();

        $classrooms = DB::table('classrooms')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | QUERY DASAR PENDAFTARAN
        |--------------------------------------------------------------------------
        */

        $registrationQuery = function () use ($request) {
            $query = DB::table('participant_wave_programs as pwp')
                ->join('participants as p', 'p.id', '=', 'pwp.participant_id')
                ->join('wave_programs as wp', 'wp.id', '=', 'pwp.wave_program_id')
                ->leftJoin(
                    'participant_classrooms as pc',
                    'pc.participant_wave_program_id',
                    '=',
                    'pwp.id'
                )
                ->whereNull('p.deleted_at');

            if ($request->filled('program_id')) {
                $query->where('wp.program_id', $request->program_id);
            }

            if ($request->filled('wave_id')) {
                $query->where('wp.wave_id', $request->wave_id);
            }

            if ($request->filled('classroom_id')) {
                $query->where('pc.classroom_id', $request->classroom_id);
            }

            return $query;
        };

        $registrationBase = $registrationQuery();

        /*
        |--------------------------------------------------------------------------
        | QUERY IDENTITAS PESERTA
        |--------------------------------------------------------------------------
        | Tanpa filter program/gelombang/kelas, semua identitas peserta dihitung,
        | termasuk peserta yang belum mempunyai pendaftaran kelas.
        |--------------------------------------------------------------------------
        */
        $participantIdentityQuery = function () use ($request) {
            $query = DB::table('participants as p')->whereNull('p.deleted_at');

            if (
                $request->filled('program_id') ||
                $request->filled('wave_id') ||
                $request->filled('classroom_id')
            ) {
                $query->whereExists(function ($subquery) use ($request) {
                    $subquery->select(DB::raw(1))
                        ->from('participant_wave_programs as pwp')
                        ->join('wave_programs as wp', 'wp.id', '=', 'pwp.wave_program_id')
                        ->whereColumn('pwp.participant_id', 'p.id');

                    if ($request->filled('program_id')) {
                        $subquery->where('wp.program_id', $request->program_id);
                    }

                    if ($request->filled('wave_id')) {
                        $subquery->where('wp.wave_id', $request->wave_id);
                    }

                    if ($request->filled('classroom_id')) {
                        $subquery->join(
                            'participant_classrooms as pc_filter',
                            'pc_filter.participant_wave_program_id',
                            '=',
                            'pwp.id'
                        )->where('pc_filter.classroom_id', $request->classroom_id);
                    }
                });
            }

            return $query;
        };

        $participantIdentityBase = $participantIdentityQuery();

        // Total individu unik dari identitas peserta, bukan jumlah pendaftaran kelas.
        $totalParticipants = (clone $participantIdentityBase)->count('p.id');

        // Total pendaftaran program sesuai filter.
        $totalRegistrations = (clone $registrationBase)
            ->distinct()
            ->count('pwp.id');

        // Peserta baru berdasarkan tanggal pembuatan data peserta.
        $newParticipants = (clone $participantIdentityBase)
            ->whereBetween('p.created_at', [$startDateTime, $endDateTime])
            ->count('p.id');

        // Pendaftaran baru berdasarkan tanggal registrasi program.
        $newRegistrations = (clone $registrationBase)
            ->whereBetween('pwp.created_at', [$startDateTime, $endDateTime])
            ->distinct()
            ->count('pwp.id');

        // Rekap lima status peserta berdasarkan identitas unik.
        $rawStatusCounts = (clone $participantIdentityBase)
            ->select('p.status as participant_status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('p.status')
            ->pluck('total', 'participant_status');

        $participantStatusBreakdown = collect([
            'Aktif',
            'Menunggu Berangkat',
            'Sudah Berangkat',
            'Nonaktif',
            'Keluar',
        ])->map(function ($status) use ($rawStatusCounts) {
            return (object) [
                'participant_status' => $status,
                'total' => (int) $rawStatusCounts->get($status, 0),
            ];
        });

        // Pertahankan status Lulus lama sebagai informasi historis bila masih ada.
        if ($rawStatusCounts->get('Lulus', 0) > 0) {
            $participantStatusBreakdown->push((object) [
                'participant_status' => 'Lulus (Data Lama)',
                'total' => (int) $rawStatusCounts->get('Lulus', 0),
            ]);
        }

        // Daftar kemampuan bahasa di PDF: hanya identitas yang sudah diisi.
        $languageAbilityParticipants = (clone $participantIdentityBase)
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->whereNotNull('p.language_abilities')
            ->whereRaw("TRIM(p.language_abilities) <> ''")
            ->select('p.id', 'u.name', 'p.status', 'p.language_abilities')
            ->orderBy('u.name')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | JUMLAH PROGRAM, GELOMBANG, DAN KELAS
        |--------------------------------------------------------------------------
        */

        $masterQuery = DB::table('wave_programs as wp')
            ->join('programs as pr', 'pr.id', '=', 'wp.program_id')
            ->join('waves as w', 'w.id', '=', 'wp.wave_id');

        if ($request->filled('program_id')) {
            $masterQuery->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $masterQuery->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $masterQuery->whereExists(function ($subquery) use ($request) {
                $subquery->select(DB::raw(1))
                    ->from('classrooms as cf')
                    ->whereColumn('cf.wave_program_id', 'wp.id')
                    ->where('cf.id', $request->classroom_id);
            });
        }

        $totalPrograms = (clone $masterQuery)
            ->where('pr.is_active', true)
            ->distinct()
            ->count('pr.id');

        $totalWaves = (clone $masterQuery)
            ->where('w.is_active', true)
            ->distinct()
            ->count('w.id');

        $classroomQuery = DB::table('classrooms as c')
            ->join('wave_programs as wp', 'wp.id', '=', 'c.wave_program_id');

        if ($request->filled('program_id')) {
            $classroomQuery->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $classroomQuery->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $classroomQuery->where('c.id', $request->classroom_id);
        }

        $totalClassrooms = (clone $classroomQuery)->count('c.id');

        /*
        |--------------------------------------------------------------------------
        | KEHADIRAN
        |--------------------------------------------------------------------------
        */

        $attendanceQuery = DB::table('attendance_sessions as ats')
            ->join('classrooms as c', 'c.id', '=', 'ats.classroom_id')
            ->join('wave_programs as wp', 'wp.id', '=', 'c.wave_program_id')
            ->leftJoin('attendances as a', 'a.attendance_session_id', '=', 'ats.id')
            ->whereBetween('ats.attendance_date', [$startDate, $endDate]);

        if ($request->filled('program_id')) {
            $attendanceQuery->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $attendanceQuery->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $attendanceQuery->where('c.id', $request->classroom_id);
        }

        $totalMeetings = (clone $attendanceQuery)
            ->distinct()
            ->count('ats.id');

        $totalAttendanceRecords = (clone $attendanceQuery)
            ->whereNotNull('a.id')
            ->count('a.id');

        $totalPresent = (clone $attendanceQuery)
            ->where('a.status', 'Hadir')
            ->count('a.id');

        $averageAttendance = $totalAttendanceRecords > 0
            ? round(($totalPresent / $totalAttendanceRecords) * 100, 2)
            : null;

        /*
        |--------------------------------------------------------------------------
        | NILAI AKADEMIK
        |--------------------------------------------------------------------------
        | Rata-rata setiap jenis nilai per peserta terlebih dahulu,
        | kemudian rata-rata komponen tersebut untuk setiap peserta.
        | Ini mengikuti metode ScoreRecapController.
        |--------------------------------------------------------------------------
        */

        $componentScores = DB::table('scores as s')
            ->join('score_sessions as ss', 'ss.id', '=', 's.score_session_id')
            ->join('score_session_types as sst', function ($join) {
                $join->on('sst.score_session_id', '=', 'ss.id')
                    ->on('sst.score_type_id', '=', 's.score_type_id');
            })
            ->join('participant_classrooms as pc', 'pc.id', '=', 's.participant_classroom_id')
            ->join('classrooms as c', 'c.id', '=', 'pc.classroom_id')
            ->join('wave_programs as wp', 'wp.id', '=', 'c.wave_program_id')
            ->whereBetween('ss.assessment_date', [$startDate, $endDate]);

        if ($request->filled('program_id')) {
            $componentScores->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $componentScores->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $componentScores->where('c.id', $request->classroom_id);
        }

        $componentScores = $componentScores
            ->select(
                's.participant_classroom_id',
                's.score_type_id'
            )
            ->selectRaw('AVG(s.score) as component_average')
            ->groupBy('s.participant_classroom_id', 's.score_type_id');

        $participantScores = DB::query()
            ->fromSub($componentScores, 'components')
            ->select('participant_classroom_id')
            ->selectRaw('AVG(component_average) as final_score')
            ->groupBy('participant_classroom_id');

        $averageScore = DB::query()
            ->fromSub($participantScores, 'participant_scores')
            ->avg('final_score');

        $averageScore = $averageScore !== null
            ? round((float) $averageScore, 2)
            : null;

        /*
        |--------------------------------------------------------------------------
        | NILAI SIKAP
        |--------------------------------------------------------------------------
        | Menggunakan rata-rata per jenis sikap, kemudian rata-rata
        | komponen untuk setiap peserta.
        |--------------------------------------------------------------------------
        */

        $attitudeComponents = DB::table('attitude_scores as ats')
            ->join('attitude_sessions as ases', 'ases.id', '=', 'ats.attitude_session_id')
            ->join('attitude_session_types as ast', function ($join) {
                $join->on('ast.attitude_session_id', '=', 'ases.id')
                    ->on('ast.attitude_type_id', '=', 'ats.attitude_type_id');
            })
            ->join('participant_classrooms as pc', 'pc.id', '=', 'ats.participant_classroom_id')
            ->join('classrooms as c', 'c.id', '=', 'pc.classroom_id')
            ->join('wave_programs as wp', 'wp.id', '=', 'c.wave_program_id')
            ->whereBetween('ases.assessment_date', [$startDate, $endDate]);

        if ($request->filled('program_id')) {
            $attitudeComponents->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $attitudeComponents->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $attitudeComponents->where('c.id', $request->classroom_id);
        }

        $attitudeComponents = $attitudeComponents
            ->select(
                'ats.participant_classroom_id',
                'ats.attitude_type_id'
            )
            ->selectRaw('AVG(ats.score) as component_average')
            ->groupBy('ats.participant_classroom_id', 'ats.attitude_type_id');

        $participantAttitudes = DB::query()
            ->fromSub($attitudeComponents, 'components')
            ->select('participant_classroom_id')
            ->selectRaw('AVG(component_average) as final_score')
            ->groupBy('participant_classroom_id');

        $averageAttitude = DB::query()
            ->fromSub($participantAttitudes, 'participant_attitudes')
            ->avg('final_score');

        $averageAttitude = $averageAttitude !== null
            ? round((float) $averageAttitude, 2)
            : null;

        /*
        |--------------------------------------------------------------------------
        | QUERY DASAR TAGIHAN FINAL
        |--------------------------------------------------------------------------
        */

        $invoiceQuery = function () use ($request) {
            $query = DB::table('participant_invoices as pi')
                ->join(
                    'participant_classrooms as pc',
                    'pc.id',
                    '=',
                    'pi.participant_classroom_id'
                )
                ->join(
                    'participant_wave_programs as pwp',
                    'pwp.id',
                    '=',
                    'pc.participant_wave_program_id'
                )
                ->join('wave_programs as wp', 'wp.id', '=', 'pwp.wave_program_id')
                ->where('pi.is_final', true);

            if ($request->filled('program_id')) {
                $query->where('wp.program_id', $request->program_id);
            }

            if ($request->filled('wave_id')) {
                $query->where('wp.wave_id', $request->wave_id);
            }

            if ($request->filled('classroom_id')) {
                $query->where('pc.classroom_id', $request->classroom_id);
            }

            return $query;
        };

        $invoiceBase = $invoiceQuery();

        /*
        |--------------------------------------------------------------------------
        | QUERY DASAR TAGIHAN ASRAMA
        |--------------------------------------------------------------------------
        | Tagihan asrama terhubung ke pendaftaran program (PWP), bukan langsung
        | ke kelas. Filter kelas diterapkan dengan whereExists agar satu tagihan
        | tidak terhitung berulang apabila PWP memiliki beberapa catatan kelas.
        |--------------------------------------------------------------------------
        */
        $dormitoryChargeQuery = function () use ($request) {
            $query = DB::table('dormitory_monthly_charges as dmc')
                ->join('participant_wave_programs as pwp', 'pwp.id', '=', 'dmc.participant_wave_program_id')
                ->join('wave_programs as wp', 'wp.id', '=', 'pwp.wave_program_id')
                ->where('dmc.status', '!=', 'Dibatalkan');

            if ($request->filled('program_id')) {
                $query->where('wp.program_id', $request->program_id);
            }

            if ($request->filled('wave_id')) {
                $query->where('wp.wave_id', $request->wave_id);
            }

            if ($request->filled('classroom_id')) {
                $query->whereExists(function ($subquery) use ($request) {
                    $subquery->select(DB::raw(1))
                        ->from('participant_classrooms as pc_dormitory_filter')
                        ->whereColumn(
                            'pc_dormitory_filter.participant_wave_program_id',
                            'dmc.participant_wave_program_id'
                        )
                        ->where('pc_dormitory_filter.classroom_id', $request->classroom_id);
                });
            }

            return $query;
        };

        $dormitoryChargeBase = $dormitoryChargeQuery();

        // Tagihan yang dibuat dalam periode: pendidikan dan asrama dihitung terpisah dahulu.
        $totalInvoiceEducation = (float) (clone $invoiceBase)
            ->whereBetween('pi.created_at', [$startDateTime, $endDateTime])
            ->sum('pi.total_amount');

        $totalInvoiceDormitory = (float) (clone $dormitoryChargeBase)
            ->whereBetween('dmc.created_at', [$startDateTime, $endDateTime])
            ->sum('dmc.amount');

        $totalInvoice = $totalInvoiceEducation + $totalInvoiceDormitory;

        // Total pembayaran yang benar-benar tercatat pada periode.
        $paymentQuery = DB::table('payments as pay')
            ->join(
                'participant_invoices as pi',
                'pi.id',
                '=',
                'pay.participant_invoice_id'
            )
            ->join(
                'participant_classrooms as pc',
                'pc.id',
                '=',
                'pi.participant_classroom_id'
            )
            ->join(
                'participant_wave_programs as pwp',
                'pwp.id',
                '=',
                'pc.participant_wave_program_id'
            )
            ->join('wave_programs as wp', 'wp.id', '=', 'pwp.wave_program_id')
            ->where('pi.is_final', true)
            ->whereBetween('pay.payment_date', [$startDate, $endDate]);

        if ($request->filled('program_id')) {
            $paymentQuery->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $paymentQuery->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $paymentQuery->where('pc.classroom_id', $request->classroom_id);
        }

        $totalPaidEducation = (float) (clone $paymentQuery)->sum('pay.amount');

        // Pembayaran asrama mengikuti tanggal transaksi pada dormitory_charge_payments.
        $dormitoryPaymentQuery = DB::table('dormitory_charge_payments as dcp')
            ->join('dormitory_monthly_charges as dmc', 'dmc.id', '=', 'dcp.dormitory_monthly_charge_id')
            ->join('participant_wave_programs as pwp', 'pwp.id', '=', 'dmc.participant_wave_program_id')
            ->join('wave_programs as wp', 'wp.id', '=', 'pwp.wave_program_id')
            ->where('dmc.status', '!=', 'Dibatalkan')
            ->whereBetween('dcp.payment_date', [$startDate, $endDate]);

        if ($request->filled('program_id')) {
            $dormitoryPaymentQuery->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $dormitoryPaymentQuery->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $dormitoryPaymentQuery->whereExists(function ($subquery) use ($request) {
                $subquery->select(DB::raw(1))
                    ->from('participant_classrooms as pc_dormitory_payment_filter')
                    ->whereColumn(
                        'pc_dormitory_payment_filter.participant_wave_program_id',
                        'dmc.participant_wave_program_id'
                    )
                    ->where('pc_dormitory_payment_filter.classroom_id', $request->classroom_id);
            });
        }

        $totalPaidDormitory = (float) (clone $dormitoryPaymentQuery)->sum('dcp.amount');
        $totalPaid = $totalPaidEducation + $totalPaidDormitory;

        // Piutang saat ini: seluruh tagihan aktif sesuai filter, bukan saldo historis akhir periode.
        $totalRemainingEducation = (float) (clone $invoiceBase)
            ->selectRaw(
                'COALESCE(SUM(GREATEST(COALESCE(pi.total_amount, 0) - COALESCE(pi.paid_amount, 0), 0)), 0) as remaining'
            )
            ->value('remaining');

        $totalRemainingDormitory = (float) (clone $dormitoryChargeBase)
            ->selectRaw(
                'COALESCE(SUM(GREATEST(COALESCE(dmc.amount, 0) - COALESCE(dmc.paid_amount, 0), 0)), 0) as remaining'
            )
            ->value('remaining');

        $totalRemaining = $totalRemainingEducation + $totalRemainingDormitory;


        /*
        |--------------------------------------------------------------------------
        | TABEL PESERTA PER PROGRAM DAN GELOMBANG
        |--------------------------------------------------------------------------
        */

        $participantBreakdown = (clone $registrationBase)
            ->join('programs as pr', 'pr.id', '=', 'wp.program_id')
            ->join('waves as w', 'w.id', '=', 'wp.wave_id')
            ->select(
                'pr.name as program_name',
                'w.name as wave_name'
            )
            ->selectRaw('COUNT(DISTINCT p.id) as total_participants')
            ->selectRaw('COUNT(DISTINCT pwp.id) as total_registrations')
            ->groupBy('pr.name', 'w.name')
            ->orderBy('pr.name')
            ->orderBy('w.name')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | TABEL KELAS DAN KAPASITAS
        |--------------------------------------------------------------------------
        */

        $classBreakdownQuery = DB::table('classrooms as c')
            ->join('wave_programs as wp', 'wp.id', '=', 'c.wave_program_id')
            ->join('programs as pr', 'pr.id', '=', 'wp.program_id')
            ->join('waves as w', 'w.id', '=', 'wp.wave_id')
            ->leftJoin('participant_classrooms as pc', 'pc.classroom_id', '=', 'c.id')
            ->leftJoin(
                'participant_wave_programs as pwp',
                'pwp.id',
                '=',
                'pc.participant_wave_program_id'
            )
            ->leftJoin('participants as p', function ($join) {
                $join->on('p.id', '=', 'pwp.participant_id')
                    ->whereNull('p.deleted_at');
            });

        if ($request->filled('program_id')) {
            $classBreakdownQuery->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $classBreakdownQuery->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $classBreakdownQuery->where('c.id', $request->classroom_id);
        }

        $classBreakdown = $classBreakdownQuery
            ->select(
                'c.id',
                'c.name as classroom_name',
                'pr.name as program_name',
                'w.name as wave_name',
                'c.capacity'
            )
            ->selectRaw('COUNT(DISTINCT CASE WHEN p.id IS NOT NULL THEN pc.id END) as total_enrollments')
            ->selectRaw('COUNT(DISTINCT p.id) as total_participants')
            ->groupBy(
                'c.id',
                'c.name',
                'pr.name',
                'w.name',
                'c.capacity'
            )
            ->orderBy('pr.name')
            ->orderBy('w.name')
            ->orderBy('c.name')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | TABEL KEHADIRAN BERDASARKAN STATUS
        |--------------------------------------------------------------------------
        */

        $attendanceBreakdown = (clone $attendanceQuery)
            ->selectRaw("COALESCE(a.status, 'Belum Dicatat') as attendance_status")
            ->selectRaw('COUNT(a.id) as total_records')
            ->groupBy('a.status')
            ->orderBy('a.status')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | TABEL RATA-RATA NILAI AKADEMIK PER KELAS
        |--------------------------------------------------------------------------
        */

        $classComponentScores = DB::table('scores as s')
            ->join('score_sessions as ss', 'ss.id', '=', 's.score_session_id')
            ->join('score_session_types as sst', function ($join) {
                $join->on('sst.score_session_id', '=', 'ss.id')
                    ->on('sst.score_type_id', '=', 's.score_type_id');
            })
            ->join(
                'participant_classrooms as pc',
                'pc.id',
                '=',
                's.participant_classroom_id'
            )
            ->join('classrooms as c', 'c.id', '=', 'pc.classroom_id')
            ->join('wave_programs as wp', 'wp.id', '=', 'c.wave_program_id')
            ->whereBetween('ss.assessment_date', [$startDate, $endDate]);

        if ($request->filled('program_id')) {
            $classComponentScores->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $classComponentScores->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $classComponentScores->where('c.id', $request->classroom_id);
        }

        $classComponentScores = $classComponentScores
            ->select(
                'c.id as classroom_id',
                'c.name as classroom_name',
                's.participant_classroom_id',
                's.score_type_id'
            )
            ->selectRaw('AVG(s.score) as component_average')
            ->groupBy(
                'c.id',
                'c.name',
                's.participant_classroom_id',
                's.score_type_id'
            );

        $classParticipantScores = DB::query()
            ->fromSub($classComponentScores, 'components')
            ->select(
                'classroom_id',
                'classroom_name',
                'participant_classroom_id'
            )
            ->selectRaw('AVG(component_average) as final_score')
            ->groupBy(
                'classroom_id',
                'classroom_name',
                'participant_classroom_id'
            );

        $classScoreBreakdown = DB::query()
            ->fromSub($classParticipantScores, 'participant_scores')
            ->select('classroom_id', 'classroom_name')
            ->selectRaw('COUNT(*) as total_assessed_participants')
            ->selectRaw('AVG(final_score) as average_score')
            ->groupBy('classroom_id', 'classroom_name')
            ->orderBy('classroom_name')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | TABEL RATA-RATA SIKAP PER KELAS
        |--------------------------------------------------------------------------
        */

        $classAttitudeComponents = DB::table('attitude_scores as ats')
            ->join(
                'attitude_sessions as ases',
                'ases.id',
                '=',
                'ats.attitude_session_id'
            )
            ->join('attitude_session_types as ast', function ($join) {
                $join->on('ast.attitude_session_id', '=', 'ases.id')
                    ->on('ast.attitude_type_id', '=', 'ats.attitude_type_id');
            })
            ->join(
                'participant_classrooms as pc',
                'pc.id',
                '=',
                'ats.participant_classroom_id'
            )
            ->join('classrooms as c', 'c.id', '=', 'pc.classroom_id')
            ->join('wave_programs as wp', 'wp.id', '=', 'c.wave_program_id')
            ->whereBetween('ases.assessment_date', [$startDate, $endDate]);

        if ($request->filled('program_id')) {
            $classAttitudeComponents->where('wp.program_id', $request->program_id);
        }

        if ($request->filled('wave_id')) {
            $classAttitudeComponents->where('wp.wave_id', $request->wave_id);
        }

        if ($request->filled('classroom_id')) {
            $classAttitudeComponents->where('c.id', $request->classroom_id);
        }

        $classAttitudeComponents = $classAttitudeComponents
            ->select(
                'c.id as classroom_id',
                'c.name as classroom_name',
                'ats.participant_classroom_id',
                'ats.attitude_type_id'
            )
            ->selectRaw('AVG(ats.score) as component_average')
            ->groupBy(
                'c.id',
                'c.name',
                'ats.participant_classroom_id',
                'ats.attitude_type_id'
            );

        $classParticipantAttitudes = DB::query()
            ->fromSub($classAttitudeComponents, 'components')
            ->select(
                'classroom_id',
                'classroom_name',
                'participant_classroom_id'
            )
            ->selectRaw('AVG(component_average) as final_score')
            ->groupBy(
                'classroom_id',
                'classroom_name',
                'participant_classroom_id'
            );

        $classAttitudeBreakdown = DB::query()
            ->fromSub($classParticipantAttitudes, 'participant_attitudes')
            ->select('classroom_id', 'classroom_name')
            ->selectRaw('COUNT(*) as total_assessed_participants')
            ->selectRaw('AVG(final_score) as average_score')
            ->groupBy('classroom_id', 'classroom_name')
            ->orderBy('classroom_name')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | TABEL TAGIHAN PER PROGRAM DAN GELOMBANG
        |--------------------------------------------------------------------------
        | Menampilkan posisi tagihan final saat ini.
        |--------------------------------------------------------------------------
        */

        $invoiceBreakdown = (clone $invoiceBase)
            ->join('programs as pr', 'pr.id', '=', 'wp.program_id')
            ->join('waves as w', 'w.id', '=', 'wp.wave_id')
            ->select(
                'pr.name as program_name',
                'w.name as wave_name'
            )
            ->selectRaw('COUNT(DISTINCT pi.id) as total_invoices')
            ->selectRaw('SUM(pi.total_amount) as total_invoice')
            ->selectRaw('SUM(pi.paid_amount) as total_paid')
            ->selectRaw("
                SUM(
                    GREATEST(
                        COALESCE(pi.total_amount, 0) -
                        COALESCE(pi.paid_amount, 0),
                        0
                    )
                ) as total_remaining
            ")
            ->groupBy('pr.name', 'w.name')
            ->orderBy('pr.name')
            ->orderBy('w.name')
            ->get();

        // Posisi tagihan asrama per program dan gelombang, terpisah dari tagihan pendidikan.
        $dormitoryBreakdown = (clone $dormitoryChargeBase)
            ->join('programs as pr', 'pr.id', '=', 'wp.program_id')
            ->join('waves as w', 'w.id', '=', 'wp.wave_id')
            ->select(
                'pr.name as program_name',
                'w.name as wave_name'
            )
            ->selectRaw('COUNT(DISTINCT dmc.id) as total_charges')
            ->selectRaw('COALESCE(SUM(dmc.amount), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(dmc.paid_amount), 0) as total_paid')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(dmc.amount, 0) - COALESCE(dmc.paid_amount, 0), 0)), 0) as total_remaining')
            ->groupBy('pr.name', 'w.name')
            ->orderBy('pr.name')
            ->orderBy('w.name')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | TABEL PENERIMAAN BERDASARKAN JENIS DAN KANAL PEMBAYARAN
        |--------------------------------------------------------------------------
        */

        $educationPaymentBreakdown = (clone $paymentQuery)
            ->selectRaw("COALESCE(pay.payment_type, 'Tidak diketahui') as payment_type")
            ->selectRaw("COALESCE(pay.payment_channel, 'Tidak diketahui') as payment_channel")
            ->selectRaw('COUNT(pay.id) as total_transactions')
            ->selectRaw('SUM(pay.amount) as total_amount')
            ->groupBy('pay.payment_type', 'pay.payment_channel')
            ->get();

        // Pada pembayaran asrama, payment_method dipetakan ke payment_channel.
        $dormitoryPaymentBreakdown = (clone $dormitoryPaymentQuery)
            ->selectRaw("'Asrama' as payment_type")
            ->selectRaw("COALESCE(dcp.payment_method, 'Tidak diketahui') as payment_channel")
            ->selectRaw('COUNT(dcp.id) as total_transactions')
            ->selectRaw('SUM(dcp.amount) as total_amount')
            ->groupBy('dcp.payment_method')
            ->get();

        // Gabungkan hasil dua sumber tanpa menggandakan transaksi.
        $paymentBreakdown = collect()
            ->concat($educationPaymentBreakdown)
            ->concat($dormitoryPaymentBreakdown)
            ->groupBy(function ($row) {
                return $row->payment_type . '|' . $row->payment_channel;
            })
            ->map(function ($rows) {
                $first = $rows->first();

                return (object) [
                    'payment_type' => $first->payment_type,
                    'payment_channel' => $first->payment_channel,
                    'total_transactions' => (int) $rows->sum('total_transactions'),
                    'total_amount' => (float) $rows->sum('total_amount'),
                ];
            })
            ->sortBy(function ($row) {
                return strtolower($row->payment_type . '|' . $row->payment_channel);
            })
            ->values();


        /*
        |--------------------------------------------------------------------------
        | KIRIM DATA KE VIEW
        |--------------------------------------------------------------------------
        */

        return view('reports.overview', compact(
            'programs',
            'waves',
            'classrooms',
            'startDate',
            'endDate',
            'totalParticipants',
            'participantStatusBreakdown',
            'languageAbilityParticipants',
            'totalRegistrations',
            'newParticipants',
            'newRegistrations',
            'totalPrograms',
            'totalWaves',
            'totalClassrooms',
            'totalMeetings',
            'totalAttendanceRecords',
            'totalPresent',
            'averageAttendance',
            'averageScore',
            'averageAttitude',
            'totalInvoice',
            'totalInvoiceEducation',
            'totalInvoiceDormitory',
            'totalPaid',
            'totalPaidEducation',
            'totalPaidDormitory',
            'totalRemaining',
            'totalRemainingEducation',
            'totalRemainingDormitory',
            'participantBreakdown',
            'classBreakdown',
            'attendanceBreakdown',
            'classScoreBreakdown',
            'classAttitudeBreakdown',
            'invoiceBreakdown',
            'dormitoryBreakdown',
            'paymentBreakdown',
        ));
    }

    public function exportPdf(Request $request)
    {
        // Gunakan perhitungan dan filter yang sama dengan dashboard.
        $dashboardView = $this->index($request);

        // Jika validasi gagal dan menghasilkan redirect, kembalikan responsnya.
        if (!$dashboardView instanceof \Illuminate\View\View) {
            return $dashboardView;
        }

        $data = $dashboardView->getData();

        $data['generatedAt'] = now();

        $pdf = Pdf::loadView('reports.overview-pdf', $data)
            ->setPaper('a4', 'landscape');

        $filename = 'Laporan-Terpadu-LPK-Mirai-Gresik-'
            . now()->format('Ymd-His')
            . '.pdf';

        return $pdf->download($filename);
    }
}

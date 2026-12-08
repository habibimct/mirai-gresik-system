<?php

namespace App\Http\Controllers;

use App\Exports\FinanceReportExport;
use App\Models\Classroom;
use App\Models\DormitoryChargePayment;
use App\Models\DormitoryMonthlyCharge;
use App\Models\ParticipantInvoice;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Wave;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class FinanceReportController extends Controller
{
    public function index(Request $request)
    {
        $programs = Program::orderBy('name')->get();
        $waves = Wave::orderBy('name')->get();

        $classroomQuery = Classroom::with([
            'waveProgram.wave',
            'waveProgram.program',
        ]);

        if ($request->filled('program_id')) {
            $classroomQuery->whereHas('waveProgram', function ($query) use ($request) {
                $query->where('program_id', $request->program_id);
            });
        }

        if ($request->filled('wave_id')) {
            $classroomQuery->whereHas('waveProgram', function ($query) use ($request) {
                $query->where('wave_id', $request->wave_id);
            });
        }

        $classrooms = $classroomQuery->orderBy('name')->get();

        $data = $this->getFinanceData($request);

        return view('reports.finances.index', array_merge(
            compact('programs', 'waves', 'classrooms'),
            $data
        ));
    }

    public function exportExcel(Request $request)
    {
        $data = $this->getFinanceData($request);

        return Excel::download(
            new FinanceReportExport($data),
            'Laporan Keuangan Peserta.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $data = $this->getFinanceData($request);

        $pdf = Pdf::loadView('reports.finances.pdf', $data)
            ->setPaper('A4', 'landscape');

        return $pdf->download('Laporan Keuangan Peserta.pdf');
    }

    /**
     * Satu sumber data untuk halaman admin, Excel, dan PDF.
     * Tagihan pendidikan dan asrama tetap dipisah di tabel, tetapi totalnya
     * digabung pada rekap per peserta dan ringkasan keuangan.
     */
    private function getFinanceData(Request $request): array
    {
        // ---------------------------------------------------------
        // TAGIHAN PENDIDIKAN
        // ---------------------------------------------------------
        $invoiceQuery = ParticipantInvoice::with([
            'participantClassroom.participantWaveProgram.participant.user',
            'participantClassroom.participantWaveProgram.waveProgram.program',
            'participantClassroom.classroom.waveProgram.wave',
            'payments.receiver',
        ])->where('is_final', true);

        if ($request->filled('program_id')) {
            $invoiceQuery->whereHas(
                'participantClassroom.participantWaveProgram.waveProgram',
                fn ($query) => $query->where('program_id', $request->program_id)
            );
        }

        if ($request->filled('wave_id')) {
            $invoiceQuery->whereHas(
                'participantClassroom.classroom.waveProgram',
                fn ($query) => $query->where('wave_id', $request->wave_id)
            );
        }

        if ($request->filled('classroom_id')) {
            $invoiceQuery->whereHas(
                'participantClassroom',
                fn ($query) => $query->where('classroom_id', $request->classroom_id)
            );
        }

        $invoices = $invoiceQuery->orderBy('id')->get();

        // ---------------------------------------------------------
        // TAGIHAN ASRAMA
        // ---------------------------------------------------------
        $dormitoryChargeQuery = DormitoryMonthlyCharge::with([
            'participant.user',
            'participantWaveProgram.waveProgram.program',
            'participantWaveProgram.waveProgram.wave',
            'participantWaveProgram.participantClassroom.classroom',
        ])
            ->where('status', '!=', 'Dibatalkan');

        if ($request->filled('program_id')) {
            $dormitoryChargeQuery->whereHas(
                'participantWaveProgram.waveProgram',
                fn ($query) => $query->where('program_id', $request->program_id)
            );
        }

        if ($request->filled('wave_id')) {
            $dormitoryChargeQuery->whereHas(
                'participantWaveProgram.waveProgram',
                fn ($query) => $query->where('wave_id', $request->wave_id)
            );
        }

        if ($request->filled('classroom_id')) {
            $dormitoryChargeQuery->whereHas(
                'participantWaveProgram.participantClassroom',
                fn ($query) => $query->where('classroom_id', $request->classroom_id)
            );
        }

        $dormitoryCharges = $dormitoryChargeQuery
            ->orderByDesc('billing_year')
            ->orderByDesc('billing_month')
            ->orderBy('id')
            ->get();

        // ---------------------------------------------------------
        // RIWAYAT PEMBAYARAN PENDIDIKAN
        // ---------------------------------------------------------
        $payments = $invoices->isEmpty()
            ? collect()
            : Payment::with([
                'invoice.participantClassroom.participantWaveProgram.participant.user',
                'receiver',
            ])
                ->whereIn('participant_invoice_id', $invoices->pluck('id'))
                ->orderByDesc('payment_date')
                ->orderByDesc('id')
                ->get();

        // ---------------------------------------------------------
        // RIWAYAT PEMBAYARAN ASRAMA
        // ---------------------------------------------------------
        $dormitoryPayments = $dormitoryCharges->isEmpty()
            ? collect()
            : DormitoryChargePayment::with([
                'charge.participant.user',
                'receiver',
            ])
                ->whereIn('dormitory_monthly_charge_id', $dormitoryCharges->pluck('id'))
                ->orderByDesc('payment_date')
                ->orderByDesc('id')
                ->get();

        // ---------------------------------------------------------
        // REKAP PER PESERTA: PENDIDIKAN + ASRAMA
        // ---------------------------------------------------------
        $participantTotals = [];

        $addParticipantTotal = function ($participant, float $amount, float $paid, string $type) use (&$participantTotals) {
            if (!$participant) {
                return;
            }

            $participantId = (int) $participant->id;

            if (!isset($participantTotals[$participantId])) {
                $participantTotals[$participantId] = [
                    'participant' => $participant,
                    'total_tagihan_pendidikan' => 0.0,
                    'total_dibayar_pendidikan' => 0.0,
                    'total_tagihan_asrama' => 0.0,
                    'total_dibayar_asrama' => 0.0,
                ];
            }

            $participantTotals[$participantId]['total_tagihan_' . $type] += $amount;
            $participantTotals[$participantId]['total_dibayar_' . $type] += $paid;
        };

        foreach ($invoices as $invoice) {
            $participant = $invoice->participantClassroom
                ?->participantWaveProgram
                ?->participant;

            $addParticipantTotal(
                $participant,
                (float) $invoice->total_amount,
                (float) $invoice->paid_amount,
                'pendidikan'
            );
        }

        foreach ($dormitoryCharges as $charge) {
            $addParticipantTotal(
                $charge->participant,
                (float) $charge->amount,
                (float) $charge->paid_amount,
                'asrama'
            );
        }

        $participantSummaries = collect(array_values($participantTotals))
            ->map(function (array $summary) {
                $totalTagihanPendidikan = $summary['total_tagihan_pendidikan'];
                $totalDibayarPendidikan = $summary['total_dibayar_pendidikan'];
                $totalTagihanAsrama = $summary['total_tagihan_asrama'];
                $totalDibayarAsrama = $summary['total_dibayar_asrama'];

                $totalTagihan = $totalTagihanPendidikan + $totalTagihanAsrama;
                $totalDibayar = $totalDibayarPendidikan + $totalDibayarAsrama;
                $sisaTagihan = max(0, $totalTagihan - $totalDibayar);

                if ($totalTagihan <= 0) {
                    $status = 'Belum Ada Tagihan';
                } elseif ($sisaTagihan <= 0) {
                    $status = 'Lunas';
                } elseif ($totalDibayar > 0) {
                    $status = 'Sebagian';
                } else {
                    $status = 'Belum Bayar';
                }

                return array_merge($summary, [
                    'total_tagihan' => $totalTagihan,
                    'total_dibayar' => $totalDibayar,
                    'sisa_tagihan' => $sisaTagihan,
                    'status' => $status,
                ]);
            })
            ->sortBy(fn ($summary) => $summary['participant']->user?->name ?? '')
            ->values();

        // ---------------------------------------------------------
        // RINGKASAN KEUANGAN
        // ---------------------------------------------------------
        $totalEducationInvoice = (float) $invoices->sum('total_amount');
        $totalEducationPaid = (float) $invoices->sum('paid_amount');
        $totalEducationRemaining = (float) $invoices->sum(function ($invoice) {
            return max(0, (float) $invoice->total_amount - (float) $invoice->paid_amount);
        });

        $totalDormitoryInvoice = (float) $dormitoryCharges->sum('amount');
        $totalDormitoryPaid = (float) $dormitoryCharges->sum('paid_amount');
        $totalDormitoryRemaining = (float) $dormitoryCharges->sum(function ($charge) {
            return max(0, (float) $charge->amount - (float) $charge->paid_amount);
        });

        $totalInvoice = $totalEducationInvoice + $totalDormitoryInvoice;
        $totalPaid = $totalEducationPaid + $totalDormitoryPaid;
        $totalRemaining = $totalEducationRemaining + $totalDormitoryRemaining;
        $percentPaid = $totalInvoice > 0
            ? round(($totalPaid / $totalInvoice) * 100, 2)
            : 0;

        return [
            'invoices' => $invoices,
            'dormitoryCharges' => $dormitoryCharges,
            'payments' => $payments,
            'dormitoryPayments' => $dormitoryPayments,
            'participantSummaries' => $participantSummaries,
            'program' => $request->filled('program_id') ? Program::find($request->program_id) : null,
            'wave' => $request->filled('wave_id') ? Wave::find($request->wave_id) : null,
            'classroom' => $request->filled('classroom_id') ? Classroom::find($request->classroom_id) : null,
            'totalEducationInvoice' => $totalEducationInvoice,
            'totalEducationPaid' => $totalEducationPaid,
            'totalEducationRemaining' => $totalEducationRemaining,
            'totalDormitoryInvoice' => $totalDormitoryInvoice,
            'totalDormitoryPaid' => $totalDormitoryPaid,
            'totalDormitoryRemaining' => $totalDormitoryRemaining,
            'totalInvoice' => $totalInvoice,
            'totalPaid' => $totalPaid,
            'totalRemaining' => $totalRemaining,
            'percentPaid' => $percentPaid,
        ];
    }

    public function getClassrooms(Request $request)
    {
        $query = Classroom::query();

        if ($request->filled('program_id')) {
            $query->whereHas('waveProgram', function ($q) use ($request) {
                $q->where('program_id', $request->program_id);
            });
        }

        if ($request->filled('wave_id')) {
            $query->whereHas('waveProgram', function ($q) use ($request) {
                $q->where('wave_id', $request->wave_id);
            });
        }

        return response()->json(
            $query->orderBy('name')->get(['id', 'name'])
        );
    }
}

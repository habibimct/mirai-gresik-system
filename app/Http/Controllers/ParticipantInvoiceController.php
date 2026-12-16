<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\DormitoryMonthlyCharge;
use App\Models\ParticipantClassroom;
use App\Models\ParticipantInvoice;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Wave;
use App\Models\PortalFeatureSetting;
use App\Services\ParticipantFeeInvoiceSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParticipantInvoiceController extends Controller
{
    public function __construct(private ParticipantFeeInvoiceSyncService $syncService) {}

    // Ganti HANYA method index() pada ParticipantInvoiceController dengan method ini.
    // Method ini mempertahankan daftar tagihan, pembayaran, dan tagihan asrama.
    public function index(Request $request)
    {
        $programs = Program::orderBy('name')->get();
        $waves = Wave::orderBy('name')->get();

        $classrooms = Classroom::whereHas('waveProgram', function ($query) use ($request) {
            if ($request->filled('wave_id')) {
                $query->where('wave_id', $request->wave_id);
            }
        })
            ->orderBy('name')
            ->get();

        $participants = collect();
        $payments = collect();
        $dormitoryCharges = collect();

        if ($request->filled('classroom_id')) {
            $participants = ParticipantClassroom::with([
                'participantWaveProgram.participant.user',
                'participantWaveProgram.waveProgram.program',
                'classroom.waveProgram.wave',
                'invoice.items',
            ])
                ->where('classroom_id', $request->classroom_id)
                ->get();

            $payments = Payment::with([
                'invoice.participantClassroom.participantWaveProgram.participant.user',
                'receiver',
            ])
                ->whereHas('invoice.participantClassroom', function ($query) use ($request) {
                    $query->where('classroom_id', $request->classroom_id);
                })
                ->latest('payment_date')
                ->get();

            $dormitoryCharges = DormitoryMonthlyCharge::with([
                'participant.user',
                'payments',
            ])
                ->whereHas('participantWaveProgram.participantClassroom', function ($query) use ($request) {
                    $query->where('classroom_id', $request->classroom_id);
                })
                ->orderByDesc('billing_year')
                ->orderByDesc('billing_month')
                ->orderBy('participant_id')
                ->get();
        }

        $participantPaymentButtonEnabled = PortalFeatureSetting::isEnabled(
            PortalFeatureSetting::PARTICIPANT_PAYMENT_BUTTON
        );

        return view('finance.participant-invoices.index', compact(
            'programs',
            'waves',
            'classrooms',
            'participants',
            'payments',
            'dormitoryCharges',
            'participantPaymentButtonEnabled'
        ));
    }

    public function show(ParticipantInvoice $participantInvoice)
    {
        $participantInvoice->load([
            'items',
            'payments.receiver',
            'participantClassroom.participantWaveProgram.participant.user',
            'participantClassroom.participantWaveProgram.waveProgram.program',
            'participantClassroom.classroom.waveProgram.wave',
        ]);

        return view('finance.participant-invoices.partials.show', compact('participantInvoice'));
    }

    public function finalize(ParticipantInvoice $participantInvoice)
    {
        $alreadyFinal = DB::transaction(function () use ($participantInvoice) {
            $invoice = ParticipantInvoice::query()
                ->whereKey($participantInvoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invoice->is_final) {
                return true;
            }

            if (! $invoice->items()->exists()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice belum memiliki rincian biaya. Terapkan biaya kepada peserta terlebih dahulu.',
                ]);
            }

            $this->syncService->recalculateInvoice($invoice);
            $invoice->update(['is_final' => true]);

            return false;
        });

        if ($alreadyFinal) {
            return back()->with('warning', 'Tagihan peserta tersebut sudah berstatus final.');
        }

        return back()->with('success', 'Tagihan berhasil difinalkan dan sekarang dapat dilihat oleh peserta.');
    }

    public function destroy(ParticipantInvoice $participantInvoice)
    {
        if ($participantInvoice->payments()->exists()) {
            return back()->with('error', 'Invoice tidak dapat dihapus karena sudah memiliki riwayat pembayaran.');
        }

        if ($participantInvoice->is_final) {
            return back()->with('error', 'Invoice final tidak dapat dihapus. Buka kembali invoice hanya melalui prosedur koreksi yang berwenang.');
        }

        $participantInvoice->delete();

        return redirect()->route('finance.participant-invoices.index')
            ->with('success', 'Invoice draft berhasil dihapus. Rincian biaya peserta tetap tersimpan dan invoice dapat dibuat kembali otomatis.');
    }

    public function whatsappData(ParticipantInvoice $participantInvoice)
    {
        $participantInvoice->load([
            'items',
            'participantClassroom.participantWaveProgram.participant.user',
            'participantClassroom.participantWaveProgram.waveProgram.program',
            'participantClassroom.classroom.waveProgram.wave',
        ]);

        $user = $participantInvoice->participantClassroom->participantWaveProgram->participant->user;
        $program = $participantInvoice->participantClassroom->participantWaveProgram->waveProgram->program->name;
        $wave = $participantInvoice->participantClassroom->classroom->waveProgram->wave->name;

        $detail = '';
        foreach ($participantInvoice->items as $item) {
            $detail .= "• {$item->fee_name} : Rp " . number_format($item->amount, 0, ',', '.') . "\n";
        }

        $total = number_format($participantInvoice->total_amount, 0, ',', '.');
        $paid = number_format($participantInvoice->paid_amount, 0, ',', '.');
        $remaining = number_format($participantInvoice->total_amount - $participantInvoice->paid_amount, 0, ',', '.');

        $message = "Yth. {$user->name},\n\nBerikut informasi tagihan Anda.\n\nProgram: {$program}\nGelombang: {$wave}\n\n=========================\nRINCIAN BIAYA\n=========================\n\n{$detail}\n=========================\n\nTotal Tagihan: Rp {$total}\nSudah Dibayar: Rp {$paid}\nSisa Tagihan: Rp {$remaining}";

        return response()->json([
            'id' => $participantInvoice->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'message' => $message,
        ]);
    }

    /**
     * Menampilkan invoice pendidikan final dan tagihan Asrama milik peserta login.
     */
    // Ganti HANYA method myInvoices() dengan method berikut.
    // Versi ini mempertahankan tagihan pendidikan + tagihan asrama yang digunakan
    // pada UI akun peserta Tailwind dari patch sebelumnya.
    public function myInvoices()
    {
        $participant = Auth::user()->participant;

        if (! $participant) {
            abort(403, 'Akun ini belum terhubung dengan data peserta.');
        }

        $invoices = ParticipantInvoice::with([
            'items',
            'participantClassroom.participantWaveProgram.waveProgram.program',
            'participantClassroom.classroom.waveProgram.wave',
            'payments',
        ])
            ->where('is_final', true)
            ->whereHas('participantClassroom.participantWaveProgram', function ($query) use ($participant) {
                $query->where('participant_id', $participant->id);
            })
            ->orderByRaw("CASE WHEN status = 'Belum Bayar' THEN 1 WHEN status = 'Sebagian' THEN 2 WHEN status = 'Lunas' THEN 3 ELSE 4 END")
            ->orderByDesc('id')
            ->get();

        $dormitoryCharges = DormitoryMonthlyCharge::query()
            ->with(['payments' => function ($query) {
                $query->orderBy('payment_date')->orderBy('id');
            }])
            ->where('participant_id', $participant->id)
            ->where('status', '!=', 'Dibatalkan')
            ->orderByDesc('billing_year')
            ->orderByDesc('billing_month')
            ->orderByDesc('id')
            ->get();

        $dormitorySummary = [
            'total' => (float) $dormitoryCharges->sum('amount'),
            'paid' => (float) $dormitoryCharges->sum('paid_amount'),
            'remaining' => (float) $dormitoryCharges->sum(function ($charge) {
                return max(0, (float) $charge->amount - (float) $charge->paid_amount);
            }),
        ];

        $participantPaymentButtonEnabled = PortalFeatureSetting::isEnabled(
            PortalFeatureSetting::PARTICIPANT_PAYMENT_BUTTON
        );

        return view('participants.invoices.index', compact(
            'invoices',
            'dormitoryCharges',
            'dormitorySummary',
            'participantPaymentButtonEnabled'
        ));
    }



    public function unfinalize(ParticipantInvoice $participantInvoice)
    {
        $result = DB::transaction(function () use ($participantInvoice) {
            $invoice = ParticipantInvoice::query()
                ->whereKey($participantInvoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $invoice->is_final) {
                return [
                    'status' => 'already_draft',
                    'payment_count' => $invoice->payments()->count(),
                    'paid_amount' => (float) $invoice->paid_amount,
                ];
            }

            // Catat pembayaran yang sudah ada.
            // Riwayat pembayaran tidak dihapus atau diubah.
            $paymentCount = $invoice->payments()->count();
            $paidAmount = (float) $invoice->paid_amount;

            // Hanya membuka kembali status final invoice.
            $invoice->update([
                'is_final' => false,
            ]);

            return [
                'status' => 'success',
                'payment_count' => $paymentCount,
                'paid_amount' => $paidAmount,
            ];
        });

        if ($result['status'] === 'already_draft') {
            return back()->with(
                'warning',
                'Invoice tersebut sudah berstatus draft.'
            );
        }

        $paymentInfo = '';

        if ($result['payment_count'] > 0 || $result['paid_amount'] > 0) {
            $paymentInfo = ' Riwayat pembayaran tetap dipertahankan sebanyak ' .
                $result['payment_count'] .
                ' transaksi dengan total Rp ' .
                number_format($result['paid_amount'], 0, ',', '.') . '.';
        }

        return back()->with(
            'success',
            'Finalisasi invoice berhasil dibatalkan. Invoice sekarang berstatus draft dan dapat diperbarui kembali.' .
                $paymentInfo
        );
    }


    // Tambahkan method ini di dalam class ParticipantInvoiceController.
    public function updatePaymentButtonSetting(Request $request)
    {
        $validated = $request->validate([
            'is_enabled' => ['required', 'boolean'],
        ]);

        $isEnabled = (bool) $validated['is_enabled'];

        PortalFeatureSetting::query()->updateOrCreate(
            ['key' => PortalFeatureSetting::PARTICIPANT_PAYMENT_BUTTON],
            ['is_enabled' => $isEnabled]
        );

        return back()->with(
            'success',
            $isEnabled
                ? 'Tombol Bayar Sekarang berhasil diaktifkan untuk seluruh peserta.'
                : 'Tombol Bayar Sekarang berhasil dinonaktifkan untuk seluruh peserta.'
        );
    }
}

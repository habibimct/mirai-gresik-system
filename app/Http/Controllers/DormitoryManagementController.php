<?php

namespace App\Http\Controllers;

use App\Models\DormitoryChargePayment;
use App\Models\DormitoryMonthlyCharge;
use App\Models\DormitoryStay;
use App\Models\ParticipantFeeItem;
use App\Services\DormitoryChargeGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DormitoryManagementController extends Controller
{
    public function __construct(private DormitoryChargeGenerator $generator)
    {
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        $period = Carbon::createFromFormat('Y-m', $validated['period'] ?? now()->format('Y-m'))->startOfMonth();
        $periodLabel = $period->translatedFormat('F Y');

        $activeStays = DormitoryStay::query()
            ->with([
                'participant.user',
                'participantWaveProgram.waveProgram.program',
                'participantFeeItem.feeType',
            ])
            ->where('status', 'active')
            ->orderBy('checked_in_at')
            ->get();

        $activeParticipantIds = $activeStays->pluck('participant_id')->unique();
        $activeFeeItemIds = DormitoryStay::query()
            ->where('status', 'active')
            ->pluck('participant_fee_item_id');

        $availableFeeItems = ParticipantFeeItem::query()
            ->with([
                'participantWaveProgram.participant.user',
                'participantWaveProgram.waveProgram.program',
                'feeType',
            ])
            ->whereNotIn('id', $activeFeeItemIds)
            ->whereHas('feeType', function ($query) {
                $query->where('billing_type', 'recurring')
                    ->where('billing_cycle', 'monthly')
                    ->where('managed_by', 'dormitory');
            })
            ->orderByDesc('id')
            ->get()
            ->reject(function (ParticipantFeeItem $item) use ($activeParticipantIds) {
                $participantId = $item->participantWaveProgram?->participant_id;
                return ! $participantId || $activeParticipantIds->contains($participantId);
            })
            ->values();

        $charges = DormitoryMonthlyCharge::query()
            ->with([
                'participant.user',
                'participantWaveProgram.waveProgram.program',
                'stay',
                'payments.receiver',
            ])
            ->where('billing_year', $period->year)
            ->where('billing_month', $period->month)
            ->where('status', '!=', 'Dibatalkan')
            ->orderBy('id')
            ->get();

        $summary = [
            'occupants' => $activeStays->count(),
            'charges' => $charges->count(),
            'total' => (float) $charges->sum('amount'),
            'paid' => (float) $charges->sum('paid_amount'),
            'outstanding' => (float) $charges->sum(fn ($charge) => max(0, (float) $charge->amount - (float) $charge->paid_amount)),
        ];

        $recentClosedStays = DormitoryStay::query()
            ->with(['participant.user', 'participantWaveProgram.waveProgram.program'])
            ->where('status', 'inactive')
            ->latest('checked_out_at')
            ->limit(10)
            ->get();

        return view('finance.dormitory.index', compact(
            'period', 'periodLabel', 'activeStays', 'availableFeeItems',
            'charges', 'summary', 'recentClosedStays'
        ));
    }

    public function checkIn(Request $request)
    {
        $validated = $request->validate([
            'participant_fee_item_id' => ['required', 'integer', 'exists:participant_fee_items,id'],
            'checked_in_at' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $stay = DB::transaction(function () use ($validated) {
            $feeItem = ParticipantFeeItem::query()
                ->with(['feeType', 'participantWaveProgram'])
                ->lockForUpdate()
                ->findOrFail($validated['participant_fee_item_id']);

            if (! $feeItem->feeType || ! $feeItem->feeType->isDormitoryRecurring()) {
                throw ValidationException::withMessages([
                    'participant_fee_item_id' => 'Peserta belum memiliki penerapan biaya berulang bulanan yang dikelola Manajemen Asrama.',
                ]);
            }

            if ((float) $feeItem->amount <= 0) {
                throw ValidationException::withMessages([
                    'participant_fee_item_id' => 'Nominal biaya Asrama pada penerapan peserta harus lebih dari nol.',
                ]);
            }

            $registration = $feeItem->participantWaveProgram;
            if (! $registration) {
                throw ValidationException::withMessages([
                    'participant_fee_item_id' => 'Data pendaftaran peserta tidak ditemukan.',
                ]);
            }

            $participantId = $registration->participant_id;
            $alreadyActive = DormitoryStay::query()
                ->where('participant_id', $participantId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->exists();

            if ($alreadyActive) {
                throw ValidationException::withMessages([
                    'participant_fee_item_id' => 'Peserta ini sudah tercatat aktif tinggal di asrama. Lakukan check-out terlebih dahulu sebelum membuat masa tinggal baru.',
                ]);
            }

            return DormitoryStay::create([
                'participant_id' => $participantId,
                'participant_wave_program_id' => $registration->id,
                'participant_fee_item_id' => $feeItem->id,
                'fee_name' => $feeItem->fee_name,
                'monthly_amount' => (float) $feeItem->amount,
                'checked_in_at' => $validated['checked_in_at'],
                'status' => 'active',
                'notes' => $validated['notes'] ?? null,
                'checked_in_by' => Auth::id(),
            ]);
        });

        // Begitu check-in, buat tagihan bulan berjalan dengan tarif satu bulan penuh.
        $this->generator->generateMissingThroughCurrentMonth();

        return redirect()
            ->route('finance.dormitory.index', ['period' => now()->format('Y-m')])
            ->with('success', 'Check-in berhasil dicatat. Sistem telah memeriksa tagihan bulan berjalan.');
    }

    public function checkOut(Request $request, DormitoryStay $dormitoryStay)
    {
        $validated = $request->validate([
            'checked_out_at' => ['required', 'date', 'after_or_equal:' . $dormitoryStay->checked_in_at->toDateString(), 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($dormitoryStay->status !== 'active') {
            return back()->with('warning', 'Penghuni ini sudah berstatus tidak aktif.');
        }

        DB::transaction(function () use ($dormitoryStay, $validated) {
            $stay = DormitoryStay::query()->lockForUpdate()->findOrFail($dormitoryStay->id);
            if ($stay->status !== 'active') {
                throw ValidationException::withMessages([
                    'checked_out_at' => 'Status penghuni sudah berubah. Muat ulang halaman sebelum melanjutkan.',
                ]);
            }

            $stay->update([
                'checked_out_at' => $validated['checked_out_at'],
                'status' => 'inactive',
                'checked_out_by' => Auth::id(),
                'notes' => $validated['notes'] ?? $stay->notes,
            ]);
        });

        // Tetap buat tagihan untuk bulan-bulan yang beririsan dengan masa tinggal,
        // termasuk bulan check-out. Bulan setelah check-out tidak memenuhi overlap.
        $this->generator->generateMissingThroughCurrentMonth();

        return back()->with('success', 'Check-out berhasil dicatat. Tagihan bulan check-out tetap berlaku penuh; bulan setelahnya tidak dibuat.');
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
        ]);

        $result = $this->generator->generateForPeriod(
            Carbon::createFromFormat('Y-m', $validated['period'])->startOfMonth()
        );

        return back()->with(
            'success',
            $result['created'] . ' tagihan Asrama berhasil dibuat; ' . $result['skipped'] . ' data dilewati karena tidak memenuhi syarat atau sudah pernah ditagihkan.'
        );
    }

    /**
     * Batalkan/sembunyikan tagihan Asrama yang belum memiliki pembayaran.
     * Baris dipertahankan dengan status Dibatalkan agar generator tidak membuat
     * ulang tagihan untuk peserta dan periode yang sama.
     */
    public function destroyCharge(Request $request, DormitoryMonthlyCharge $dormitoryMonthlyCharge)
    {
        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        DB::transaction(function () use ($dormitoryMonthlyCharge) {
            $charge = DormitoryMonthlyCharge::query()
                ->lockForUpdate()
                ->findOrFail($dormitoryMonthlyCharge->id);

            $hasPayments = $charge->payments()->exists();
            $hasPaidAmount = (float) $charge->paid_amount > 0;

            if ($hasPayments || $hasPaidAmount) {
                throw ValidationException::withMessages([
                    'charge' => 'Tagihan tidak dapat dihapus karena sudah memiliki pembayaran. Riwayat pembayaran harus tetap dipertahankan.',
                ]);
            }

            if ($charge->status === 'Dibatalkan') {
                throw ValidationException::withMessages([
                    'charge' => 'Tagihan ini sudah pernah dibatalkan.',
                ]);
            }

            // Jangan menghapus baris secara fisik. Unique key peserta + periode
            // tetap terjaga sehingga scheduler tidak membuat ulang tagihan ini.
            $charge->update([
                'status' => 'Dibatalkan',
            ]);
        });

        $period = $validated['period']
            ?? sprintf('%04d-%02d', $dormitoryMonthlyCharge->billing_year, $dormitoryMonthlyCharge->billing_month);

        return redirect()
            ->route('finance.dormitory.index', ['period' => $period])
            ->with('success', 'Tagihan Asrama berhasil dihapus dari daftar aktif. Catatan pembatalan disimpan dan tagihan tidak akan dibuat ulang untuk periode tersebut.');
    }

    public function storePayment(Request $request, DormitoryMonthlyCharge $dormitoryMonthlyCharge)
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'in:Tunai,Transfer,Online'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($dormitoryMonthlyCharge, $validated) {
            $charge = DormitoryMonthlyCharge::query()
                ->lockForUpdate()
                ->findOrFail($dormitoryMonthlyCharge->id);

            $paidBefore = (float) $charge->payments()->sum('amount');
            $outstanding = round((float) $charge->amount - $paidBefore, 2);
            $paymentAmount = round((float) $validated['amount'], 2);

            if ($paymentAmount > $outstanding) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran melebihi sisa tagihan Rp ' . number_format(max(0, $outstanding), 0, ',', '.') . '.',
                ]);
            }

            DormitoryChargePayment::create([
                'dormitory_monthly_charge_id' => $charge->id,
                'payment_date' => $validated['payment_date'],
                'amount' => $paymentAmount,
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'received_by' => Auth::id(),
            ]);

            $paidAfter = round((float) $charge->payments()->sum('amount'), 2);
            $charge->update([
                'paid_amount' => $paidAfter,
                'status' => $paidAfter >= (float) $charge->amount ? 'Lunas' : ($paidAfter > 0 ? 'Sebagian' : 'Belum Bayar'),
            ]);
        });

        return back()->with('success', 'Pembayaran Asrama berhasil dicatat.');
    }
}

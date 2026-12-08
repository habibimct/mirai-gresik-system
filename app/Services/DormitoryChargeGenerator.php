<?php

namespace App\Services;

use App\Models\DormitoryMonthlyCharge;
use App\Models\DormitoryStay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DormitoryChargeGenerator
{
    /**
     * Buat tagihan satu bulan kalender penuh untuk penghuni yang masa tinggalnya
     * beririsan dengan bulan tersebut. Check-out pada bulan berjalan tetap dikenai
     * tarif penuh untuk bulan itu. Unique key peserta + periode mencegah duplikasi.
     */
    public function generateForPeriod(Carbon $period): array
    {
        $month = $period->copy()->startOfMonth();
        $periodStart = $month->toDateString();
        $periodEnd = $month->copy()->endOfMonth()->toDateString();
        $effectiveEnd = min($periodEnd, now()->toDateString());

        $result = ['created' => 0, 'skipped' => 0];

        if ($effectiveEnd < $periodStart) {
            return $result;
        }

        $stays = DormitoryStay::query()
            ->with(['participantFeeItem.feeType'])
            ->whereDate('checked_in_at', '<=', $effectiveEnd)
            ->where(function ($query) use ($periodStart) {
                $query->whereNull('checked_out_at')
                    ->orWhereDate('checked_out_at', '>=', $periodStart);
            })
            ->orderBy('checked_in_at')
            ->orderBy('id')
            ->get();

        foreach ($stays as $stay) {
            $feeItem = $stay->participantFeeItem;
            // Status recurring sudah diverifikasi pada proses check-in. Setelah
            // masa tinggal resmi dimulai, hak tagih berlaku sampai check-out.
            // Karena itu penonaktifan katalog atau penghapusan item penerapan tidak
            // menghentikan tagihan penghuni yang masih aktif. Jika item masih ada,
            // nominal terbaru pada penerapan peserta dipakai untuk periode berikutnya.
            $amount = round((float) ($feeItem?->amount ?? $stay->monthly_amount), 2);
            $feeName = $feeItem?->fee_name ?? $stay->fee_name;
            if ($amount <= 0) {
                $result['skipped']++;
                continue;
            }

            try {
                $charge = DB::transaction(function () use ($stay, $feeItem, $month, $periodStart, $periodEnd, $amount, $feeName) {
                    return DormitoryMonthlyCharge::firstOrCreate(
                        [
                            'participant_id' => $stay->participant_id,
                            'billing_year' => (int) $month->year,
                            'billing_month' => (int) $month->month,
                        ],
                        [
                            'dormitory_stay_id' => $stay->id,
                            'participant_wave_program_id' => $stay->participant_wave_program_id,
                            'participant_fee_item_id' => $feeItem?->id,
                            'period_start' => $periodStart,
                            'period_end' => $periodEnd,
                            'fee_name' => $feeName,
                            'amount' => $amount,
                            'paid_amount' => 0,
                            'status' => 'Belum Bayar',
                        ]
                    );
                });

                if ($charge->wasRecentlyCreated) {
                    $result['created']++;
                } else {
                    $result['skipped']++;
                }
            } catch (\Illuminate\Database\QueryException $exception) {
                // Unique constraint tetap menjadi perlindungan terakhir bila dua
                // proses scheduler/manual berjalan bersamaan.
                $exists = DormitoryMonthlyCharge::query()
                    ->where('participant_id', $stay->participant_id)
                    ->where('billing_year', $month->year)
                    ->where('billing_month', $month->month)
                    ->exists();

                if ($exists) {
                    $result['skipped']++;
                    continue;
                }

                throw $exception;
            }
        }

        return $result;
    }

    /**
     * Proses semua bulan yang belum diproses sejak penghuni pertama check-in.
     * Ini membuat scheduler dapat mengejar periode yang terlewat saat server mati.
     */
    public function generateMissingThroughCurrentMonth(): array
    {
        $firstCheckIn = DormitoryStay::min('checked_in_at');
        if (! $firstCheckIn) {
            return ['created' => 0, 'skipped' => 0, 'periods' => 0];
        }

        $cursor = Carbon::parse($firstCheckIn)->startOfMonth();
        $current = now()->startOfMonth();
        $totals = ['created' => 0, 'skipped' => 0, 'periods' => 0];

        while ($cursor->lessThanOrEqualTo($current)) {
            $periodResult = $this->generateForPeriod($cursor);
            $totals['created'] += $periodResult['created'];
            $totals['skipped'] += $periodResult['skipped'];
            $totals['periods']++;
            $cursor->addMonth();
        }

        return $totals;
    }
}

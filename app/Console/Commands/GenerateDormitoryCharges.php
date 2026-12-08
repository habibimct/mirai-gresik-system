<?php

namespace App\Console\Commands;

use App\Services\DormitoryChargeGenerator;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateDormitoryCharges extends Command
{
    protected $signature = 'dormitory:generate-charges {--period= : Periode YYYY-MM; kosongkan untuk memproses seluruh periode yang belum terbuat}';

    protected $description = 'Membuat tagihan bulanan Asrama dari masa tinggal aktif/yang beririsan dengan periode.';

    public function handle(DormitoryChargeGenerator $generator): int
    {
        $periodOption = $this->option('period');

        if ($periodOption) {
            try {
                $period = Carbon::createFromFormat('!Y-m', $periodOption)->startOfMonth();
            } catch (\Throwable $exception) {
                $this->error('Format periode harus YYYY-MM, contoh: 2026-12.');
                return self::INVALID;
            }

            if ($period->format('Y-m') !== $periodOption || $period->startOfMonth()->greaterThan(now()->startOfMonth())) {
                $this->error('Periode harus bulan yang valid dan tidak boleh di masa depan.');
                return self::INVALID;
            }

            $result = $generator->generateForPeriod($period);
            $this->info("Periode {$period->format('Y-m')}: {$result['created']} tagihan dibuat, {$result['skipped']} dilewati.");
            return self::SUCCESS;
        }

        $result = $generator->generateMissingThroughCurrentMonth();
        $this->info("{$result['created']} tagihan dibuat, {$result['skipped']} dilewati dalam {$result['periods']} periode.");

        return self::SUCCESS;
    }
}

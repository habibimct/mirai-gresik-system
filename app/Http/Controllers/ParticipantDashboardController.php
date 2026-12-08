<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Models\ParticipantInvoice;
use App\Models\DormitoryMonthlyCharge;

class ParticipantDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $participant = $user->participant;


        /*
        |--------------------------------------------------------------------------
        | Jika user belum memiliki data participant
        |--------------------------------------------------------------------------
        */

        if (!$participant) {

            return view('participants.dashboard', [

                'totalTagihan' => 0,

                'sudahDibayar' => 0,

                'sisaTagihan' => 0,

                'persentase' => 0,

                'statusPembayaran' => 'Belum Ada Tagihan',

            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Ambil tagihan peserta
        |--------------------------------------------------------------------------
        */

        $invoices = ParticipantInvoice::where(
            'is_final',
            true
        )
            ->whereHas(
                'participantClassroom.participantWaveProgram',
                function ($query) use ($participant) {

                    $query->where(
                        'participant_id',
                        $participant->id
                    );
                }
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Total tagihan
        |--------------------------------------------------------------------------
        */

        $totalTagihan = $invoices->sum(
            'total_amount'
        );


        /*
        |--------------------------------------------------------------------------
        | Total pembayaran
        |--------------------------------------------------------------------------
        */

        $sudahDibayar = $invoices->sum(
            'paid_amount'
        );


        /*
        |--------------------------------------------------------------------------
        | Sisa tagihan
        |--------------------------------------------------------------------------
        */

        $sisaTagihan = max(
            0,
            $totalTagihan - $sudahDibayar
        );


        /*
        |--------------------------------------------------------------------------
        | Persentase pembayaran
        |--------------------------------------------------------------------------
        */

        $persentase = $totalTagihan > 0

            ? min(
                100,
                round(
                    ($sudahDibayar / $totalTagihan) * 100,
                    2
                )
            )

            : 0;


        /*
        |--------------------------------------------------------------------------
        | Status pembayaran
        |--------------------------------------------------------------------------
        */

        if ($invoices->isEmpty()) {

            $statusPembayaran =
                'Belum Ada Tagihan';
        } elseif (
            $invoices->every(
                function ($invoice) {

                    return $invoice->status === 'Lunas';
                }
            )
        ) {

            $statusPembayaran =
                'Lunas';
        } elseif (
            $invoices->contains(
                function ($invoice) {

                    return $invoice->paid_amount > 0;
                }
            )
        ) {

            $statusPembayaran =
                'Sebagian';
        } else {

            $statusPembayaran =
                'Belum Bayar';
        }


        $participantId = auth()->user()->participant?->id;

        $dormitoryCharges = collect();

        if ($participantId) {
            $dormitoryCharges = DormitoryMonthlyCharge::query()
                ->where('participant_id', $participantId)
                ->where('status', '!=', 'Dibatalkan')
                ->orderByDesc('billing_year')
                ->orderByDesc('billing_month')
                ->orderByDesc('id')
                ->get();
        }

        $latestDormitoryCharges = $dormitoryCharges->take(5)->values();

        $dormitorySummary = [
            'count' => $dormitoryCharges->count(),
            'total' => (float) $dormitoryCharges->sum('amount'),
            'paid' => (float) $dormitoryCharges->sum('paid_amount'),
            'remaining' => (float) $dormitoryCharges->sum(function ($charge) {
                return max(0, (float) $charge->amount - (float) $charge->paid_amount);
            }),
            'unpaid_count' => $dormitoryCharges->filter(function ($charge) {
                return (float) $charge->amount > (float) $charge->paid_amount;
            })->count(),
        ];


        $dormitorySummary = $dormitorySummary ?? [
            'count' => 0,
            'total' => 0,
            'paid' => 0,
            'remaining' => 0,
            'unpaid_count' => 0,
        ];

        // Gabungkan tagihan pendidikan dan tagihan asrama.
        $totalTagihan = (float) $totalTagihan
            + (float) ($dormitorySummary['total'] ?? 0);

        $sudahDibayar = (float) $sudahDibayar
            + (float) ($dormitorySummary['paid'] ?? 0);

        // Hitung ulang sisa dan persentase dari nilai gabungan.
        $sisaTagihan = max(0, $totalTagihan - $sudahDibayar);

        $persentase = $totalTagihan > 0
            ? round(min(100, max(0, ($sudahDibayar / $totalTagihan) * 100)), 2)
            : 0;

        // Status pembayaran juga mengikuti gabungan tagihan pendidikan + asrama.
        if ($totalTagihan <= 0) {
            $statusPembayaran = 'Belum Ada Tagihan';
        } elseif ($sisaTagihan <= 0) {
            $statusPembayaran = 'Lunas';
        } elseif ($sudahDibayar > 0) {
            $statusPembayaran = 'Sebagian';
        } else {
            $statusPembayaran = 'Belum Bayar';
        }



        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        return view(
            'participants.dashboard',
            compact(
                'totalTagihan',
                'sudahDibayar',
                'sisaTagihan',
                'persentase',
                'statusPembayaran'
            )
        )->with(compact('latestDormitoryCharges', 'dormitorySummary'));
    }
}

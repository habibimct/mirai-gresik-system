<?php

namespace App\Services;

use App\Models\ParticipantClassroom;
use App\Models\ParticipantFeeItem;
use App\Models\ParticipantInvoice;
use App\Models\ParticipantInvoiceItem;
use App\Models\ParticipantWaveProgram;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParticipantFeeInvoiceSyncService
{
    /**
     * Mencegah perubahan biaya sekali bayar apabila pendaftaran sudah memiliki
     * invoice final. Item recurring Manajemen Asrama dikelola terpisah.
     */
    public function assertEnrollmentEditable(ParticipantWaveProgram $registration): void
    {
        $hasFinalInvoice = ParticipantClassroom::query()
            ->where('participant_wave_program_id', $registration->id)
            ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
            ->exists();

        if ($hasFinalInvoice) {
            throw ValidationException::withMessages([
                'fee' => 'Rincian biaya sekali bayar tidak dapat diubah karena pendaftaran peserta sudah memiliki invoice final. Biaya Asrama berulang dikelola terpisah melalui penerapan recurring.',
            ]);
        }
    }

    /** Sinkronkan rincian sekali bayar ke invoice draft; recurring asrama dikecualikan. */
    public function syncEnrollment(ParticipantWaveProgram $registration): void
    {
        DB::transaction(function () use ($registration) {
            $registration->refresh();
            $this->assertEnrollmentEditable($registration);

            $allFeeItems = $registration->participantFeeItems()
                ->with('feeType')
                ->orderBy('id')
                ->get();

            $recurringDormitoryItems = $allFeeItems->filter(
                fn (ParticipantFeeItem $item) => $item->feeType?->isDormitoryRecurring() === true
            );
            $invoiceFeeItems = $allFeeItems->reject(
                fn (ParticipantFeeItem $item) => $item->feeType?->isDormitoryRecurring() === true
            );
            $recurringItemIds = $recurringDormitoryItems->pluck('id')->all();
            $recurringTypeIds = $recurringDormitoryItems->pluck('fee_type_id')->filter()->unique()->all();

            $classrooms = ParticipantClassroom::query()
                ->where('participant_wave_program_id', $registration->id)
                ->with('invoice')
                ->get();

            foreach ($classrooms as $participantClassroom) {
                $invoice = $participantClassroom->invoice;

                // Jangan membuat invoice pendidikan kosong hanya karena peserta
                // mempunyai biaya Asrama berulang.
                if (! $invoice && $invoiceFeeItems->isEmpty()) {
                    continue;
                }

                if (! $invoice) {
                    $invoice = ParticipantInvoice::firstOrCreate(
                        ['participant_classroom_id' => $participantClassroom->id],
                        [
                            'total_amount' => 0,
                            'paid_amount' => 0,
                            'status' => 'Belum Bayar',
                            'is_final' => false,
                        ]
                    );
                }

                if ($invoice->is_final) {
                    throw ValidationException::withMessages([
                        'fee' => 'Invoice peserta sudah final. Rincian sekali bayar tidak dapat disinkronkan.',
                    ]);
                }

                // Membersihkan snapshot draft yang mungkin dibuat sebelum suatu
                // katalog diubah menjadi recurring. Snapshot invoice final tidak disentuh.
                if (! empty($recurringItemIds) || ! empty($recurringTypeIds)) {
                    ParticipantInvoiceItem::query()
                        ->where('participant_invoice_id', $invoice->id)
                        ->where(function ($query) use ($recurringItemIds, $recurringTypeIds) {
                            if (! empty($recurringItemIds)) {
                                $query->whereIn('participant_fee_item_id', $recurringItemIds);
                            }
                            if (! empty($recurringTypeIds)) {
                                $method = empty($recurringItemIds) ? 'whereIn' : 'orWhereIn';
                                $query->{$method}('fee_type_id', $recurringTypeIds);
                            }
                        })
                        ->delete();
                }

                foreach ($invoiceFeeItems as $feeItem) {
                    ParticipantInvoiceItem::updateOrCreate(
                        [
                            'participant_invoice_id' => $invoice->id,
                            'participant_fee_item_id' => $feeItem->id,
                        ],
                        [
                            'fee_type_id' => $feeItem->fee_type_id,
                            'source' => $feeItem->source,
                            'fee_name' => $feeItem->fee_name,
                            'amount' => $feeItem->amount,
                            'is_required' => $feeItem->is_required,
                        ]
                    );
                }

                $this->recalculateInvoice($invoice);
            }
        });
    }

    /** Sinkronkan satu item; item recurring asrama tidak masuk invoice pendidikan. */
    public function syncFeeItem(ParticipantFeeItem $feeItem): void
    {
        $feeItem->loadMissing('feeType', 'participantWaveProgram');

        if ($feeItem->feeType?->isDormitoryRecurring()) {
            $hasFinalInvoice = ParticipantClassroom::query()
                ->where('participant_wave_program_id', $feeItem->participant_wave_program_id)
                ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
                ->exists();

            // Penerapan baru boleh dilakukan setelah invoice utama final.
            // Jika belum final, jalankan sinkronisasi agar snapshot draft lama
            // (misalnya sebelum item diubah menjadi recurring) dibersihkan.
            if ($hasFinalInvoice) {
                return;
            }

            $this->syncEnrollment($feeItem->participantWaveProgram);
            return;
        }

        $this->syncEnrollment($feeItem->participantWaveProgram);
    }

    /** Hapus item recurring langsung; item sekali bayar tetap mengikuti aturan invoice. */
    public function deleteFeeItem(ParticipantFeeItem $feeItem): void
    {
        DB::transaction(function () use ($feeItem) {
            $feeItem->loadMissing('feeType');

            if ($feeItem->feeType?->isDormitoryRecurring()) {
                // Bersihkan snapshot draft lama bila item pernah disinkronkan
                // sebelum katalog ditandai sebagai recurring. Invoice final aman.
                $draftInvoiceIds = ParticipantInvoiceItem::query()
                    ->where('participant_fee_item_id', $feeItem->id)
                    ->whereHas('invoice', fn ($query) => $query->where('is_final', false))
                    ->pluck('participant_invoice_id')
                    ->unique();

                ParticipantInvoiceItem::query()
                    ->where('participant_fee_item_id', $feeItem->id)
                    ->whereHas('invoice', fn ($query) => $query->where('is_final', false))
                    ->delete();

                $feeItem->delete();

                foreach ($draftInvoiceIds as $invoiceId) {
                    $invoice = ParticipantInvoice::find($invoiceId);
                    if ($invoice && ! $invoice->is_final) {
                        $this->recalculateInvoice($invoice);
                    }
                }
                return;
            }

            $feeItem->refresh();
            $registration = $feeItem->participantWaveProgram;
            $this->assertEnrollmentEditable($registration);

            $invoiceIds = ParticipantInvoiceItem::query()
                ->where('participant_fee_item_id', $feeItem->id)
                ->pluck('participant_invoice_id')
                ->unique();

            ParticipantInvoiceItem::query()
                ->where('participant_fee_item_id', $feeItem->id)
                ->delete();

            $feeItem->delete();

            foreach ($invoiceIds as $invoiceId) {
                $invoice = ParticipantInvoice::find($invoiceId);
                if ($invoice && ! $invoice->is_final) {
                    $this->recalculateInvoice($invoice);
                }
            }
        });
    }

    /** Hitung ulang total invoice draft dari seluruh snapshot itemnya. */
    public function recalculateInvoice(ParticipantInvoice $invoice): void
    {
        $invoice->refresh();

        if ($invoice->is_final) {
            throw ValidationException::withMessages([
                'invoice' => 'Invoice final tidak dapat dihitung ulang secara otomatis.',
            ]);
        }

        $total = round((float) $invoice->items()->sum('amount'), 2);
        $paid = round((float) $invoice->payments()->sum('amount'), 2);

        if ($total < 0 || $paid > $total) {
            throw ValidationException::withMessages([
                'amount' => 'Perubahan ditolak karena total tagihan menjadi lebih kecil daripada pembayaran yang sudah diterima. Total baru: Rp '
                    . number_format($total, 0, ',', '.')
                    . '; pembayaran tercatat: Rp '
                    . number_format($paid, 0, ',', '.') . '.',
            ]);
        }

        $status = $paid <= 0
            ? 'Belum Bayar'
            : ($paid >= $total ? 'Lunas' : 'Sebagian');

        $invoice->update([
            'total_amount' => $total,
            'paid_amount' => $paid,
            'status' => $status,
        ]);
    }
}

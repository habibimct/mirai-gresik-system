<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Salin rincian invoice lama ke tabel biaya peserta dan tautkan kembali.
     * Tidak mengubah nama, nominal, total invoice, status, maupun pembayaran.
     */
    public function up(): void
    {
        DB::table('participant_invoice_items as items')
            ->join('participant_invoices as invoices', 'invoices.id', '=', 'items.participant_invoice_id')
            ->join('participant_classrooms as classrooms', 'classrooms.id', '=', 'invoices.participant_classroom_id')
            ->select([
                'items.id as invoice_item_id',
                'items.participant_fee_item_id',
                'items.fee_type_id',
                'items.source',
                'items.fee_name',
                'items.amount',
                'items.is_required',
                'items.created_at',
                'items.updated_at',
                'classrooms.participant_wave_program_id',
            ])
            ->whereNull('items.participant_fee_item_id')
            ->orderBy('items.id')
            ->chunkById(300, function ($items) {
                foreach ($items as $item) {
                    $feeTypeId = $item->fee_type_id;

                    if (! $feeTypeId && trim((string) $item->fee_name) !== '') {
                        $feeTypeId = DB::table('fee_types')
                            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($item->fee_name), 'UTF-8')])
                            ->value('id');
                    }

                    $migrationNote = 'Migrasi dari rincian invoice lama #' . $item->invoice_item_id . '. Nilai awal dipertahankan.';
                    $existingFeeItemId = DB::table('participant_fee_items')
                        ->where('participant_wave_program_id', $item->participant_wave_program_id)
                        ->where('notes', $migrationNote)
                        ->value('id');

                    $feeItemId = $existingFeeItemId ?: DB::table('participant_fee_items')->insertGetId([
                        'participant_wave_program_id' => $item->participant_wave_program_id,
                        'fee_type_id' => $feeTypeId,
                        'fee_name' => $item->fee_name,
                        'source' => $item->source ?: 'Legacy',
                        'assignment_mode' => 'individual',
                        'amount' => $item->amount,
                        'is_required' => (bool) $item->is_required,
                        'notes' => $migrationNote,
                        'created_by' => null,
                        'created_at' => $item->created_at ?: now(),
                        'updated_at' => $item->updated_at ?: now(),
                    ]);

                    DB::table('participant_invoice_items')
                        ->where('id', $item->invoice_item_id)
                        ->update([
                            'participant_fee_item_id' => $feeItemId,
                            'fee_type_id' => $feeTypeId,
                        ]);
                }
            }, 'items.id', 'invoice_item_id');

        // Pendaftaran lama dapat memiliki agreed_fee/discount meskipun invoice
        // belum pernah dibuat. Pindahkan nilai tersebut menjadi rincian biaya
        // individual agar tidak hilang ketika sistem baru digunakan.
        DB::table('participant_wave_programs')
            ->select(['id', 'agreed_fee', 'discount', 'created_at', 'updated_at'])
            ->orderBy('id')
            ->chunkById(300, function ($registrations) {
                foreach ($registrations as $registration) {
                    if ($registration->agreed_fee !== null) {
                        $hasAgreedFeeItem = DB::table('participant_fee_items')
                            ->where('participant_wave_program_id', $registration->id)
                            ->where('source', 'Program')
                            ->where('fee_name', 'Biaya Program (Penyesuaian Khusus)')
                            ->exists();

                        if (! $hasAgreedFeeItem) {
                            DB::table('participant_fee_items')->insert([
                                'participant_wave_program_id' => $registration->id,
                                'fee_type_id' => null,
                                'fee_name' => 'Biaya Program (Penyesuaian Khusus)',
                                'source' => 'Program',
                                'assignment_mode' => 'individual',
                                'amount' => $registration->agreed_fee,
                                'is_required' => false,
                                'notes' => 'Migrasi dari nilai agreed_fee lama.',
                                'created_by' => null,
                                'created_at' => $registration->created_at ?: now(),
                                'updated_at' => $registration->updated_at ?: now(),
                            ]);
                        }
                    }

                    $discount = (float) ($registration->discount ?? 0);
                    if ($discount > 0) {
                        $hasDiscountItem = DB::table('participant_fee_items')
                            ->where('participant_wave_program_id', $registration->id)
                            ->where('source', 'Diskon')
                            ->exists();

                        if (! $hasDiscountItem) {
                            DB::table('participant_fee_items')->insert([
                                'participant_wave_program_id' => $registration->id,
                                'fee_type_id' => null,
                                'fee_name' => 'Diskon',
                                'source' => 'Diskon',
                                'assignment_mode' => 'individual',
                                'amount' => -$discount,
                                'is_required' => false,
                                'notes' => 'Migrasi dari nilai discount lama.',
                                'created_by' => null,
                                'created_at' => $registration->created_at ?: now(),
                                'updated_at' => $registration->updated_at ?: now(),
                            ]);
                        }
                    }
                }
            }, 'id');
    }

    /**
     * Data backfill sengaja tidak dihapus ketika rollback. Menghapus sumber
     * biaya peserta akan memutus histori dan relasi invoice yang sudah ada.
     */
    public function down(): void
    {
        // Intentionally irreversible data migration.
    }
};

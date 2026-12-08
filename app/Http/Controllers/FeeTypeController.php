<?php

namespace App\Http\Controllers;

use App\Models\FeeType;
use App\Models\ParticipantClassroom;
use App\Models\ParticipantFeeItem;
use App\Models\ParticipantInvoiceItem;
use App\Models\ParticipantWaveProgram;
use App\Services\ParticipantFeeInvoiceSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FeeTypeController extends Controller
{
    public function __construct(private ParticipantFeeInvoiceSyncService $syncService)
    {
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:fee_types,name'],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'charge_scope' => ['required', Rule::in(['wave', 'program', 'both'])],
            'assignment_mode' => ['required', Rule::in(['group', 'individual', 'both'])],
            'billing_type' => ['required', Rule::in(['one_time', 'recurring'])],
            'billing_cycle' => ['nullable', Rule::in(['monthly'])],
            'managed_by' => ['required', Rule::in(['finance', 'dormitory'])],
            'is_required' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $validated = $this->normalizeBillingConfiguration($validated);
        $validated['name'] = trim($validated['name']);
        $validated['is_required'] = $request->boolean('is_required');
        $validated['is_active'] = true;
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        FeeType::create($validated);

        return back()->with('success', 'Jenis tagihan berhasil ditambahkan ke katalog.');
    }

    public function update(Request $request, FeeType $feeType)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('fee_types', 'name')->ignore($feeType->id),
            ],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'charge_scope' => ['required', Rule::in(['wave', 'program', 'both'])],
            'assignment_mode' => ['required', Rule::in(['group', 'individual', 'both'])],
            'billing_type' => ['required', Rule::in(['one_time', 'recurring'])],
            'billing_cycle' => ['nullable', Rule::in(['monthly'])],
            'managed_by' => ['required', Rule::in(['finance', 'dormitory'])],
            'is_required' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $validated = $this->normalizeBillingConfiguration($validated);
        $validated['name'] = trim($validated['name']);

        $newScope = $validated['charge_scope'];
        if ($newScope === 'program' && $feeType->waveRates()->exists()) {
            return back()->withErrors(['charge_scope' => 'Cakupan tidak dapat diubah menjadi Program saja karena jenis tagihan ini masih memiliki tarif gelombang. Hapus tarif tersebut terlebih dahulu atau pilih cakupan Gelombang dan Program.'])->withInput();
        }
        if ($newScope === 'wave' && $feeType->programRates()->exists()) {
            return back()->withErrors(['charge_scope' => 'Cakupan tidak dapat diubah menjadi Gelombang saja karena jenis tagihan ini masih memiliki tarif program. Hapus tarif tersebut terlebih dahulu atau pilih cakupan Gelombang dan Program.'])->withInput();
        }

        $validated['is_required'] = $request->boolean('is_required');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $billingConfigurationChanged =
            $feeType->billing_type !== $validated['billing_type']
            || $feeType->billing_cycle !== $validated['billing_cycle']
            || $feeType->managed_by !== $validated['managed_by'];

        $registrationIds = $billingConfigurationChanged
            ? ParticipantFeeItem::query()
                ->where('fee_type_id', $feeType->id)
                ->distinct()
                ->pluck('participant_wave_program_id')
            : collect();

        // Invoice final adalah snapshot historis. Jangan mengubah makna jenis
        // biaya jika sudah pernah masuk invoice final ATAU sudah diterapkan pada
        // pendaftaran yang memiliki invoice final (misalnya item recurring baru).
        if ($billingConfigurationChanged) {
            $hasFinalInvoiceItem = ParticipantInvoiceItem::query()
                ->where('fee_type_id', $feeType->id)
                ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
                ->exists();

            $hasFinalRegistration = $registrationIds->isNotEmpty()
                && ParticipantClassroom::query()
                    ->whereIn('participant_wave_program_id', $registrationIds)
                    ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
                    ->exists();

            if ($hasFinalInvoiceItem || $hasFinalRegistration) {
                throw ValidationException::withMessages([
                    'billing_type' => 'Pola tagihan tidak dapat diubah karena jenis biaya ini sudah digunakan pada invoice final atau pendaftaran yang telah final. Buat jenis tagihan baru, misalnya Asrama Bulanan, agar riwayat lama tetap utuh.',
                ]);
            }
        }

        DB::transaction(function () use ($feeType, $validated, $registrationIds, $billingConfigurationChanged) {
            $oldName = $feeType->name;
            $newName = trim($validated['name']);

            $feeType->update($validated);

            // Nama pada snapshot invoice/item peserta tidak diubah.
            // Hanya baris tarif master yang diselaraskan dengan nama katalog.
            if ($oldName !== $newName) {
                DB::table('fee_settings')
                    ->where('fee_type_id', $feeType->id)
                    ->update(['fee_name' => $newName]);

                DB::table('wave_fee_settings')
                    ->where('fee_type_id', $feeType->id)
                    ->update(['fee_name' => $newName]);
            }

            // Jika jenis tagihan berpindah dari sekali bayar menjadi recurring
            // (atau sebaliknya), hitung ulang hanya invoice draft terkait.
            if ($billingConfigurationChanged) {
                foreach ($registrationIds as $registrationId) {
                    $hasFinalInvoice = ParticipantClassroom::query()
                        ->where('participant_wave_program_id', $registrationId)
                        ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
                        ->exists();

                    if ($hasFinalInvoice) {
                        continue;
                    }

                    $registration = ParticipantWaveProgram::find($registrationId);
                    if ($registration) {
                        $this->syncService->syncEnrollment($registration);
                    }
                }
            }
        });

        return back()->with('success', 'Jenis tagihan berhasil diperbarui. Perubahan pola diterapkan dengan menjaga invoice final dan menyelaraskan invoice draft yang terkait.');
    }

    public function toggleActive(FeeType $feeType)
    {
        $feeType->update(['is_active' => ! $feeType->is_active]);

        $message = $feeType->is_active
            ? 'Jenis tagihan diaktifkan kembali.'
            : 'Jenis tagihan dinonaktifkan. Jenis ini tidak dapat dipilih untuk penerapan baru; penerapan lama tetap tersimpan.';

        return back()->with('success', $message);
    }

    private function normalizeBillingConfiguration(array $validated): array
    {
        if ($validated['billing_type'] === 'one_time') {
            if ($validated['managed_by'] !== 'finance') {
                throw ValidationException::withMessages([
                    'managed_by' => 'Tagihan sekali bayar harus dikelola melalui menu Keuangan.',
                ]);
            }

            $validated['billing_cycle'] = null;
            return $validated;
        }

        if ($validated['billing_cycle'] !== 'monthly') {
            throw ValidationException::withMessages([
                'billing_cycle' => 'Untuk tahap ini, tagihan berulang harus menggunakan periode bulanan.',
            ]);
        }

        if ($validated['managed_by'] !== 'dormitory') {
            throw ValidationException::withMessages([
                'managed_by' => 'Tagihan berulang pada tahap ini harus dikelola oleh Manajemen Asrama.',
            ]);
        }

        return $validated;
    }
}

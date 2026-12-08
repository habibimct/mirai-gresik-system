<?php

namespace App\Http\Controllers;

use App\Models\FeeType;
use App\Models\ParticipantInvoiceItem;
use App\Models\WaveFeeSetting;
use Illuminate\Http\Request;

class WaveFeeSettingController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'wave_id' => ['required', 'exists:waves,id'],
            'fee_type_id' => ['required', 'exists:fee_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $feeType = FeeType::where('is_active', true)->find($validated['fee_type_id']);
        if (! $feeType || ! in_array($feeType->charge_scope, ['wave', 'both'], true)) {
            return back()->withErrors(['fee_type_id' => 'Jenis tagihan tidak aktif atau tidak dapat diterapkan sebagai biaya gelombang.'])->withInput();
        }

        $duplicate = WaveFeeSetting::where('wave_id', $validated['wave_id'])
            ->where('fee_type_id', $feeType->id)
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['fee_type_id' => 'Jenis tagihan tersebut sudah terdaftar pada gelombang ini.'])->withInput();
        }

        WaveFeeSetting::create([
            'wave_id' => $validated['wave_id'],
            'fee_type_id' => $feeType->id,
            'fee_name' => $feeType->name,
            'amount' => $validated['amount'],
        ]);

        return back()->with('success', 'Tarif gelombang berhasil ditambahkan.');
    }

    public function update(Request $request, WaveFeeSetting $waveFeeSetting)
    {
        $validated = $request->validate([
            'fee_type_id' => ['required', 'exists:fee_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $feeType = FeeType::find($validated['fee_type_id']);
        if (! $feeType || (! $feeType->is_active && (int) $feeType->id !== (int) $waveFeeSetting->fee_type_id) || ! in_array($feeType->charge_scope, ['wave', 'both'], true)) {
            return back()->withErrors(['fee_type_id' => 'Jenis tagihan tidak aktif atau tidak dapat diterapkan sebagai biaya gelombang.'])->withInput();
        }

        $duplicate = WaveFeeSetting::where('wave_id', $waveFeeSetting->wave_id)
            ->where('fee_type_id', $feeType->id)
            ->where('id', '!=', $waveFeeSetting->id)
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['fee_type_id' => 'Jenis tagihan tersebut sudah digunakan pada gelombang ini.'])->withInput();
        }

        $waveFeeSetting->update([
            'fee_type_id' => $feeType->id,
            'fee_name' => $feeType->name,
            'amount' => $validated['amount'],
        ]);

        return back()->with('success', 'Tarif gelombang berhasil diperbarui.');
    }

    public function destroy(WaveFeeSetting $waveFeeSetting)
    {
        $used = ParticipantInvoiceItem::where('source', 'Wave')
            ->where(function ($query) use ($waveFeeSetting) {
                $query->where('fee_type_id', $waveFeeSetting->fee_type_id)
                    ->orWhere(function ($legacyQuery) use ($waveFeeSetting) {
                        $legacyQuery->whereNull('fee_type_id')
                            ->where('fee_name', $waveFeeSetting->fee_name);
                    });
            })
            ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
            ->exists();

        if ($used) {
            return back()->with('error', 'Tarif tidak dapat dihapus karena sudah digunakan pada invoice final. Nonaktifkan jenis tagihan jika tidak ingin menggunakannya lagi.');
        }

        $waveFeeSetting->delete();

        return back()->with('success', 'Tarif gelombang berhasil dihapus.');
    }
}

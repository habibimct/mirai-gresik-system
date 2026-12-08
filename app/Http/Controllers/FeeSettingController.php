<?php

namespace App\Http\Controllers;

use App\Models\FeeSetting;
use App\Models\FeeType;
use App\Models\Program;
use App\Models\Wave;
use App\Models\WaveFeeSetting;
use App\Models\ParticipantInvoiceItem;
use Illuminate\Http\Request;

class FeeSettingController extends Controller
{
    public function index(Request $request)
    {
        $programs = Program::orderBy('name')->get();
        $waves = Wave::orderBy('name')->get();
        $feeTypes = FeeType::orderBy('sort_order')->orderBy('name')->get();

        $feeSettings = FeeSetting::with(['program', 'wave', 'feeType'])
            ->when($request->filled('program_id'), function ($query) use ($request) {
                $query->where('program_id', $request->program_id);
            })
            ->when($request->filled('wave_id'), function ($query) use ($request) {
                $query->where('wave_id', $request->wave_id);
            })
            ->orderBy('fee_name')
            ->get()
            ->map(function ($fee) {
                $fee->is_finalized = ParticipantInvoiceItem::where('source', 'Program')
                    ->where(function ($query) use ($fee) {
                        $query->where('fee_type_id', $fee->fee_type_id)
                            ->orWhere(function ($legacyQuery) use ($fee) {
                                $legacyQuery->whereNull('fee_type_id')
                                    ->where('fee_name', $fee->fee_name);
                            });
                    })
                    ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
                    ->exists();

                return $fee;
            });

        $waveFeeSettings = collect();
        if ($request->filled('wave_id')) {
            $waveFeeSettings = WaveFeeSetting::with('feeType')
                ->where('wave_id', $request->wave_id)
                ->orderBy('fee_name')
                ->get()
                ->map(function ($fee) {
                    $fee->is_finalized = ParticipantInvoiceItem::where('source', 'Wave')
                        ->where(function ($query) use ($fee) {
                            $query->where('fee_type_id', $fee->fee_type_id)
                                ->orWhere(function ($legacyQuery) use ($fee) {
                                    $legacyQuery->whereNull('fee_type_id')
                                        ->where('fee_name', $fee->fee_name);
                                });
                        })
                        ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
                        ->exists();

                    return $fee;
                });
        }

        return view('finance.fee-settings.index', compact(
            'programs',
            'waves',
            'feeSettings',
            'waveFeeSettings',
            'feeTypes'
        ));
    }

    public function create()
    {
        return redirect()->route('finance.fee-settings.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'wave_id' => ['required', 'exists:waves,id'],
            'fee_type_id' => ['required', 'exists:fee_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $feeType = FeeType::where('is_active', true)->find($validated['fee_type_id']);
        if (! $feeType || ! in_array($feeType->charge_scope, ['program', 'both'], true)) {
            return back()->withErrors(['fee_type_id' => 'Jenis tagihan tidak aktif atau tidak dapat diterapkan sebagai biaya program.'])->withInput();
        }

        $duplicate = FeeSetting::where('program_id', $validated['program_id'])
            ->where('wave_id', $validated['wave_id'])
            ->where('fee_type_id', $feeType->id)
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['fee_type_id' => 'Jenis tagihan tersebut sudah terdaftar pada program dan gelombang ini.'])->withInput();
        }

        FeeSetting::create([
            'program_id' => $validated['program_id'],
            'wave_id' => $validated['wave_id'],
            'fee_type_id' => $feeType->id,
            'fee_name' => $feeType->name,
            'amount' => $validated['amount'],
        ]);

        return back()->with('success', 'Tarif program berhasil ditambahkan.');
    }

    public function show(FeeSetting $feeSetting)
    {
        return redirect()->route('finance.fee-settings.index', [
            'program_id' => $feeSetting->program_id,
            'wave_id' => $feeSetting->wave_id,
        ]);
    }

    public function edit(FeeSetting $feeSetting)
    {
        return redirect()->route('finance.fee-settings.index', [
            'program_id' => $feeSetting->program_id,
            'wave_id' => $feeSetting->wave_id,
        ]);
    }

    public function update(Request $request, FeeSetting $feeSetting)
    {
        $validated = $request->validate([
            'fee_type_id' => ['required', 'exists:fee_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $feeType = FeeType::find($validated['fee_type_id']);
        if (! $feeType || (! $feeType->is_active && (int) $feeType->id !== (int) $feeSetting->fee_type_id) || ! in_array($feeType->charge_scope, ['program', 'both'], true)) {
            return back()->withErrors(['fee_type_id' => 'Jenis tagihan tidak aktif atau tidak dapat diterapkan sebagai biaya program.'])->withInput();
        }

        $duplicate = FeeSetting::where('program_id', $feeSetting->program_id)
            ->where('wave_id', $feeSetting->wave_id)
            ->where('fee_type_id', $feeType->id)
            ->where('id', '!=', $feeSetting->id)
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['fee_type_id' => 'Jenis tagihan tersebut sudah digunakan pada program dan gelombang ini.'])->withInput();
        }

        $feeSetting->update([
            'fee_type_id' => $feeType->id,
            'fee_name' => $feeType->name,
            'amount' => $validated['amount'],
        ]);

        return back()->with('success', 'Tarif program berhasil diperbarui.');
    }

    public function destroy(FeeSetting $feeSetting)
    {
        $used = ParticipantInvoiceItem::where('source', 'Program')
            ->where(function ($query) use ($feeSetting) {
                $query->where('fee_type_id', $feeSetting->fee_type_id)
                    ->orWhere(function ($legacyQuery) use ($feeSetting) {
                        $legacyQuery->whereNull('fee_type_id')
                            ->where('fee_name', $feeSetting->fee_name);
                    });
            })
            ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
            ->exists();

        if ($used) {
            return back()->with('error', 'Tarif tidak dapat dihapus karena sudah digunakan pada invoice final. Nonaktifkan jenis tagihan jika tidak ingin menggunakannya lagi.');
        }

        $feeSetting->delete();

        return back()->with('success', 'Tarif program berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\FeeSetting;
use App\Models\FeeType;
use App\Models\ParticipantClassroom;
use App\Models\ParticipantFeeItem;
use App\Models\ParticipantWaveProgram;
use App\Models\WaveFeeSetting;
use App\Models\WaveProgram;
use App\Models\Wave;
use App\Models\Program;
use App\Services\ParticipantFeeInvoiceSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParticipantFeeController extends Controller
{
    public function __construct(private ParticipantFeeInvoiceSyncService $syncService)
    {
    }

    public function index(Request $request)
    {
        $waves = Wave::orderBy('name')->get();
        $programs = Program::orderBy('name')->get();

        $wavePrograms = WaveProgram::with(['wave', 'program'])
            ->when($request->filled('wave_id'), fn ($q) => $q->where('wave_id', $request->wave_id))
            ->when($request->filled('program_id'), fn ($q) => $q->where('program_id', $request->program_id))
            ->orderByDesc('id')
            ->get();

        $selectedWaveProgram = $request->filled('wave_program_id')
            ? $wavePrograms->firstWhere('id', (int) $request->wave_program_id)
            : null;

        $registrations = collect();
        $programRates = collect();
        $waveRates = collect();

        if ($selectedWaveProgram) {
            $registrations = ParticipantWaveProgram::with([
                'participant.user',
                'participantClassroom.classroom',
                'participantClassroom.invoice',
                'participantFeeItems',
            ])
                ->where('wave_program_id', $selectedWaveProgram->id)
                ->whereHas('participant')
                ->get()
                ->sortBy(fn ($row) => optional($row->participant->user)->name)
                ->values();

            foreach ($registrations as $registration) {
                $registration->has_final_invoice = ParticipantClassroom::where('participant_wave_program_id', $registration->id)
                    ->whereHas('invoice', fn ($q) => $q->where('is_final', true))
                    ->exists();
                $registration->invoice_record = ParticipantClassroom::where('participant_wave_program_id', $registration->id)
                    ->with('invoice')
                    ->get()
                    ->pluck('invoice')
                    ->filter()
                    ->first();
                $registration->classroom_name = ParticipantClassroom::where('participant_wave_program_id', $registration->id)
                    ->with('classroom')
                    ->get()
                    ->pluck('classroom.name')
                    ->filter()
                    ->first();
            }

            $programRates = FeeSetting::with('feeType')
                ->where('program_id', $selectedWaveProgram->program_id)
                ->where('wave_id', $selectedWaveProgram->wave_id)
                ->whereHas('feeType', function ($q) {
                    $q->where('is_active', true)
                        ->whereIn('charge_scope', ['program', 'both'])
                        ->whereIn('assignment_mode', ['group', 'both']);
                })
                ->orderBy('fee_name')
                ->get();

            $waveRates = WaveFeeSetting::with('feeType')
                ->where('wave_id', $selectedWaveProgram->wave_id)
                ->whereHas('feeType', function ($q) {
                    $q->where('is_active', true)
                        ->whereIn('charge_scope', ['wave', 'both'])
                        ->whereIn('assignment_mode', ['group', 'both']);
                })
                ->orderBy('fee_name')
                ->get();
        }

        return view('finance.participant-fees.index', compact(
            'waves', 'programs', 'wavePrograms', 'selectedWaveProgram',
            'registrations', 'programRates', 'waveRates'
        ));
    }

    public function edit(Request $request, ParticipantWaveProgram $participantWaveProgram)
    {
        $registration = $participantWaveProgram->load([
            'participant.user',
            'waveProgram.wave',
            'waveProgram.program',
            'participantFeeItems.feeType',
            'participantClassroom.classroom',
            'participantClassroom.invoice',
        ]);

        $waveProgram = $registration->waveProgram;
        $waveFeeOwner = $this->waveFeeOwner($registration);
        $isWaveFeeOwner = $waveFeeOwner->id === $registration->id;

        $programRates = FeeSetting::with('feeType')
            ->where('program_id', $waveProgram->program_id)
            ->where('wave_id', $waveProgram->wave_id)
            ->whereHas('feeType', function ($q) {
                $q->where('is_active', true)
                    ->whereIn('charge_scope', ['program', 'both'])
                    ->whereIn('assignment_mode', ['individual', 'both']);
            })
            ->orderBy('fee_name')
            ->get();

        $waveRates = $isWaveFeeOwner
            ? WaveFeeSetting::with('feeType')
                ->where('wave_id', $waveProgram->wave_id)
                ->whereHas('feeType', function ($q) {
                    $q->where('is_active', true)
                        ->whereIn('charge_scope', ['wave', 'both'])
                        ->whereIn('assignment_mode', ['individual', 'both']);
                })
                ->orderBy('fee_name')
                ->get()
            : collect();

        $hasFinalInvoice = ParticipantClassroom::where('participant_wave_program_id', $registration->id)
            ->whereHas('invoice', fn ($q) => $q->where('is_final', true))
            ->exists();

        $hasClassroom = ParticipantClassroom::where('participant_wave_program_id', $registration->id)->exists();
        $feeTypes = FeeType::orderBy('sort_order')->orderBy('name')->get();

        // Jika invoice utama sudah final, hanya tarif recurring Manajemen Asrama
        // yang tetap boleh diterapkan dari modal ini.
        $dormitoryProgramRates = $programRates->filter(
            fn ($rate) => $rate->feeType?->isDormitoryRecurring() === true
        )->values();
        $dormitoryWaveRates = $waveRates->filter(
            fn ($rate) => $rate->feeType?->isDormitoryRecurring() === true
        )->values();

        $viewData = compact(
            'registration', 'programRates', 'waveRates', 'waveFeeOwner',
            'isWaveFeeOwner', 'hasFinalInvoice', 'hasClassroom', 'feeTypes',
            'dormitoryProgramRates', 'dormitoryWaveRates'
        );

        if ($request->ajax()) {
            return response()->view('finance.participant-fees._modal-content', $viewData);
        }

        return view('finance.participant-fees.edit', $viewData);
    }

    public function applyGroup(Request $request)
    {
        $validated = $request->validate([
            'wave_program_id' => ['required', 'exists:wave_programs,id'],
            'participant_wave_program_ids' => ['required', 'array', 'min:1'],
            'participant_wave_program_ids.*' => ['required', 'integer', 'distinct', 'exists:participant_wave_programs,id'],
            'fee_setting_ids' => ['nullable', 'array'],
            'fee_setting_ids.*' => ['integer', 'distinct', 'exists:fee_settings,id'],
            'wave_fee_setting_ids' => ['nullable', 'array'],
            'wave_fee_setting_ids.*' => ['integer', 'distinct', 'exists:wave_fee_settings,id'],
        ]);

        $programRateIds = $validated['fee_setting_ids'] ?? [];
        $waveRateIds = $validated['wave_fee_setting_ids'] ?? [];

        if (count($programRateIds) + count($waveRateIds) === 0) {
            throw ValidationException::withMessages([
                'fee_setting_ids' => 'Pilih minimal satu jenis tagihan program atau gelombang.',
            ]);
        }

        $waveProgram = WaveProgram::with(['wave', 'program'])->findOrFail($validated['wave_program_id']);
        $registrations = ParticipantWaveProgram::with('participant.user')
            ->where('wave_program_id', $waveProgram->id)
            ->whereIn('id', $validated['participant_wave_program_ids'])
            ->get();

        if ($registrations->count() !== count($validated['participant_wave_program_ids'])) {
            throw ValidationException::withMessages([
                'participant_wave_program_ids' => 'Daftar peserta tidak sesuai dengan program dan gelombang yang dipilih.',
            ]);
        }

        $programRates = FeeSetting::with('feeType')
            ->whereIn('id', $programRateIds)
            ->where('program_id', $waveProgram->program_id)
            ->where('wave_id', $waveProgram->wave_id)
            ->get();
        $waveRates = WaveFeeSetting::with('feeType')
            ->whereIn('id', $waveRateIds)
            ->where('wave_id', $waveProgram->wave_id)
            ->get();

        if ($programRates->count() !== count($programRateIds) || $waveRates->count() !== count($waveRateIds)) {
            throw ValidationException::withMessages([
                'fee_setting_ids' => 'Ada tarif yang tidak termasuk dalam program atau gelombang yang dipilih.',
            ]);
        }

        $this->assertRatesCanBeAssigned($programRates, 'program', 'group');
        $this->assertRatesCanBeAssigned($waveRates, 'wave', 'group');

        $overlap = $programRates->pluck('fee_type_id')->filter()->intersect($waveRates->pluck('fee_type_id')->filter());
        if ($overlap->isNotEmpty()) {
            throw ValidationException::withMessages([
                'fee_setting_ids' => 'Jenis tagihan yang sama tidak boleh dipilih sekaligus sebagai biaya program dan biaya gelombang. Pilih salah satu cakupan agar peserta tidak dikenai biaya ganda.',
            ]);
        }

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($registrations, $programRates, $waveRates, &$created, &$skipped) {
            foreach ($registrations as $registration) {
                foreach ($programRates as $rate) {
                    $result = $this->createFromRate($registration, $rate, 'Program', 'group');
                    $result ? $created++ : $skipped++;
                }

                if ($waveRates->isNotEmpty()) {
                    $owner = $this->waveFeeOwner($registration);
                    foreach ($waveRates as $rate) {
                        $result = $this->createFromRate($owner, $rate, 'Wave', 'group');
                        $result ? $created++ : $skipped++;
                    }
                }
            }
        });

        $message = "Penerapan kelompok selesai. {$created} rincian biaya baru diterapkan.";
        if ($skipped) {
            $message .= " {$skipped} rincian dilewati karena sudah ada jenis tagihan yang sama atau sudah terdapat penyesuaian khusus lama.";
        }

        return back()->with('success', $message);
    }

    public function storeProgram(Request $request, ParticipantWaveProgram $participantWaveProgram)
    {
        $validated = $request->validate([
            'fee_setting_id' => ['required', 'exists:fee_settings,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $waveProgram = $participantWaveProgram->waveProgram;
        $rate = FeeSetting::with('feeType')
            ->whereKey($validated['fee_setting_id'])
            ->where('program_id', $waveProgram->program_id)
            ->where('wave_id', $waveProgram->wave_id)
            ->firstOrFail();

        $this->assertRatesCanBeAssigned(collect([$rate]), 'program', 'individual');
        if (! $rate->feeType->isDormitoryRecurring() && ParticipantFeeItem::query()
            ->where('participant_wave_program_id', $participantWaveProgram->id)
            ->where('source', 'Program')
            ->where('fee_name', 'Biaya Program (Penyesuaian Khusus)')
            ->exists()) {
            throw ValidationException::withMessages([
                'fee_setting_id' => 'Pendaftaran ini masih menggunakan biaya program khusus (agreed fee) dari invoice lama. Edit atau hapus penyesuaian tersebut terlebih dahulu agar tidak terjadi tagihan ganda.',
            ]);
        }

        DB::transaction(function () use ($participantWaveProgram, $rate, $validated) {
            $item = $this->createItem($participantWaveProgram, $rate->fee_type_id, $rate->fee_name, 'Program', 'individual', $validated['amount'], $rate->feeType->is_required, $validated['notes'] ?? null);
            $this->syncService->syncFeeItem($item);
        });

        return $this->mutationResponse(
            $request,
            'Biaya program berhasil ditambahkan ke peserta.',
            $participantWaveProgram->id
        );
    }

    public function storeWave(Request $request, ParticipantWaveProgram $participantWaveProgram)
    {
        $validated = $request->validate([
            'wave_fee_setting_id' => ['required', 'exists:wave_fee_settings,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $waveProgram = $participantWaveProgram->waveProgram;
        $rate = WaveFeeSetting::with('feeType')
            ->whereKey($validated['wave_fee_setting_id'])
            ->where('wave_id', $waveProgram->wave_id)
            ->firstOrFail();

        $this->assertRatesCanBeAssigned(collect([$rate]), 'wave', 'individual');

        $owner = $this->waveFeeOwner($participantWaveProgram);

        DB::transaction(function () use ($owner, $rate, $validated) {
            $item = $this->createItem($owner, $rate->fee_type_id, $rate->fee_name, 'Wave', 'individual', $validated['amount'], $rate->feeType->is_required, $validated['notes'] ?? null);
            $this->syncService->syncFeeItem($item);
        });

        $message = $owner->id === $participantWaveProgram->id
            ? 'Biaya gelombang berhasil ditambahkan ke peserta.'
            : 'Biaya gelombang berhasil ditambahkan pada pendaftaran program utama peserta di gelombang ini.';

        return $this->mutationResponse($request, $message, $owner->id);
    }

    public function storeManual(Request $request, ParticipantWaveProgram $participantWaveProgram)
    {
        $validated = $request->validate([
            'fee_name' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($participantWaveProgram, $validated) {
            $item = $this->createItem(
                $participantWaveProgram,
                null,
                trim($validated['fee_name']),
                'Manual',
                'individual',
                $validated['amount'],
                false,
                $validated['notes'] ?? null
            );
            $this->syncService->syncFeeItem($item);
        });

        return $this->mutationResponse(
            $request,
            'Biaya khusus/penyesuaian berhasil ditambahkan. Nominal negatif digunakan untuk diskon.',
            $participantWaveProgram->id
        );
    }

    public function updateItem(Request $request, ParticipantFeeItem $participantFeeItem)
    {
        $validated = $request->validate([
            'fee_name' => ['required', 'string', 'max:100'],
            'fee_type_id' => ['nullable', 'exists:fee_types,id'],
            'amount' => ['required', 'numeric'],
            'is_required' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $newFeeTypeId = $validated['fee_type_id'] ?: null;
        $newType = null;
        if ($newFeeTypeId) {
            $newType = FeeType::findOrFail($newFeeTypeId);
            if (! $newType->is_active && (int) $participantFeeItem->fee_type_id !== (int) $newFeeTypeId) {
                throw ValidationException::withMessages(['fee_type_id' => 'Jenis tagihan yang baru dipilih sudah nonaktif.']);
            }

            $allowedScopes = match ($participantFeeItem->source) {
                'Program' => ['program', 'both'],
                'Wave' => ['wave', 'both'],
                default => ['wave', 'program', 'both'],
            };
            if (! in_array($newType->charge_scope, $allowedScopes, true)) {
                throw ValidationException::withMessages(['fee_type_id' => 'Cakupan jenis tagihan tidak sesuai dengan sumber biaya item ini.']);
            }

            $duplicateType = ParticipantFeeItem::query()
                ->where('participant_wave_program_id', $participantFeeItem->participant_wave_program_id)
                ->where('fee_type_id', $newFeeTypeId)
                ->where('id', '!=', $participantFeeItem->id)
                ->exists();
            if ($duplicateType) {
                throw ValidationException::withMessages(['fee_type_id' => 'Jenis tagihan tersebut sudah ada pada rincian peserta ini.']);
            }
        }

        $oldType = $participantFeeItem->feeType;
        $bothTypesAreDormitoryRecurring =
            $oldType?->isDormitoryRecurring() === true
            && $newType?->isDormitoryRecurring() === true;

        DB::transaction(function () use ($participantFeeItem, $validated, $request, $newFeeTypeId, $bothTypesAreDormitoryRecurring) {
            if (! $bothTypesAreDormitoryRecurring) {
                $this->syncService->assertEnrollmentEditable($participantFeeItem->participantWaveProgram);
            }
            $participantFeeItem->update([
                'fee_name' => trim($validated['fee_name']),
                'fee_type_id' => $newFeeTypeId,
                'amount' => $validated['amount'],
                'is_required' => $request->boolean('is_required'),
                'notes' => $validated['notes'] ?? null,
            ]);
            $this->syncService->syncFeeItem($participantFeeItem->fresh());
        });

        return $this->mutationResponse(
            $request,
            'Rincian tagihan peserta berhasil diperbarui.',
            $participantFeeItem->participant_wave_program_id
        );
    }

    public function destroyItem(Request $request, ParticipantFeeItem $participantFeeItem)
    {
        $registrationId = $participantFeeItem->participant_wave_program_id;

        DB::transaction(function () use ($participantFeeItem) {
            $this->syncService->deleteFeeItem($participantFeeItem);
        });

        return $this->mutationResponse(
            $request,
            'Jenis tagihan berhasil dihapus dari peserta.',
            $registrationId
        );
    }

    /**
     * Mengirim JSON untuk permintaan modal/AJAX, tetapi tetap mendukung
     * redirect biasa agar URL edit tetap dapat dibuka secara langsung.
     */
    private function mutationResponse(Request $request, string $message, int $registrationId)
    {
        if ($request->expectsJson()) {
            $registration = ParticipantWaveProgram::with('participantFeeItems')
                ->findOrFail($registrationId);

            return response()->json([
                'message' => $message,
                'registration_id' => $registration->id,
                'item_count' => $registration->participantFeeItems->count(),
                'total_amount' => (float) $registration->participantFeeItems->sum('amount'),
                'edit_url' => route('finance.participant-fees.edit', $registration),
            ]);
        }

        return redirect()->route('finance.participant-fees.edit', $registrationId)
            ->with('success', $message);
    }

    private function assertRatesCanBeAssigned($rates, string $scope, string $mode): void
    {
        foreach ($rates as $rate) {
            $type = $rate->feeType;
            if (! $type || ! $type->is_active) {
                throw ValidationException::withMessages(['fee' => 'Jenis tagihan tidak aktif atau tidak tersedia di katalog.']);
            }

            $validScope = $type->charge_scope === 'both' || $type->charge_scope === $scope;
            $validMode = $type->assignment_mode === 'both' || $type->assignment_mode === $mode;

            if (! $validScope || ! $validMode) {
                throw ValidationException::withMessages(['fee' => 'Jenis tagihan tidak diizinkan untuk cakupan atau metode penerapan yang dipilih.']);
            }
        }
    }

    private function createFromRate(ParticipantWaveProgram $registration, $rate, string $source, string $mode): bool
    {
        // Invoice lama yang memakai agreed_fee disimpan sebagai satu item
        // penyesuaian program; jangan menambahkan tarif standar di atasnya.
        if ($source === 'Program'
            && ! $rate->feeType->isDormitoryRecurring()
            && ParticipantFeeItem::query()
                ->where('participant_wave_program_id', $registration->id)
                ->where('source', 'Program')
                ->where('fee_name', 'Biaya Program (Penyesuaian Khusus)')
                ->exists()) {
            return false;
        }

        $existing = ParticipantFeeItem::query()
            ->where('participant_wave_program_id', $registration->id)
            ->where(function ($query) use ($rate) {
                $query->where('fee_type_id', $rate->fee_type_id)
                    ->orWhereRaw('LOWER(fee_name) = ?', [mb_strtolower(trim($rate->fee_name), 'UTF-8')]);
            })
            ->exists();

        if ($existing) {
            return false;
        }

        $item = $this->createItem(
            $registration,
            $rate->fee_type_id,
            $rate->fee_name,
            $source,
            $mode,
            $rate->amount,
            $rate->feeType->is_required,
            null
        );

        $this->syncService->syncFeeItem($item);
        return true;
    }

    private function createItem(
        ParticipantWaveProgram $registration,
        ?int $feeTypeId,
        string $feeName,
        string $source,
        string $mode,
        $amount,
        bool $required,
        ?string $notes
    ): ParticipantFeeItem {
        $feeType = $feeTypeId ? FeeType::find($feeTypeId) : null;
        if (! $feeType || ! $feeType->isDormitoryRecurring()) {
            $this->syncService->assertEnrollmentEditable($registration);
        }

        if ($feeTypeId) {
            $duplicate = ParticipantFeeItem::query()
                ->where('participant_wave_program_id', $registration->id)
                ->where('fee_type_id', $feeTypeId)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'fee_type_id' => 'Jenis tagihan tersebut sudah diterapkan pada peserta ini.',
                ]);
            }
        }

        return ParticipantFeeItem::create([
            'participant_wave_program_id' => $registration->id,
            'fee_type_id' => $feeTypeId,
            'fee_name' => $feeName,
            'source' => $source,
            'assignment_mode' => $mode,
            'amount' => $amount,
            'is_required' => $required,
            'notes' => $notes,
            'created_by' => Auth::id(),
        ]);
    }

    private function waveFeeOwner(ParticipantWaveProgram $registration): ParticipantWaveProgram
    {
        $waveId = $registration->waveProgram->wave_id;

        return ParticipantWaveProgram::query()
            ->where('participant_id', $registration->participant_id)
            ->whereHas('waveProgram', fn ($q) => $q->where('wave_id', $waveId))
            ->orderBy('id')
            ->firstOrFail();
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->decimal('default_amount', 15, 2)->default(0);
            $table->enum('charge_scope', ['wave', 'program', 'both'])->default('both');
            $table->enum('assignment_mode', ['group', 'individual', 'both'])->default('both');
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('fee_settings', function (Blueprint $table) {
            $table->foreignId('fee_type_id')
                ->nullable()
                ->after('fee_name')
                ->constrained('fee_types')
                ->nullOnDelete();
        });

        Schema::table('wave_fee_settings', function (Blueprint $table) {
            $table->foreignId('fee_type_id')
                ->nullable()
                ->after('fee_name')
                ->constrained('fee_types')
                ->nullOnDelete();
        });

        Schema::create('participant_fee_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_wave_program_id')
                ->constrained('participant_wave_programs')
                ->cascadeOnDelete();
            $table->foreignId('fee_type_id')
                ->nullable()
                ->constrained('fee_types')
                ->nullOnDelete();
            $table->string('fee_name', 100);
            $table->string('source', 30)->default('Manual');
            $table->enum('assignment_mode', ['group', 'individual'])->default('individual');
            // Nilai negatif diperbolehkan untuk diskon/penyesuaian.
            $table->decimal('amount', 15, 2)->default(0);
            $table->boolean('is_required')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['participant_wave_program_id', 'source'], 'pfi_enrollment_source_idx');
            $table->index('fee_type_id');
        });

        Schema::table('participant_invoice_items', function (Blueprint $table) {
            $table->foreignId('participant_fee_item_id')
                ->nullable()
                ->after('participant_invoice_id')
                ->constrained('participant_fee_items')
                ->nullOnDelete();
            $table->foreignId('fee_type_id')
                ->nullable()
                ->after('participant_fee_item_id')
                ->constrained('fee_types')
                ->nullOnDelete();
        });

        $this->backfillFeeTypesFromExistingSettings();
    }

    /**
     * Membuat satu master jenis biaya untuk nama biaya yang sama,
     * lalu menghubungkan data tarif lama tanpa mengubah nominalnya.
     */
    private function backfillFeeTypesFromExistingSettings(): void
    {
        $sources = [
            'fee_settings' => 'program',
            'wave_fee_settings' => 'wave',
        ];

        $grouped = [];
        $rowsByTable = [];

        foreach ($sources as $table => $scope) {
            $rowsByTable[$table] = DB::table($table)
                ->orderBy('id')
                ->get(['id', 'fee_name', 'amount']);

            foreach ($rowsByTable[$table] as $row) {
                $name = trim((string) $row->fee_name);
                if ($name === '') {
                    continue;
                }

                $key = $this->normalizeFeeName($name);

                if (!isset($grouped[$key])) {
                    $grouped[$key] = [
                        'name' => $name,
                        'default_amount' => (float) $row->amount,
                        'has_program' => false,
                        'has_wave' => false,
                    ];
                }

                $grouped[$key]['has_' . $scope] = true;
            }
        }

        $feeTypeIds = [];
        $sortOrder = 0;
        $now = now();

        foreach ($grouped as $key => $data) {
            $chargeScope = $data['has_program'] && $data['has_wave']
                ? 'both'
                : ($data['has_program'] ? 'program' : 'wave');

            $feeTypeIds[$key] = DB::table('fee_types')->insertGetId([
                'name' => $data['name'],
                'default_amount' => $data['default_amount'],
                'charge_scope' => $chargeScope,
                // Data lama diterapkan melalui perhitungan per-kelas/kelompok.
                // Master diizinkan untuk digunakan secara kelompok maupun individu.
                'assignment_mode' => 'both',
                'is_required' => strcasecmp($data['name'], 'Pendaftaran') === 0,
                'is_active' => true,
                'sort_order' => $sortOrder++,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($rowsByTable as $table => $rows) {
            foreach ($rows as $row) {
                $name = trim((string) $row->fee_name);
                if ($name === '') {
                    continue;
                }

                $key = $this->normalizeFeeName($name);
                if (isset($feeTypeIds[$key])) {
                    DB::table($table)
                        ->where('id', $row->id)
                        ->update(['fee_type_id' => $feeTypeIds[$key]]);
                }
            }
        }
    }

    private function normalizeFeeName(string $name): string
    {
        $name = preg_replace('/\s+/u', ' ', trim($name));
        return mb_strtolower($name, 'UTF-8');
    }

    public function down(): void
    {
        Schema::table('participant_invoice_items', function (Blueprint $table) {
            $table->dropForeign(['participant_fee_item_id']);
            $table->dropForeign(['fee_type_id']);
            $table->dropColumn(['participant_fee_item_id', 'fee_type_id']);
        });

        Schema::dropIfExists('participant_fee_items');

        Schema::table('wave_fee_settings', function (Blueprint $table) {
            $table->dropForeign(['fee_type_id']);
            $table->dropColumn('fee_type_id');
        });

        Schema::table('fee_settings', function (Blueprint $table) {
            $table->dropForeign(['fee_type_id']);
            $table->dropColumn('fee_type_id');
        });

        Schema::dropIfExists('fee_types');
    }
};

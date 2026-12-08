<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dormitory_stays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->restrictOnDelete();
            $table->foreignId('participant_wave_program_id')->constrained()->restrictOnDelete();
            $table->foreignId('participant_fee_item_id')->nullable()->constrained('participant_fee_items')->nullOnDelete();
            $table->string('fee_name', 100);
            $table->decimal('monthly_amount', 15, 2);
            $table->date('checked_in_at');
            $table->date('checked_out_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['participant_id', 'status'], 'dormitory_stays_participant_status_idx');
            $table->index(['checked_in_at', 'checked_out_at'], 'dormitory_stays_dates_idx');
            $table->index('participant_fee_item_id', 'dormitory_stays_fee_item_idx');
        });

        Schema::create('dormitory_monthly_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dormitory_stay_id')->constrained('dormitory_stays')->restrictOnDelete();
            $table->foreignId('participant_id')->constrained()->restrictOnDelete();
            $table->foreignId('participant_wave_program_id')->constrained()->restrictOnDelete();
            $table->foreignId('participant_fee_item_id')->nullable()->constrained('participant_fee_items')->nullOnDelete();
            $table->unsignedSmallInteger('billing_year');
            $table->unsignedTinyInteger('billing_month');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('fee_name', 100);
            $table->decimal('amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('status', 20)->default('Belum Bayar');
            $table->timestamps();

            // Satu peserta hanya mempunyai satu tagihan asrama untuk satu bulan,
            // meskipun terdapat beberapa riwayat check-in/check-out.
            $table->unique(
                ['participant_id', 'billing_year', 'billing_month'],
                'dormitory_charges_participant_period_unique'
            );
            $table->index(['billing_year', 'billing_month', 'status'], 'dormitory_charges_period_status_idx');
            $table->index('dormitory_stay_id', 'dormitory_charges_stay_idx');
        });

        Schema::create('dormitory_charge_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dormitory_monthly_charge_id')
                ->constrained('dormitory_monthly_charges')
                ->restrictOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 30)->default('Transfer');
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['payment_date', 'payment_method'], 'dormitory_payments_date_method_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dormitory_charge_payments');
        Schema::dropIfExists('dormitory_monthly_charges');
        Schema::dropIfExists('dormitory_stays');
    }
};

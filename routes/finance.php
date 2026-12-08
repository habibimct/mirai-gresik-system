<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FeeSettingController;
use App\Http\Controllers\FeeTypeController;
use App\Http\Controllers\WaveFeeSettingController;
use App\Http\Controllers\ParticipantFeeController;
use App\Http\Controllers\ParticipantInvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\DormitoryManagementController;

/*
|--------------------------------------------------------------------------
| FINANCE
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'role:Super Admin|Admin|Staff Administrasi|Bendahara',
])
    ->prefix('finance')
    ->name('finance.')
    ->group(function () {

        /* KATALOG JENIS TAGIHAN */
        Route::post('fee-types', [FeeTypeController::class, 'store'])
            ->name('fee-types.store');
        Route::put('fee-types/{feeType}', [FeeTypeController::class, 'update'])
            ->name('fee-types.update');
        Route::patch('fee-types/{feeType}/toggle-active', [FeeTypeController::class, 'toggleActive'])
            ->name('fee-types.toggle-active');

        /* TARIF PROGRAM DAN GELOMBANG */
        Route::resource('fee-settings', FeeSettingController::class);
        Route::post('wave-fee-settings', [WaveFeeSettingController::class, 'store'])
            ->name('wave-fee-settings.store');
        Route::put('wave-fee-settings/{waveFeeSetting}', [WaveFeeSettingController::class, 'update'])
            ->name('wave-fee-settings.update');
        Route::delete('wave-fee-settings/{waveFeeSetting}', [WaveFeeSettingController::class, 'destroy'])
            ->name('wave-fee-settings.destroy');

        /* PENERAPAN BIAYA KE PESERTA */
        Route::get('participant-fees', [ParticipantFeeController::class, 'index'])
            ->name('participant-fees.index');
        Route::post('participant-fees/apply-group', [ParticipantFeeController::class, 'applyGroup'])
            ->name('participant-fees.apply-group');
        Route::get('participant-fees/{participantWaveProgram}/edit', [ParticipantFeeController::class, 'edit'])
            ->name('participant-fees.edit');
        Route::post('participant-fees/{participantWaveProgram}/program', [ParticipantFeeController::class, 'storeProgram'])
            ->name('participant-fees.store-program');
        Route::post('participant-fees/{participantWaveProgram}/wave', [ParticipantFeeController::class, 'storeWave'])
            ->name('participant-fees.store-wave');
        Route::post('participant-fees/{participantWaveProgram}/manual', [ParticipantFeeController::class, 'storeManual'])
            ->name('participant-fees.store-manual');
        Route::put('participant-fee-items/{participantFeeItem}', [ParticipantFeeController::class, 'updateItem'])
            ->name('participant-fee-items.update');
        Route::delete('participant-fee-items/{participantFeeItem}', [ParticipantFeeController::class, 'destroyItem'])
            ->name('participant-fee-items.destroy');

        /* INVOICE PESERTA */
        Route::get('participant-invoices', [ParticipantInvoiceController::class, 'index'])
            ->name('participant-invoices.index');
        Route::patch('participant-invoices/payment-button-setting', [ParticipantInvoiceController::class, 'updatePaymentButtonSetting'])
            ->name('participant-invoices.payment-button-setting');
        Route::get('participant-invoices/{participantInvoice}', [ParticipantInvoiceController::class, 'show'])
            ->name('participant-invoices.show');
        Route::delete('participant-invoices/{participantInvoice}', [ParticipantInvoiceController::class, 'destroy'])
            ->name('participant-invoices.destroy');
        Route::get('participant-invoices/{participantInvoice}/whatsapp-data', [ParticipantInvoiceController::class, 'whatsappData'])
            ->name('participant-invoices.whatsapp-data');
        Route::post('participant-invoices/{participantInvoice}/finalize', [ParticipantInvoiceController::class, 'finalize'])
            ->name('participant-invoices.finalize');
        Route::post('participant-invoices/{participantInvoice}/unfinalize', [ParticipantInvoiceController::class, 'unfinalize'])
            ->name('participant-invoices.unfinalize');

        /* PEMBAYARAN INVOICE PENDIDIKAN */
        Route::resource('payments', PaymentController::class)->only(['store', 'destroy']);

        /* MANAJEMEN ASRAMA DAN TAGIHAN BULANAN */
        Route::get('dormitory-management', [DormitoryManagementController::class, 'index'])
            ->name('dormitory.index');
        Route::post('dormitory-management/check-in', [DormitoryManagementController::class, 'checkIn'])
            ->name('dormitory.check-in');
        Route::patch('dormitory-management/{dormitoryStay}/check-out', [DormitoryManagementController::class, 'checkOut'])
            ->name('dormitory.check-out');
        Route::post('dormitory-management/generate', [DormitoryManagementController::class, 'generate'])
            ->name('dormitory.generate');
        Route::delete('dormitory-management/charges/{dormitoryMonthlyCharge}', [DormitoryManagementController::class, 'destroyCharge'])
            ->name('dormitory.charges.destroy');
        Route::post('dormitory-management/charges/{dormitoryMonthlyCharge}/payments', [DormitoryManagementController::class, 'storePayment'])
            ->name('dormitory.payments.store');
    });

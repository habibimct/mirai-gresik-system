<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class FeeType extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name',
        'default_amount',
        'charge_scope',
        'assignment_mode',
        'billing_type',
        'billing_cycle',
        'managed_by',
        'is_required',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'default_amount' => 'decimal:2',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function programRates()
    {
        return $this->hasMany(FeeSetting::class);
    }

    public function waveRates()
    {
        return $this->hasMany(WaveFeeSetting::class);
    }

    public function participantFeeItems()
    {
        return $this->hasMany(ParticipantFeeItem::class);
    }

    /**
     * Biaya berulang yang dikelola oleh modul Manajemen Asrama.
     * Pemeriksaan ini sengaja tidak melihat is_active: menonaktifkan katalog
     * hanya mencegah penerapan baru, bukan menghentikan penghuni yang sudah ada.
     */
    public function isDormitoryRecurring(): bool
    {
        return $this->billing_type === 'recurring'
            && $this->billing_cycle === 'monthly'
            && $this->managed_by === 'dormitory';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class DormitoryMonthlyCharge extends Model
{
    use LogsActivity;

    protected $fillable = [
        'dormitory_stay_id',
        'participant_id',
        'participant_wave_program_id',
        'participant_fee_item_id',
        'billing_year',
        'billing_month',
        'period_start',
        'period_end',
        'fee_name',
        'amount',
        'paid_amount',
        'status',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function stay()
    {
        return $this->belongsTo(DormitoryStay::class, 'dormitory_stay_id');
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    public function participantWaveProgram()
    {
        return $this->belongsTo(ParticipantWaveProgram::class);
    }

    public function participantFeeItem()
    {
        return $this->belongsTo(ParticipantFeeItem::class);
    }

    public function payments()
    {
        return $this->hasMany(DormitoryChargePayment::class, 'dormitory_monthly_charge_id');
    }

    public function getInvoiceNumberAttribute(): string
    {
        return 'ASM-' . $this->billing_year . str_pad((string) $this->billing_month, 2, '0', STR_PAD_LEFT) . '-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}

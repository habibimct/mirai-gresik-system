<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class DormitoryStay extends Model
{
    use LogsActivity;

    protected $fillable = [
        'participant_id',
        'participant_wave_program_id',
        'participant_fee_item_id',
        'fee_name',
        'monthly_amount',
        'checked_in_at',
        'checked_out_at',
        'status',
        'notes',
        'checked_in_by',
        'checked_out_by',
    ];

    protected $casts = [
        'checked_in_at' => 'date',
        'checked_out_at' => 'date',
        'monthly_amount' => 'decimal:2',
    ];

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

    public function monthlyCharges()
    {
        return $this->hasMany(DormitoryMonthlyCharge::class);
    }

    public function checkedInBy()
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkedOutBy()
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }
}

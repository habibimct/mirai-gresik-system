<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class ParticipantFeeItem extends Model
{
    use LogsActivity;

    protected $fillable = [
        'participant_wave_program_id',
        'fee_type_id',
        'fee_name',
        'source',
        'assignment_mode',
        'amount',
        'is_required',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_required' => 'boolean',
    ];

    public function participantWaveProgram()
    {
        return $this->belongsTo(ParticipantWaveProgram::class);
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invoiceItems()
    {
        return $this->hasMany(ParticipantInvoiceItem::class, 'participant_fee_item_id');
    }
}

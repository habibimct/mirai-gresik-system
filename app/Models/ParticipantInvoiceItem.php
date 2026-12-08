<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class ParticipantInvoiceItem extends Model
{
    use LogsActivity;
    use HasFactory;

    protected $fillable = [
        'participant_invoice_id',
        'participant_fee_item_id',
        'fee_type_id',
        'source',
        'fee_name',
        'amount',
        'is_required',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_required' => 'boolean',
    ];

    public function invoice()
    {
        return $this->belongsTo(ParticipantInvoice::class, 'participant_invoice_id');
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function participantFeeItem()
    {
        return $this->belongsTo(ParticipantFeeItem::class);
    }
}

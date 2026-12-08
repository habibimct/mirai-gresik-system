<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class DormitoryChargePayment extends Model
{
    use LogsActivity;

    protected $fillable = [
        'dormitory_monthly_charge_id',
        'payment_date',
        'amount',
        'payment_method',
        'reference',
        'notes',
        'received_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function charge()
    {
        return $this->belongsTo(DormitoryMonthlyCharge::class, 'dormitory_monthly_charge_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}

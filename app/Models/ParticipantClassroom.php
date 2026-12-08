<?php

namespace App\Models;

use App\Services\ParticipantFeeInvoiceSyncService;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class ParticipantClassroom extends Model
{
    use LogsActivity;

    protected $fillable = [
        'participant_wave_program_id',
        'classroom_id',
        'joined_at',
        'status',
    ];

    protected $casts = [
        'joined_at' => 'date',
    ];

    protected static function booted(): void
    {
        // Jika biaya sudah diterapkan sebelum peserta dimasukkan ke kelas,
        // buat/sinkronkan invoice draft saat hubungan kelas dibuat.
        static::created(function (ParticipantClassroom $participantClassroom) {
            $registration = $participantClassroom->participantWaveProgram;

            if (! $registration) {
                return;
            }

            $alreadyFinal = static::query()
                ->where('participant_wave_program_id', $registration->id)
                ->whereHas('invoice', fn ($query) => $query->where('is_final', true))
                ->exists();

            if ($alreadyFinal) {
                return;
            }

            $syncService = app(ParticipantFeeInvoiceSyncService::class);
            $syncService->syncEnrollment($registration);
        });
    }

    public function participantWaveProgram()
    {
        return $this->belongsTo(ParticipantWaveProgram::class);
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function scores()
    {
        return $this->hasMany(Score::class);
    }

    public function invoice()
    {
        return $this->hasOne(ParticipantInvoice::class);
    }

    public function grades()
    {
        return $this->hasMany(Grade::class);
    }
}

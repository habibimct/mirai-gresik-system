<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalFeatureSetting extends Model
{
    public const PARTICIPANT_PAYMENT_BUTTON = 'participant_payment_button';

    protected $table = 'portal_feature_settings';

    protected $fillable = [
        'key',
        'is_enabled',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    /**
     * Read a global portal feature flag. Missing settings are treated as disabled.
     */
    public static function isEnabled(string $key): bool
    {
        return (bool) static::query()
            ->where('key', $key)
            ->value('is_enabled');
    }
}

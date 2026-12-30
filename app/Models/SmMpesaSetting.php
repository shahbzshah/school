<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SmMpesaSetting extends Model
{
    protected $table = 'sm_mpesa_settings';

    protected $guarded = [];

    protected $hidden = ['consumer_key', 'consumer_secret', 'passkey', 'callback_token'];

    protected $casts = [
        'school_id' => 'integer',
        'active_status' => 'integer',
        'consumer_key' => 'encrypted',
        'consumer_secret' => 'encrypted',
        'passkey' => 'encrypted',
    ];

    public static function forSchool(int $schoolId): ?self
    {
        return self::where('school_id', $schoolId)->first();
    }

    public function isConfigured(): bool
    {
        return $this->shortcode
            && $this->consumer_key
            && $this->consumer_secret
            && $this->passkey
            && $this->callback_token;
    }

    public function ensureCallbackToken(): string
    {
        if (! $this->callback_token) {
            $this->callback_token = Str::random(48);
            $this->saveQuietly();
        }

        return $this->callback_token;
    }
}

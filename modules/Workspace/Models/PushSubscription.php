<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Users\Models\User;

class PushSubscription extends Model
{
    protected $fillable = ['user_id', 'endpoint_hash', 'endpoint', 'public_key', 'auth_token', 'content_encoding', 'user_agent'];

    /** The browsers' own alert services. The server never contacts any other address given by a browser. */
    public const SERVICES = ['fcm.googleapis.com', 'android.googleapis.com', 'push.services.mozilla.com', 'notify.windows.com', 'push.apple.com'];

    public static function isAlertService(string $endpoint): bool
    {
        $url = parse_url($endpoint);

        if (! is_array($url) || ($url['scheme'] ?? '') !== 'https' || isset($url['user']) || isset($url['pass'])
            || ($url['port'] ?? 443) !== 443 || preg_match('/[\s\\\\]/', $endpoint)) {
            return false;
        }

        $host = strtolower($url['host'] ?? '');

        return collect(self::SERVICES)->contains(fn (string $service) => $host === $service || str_ends_with($host, '.'.$service));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class StaffLive
{
    public static function enabled(): bool
    {
        $app = config('services.pusher');
        return !empty($app['key']) && !empty($app['secret'])
            && ctype_digit((string) ($app['id'] ?? ''))
            && preg_match('/^[a-z0-9-]+$/D', $app['cluster'] ?? '');
    }

    public static function channel(int $hotel): string
    {
        return 'private-hotel-'.$hotel;
    }

    public static function authorize(Request $request)
    {
        abort_unless(self::enabled() && $request->user()->restaurant_id, 403);
        $channel = self::channel($request->user()->restaurant_id);
        abort_unless($request->input('channel_name') === $channel, 403);
        $socket = $request->validate(['socket_id' => ['required', 'string', 'max:64', 'regex:/^\d+\.\d+$/D']])['socket_id'];
        $signature = hash_hmac('sha256', $socket.':'.$channel, config('services.pusher.secret'));
        return response()->json(['auth' => config('services.pusher.key').':'.$signature])
            ->header('Cache-Control', 'private, no-store');
    }

    // The revision has already been committed. Coalesce repeated writes per HTTP request.
    public static function notify(int $hotel): void
    {
        if (!self::enabled()) return;
        $flag = 'staff-live.'.$hotel;
        if (request()->attributes->get($flag)) return;
        request()->attributes->set($flag, true);
        app()->terminating(static function () use ($hotel) {
            try {
                self::publish($hotel);
            } catch (\Throwable $error) {
                // Never log signed URLs or guest data.
                Log::warning('Staff live notification unavailable', ['hotel' => $hotel, 'error' => get_class($error)]);
            }
        });
    }

    private static function publish(int $hotel): void
    {
        $app = config('services.pusher');
        $path = '/apps/'.$app['id'].'/events';
        $body = json_encode(['name' => 'board.changed', 'channels' => [self::channel($hotel)], 'data' => '{}'], JSON_THROW_ON_ERROR);
        $query = http_build_query([
            'auth_key' => $app['key'], 'auth_timestamp' => time(),
            'auth_version' => '1.0', 'body_md5' => md5($body),
        ], '', '&', PHP_QUERY_RFC3986);
        $signature = hash_hmac('sha256', "POST\n".$path."\n".$query, $app['secret']);
        $client = Http::connectTimeout(2)->timeout(5)->withoutRedirecting();
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $client->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }
        $client->withBody($body, 'application/json')
            ->post('https://api-'.$app['cluster'].'.pusher.com'.$path.'?'.$query.'&auth_signature='.$signature)
            ->throw();
    }
}

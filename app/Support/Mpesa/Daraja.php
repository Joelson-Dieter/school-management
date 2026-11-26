<?php

namespace App\Support\Mpesa;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class Daraja
{
    public static function configured(): bool
    {
        return filled(config('mpesa.consumer_key')) && filled(config('mpesa.consumer_secret'));
    }

    public static function base(): string
    {
        $env = config('mpesa.env') === 'production' ? 'production' : 'sandbox';

        return config("mpesa.urls.{$env}");
    }

    /**
     * Access token, cached for 50 minutes (Safaricom issues them for about an hour).
     */
    public static function token(bool $fresh = false): string
    {
        $key = 'mpesa.token.' . config('mpesa.env') . '.' . md5((string) config('mpesa.consumer_key'));

        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, now()->addMinutes(50), function () {
            if (! self::configured()) {
                throw new RuntimeException('The consumer key and secret are not set in .env.');
            }

            $response = Http::withBasicAuth((string) config('mpesa.consumer_key'), (string) config('mpesa.consumer_secret'))
                ->acceptJson()
                ->timeout(20)
                ->get(self::base() . '/oauth/v1/generate', ['grant_type' => 'client_credentials']);

            $token = $response->json('access_token');

            if (! $response->successful() || blank($token)) {
                throw new RuntimeException(
                    'Safaricom did not accept the consumer key and secret (status ' . $response->status() . '). '
                    . 'Check that they belong to a ' . config('mpesa.env') . ' app.'
                );
            }

            return $token;
        });
    }

    /**
     * The addresses Safaricom posts to.
     *
     * @return array{confirmation: string, validation: string, express: string}
     */
    public static function urls(): array
    {
        $token = (string) config('mpesa.callback_token');
        $token = $token !== '' ? $token : 'SET-MPESA_CALLBACK_TOKEN';

        $build = function (string $name) use ($token) {
            $path = route("mpesa.callback.{$name}", ['token' => $token], false);
            $base = config('mpesa.callback_base');

            return $base ? rtrim($base, '/') . $path : url($path);
        };

        return [
            'confirmation' => $build('confirmation'),
            'validation'   => $build('validation'),
            'express'      => $build('express'),
        ];
    }

    /**
     * Register the confirmation and validation addresses with Safaricom.
     */
    public static function registerUrls(): array
    {
        $urls = self::urls();

        return self::post('/mpesa/c2b/v2/registerurl', [
            'ShortCode'       => (string) config('mpesa.shortcode'),
            'ResponseType'    => config('mpesa.response_type') === 'Cancelled' ? 'Cancelled' : 'Completed',
            'ConfirmationURL' => $urls['confirmation'],
            'ValidationURL'   => $urls['validation'],
        ]);
    }

    /**
     * Pretend a customer paid (sandbox only).
     */
    public static function simulate(int $amount, string $billRef, string $msisdn): array
    {
        return self::post('/mpesa/c2b/v2/simulate', [
            'ShortCode'     => (string) config('mpesa.shortcode'),
            'CommandID'     => 'CustomerPayBillOnline',
            'Amount'        => $amount,
            'Msisdn'        => $msisdn,
            'BillRefNumber' => $billRef,
        ]);
    }

    /* ================================================================
     |  M-Pesa Express (STK Push)
     * ================================================================ */

    /**
     * The sandbox uses its own shortcode for STK Push. In production it is the Paybill.
     */
    public static function stkShortcode(): string
    {
        return (string) (config('mpesa.stk_shortcode') ?: config('mpesa.shortcode'));
    }

    /**
     * Everything needed to send a prompt is in place.
     */
    public static function stkReady(): bool
    {
        return (bool) config('mpesa.enabled')
            && (bool) config('mpesa.stk_enabled')
            && self::configured()
            && filled(config('mpesa.passkey'))
            && preg_match('/^\d{5,7}$/', self::stkShortcode()) === 1
            && self::checks()['ready'];
    }

    /**
     * Ask Safaricom to put the payment prompt on a customer's phone.
     */
    public static function stkPush(string $phone, int $amount, string $accountRef, string $description = 'School fees'): array
    {
        $timestamp = self::timestamp();
        $shortcode = self::stkShortcode();

        return self::post('/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $shortcode,
            'Password'          => self::password($shortcode, $timestamp),
            'Timestamp'         => $timestamp,
            'TransactionType'   => 'CustomerPayBillOnline',
            'Amount'            => $amount,
            'PartyA'            => $phone,
            'PartyB'            => $shortcode,
            'PhoneNumber'       => $phone,
            'CallBackURL'       => self::urls()['express'],
            'AccountReference'  => mb_substr($accountRef, 0, 12),
            'TransactionDesc'   => mb_substr($description, 0, 13),
        ]);
    }

    /**
     * Ask Safaricom what happened to a prompt.
     */
    public static function stkQuery(string $checkoutRequestId): array
    {
        $timestamp = self::timestamp();
        $shortcode = self::stkShortcode();

        return self::post('/mpesa/stkpushquery/v1/query', [
            'BusinessShortCode' => $shortcode,
            'Password'          => self::password($shortcode, $timestamp),
            'Timestamp'         => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId,
        ]);
    }

    /**
     * YYYYMMDDHHmmss in East Africa Time, as Safaricom requires.
     */
    public static function timestamp(): string
    {
        return now('Africa/Nairobi')->format('YmdHis');
    }

    private static function password(string $shortcode, string $timestamp): string
    {
        return base64_encode($shortcode . (string) config('mpesa.passkey') . $timestamp);
    }

    /* ================================================================
     |  Setup checks
     * ================================================================ */

    public static function describe(array $result): string
    {
        $body = $result['body'] ?? [];

        return (string) ($body['ResponseDescription']
            ?? $body['errorMessage']
            ?? $body['ResultDesc']
            ?? $body['raw']
            ?? 'No description was returned.');
    }

    /**
     * What still needs doing before payments can arrive.
     *
     * @return array{ready: bool, items: array}
     */
    public static function checks(): array
    {
        $urls = self::urls()['confirmation'];
        $host = (string) (parse_url($urls, PHP_URL_HOST) ?: '');

        $privateHost = $host === ''
            || (bool) preg_match('/(^localhost$|\.test$|\.local$|\.localhost$|^127\.|^10\.|^192\.168\.)/i', $host);

        $items = [
            [
                'label'  => 'Automatic payments are switched on',
                'ok'     => (bool) config('mpesa.enabled'),
                'detail' => 'Set MPESA_ENABLED=true in .env.',
            ],
            [
                'label'  => 'Consumer key and secret are set',
                'ok'     => self::configured(),
                'detail' => 'Copy them from your app on developer.safaricom.co.ke into .env.',
            ],
            [
                'label'  => 'Paybill number is set',
                'ok'     => (bool) preg_match('/^\d{5,7}$/', (string) config('mpesa.shortcode')),
                'detail' => 'Set MPESA_SHORTCODE to your 5 to 7 digit Paybill number.',
            ],
            [
                'label'  => 'Callback secret is set (24+ characters)',
                'ok'     => strlen((string) config('mpesa.callback_token')) >= 24,
                'detail' => 'Set MPESA_CALLBACK_TOKEN to a long random value.',
            ],
            [
                'label'  => 'Callback address uses HTTPS',
                'ok'     => str_starts_with($urls, 'https://'),
                'detail' => 'Safaricom only calls secure addresses. Set APP_URL (or MPESA_CALLBACK_BASE) to an https:// address.',
            ],
            [
                'label'  => 'Callback address is reachable from the internet',
                'ok'     => ! $privateHost,
                'detail' => $host . ' is a local address. Use your live domain, or a tunnel address in MPESA_CALLBACK_BASE while testing.',
            ],
            [
                'label'  => 'Callback address avoids words Safaricom blocks',
                'ok'     => ! preg_match('/mpesa|m-pesa|safaricom/i', $urls),
                'detail' => 'The address must not contain "mpesa", "m-pesa" or "safaricom". Change the domain or MPESA_CALLBACK_BASE.',
            ],
        ];

        return [
            'ready' => collect($items)->every(fn ($i) => $i['ok']),
            'items' => $items,
        ];
    }

    /* ---------------------------------------------------------------- */

    private static function post(string $path, array $body): array
    {
        $send = fn (string $token) => Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post(self::base() . $path, $body);

        $response = $send(self::token());

        // An expired token: fetch a new one and try once more
        if ($response->status() === 401) {
            $response = $send(self::token(true));
        }

        return [
            'ok'     => $response->successful(),
            'status' => $response->status(),
            'body'   => $response->json() ?? ['raw' => Str::limit($response->body(), 300)],
        ];
    }
}
<?php

namespace App\Support\Notify;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SmsGateway
{
    private const STATUS = [
        401 => 'The gateway is holding this message for review.',
        402 => 'The sender ID is not approved on your gateway account.',
        403 => 'The phone number is not valid.',
        404 => 'That kind of number cannot receive SMS.',
        405 => 'There is not enough SMS credit. Top up your gateway account.',
        406 => 'The recipient has blocked or opted out of messages.',
        407 => 'The message could not be routed to that network.',
        500 => 'The gateway had an internal error.',
        501 => 'The gateway could not deliver the message.',
        502 => 'The message was rejected by the gateway.',
    ];

    /** Gateway codes worth trying again */
    private const RETRY = [500, 501, 502];

    public static function driver(): string
    {
        return config('notify.sms_driver') === 'africastalking' ? 'africastalking' : 'log';
    }

    public static function ready(): bool
    {
        if (self::driver() === 'log') {
            return true;
        }

        return filled(config('notify.africastalking.username')) && filled(config('notify.africastalking.api_key'));
    }

    /**
     * 254712345678 => +254712345678
     */
    public static function format(string $phone): string
    {
        return '+' . ltrim($phone, '+');
    }

    /**
     * Replace typographic characters that would turn a message into costly Unicode.
     */
    public static function clean(string $text): string
    {
        $text = strtr($text, [
            "\u{2018}" => "'", "\u{2019}" => "'", "\u{201C}" => '"', "\u{201D}" => '"',
            "\u{2013}" => '-', "\u{2014}" => '-', "\u{2026}" => '...', "\u{00B7}" => '-',
            "\u{00A0}" => ' ', "\u{2022}" => '-',
        ]);

        return trim(preg_replace('/[ \t]{2,}/', ' ', $text));
    }

    /**
     * How many SMS parts a message will use (160 characters for plain text, 70 otherwise).
     */
    public static function segments(string $text): int
    {
        $len = mb_strlen($text);

        if ($len === 0) {
            return 0;
        }

        if (preg_match('/^[\x00-\x7F]*$/', $text)) {
            $len += (int) preg_match_all('/[\^{}\\\\\[\]~|]/', $text);

            return $len <= 160 ? 1 : (int) ceil($len / 153);
        }

        return $len <= 70 ? 1 : (int) ceil($len / 67);
    }

    /**
     * @return array{ok: bool, id: ?string, cost: ?string, error: ?string, retry: bool}
     */
    public static function send(string $phone, string $message): array
    {
        if (self::driver() === 'log') {
            Log::info('[SMS - log driver, not delivered]', ['to' => $phone, 'message' => $message]);

            return ['ok' => true, 'id' => 'LOG-' . Str::upper(Str::random(8)), 'cost' => null, 'error' => null, 'retry' => false];
        }

        $cfg = config('notify.africastalking');

        if (blank($cfg['username']) || blank($cfg['api_key'])) {
            return self::fail('The SMS gateway username or API key is not set in .env.');
        }

        $body = [
            'username' => $cfg['username'],
            'to'       => self::format($phone),
            'message'  => $message,
        ];

        if (filled($cfg['from'])) {
            $body['from'] = $cfg['from'];
        }

        try {
            $response = Http::asForm()
                ->withHeaders(['apiKey' => $cfg['api_key'], 'Accept' => 'application/json'])
                ->timeout(15)
                ->post(rtrim((string) $cfg['base_url'], '/') . '/version1/messaging', $body);
        } catch (Throwable $e) {
            return self::fail('Could not reach the SMS gateway.', true);
        }

        if ($response->serverError()) {
            return self::fail('The SMS gateway had a problem (status ' . $response->status() . ').', true);
        }

        if ($response->status() === 401) {
            return self::fail('The SMS gateway rejected your username or API key.');
        }

        if (! $response->successful()) {
            return self::fail('The SMS gateway refused the request (status ' . $response->status() . ').');
        }

        $recipient = $response->json('SMSMessageData.Recipients.0');

        if (! is_array($recipient)) {
            return self::fail((string) ($response->json('SMSMessageData.Message') ?: 'The gateway did not accept the message.'));
        }

        $code = (int) ($recipient['statusCode'] ?? 0);

        if (in_array($code, [100, 101, 102], true)) {
            return [
                'ok'    => true,
                'id'    => isset($recipient['messageId']) ? (string) $recipient['messageId'] : null,
                'cost'  => isset($recipient['cost']) ? (string) $recipient['cost'] : null,
                'error' => null,
                'retry' => false,
            ];
        }

        return self::fail(
            self::STATUS[$code] ?? ('The gateway said: ' . ($recipient['status'] ?? 'rejected') . '.'),
            in_array($code, self::RETRY, true)
        );
    }

    private static function fail(string $error, bool $retry = false): array
    {
        return ['ok' => false, 'id' => null, 'cost' => null, 'error' => Str::limit($error, 240, ''), 'retry' => $retry];
    }
}
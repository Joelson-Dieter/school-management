<?php

namespace App\Http\Controllers;

use App\Models\NotificationMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class SmsCallbackController extends Controller
{
    /**
     * The SMS gateway tells us whether a message reached the handset.
     */
    public function delivery(Request $request, string $token): Response
    {
        $expected = (string) config('notify.callback_token');

        if (strlen($expected) < 24 || ! hash_equals($expected, $token)) {
            return response('Forbidden', 403);
        }

        $id     = (string) $request->input('id');
        $status = strtolower((string) $request->input('status'));

        $message = $id !== '' ? NotificationMessage::where('provider_id', $id)->first() : null;

        if ($message) {
            if (in_array($status, ['success', 'delivered'], true)) {
                $message->update(['status' => 'delivered', 'delivered_at' => now()]);
            } elseif (in_array($status, ['failed', 'rejected'], true)) {
                $message->update([
                    'status' => 'failed',
                    'error'  => Str::limit('Not delivered: ' . ($request->input('failureReason') ?: $status), 240, ''),
                ]);
            }
        }

        // Always answer OK so the gateway does not keep retrying
        return response('OK', 200);
    }
}
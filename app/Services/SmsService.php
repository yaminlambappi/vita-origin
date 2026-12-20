<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SmsService
{
    public static function sendSms($receiver, $message)
    {
        return self::sendReve($receiver, $message);
    }

    public static function sendReve($receiver, $message)
    {
        if (! app()->isProduction()) {
            return true;
        }

        $config = config('services.sms.reve');

        if (! $config['url'] || ! $config['api_key'] || ! $config['secret_key'] || ! $config['sender_id']) {
            return false;
        }

        try {
            Http::acceptJson()->get($config['url'], [
                'apikey' => $config['api_key'],
                'secretkey' => $config['secret_key'],
                'callerID' => $config['sender_id'],
                'toUser' => $receiver,
                'messageContent' => $message,
            ]);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public static function sendElitbuz($receiver, $message)
    {
        if (! app()->isProduction()) {
            return true;
        }

        $config = config('services.sms.elitbuz');

        if (! $config['url'] || ! $config['api_key'] || ! $config['sender_id']) {
            return false;
        }

        try {
            Http::timeout(5)->get($config['url'], [
                'api_key' => $config['api_key'],
                'type' => 'text',
                'contacts' => $receiver,
                'senderid' => $config['sender_id'],
                'msg' => $message,
            ]);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}

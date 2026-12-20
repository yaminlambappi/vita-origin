<?php

namespace App\Services;

use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Laravel\Firebase\Facades\Firebase;

class NotificationService
{
    /**
     * Send a Firebase Cloud Messaging push notification. Only sends in production.
     */
    public function notify(array $tokens, string $title, string $body, $data = [])
    {
        if (empty($tokens)) {
            return ['status' => 'error', 'message' => 'No FCM tokens provided'];
        }

        if (! app()->isProduction()) {
            return true;
        }

        try {
            $messaging = Firebase::messaging();

            $message = CloudMessage::new()
                ->withNotification(Notification::create($title, $body))
                ->withData($data);

            // FCM accepts at most 500 tokens per multicast request
            foreach (array_chunk($tokens, 450) as $chunk) {
                $messaging->sendMulticast($message, $chunk);
            }

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}

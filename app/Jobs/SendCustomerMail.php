<?php

namespace App\Jobs;

use App\Models\CustomerCommunication;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendCustomerMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public int $communicationId, public Mailable $mailable) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        $communication = CustomerCommunication::find($this->communicationId);

        if (! $communication || $communication->status === CustomerCommunication::STATUS_SENT) {
            return;
        }

        Mail::to($communication->email)->send($this->mailable);

        $communication->forceFill([
            'status' => CustomerCommunication::STATUS_SENT,
            'sent_at' => now(),
            'error' => null,
        ])->save();
    }

    public function failed(Throwable $exception): void
    {
        CustomerCommunication::whereKey($this->communicationId)->update([
            'status' => CustomerCommunication::STATUS_FAILED,
            'error' => Str::limit($exception->getMessage(), 1000),
        ]);
    }
}

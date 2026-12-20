<?php

namespace App\Services;

use App\Jobs\SendCustomerMail;
use App\Mail\CustomerLoginLinkMail;
use App\Mail\PurchaseConfirmationMail;
use App\Models\Customer;
use App\Models\CustomerCommunication;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;

/**
 * Sends customer-facing email through the queue and keeps a communication log
 * (queued / sent / failed) for support staff.
 */
class CustomerMailer
{
    public const LOGIN_LINK_MINUTES = 30;

    public const PURCHASE_LINK_MINUTES = 72 * 60;

    public function send(string $email, Mailable $mailable, string $type, ?Customer $customer = null, ?Model $related = null): CustomerCommunication
    {
        $communication = CustomerCommunication::create([
            'customer_id' => $customer?->id,
            'email' => $email,
            'type' => $type,
            'subject' => method_exists($mailable, 'envelope') ? (string) ($mailable->envelope()->subject ?? $type) : $type,
            'status' => CustomerCommunication::STATUS_QUEUED,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
        ]);

        SendCustomerMail::dispatch($communication->id, $mailable);

        return $communication;
    }

    public function sendPurchaseConfirmation(Order $order): CustomerCommunication
    {
        $order->loadMissing('customer', 'items.product', 'items.bundle.products');
        $customer = $order->customer;

        return $this->send(
            $customer->email,
            new PurchaseConfirmationMail($order, $this->libraryLink($customer, self::PURCHASE_LINK_MINUTES)),
            'purchase_confirmation',
            $customer,
            $order,
        );
    }

    public function sendLoginLink(Customer $customer): CustomerCommunication
    {
        return $this->send(
            $customer->email,
            new CustomerLoginLinkMail($customer, $this->libraryLink($customer, self::LOGIN_LINK_MINUTES), self::LOGIN_LINK_MINUTES),
            'login_link',
            $customer,
        );
    }

    public function libraryLink(Customer $customer, int $minutes): string
    {
        $token = $customer->issueLoginToken($minutes);

        return route('storefront.account.authenticate', ['customer' => $customer->id, 'token' => $token]);
    }
}

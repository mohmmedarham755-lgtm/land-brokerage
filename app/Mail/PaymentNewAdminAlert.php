<?php

namespace App\Mail;

use App\Models\Payment;
use App\Models\User;

class PaymentNewAdminAlert extends BaseNotificationMail
{
    public function __construct(User $recipient, Payment $payment, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'payment' => $payment,
            'property' => $payment->property,
            'customer' => $payment->customerProfile?->user,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_payment_new_admin_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'payment-new-admin';
    }

    protected function textView(): string
    {
        return 'payment-new-admin';
    }
}

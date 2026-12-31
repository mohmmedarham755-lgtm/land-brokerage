<?php

namespace App\Mail;

use App\Models\Payment;
use App\Models\User;

class PaymentSubmitted extends BaseNotificationMail
{
    public function __construct(User $recipient, Payment $payment, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'payment' => $payment,
            'property' => $payment->property,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_payment_submitted_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'payment-submitted';
    }

    protected function textView(): string
    {
        return 'payment-submitted';
    }
}

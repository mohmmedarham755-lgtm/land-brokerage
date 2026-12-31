<?php

namespace App\Mail;

use App\Models\BuyRequest;
use App\Models\User;

class BuyRequestSubmitted extends BaseNotificationMail
{
    public function __construct(User $recipient, BuyRequest $buyRequest, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'buyRequest' => $buyRequest,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_buy_request_submitted_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'buy-request-submitted';
    }

    protected function textView(): string
    {
        return 'buy-request-submitted';
    }
}

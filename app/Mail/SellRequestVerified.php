<?php

namespace App\Mail;

use App\Models\SellRequest;
use App\Models\User;

class SellRequestVerified extends BaseNotificationMail
{
    public function __construct(User $recipient, SellRequest $sellRequest, ?User $verifier = null, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'sellRequest' => $sellRequest,
            'verifier' => $verifier,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_sell_request_verified_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'sell-request-verified';
    }

    protected function textView(): string
    {
        return 'sell-request-verified';
    }
}

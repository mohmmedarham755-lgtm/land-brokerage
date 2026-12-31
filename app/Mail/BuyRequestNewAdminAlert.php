<?php

namespace App\Mail;

use App\Models\BuyRequest;
use App\Models\User;

class BuyRequestNewAdminAlert extends BaseNotificationMail
{
    public function __construct(User $recipient, BuyRequest $buyRequest, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'buyRequest' => $buyRequest,
            'customer' => $buyRequest->customerProfile?->user,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_buy_request_new_admin_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'buy-request-new-admin';
    }

    protected function textView(): string
    {
        return 'buy-request-new-admin';
    }
}

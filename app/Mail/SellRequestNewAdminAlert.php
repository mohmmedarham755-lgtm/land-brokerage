<?php

namespace App\Mail;

use App\Models\SellRequest;
use App\Models\User;

class SellRequestNewAdminAlert extends BaseNotificationMail
{
    public function __construct(User $recipient, SellRequest $sellRequest, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'sellRequest' => $sellRequest,
            'customer' => $sellRequest->customerProfile?->user,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_sell_request_new_admin_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'sell-request-new-admin';
    }

    protected function textView(): string
    {
        return 'sell-request-new-admin';
    }
}

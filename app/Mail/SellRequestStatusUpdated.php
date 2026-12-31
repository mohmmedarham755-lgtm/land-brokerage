<?php

namespace App\Mail;

use App\Models\SellRequest;
use App\Models\User;

class SellRequestStatusUpdated extends BaseNotificationMail
{
    public function __construct(User $recipient, SellRequest $sellRequest, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'sellRequest' => $sellRequest,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_sell_request_status_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'sell-request-status-updated';
    }

    protected function textView(): string
    {
        return 'sell-request-status-updated';
    }
}

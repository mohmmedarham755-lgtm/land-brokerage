<?php

namespace App\Mail;

use App\Models\Inquiry;
use App\Models\User;

class InquiryStatusUpdated extends BaseNotificationMail
{
    public function __construct(User $recipient, Inquiry $inquiry, string $oldStatus, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'inquiry' => $inquiry,
            'property' => $inquiry->property,
            'oldStatus' => $oldStatus,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_inquiry_status_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'inquiry-status-updated';
    }

    protected function textView(): string
    {
        return 'inquiry-status-updated';
    }
}

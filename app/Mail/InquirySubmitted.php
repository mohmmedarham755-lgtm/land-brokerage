<?php

namespace App\Mail;

use App\Models\Inquiry;
use App\Models\User;

class InquirySubmitted extends BaseNotificationMail
{
    public function __construct(User $recipient, Inquiry $inquiry, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'inquiry' => $inquiry,
            'property' => $inquiry->property,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_inquiry_submitted_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'inquiry-submitted';
    }

    protected function textView(): string
    {
        return 'inquiry-submitted';
    }
}

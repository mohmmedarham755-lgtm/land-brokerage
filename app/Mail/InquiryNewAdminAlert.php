<?php

namespace App\Mail;

use App\Models\Inquiry;
use App\Models\User;

class InquiryNewAdminAlert extends BaseNotificationMail
{
    public function __construct(User $recipient, Inquiry $inquiry, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'inquiry' => $inquiry,
            'property' => $inquiry->property,
            'customer' => $inquiry->customerProfile?->user,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_inquiry_new_admin_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'inquiry-new-admin';
    }

    protected function textView(): string
    {
        return 'inquiry-new-admin';
    }
}

<?php

namespace App\Mail;

class RegistrationConfirmation extends BaseNotificationMail
{
    protected function subject(): string
    {
        return trans('ui.email_registration_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'registration-confirmation';
    }

    protected function textView(): string
    {
        return 'registration-confirmation';
    }
}

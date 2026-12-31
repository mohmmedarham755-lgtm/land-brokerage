<?php

namespace App\Mail;

use App\Models\SiteVisit;
use App\Models\User;

class SiteVisitSubmitted extends BaseNotificationMail
{
    public function __construct(User $recipient, SiteVisit $siteVisit, string $locale = 'en')
    {
        parent::__construct($recipient, $locale, [
            'siteVisit' => $siteVisit,
            'property' => $siteVisit->property,
        ]);
    }

    protected function subject(): string
    {
        return trans('ui.email_site_visit_submitted_subject', [], $this->locale);
    }

    protected function htmlView(): string
    {
        return 'site-visit-submitted';
    }

    protected function textView(): string
    {
        return 'site-visit-submitted';
    }
}

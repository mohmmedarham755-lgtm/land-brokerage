<?php

namespace App\Services;

use App\Mail\BuyRequestNewAdminAlert;
use App\Mail\BuyRequestStatusUpdated;
use App\Mail\BuyRequestSubmitted;
use App\Mail\InquiryNewAdminAlert;
use App\Mail\InquiryStatusUpdated;
use App\Mail\InquirySubmitted;
use App\Mail\PaymentNewAdminAlert;
use App\Mail\PaymentStatusUpdated;
use App\Mail\PaymentSubmitted;
use App\Mail\RegistrationConfirmation;
use App\Mail\SellRequestNewAdminAlert;
use App\Mail\SellRequestStatusUpdated;
use App\Mail\SellRequestSubmitted;
use App\Mail\SellRequestVerified;
use App\Mail\SiteVisitNewAdminAlert;
use App\Mail\SiteVisitStatusUpdated;
use App\Mail\SiteVisitSubmitted;
use App\Models\BuyRequest;
use App\Models\Inquiry;
use App\Models\NotificationPreference;
use App\Models\Payment;
use App\Models\SellRequest;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Mail;

class EmailNotificationService
{
    public function sendRegistrationConfirmation(User $user): void
    {
        if (! $this->shouldSendEmail($user)) {
            return;
        }

        Mail::to($user)->queue(new RegistrationConfirmation($user, $this->localeFor($user)));
    }

    public function sendInquirySubmitted(Inquiry $inquiry): void
    {
        $customer = $inquiry->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new InquirySubmitted($customer, $inquiry, $this->localeFor($customer)));
    }

    public function sendInquiryNewAdminAlert(Inquiry $inquiry): void
    {
        foreach ($this->admins() as $admin) {
            if (! $this->shouldSendEmail($admin)) {
                continue;
            }

            Mail::to($admin)->queue(new InquiryNewAdminAlert($admin, $inquiry, $this->localeFor($admin)));
        }
    }

    public function sendInquiryStatusUpdated(Inquiry $inquiry, string $oldStatus): void
    {
        $customer = $inquiry->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new InquiryStatusUpdated($customer, $inquiry, $oldStatus, $this->localeFor($customer)));
    }

    public function sendSiteVisitSubmitted(SiteVisit $siteVisit): void
    {
        $customer = $siteVisit->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new SiteVisitSubmitted($customer, $siteVisit, $this->localeFor($customer)));
    }

    public function sendSiteVisitNewAdminAlert(SiteVisit $siteVisit): void
    {
        foreach ($this->admins() as $admin) {
            if (! $this->shouldSendEmail($admin)) {
                continue;
            }

            Mail::to($admin)->queue(new SiteVisitNewAdminAlert($admin, $siteVisit, $this->localeFor($admin)));
        }
    }

    public function sendSiteVisitStatusChanged(SiteVisit $siteVisit): void
    {
        $customer = $siteVisit->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new SiteVisitStatusUpdated($customer, $siteVisit, $this->localeFor($customer)));
    }

    public function sendBuyRequestSubmitted(BuyRequest $buyRequest): void
    {
        $customer = $buyRequest->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new BuyRequestSubmitted($customer, $buyRequest, $this->localeFor($customer)));
    }

    public function sendBuyRequestNewAdminAlert(BuyRequest $buyRequest): void
    {
        foreach ($this->admins() as $admin) {
            if (! $this->shouldSendEmail($admin)) {
                continue;
            }

            Mail::to($admin)->queue(new BuyRequestNewAdminAlert($admin, $buyRequest, $this->localeFor($admin)));
        }
    }

    public function sendBuyRequestStatusChanged(BuyRequest $buyRequest): void
    {
        $customer = $buyRequest->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new BuyRequestStatusUpdated($customer, $buyRequest, $this->localeFor($customer)));
    }

    public function sendSellRequestSubmitted(SellRequest $sellRequest): void
    {
        $customer = $sellRequest->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new SellRequestSubmitted($customer, $sellRequest, $this->localeFor($customer)));
    }

    public function sendSellRequestNewAdminAlert(SellRequest $sellRequest): void
    {
        foreach ($this->admins() as $admin) {
            if (! $this->shouldSendEmail($admin)) {
                continue;
            }

            Mail::to($admin)->queue(new SellRequestNewAdminAlert($admin, $sellRequest, $this->localeFor($admin)));
        }
    }

    public function sendSellRequestStatusChanged(SellRequest $sellRequest): void
    {
        $customer = $sellRequest->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new SellRequestStatusUpdated($customer, $sellRequest, $this->localeFor($customer)));
    }

    public function sendSellRequestVerified(SellRequest $sellRequest, User $verifier): void
    {
        $customer = $sellRequest->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new SellRequestVerified($customer, $sellRequest, $verifier, $this->localeFor($customer)));
    }

    public function sendPaymentSubmitted(Payment $payment): void
    {
        $customer = $payment->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new PaymentSubmitted($customer, $payment, $this->localeFor($customer)));
    }

    public function sendPaymentNewAdminAlert(Payment $payment): void
    {
        foreach ($this->admins() as $admin) {
            if (! $this->shouldSendEmail($admin)) {
                continue;
            }

            Mail::to($admin)->queue(new PaymentNewAdminAlert($admin, $payment, $this->localeFor($admin)));
        }
    }

    public function sendPaymentStatusChanged(Payment $payment): void
    {
        $customer = $payment->customerProfile?->user;

        if (! $customer || ! $this->shouldSendEmail($customer)) {
            return;
        }

        Mail::to($customer)->queue(new PaymentStatusUpdated($customer, $payment, $this->localeFor($customer)));
    }

    private function shouldSendEmail(User $user): bool
    {
        $preference = NotificationPreference::query()
            ->where('user_id', $user->id)
            ->where('channel', 'email')
            ->first();

        return $preference ? (bool) $preference->enabled : true;
    }

    private function localeFor(User $user): string
    {
        if ($user->customerProfile && $user->customerProfile->preferred_locale) {
            return $user->customerProfile->preferred_locale;
        }

        return app()->getLocale();
    }

    /**
     * @return Collection<int, User>
     */
    private function admins()
    {
        return User::query()->where('role', 'admin')->get();
    }
}

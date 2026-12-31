<?php

namespace App\Services;

use App\Models\BuyRequest;
use App\Models\Commission;
use App\Models\Inquiry;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\SellRequest;
use App\Models\SiteVisit;
use App\Models\User;

class NotificationService
{
    public function notifyInquiryNew(Inquiry $inquiry): void
    {
        $admins = User::query()->where('role', 'admin')->get();

        foreach ($admins as $admin) {
            $this->create(
                $admin,
                'inquiry.new',
                __('ui.notification_inquiry_new_title', [], app()->getLocale()),
                __('ui.notification_inquiry_new_message', [
                    'contact' => $inquiry->contact_name,
                    'property' => $inquiry->property?->title ?? __('ui.unknown_property'),
                ], app()->getLocale()),
                ['inquiry_id' => $inquiry->id],
            );
        }
    }

    public function notifyInquiryStatusChanged(Inquiry $inquiry, string $oldStatus): void
    {
        $customer = $inquiry->customerProfile?->user;

        if (! $customer) {
            return;
        }

        $this->create(
            $customer,
            'inquiry.status_changed',
            __('ui.notification_inquiry_status_title', [], app()->getLocale()),
            __('ui.notification_inquiry_status_message', [
                'status' => $inquiry->status,
                'property' => $inquiry->property?->title ?? __('ui.unknown_property'),
            ], app()->getLocale()),
            ['inquiry_id' => $inquiry->id, 'old_status' => $oldStatus],
        );
    }

    public function notifyInquiryAssigned(Inquiry $inquiry, User $staff): void
    {
        $this->create(
            $staff,
            'inquiry.assigned',
            __('ui.notification_inquiry_assigned_title', [], app()->getLocale()),
            __('ui.notification_inquiry_assigned_message', [
                'property' => $inquiry->property?->title ?? __('ui.unknown_property'),
            ], app()->getLocale()),
            ['inquiry_id' => $inquiry->id],
        );
    }

    public function notifySiteVisitRequested(SiteVisit $siteVisit): void
    {
        $admins = User::query()->where('role', 'admin')->get();

        foreach ($admins as $admin) {
            $this->create(
                $admin,
                'site_visit.requested',
                __('ui.notification_site_visit_requested_title', [], app()->getLocale()),
                __('ui.notification_site_visit_requested_message', [
                    'property' => $siteVisit->property?->title ?? __('ui.unknown_property'),
                ], app()->getLocale()),
                ['site_visit_id' => $siteVisit->id],
            );
        }
    }

    public function notifySiteVisitStatusChanged(SiteVisit $siteVisit): void
    {
        $customer = $siteVisit->customerProfile?->user;

        if (! $customer) {
            return;
        }

        $this->create(
            $customer,
            'site_visit.status_changed',
            __('ui.notification_site_visit_status_title', [], app()->getLocale()),
            __('ui.notification_site_visit_status_message', [
                'status' => $siteVisit->status,
                'property' => $siteVisit->property?->title ?? __('ui.unknown_property'),
            ], app()->getLocale()),
            ['site_visit_id' => $siteVisit->id],
        );
    }

    public function notifySiteVisitAssigned(SiteVisit $siteVisit, User $staff): void
    {
        $this->create(
            $staff,
            'site_visit.assigned',
            __('ui.notification_site_visit_assigned_title', [], app()->getLocale()),
            __('ui.notification_site_visit_assigned_message', [
                'property' => $siteVisit->property?->title ?? __('ui.unknown_property'),
            ], app()->getLocale()),
            ['site_visit_id' => $siteVisit->id],
        );
    }

    public function notifyBuyRequestNew(BuyRequest $buyRequest): void
    {
        $admins = User::query()->where('role', 'admin')->get();

        foreach ($admins as $admin) {
            $this->create(
                $admin,
                'buy_request.new',
                __('ui.notification_buy_request_new_title', [], app()->getLocale()),
                __('ui.notification_buy_request_new_message', [
                    'budget' => $buyRequest->budget_min ?? __('ui.not_available'),
                    'currency' => $buyRequest->currency,
                ], app()->getLocale()),
                ['buy_request_id' => $buyRequest->id],
            );
        }
    }

    public function notifyBuyRequestStatusChanged(BuyRequest $buyRequest): void
    {
        $customer = $buyRequest->customerProfile?->user;

        if (! $customer) {
            return;
        }

        $this->create(
            $customer,
            'buy_request.status_changed',
            __('ui.notification_buy_request_status_title', [], app()->getLocale()),
            __('ui.notification_buy_request_status_message', [
                'status' => $buyRequest->status,
            ], app()->getLocale()),
            ['buy_request_id' => $buyRequest->id],
        );
    }

    public function notifyBuyRequestAssigned(BuyRequest $buyRequest, User $staff): void
    {
        $this->create(
            $staff,
            'buy_request.assigned',
            __('ui.notification_buy_request_assigned_title', [], app()->getLocale()),
            __('ui.notification_buy_request_assigned_message', [], app()->getLocale()),
            ['buy_request_id' => $buyRequest->id],
        );
    }

    public function notifySellRequestNew(SellRequest $sellRequest): void
    {
        $admins = User::query()->where('role', 'admin')->get();

        foreach ($admins as $admin) {
            $this->create(
                $admin,
                'sell_request.new',
                __('ui.notification_sell_request_new_title', [], app()->getLocale()),
                __('ui.notification_sell_request_new_message', [
                    'owner' => $sellRequest->owner_name,
                ], app()->getLocale()),
                ['sell_request_id' => $sellRequest->id],
            );
        }
    }

    public function notifySellRequestStatusChanged(SellRequest $sellRequest): void
    {
        $customer = $sellRequest->customerProfile?->user;

        if (! $customer) {
            return;
        }

        $this->create(
            $customer,
            'sell_request.status_changed',
            __('ui.notification_sell_request_status_title', [], app()->getLocale()),
            __('ui.notification_sell_request_status_message', [
                'status' => $sellRequest->status,
            ], app()->getLocale()),
            ['sell_request_id' => $sellRequest->id],
        );
    }

    public function notifySellRequestVerified(SellRequest $sellRequest, User $verifier): void
    {
        $customer = $sellRequest->customerProfile?->user;

        if (! $customer) {
            return;
        }

        $this->create(
            $customer,
            'sell_request.verified',
            __('ui.notification_sell_request_verified_title', [], app()->getLocale()),
            __('ui.notification_sell_request_verified_message', [
                'verifier' => $verifier->name,
            ], app()->getLocale()),
            ['sell_request_id' => $sellRequest->id],
        );
    }

    public function notifyPaymentStatusChanged(Payment $payment): void
    {
        $customer = $payment->customerProfile?->user;

        if (! $customer) {
            return;
        }

        $this->create(
            $customer,
            'payment.status_changed',
            __('ui.notification_payment_status_title', [], app()->getLocale()),
            __('ui.notification_payment_status_message', [
                'status' => $payment->status,
                'amount' => $payment->currency.' '.number_format((float) $payment->amount, 2),
            ], app()->getLocale()),
            ['payment_id' => $payment->id],
        );
    }

    public function notifyCommissionStatusChanged(Commission $commission): void
    {
        $staff = User::query()->find($commission->staff_id);

        if (! $staff) {
            return;
        }

        $this->create(
            $staff,
            'commission.status_changed',
            __('ui.notification_commission_status_title', [], app()->getLocale()),
            __('ui.notification_commission_status_message', [
                'status' => $commission->status,
                'amount' => $commission->currency.' '.number_format((float) $commission->amount, 2),
            ], app()->getLocale()),
            ['commission_id' => $commission->id],
        );
    }

    private function create(User $user, string $type, string $title, ?string $message, array $data = []): void
    {
        $dataWithContent = array_merge($data, [
            'title' => $title,
            'message' => $message,
        ]);

        $existing = Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->where('type', $type)
            ->whereNull('read_at')
            ->where('created_at', '>=', now()->subMinutes(30))
            ->whereJsonContains('data', $data)
            ->first();

        if ($existing) {
            return;
        }

        Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'type' => $type,
            'data' => $dataWithContent,
        ]);
    }
}

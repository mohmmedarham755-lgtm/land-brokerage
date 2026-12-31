<?php

namespace App\Http\Controllers\Customer;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StorePaymentRequest;
use App\Models\CustomerProfile;
use App\Models\Payment;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerPaymentController extends Controller
{
    /**
     * Display the authenticated customer's payment history and submission form.
     */
    public function index(): View
    {
        $profile = $this->resolveCustomerProfile();

        $payments = Payment::query()
            ->where('customer_profile_id', $profile->id)
            ->select([
                'id',
                'customer_profile_id',
                'property_id',
                'reference_number',
                'amount',
                'currency',
                'status',
                'paid_at',
                'notes',
                'created_at',
                'updated_at',
            ])
            ->with([
                'property:id,reference_number,title,city_id',
                'property.city:id,name,district_id',
                'property.city.district:id,name,province_id',
                'property.city.district.province:id,name',
            ])
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $properties = Property::query()
            ->where('publication_status', 'published')
            ->where('availability_status', 'available')
            ->select(['id', 'reference_number', 'title', 'city_id'])
            ->orderBy('title')
            ->get();

        return view('customer.payments.index', [
            'payments' => $payments,
            'properties' => $properties,
            'currencies' => ['LKR', 'USD'],
            'statuses' => PaymentStatus::cases(),
        ]);
    }

    /**
     * Store a new payment owned by the authenticated customer.
     */
    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $profile = $this->resolveCustomerProfile();
        $validated = $request->safe()->only([
            'property_id',
            'amount',
            'currency',
            'reference_number',
            'paid_at',
            'notes',
        ]);

        $referenceNumber = isset($validated['reference_number']) && trim((string) $validated['reference_number']) !== ''
            ? trim((string) $validated['reference_number'])
            : 'PAY-'.strtoupper(Str::random(8));

        $notes = isset($validated['notes']) ? trim((string) $validated['notes']) : '';
        $notes = $notes !== '' ? $notes : null;

        $paidAt = isset($validated['paid_at']) && $validated['paid_at'] !== ''
            ? \DateTime::createFromFormat('Y-m-d', $validated['paid_at'])->format('Y-m-d H:i:s')
            : null;

        DB::transaction(function () use ($profile, $validated, $referenceNumber, $notes, $paidAt): void {
            Payment::query()->create([
                'customer_profile_id' => $profile->id,
                'property_id' => isset($validated['property_id']) ? (int) $validated['property_id'] : null,
                'reference_number' => $referenceNumber,
                'amount' => $validated['amount'],
                'currency' => $validated['currency'],
                'status' => PaymentStatus::Pending,
                'paid_at' => $paidAt,
                'recorded_by' => Auth::id(),
                'notes' => $notes,
            ]);
        });

        return redirect()
            ->route('customer.payments.index', ['locale' => app()->getLocale()])
            ->with('success', __('ui.payment_submitted_successfully'));
    }

    /**
     * Display the details of a single payment owned by the authenticated customer.
     */
    public function show(string $locale, Payment $payment): View
    {
        $profile = $this->resolveCustomerProfile();
        $this->ensureOwnsPayment($payment, $profile);

        $payment->load([
            'property:id,reference_number,title,city_id',
            'property.city:id,name,district_id',
            'property.city.district:id,name,province_id',
            'property.city.district.province:id,name',
            'recorder:id,name,email',
        ]);

        return view('customer.payments.show', [
            'payment' => $payment,
        ]);
    }

    /**
     * Display a print-friendly receipt for a single payment owned by the authenticated customer.
     */
    public function receipt(string $locale, Payment $payment): View
    {
        $profile = $this->resolveCustomerProfile();
        $this->ensureOwnsPayment($payment, $profile);

        $payment->load([
            'property:id,reference_number,title,city_id',
            'property.city:id,name,district_id',
            'property.city.district:id,name,province_id',
            'property.city.district.province:id,name',
            'recorder:id,name,email',
        ]);

        $receiptNumber = 'REC-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);

        return view('customer.payments.receipt', [
            'payment' => $payment,
            'receiptNumber' => $receiptNumber,
            'receiptDate' => now()->timezone(config('app.timezone'))->format('M d, Y · H:i'),
        ]);
    }

    /**
     * Ensure the authenticated user is a customer with an active profile.
     */
    private function resolveCustomerProfile(): CustomerProfile
    {
        $user = Auth::user();

        if (! $user || ! $user->isCustomer() || ! $user->customerProfile) {
            abort(403, __('ui.unauthorized_access'));
        }

        return $user->customerProfile;
    }

    /**
     * Enforce strict ownership on a customer's payment.
     */
    private function ensureOwnsPayment(Payment $payment, CustomerProfile $profile): void
    {
        if ($payment->customer_profile_id === null || (int) $payment->customer_profile_id !== (int) $profile->id) {
            abort(403, __('ui.unauthorized_access'));
        }
    }
}

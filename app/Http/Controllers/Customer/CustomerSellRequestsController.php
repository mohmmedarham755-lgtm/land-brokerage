<?php

namespace App\Http\Controllers\Customer;

use App\Enums\MeasurementUnit;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreSellRequestRequest;
use App\Models\City;
use App\Models\CustomerProfile;
use App\Models\SellRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerSellRequestsController extends Controller
{
    /**
     * Display the authenticated customer's sell request history and submission form.
     */
    public function index(): View
    {
        $profile = $this->resolveCustomerProfile();

        $sellRequests = SellRequest::query()
            ->where('customer_profile_id', $profile->id)
            ->select([
                'id',
                'customer_profile_id',
                'owner_name',
                'contact_phone',
                'contact_email',
                'city_id',
                'property_address',
                'land_size',
                'measurement_unit',
                'expected_price',
                'currency',
                'description',
                'verification_status',
                'status',
                'created_at',
                'updated_at',
            ])
            ->with(['city:id,name,district_id', 'city.district:id,name'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('customer.sell-requests.index', [
            'sellRequests' => $sellRequests,
            'cities' => City::query()->with('district:id,name')->select(['id', 'district_id', 'name'])->orderBy('name')->get(),
            'measurementUnits' => MeasurementUnit::cases(),
            'currencies' => ['LKR', 'USD'],
            'profile' => $profile,
        ]);
    }

    /**
     * Store a new sell request owned by the authenticated customer.
     */
    public function store(StoreSellRequestRequest $request): RedirectResponse
    {
        $profile = $this->resolveCustomerProfile();
        $validated = $request->safe()->only([
            'owner_name',
            'contact_phone',
            'contact_email',
            'city_id',
            'property_address',
            'land_size',
            'measurement_unit',
            'expected_price',
            'currency',
            'description',
        ]);

        $email = isset($validated['contact_email']) ? trim((string) $validated['contact_email']) : '';
        $address = isset($validated['property_address']) ? trim((string) $validated['property_address']) : '';
        $description = isset($validated['description']) ? trim((string) $validated['description']) : '';

        SellRequest::query()->create([
            'customer_profile_id' => $profile->id,
            'owner_name' => trim($validated['owner_name']),
            'contact_phone' => trim($validated['contact_phone']),
            'contact_email' => $email !== '' ? $email : null,
            'city_id' => isset($validated['city_id']) ? (int) $validated['city_id'] : null,
            'property_address' => $address !== '' ? $address : null,
            'land_size' => $validated['land_size'],
            'measurement_unit' => $validated['measurement_unit'],
            'expected_price' => $validated['expected_price'],
            'currency' => $validated['currency'],
            'description' => $description !== '' ? $description : null,
            'verification_status' => VerificationStatus::Pending,
            'status' => RequestStatus::New,
        ]);

        return redirect()
            ->route('customer.sell.requests.index', ['locale' => app()->getLocale()])
            ->with('success', __('ui.sell_request_submitted_successfully'));
    }

    /**
     * Display the details of a single sell request owned by the authenticated customer.
     */
    public function show(string $locale, SellRequest $sellRequest): View
    {
        $profile = $this->resolveCustomerProfile();
        $this->ensureOwnsSellRequest($sellRequest, $profile);

        $sellRequest->makeHidden(['assigned_staff_id', 'verified_by', 'internal_notes']);
        $sellRequest->load(['city.district.province']);

        return view('customer.sell-requests.show', [
            'sellRequest' => $sellRequest,
        ]);
    }

    /**
     * Allow a customer to close their own new sell request without deleting history.
     */
    public function close(string $locale, SellRequest $sellRequest): RedirectResponse
    {
        $profile = $this->resolveCustomerProfile();
        $this->ensureOwnsSellRequest($sellRequest, $profile);

        $closed = DB::transaction(function () use ($sellRequest, $profile): bool {
            $locked = SellRequest::query()
                ->whereKey($sellRequest->id)
                ->where('customer_profile_id', $profile->id)
                ->lockForUpdate()
                ->first();

            if (! $locked || $locked->status !== RequestStatus::New) {
                return false;
            }

            $locked->status = RequestStatus::Closed;
            $locked->save();

            return true;
        });

        if (! $closed) {
            return redirect()
                ->route('customer.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
                ->with('error', __('ui.request_cannot_be_closed'));
        }

        return redirect()
            ->route('customer.sell.requests.index', ['locale' => app()->getLocale()])
            ->with('success', __('ui.request_closed_successfully'));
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
     * Enforce strict ownership on a customer's sell request.
     */
    private function ensureOwnsSellRequest(SellRequest $sellRequest, CustomerProfile $profile): void
    {
        if ($sellRequest->customer_profile_id === null || (int) $sellRequest->customer_profile_id !== (int) $profile->id) {
            abort(403, __('ui.unauthorized_access'));
        }
    }
}

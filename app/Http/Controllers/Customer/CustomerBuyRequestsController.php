<?php

namespace App\Http\Controllers\Customer;

use App\Enums\MeasurementUnit;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreBuyRequestRequest;
use App\Models\BuyRequest;
use App\Models\City;
use App\Models\CustomerProfile;
use App\Models\District;
use App\Models\PropertyCategory;
use App\Models\Province;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerBuyRequestsController extends Controller
{
    /**
     * Display the authenticated customer's buy request history and submission form.
     */
    public function index(): View
    {
        $profile = $this->resolveCustomerProfile();

        $buyRequests = BuyRequest::query()
            ->where('customer_profile_id', $profile->id)
            ->select([
                'id',
                'customer_profile_id',
                'preferred_province_id',
                'preferred_district_id',
                'preferred_city_id',
                'property_category_id',
                'budget_min',
                'budget_max',
                'currency',
                'land_size_min',
                'land_size_max',
                'measurement_unit',
                'purpose',
                'additional_requirements',
                'status',
                'created_at',
                'updated_at',
            ])
            ->with([
                'preferredProvince:id,name',
                'preferredDistrict:id,name,province_id',
                'preferredCity:id,name,district_id',
                'propertyCategory:id,name',
            ])
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('customer.buy-requests.index', [
            'buyRequests' => $buyRequests,
            'provinces' => Province::query()->select(['id', 'name'])->orderBy('name')->get(),
            'districts' => District::query()->select(['id', 'province_id', 'name'])->orderBy('name')->get(),
            'cities' => City::query()->select(['id', 'district_id', 'name'])->orderBy('name')->get(),
            'categories' => PropertyCategory::query()->where('is_active', true)->select(['id', 'name'])->orderBy('sort_order')->orderBy('name')->get(),
            'measurementUnits' => MeasurementUnit::cases(),
            'currencies' => ['LKR', 'USD'],
        ]);
    }

    /**
     * Store a new buy request owned by the authenticated customer.
     */
    public function store(StoreBuyRequestRequest $request): RedirectResponse
    {
        $profile = $this->resolveCustomerProfile();
        $validated = $request->safe()->only([
            'preferred_province_id',
            'preferred_district_id',
            'preferred_city_id',
            'property_category_id',
            'budget_min',
            'budget_max',
            'currency',
            'land_size_min',
            'land_size_max',
            'measurement_unit',
            'purpose',
            'additional_requirements',
        ]);

        $purpose = isset($validated['purpose']) ? trim((string) $validated['purpose']) : '';
        $requirements = isset($validated['additional_requirements']) ? trim((string) $validated['additional_requirements']) : '';

        BuyRequest::query()->create([
            'customer_profile_id' => $profile->id,
            'preferred_province_id' => isset($validated['preferred_province_id']) ? (int) $validated['preferred_province_id'] : null,
            'preferred_district_id' => isset($validated['preferred_district_id']) ? (int) $validated['preferred_district_id'] : null,
            'preferred_city_id' => isset($validated['preferred_city_id']) ? (int) $validated['preferred_city_id'] : null,
            'property_category_id' => isset($validated['property_category_id']) ? (int) $validated['property_category_id'] : null,
            'budget_min' => $validated['budget_min'] ?? null,
            'budget_max' => $validated['budget_max'] ?? null,
            'currency' => $validated['currency'],
            'land_size_min' => $validated['land_size_min'] ?? null,
            'land_size_max' => $validated['land_size_max'] ?? null,
            'measurement_unit' => $validated['measurement_unit'] ?? null,
            'purpose' => $purpose !== '' ? $purpose : null,
            'additional_requirements' => $requirements !== '' ? $requirements : null,
            'status' => RequestStatus::New,
        ]);

        return redirect()
            ->route('customer.buy.requests.index', ['locale' => app()->getLocale()])
            ->with('success', __('ui.buy_request_submitted_successfully'));
    }

    /**
     * Display the details of a single buy request owned by the authenticated customer.
     */
    public function show(string $locale, BuyRequest $buyRequest): View
    {
        $profile = $this->resolveCustomerProfile();
        $this->ensureOwnsBuyRequest($buyRequest, $profile);

        $buyRequest->makeHidden(['assigned_staff_id', 'internal_notes']);
        $buyRequest->load([
            'preferredProvince:id,name',
            'preferredDistrict:id,name',
            'preferredCity:id,name',
            'propertyCategory:id,name',
        ]);

        return view('customer.buy-requests.show', [
            'buyRequest' => $buyRequest,
        ]);
    }

    /**
     * Allow a customer to close their own new buy request without deleting history.
     */
    public function close(string $locale, BuyRequest $buyRequest): RedirectResponse
    {
        $profile = $this->resolveCustomerProfile();
        $this->ensureOwnsBuyRequest($buyRequest, $profile);

        $closed = DB::transaction(function () use ($buyRequest, $profile): bool {
            $locked = BuyRequest::query()
                ->whereKey($buyRequest->id)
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
                ->route('customer.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
                ->with('error', __('ui.request_cannot_be_closed'));
        }

        return redirect()
            ->route('customer.buy.requests.index', ['locale' => app()->getLocale()])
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
     * Enforce strict ownership on a customer's buy request.
     */
    private function ensureOwnsBuyRequest(BuyRequest $buyRequest, CustomerProfile $profile): void
    {
        if ($buyRequest->customer_profile_id === null || (int) $buyRequest->customer_profile_id !== (int) $profile->id) {
            abort(403, __('ui.unauthorized_access'));
        }
    }
}

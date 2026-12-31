<?php

namespace App\Http\Controllers\Customer;

use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use App\Enums\SiteVisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreSiteVisitRequest;
use App\Models\CustomerProfile;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Services\EmailNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerSiteVisitsController extends Controller
{
    /**
     * Display the authenticated customer's site visit request history and submission form.
     */
    public function index(Request $request): View
    {
        $profile = $this->resolveCustomerProfile();

        $siteVisits = SiteVisit::query()
            ->where('customer_profile_id', $profile->id)
            ->select([
                'id',
                'customer_profile_id',
                'property_id',
                'inquiry_id',
                'requested_at',
                'status',
                'notes',
                'created_at',
                'updated_at',
            ])
            ->with([
                'property:id,reference_number,city_id,title,land_size,measurement_unit,publication_status,availability_status',
                'property.city:id,name',
                'inquiry:id,property_id,status',
            ])
            ->latest('requested_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $eligibleProperties = Property::query()
            ->where('publication_status', PublicationStatus::Published)
            ->where('availability_status', AvailabilityStatus::Available)
            ->select(['id', 'reference_number', 'city_id', 'title', 'land_size', 'measurement_unit'])
            ->with('city:id,name')
            ->orderBy('title')
            ->get();

        $customerInquiries = Inquiry::query()
            ->where('customer_profile_id', $profile->id)
            ->select(['id', 'property_id', 'status', 'created_at'])
            ->with('property:id,title,reference_number')
            ->latest('created_at')
            ->get();

        $requestedPropertyId = $request->integer('property_id');
        $selectedPropertyId = $eligibleProperties->contains('id', $requestedPropertyId)
            ? $requestedPropertyId
            : null;

        return view('customer.site-visits.index', [
            'siteVisits' => $siteVisits,
            'properties' => $eligibleProperties,
            'customerInquiries' => $customerInquiries,
            'selectedPropertyId' => $selectedPropertyId,
            'profile' => $profile,
        ]);
    }

    /**
     * Store a new site visit request owned by the authenticated customer.
     */
    public function store(StoreSiteVisitRequest $request): RedirectResponse
    {
        $profile = $this->resolveCustomerProfile();
        $validated = $request->safe()->only(['property_id', 'inquiry_id', 'notes']);
        $notes = isset($validated['notes']) ? trim($validated['notes']) : '';

        $siteVisit = SiteVisit::query()->create([
            'customer_profile_id' => $profile->id,
            'property_id' => (int) $validated['property_id'],
            'inquiry_id' => isset($validated['inquiry_id']) ? (int) $validated['inquiry_id'] : null,
            'requested_at' => $request->preferredDateTime(),
            'status' => SiteVisitStatus::Requested,
            'notes' => $notes !== '' ? $notes : null,
        ]);

        app(EmailNotificationService::class)->sendSiteVisitSubmitted($siteVisit);
        app(EmailNotificationService::class)->sendSiteVisitNewAdminAlert($siteVisit);

        return redirect()
            ->route('customer.site.visits.index', ['locale' => app()->getLocale()])
            ->with('success', __('ui.visit_submitted_successfully'));
    }

    /**
     * Display the details of a single site visit owned by the authenticated customer.
     */
    public function show(string $locale, SiteVisit $siteVisit): View
    {
        $profile = $this->resolveCustomerProfile();
        $this->ensureOwnsSiteVisit($siteVisit, $profile);

        $siteVisit->makeHidden(['assigned_staff_id']);
        $siteVisit->load([
            'property:id,reference_number,city_id,title,address,land_size,measurement_unit,publication_status,availability_status',
            'property.city:id,name',
            'inquiry:id,property_id,status,created_at',
        ]);

        return view('customer.site-visits.show', [
            'siteVisit' => $siteVisit,
        ]);
    }

    /**
     * Cancel an eligible pending site visit request owned by the authenticated customer.
     */
    public function cancel(string $locale, SiteVisit $siteVisit): RedirectResponse
    {
        $profile = $this->resolveCustomerProfile();
        $this->ensureOwnsSiteVisit($siteVisit, $profile);

        $cancelled = DB::transaction(function () use ($siteVisit, $profile): bool {
            $lockedVisit = SiteVisit::query()
                ->whereKey($siteVisit->id)
                ->where('customer_profile_id', $profile->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedVisit || $lockedVisit->status !== SiteVisitStatus::Requested) {
                return false;
            }

            $lockedVisit->status = SiteVisitStatus::Cancelled;
            $lockedVisit->save();

            return true;
        });

        if (! $cancelled) {
            return redirect()
                ->route('customer.site.visits.index', ['locale' => app()->getLocale()])
                ->with('error', __('ui.visit_cannot_be_cancelled'));
        }

        return redirect()
            ->route('customer.site.visits.index', ['locale' => app()->getLocale()])
            ->with('success', __('ui.visit_cancelled_successfully'));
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
     * Enforce strict ownership on a customer's site visit resource.
     */
    private function ensureOwnsSiteVisit(SiteVisit $siteVisit, CustomerProfile $profile): void
    {
        if ((int) $siteVisit->customer_profile_id !== (int) $profile->id) {
            abort(403, __('ui.unauthorized_access'));
        }
    }
}

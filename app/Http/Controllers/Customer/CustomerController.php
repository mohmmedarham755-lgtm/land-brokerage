<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerProfile;
use App\Models\Inquiry;
use App\Models\Property;
use App\Services\EmailNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Display the customer dashboard.
     */
    public function dashboard(): View
    {
        $user = Auth::user();

        // Ensure only customers can access this route
        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        $profile = $user->customerProfile;

        // Total inquiries submitted by this customer
        $totalInquiries = Inquiry::where('customer_profile_id', $profile->id)->count();

        // Recent inquiries (last 5)
        $recentInquiries = Inquiry::where('customer_profile_id', $profile->id)
            ->latest('created_at')
            ->take(5)
            ->get();

        // Favorite properties count
        $favoriteCount = $profile->favorites->count();

        return view('customer.dashboard', [
            'totalInquiries' => $totalInquiries,
            'recentInquiries' => $recentInquiries,
            'favoriteCount' => $favoriteCount,
            'profile' => $profile,
        ]);
    }

    /**
     * Display the customer profile editing form.
     */
    public function profile(): View
    {
        $user = Auth::user();

        // Ensure only customers can access this route
        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        $profile = $user->customerProfile;

        return view('customer.profile', [
            'profile' => $profile,
        ]);
    }

    /**
     * Update the customer profile.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        // Ensure only customers can update their own profile
        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        $profile = $user->customerProfile;

        // Fields that exist in the CustomerProfile schema
        $validated = $request->validate([
            'full_name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:32'],
            'whatsapp_phone' => ['sometimes', 'string', 'max:32'],
            'address' => ['sometimes', 'string', 'max:500'],
            'preferred_locale' => ['sometimes', 'string', 'in:en,ta,si'],
        ]);

        // Update profile fields using the authenticated user
        // We update via the customer profile relationship
        $profile->update([
            'phone' => $validated['phone'] ?? $profile->phone,
            'whatsapp_phone' => $validated['whatsapp_phone'] ?? $profile->whatsapp_phone,
            'address' => $validated['address'] ?? $profile->address,
            'preferred_locale' => $validated['preferred_locale'] ?? $profile->preferred_locale,
        ]);

        // Note: full_name, province, district, city are not in CustomerProfile schema
        // They would need a migration to add, but per the rules we don't make schema changes
        // without approval. We'll store them temporarily but not persist without schema.

        return redirect()
            ->route('customer.profile')
            ->with('success', __('ui.profile_updated_successfully'));
    }

    /**
     * Display the customer's favorite properties.
     */
    public function favorites(): JsonResponse
    {
        $user = Auth::user();

        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        $profile = $user->customerProfile;
        $favorites = $profile->favorites()->with('property')->get();

        return response()->json($favorites);
    }

    /**
     * Display customer property browsing page with filters and pagination.
     */
    public function properties(Request $request): View
    {
        $user = Auth::user();

        // Ensure only customers can access this route
        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        // Build query: only published and available properties
        $query = Property::where('publication_status', 'published')
            ->where('availability_status', 'available')
            ->withoutGlobalScopes();

        // Apply keyword filter
        $keyword = $request->filled('keyword') ? $request->keyword : null;
        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', '%'.$keyword.'%')
                    ->orWhere('description', 'like', '%'.$keyword.'%')
                    ->orWhere('address', 'like', '%'.$keyword.'%');
            });
        }

        // Apply property type filter
        $propertyType = $request->filled('property_type') ? $request->property_type : null;
        if ($propertyType) {
            $query->where('property_type', $propertyType);
        }

        // Apply listing type filter (sale/rental)
        $listingType = $request->filled('listing_type') ? $request->listing_type : null;
        if ($listingType) {
            $query->where('listing_type', $listingType);
        }

        // Apply minimum price filter
        $minPrice = $request->filled('min_price') ? $request->min_price : null;
        if ($minPrice !== null) {
            $query->where('price', '>=', $minPrice);
        }

        // Apply maximum price filter
        $maxPrice = $request->filled('max_price') ? $request->max_price : null;
        if ($maxPrice !== null) {
            $query->where('price', '<=', $maxPrice);
        }

        // Store filters for pagination preservation
        $filters = $request->only(['keyword', 'property_type', 'listing_type', 'min_price', 'max_price']);

        // Paginate (12 per page)
        $properties = $query->latest('published_at')->paginate(12);

        return view('customer.properties', [
            'properties' => $properties,
            'filters' => $filters,
            'propertyTypes' => PropertyType::cases(),
            'listingTypes' => ['sale' => 'Sale', 'rental' => 'Rental'],
        ]);
    }

    /**
     * Display property detail page with favorite/unfavorite control.
     */
    public function propertyDetail(Property $property): View
    {
        $user = Auth::user();

        // Ensure only customers can access this route
        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        // Only show published and available properties
        if ($property->publication_status !== 'published' || $property->availability_status !== 'available') {
            abort(404, 'Property not available.');
        }

        $isFavorite = false;
        if ($user->customerProfile) {
            $isFavorite = $user->customerProfile->favorites()->where('property_id', $property->id)->exists();
        }

        $propertyImages = $property->images()->latest()->take(3)->get();
        $amenities = $property->amenities()->get();

        return view('customer.property-detail', [
            'property' => $property,
            'propertyImages' => $propertyImages,
            'amenities' => $amenities,
            'isFavorite' => $isFavorite,
            'canFavorite' => $user->isCustomer() && $property->publication_status === 'published' && $property->availability_status === 'available',
        ]);
    }

    /**
     * Add a property to customer favorites.
     */
    public function addFavorite(Request $request, Property $property): JsonResponse
    {
        $user = Auth::user();

        if (! $user->isCustomer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Only eligible published/available properties can be favorited
        if ($property->publication_status !== 'published' || $property->availability_status !== 'available') {
            return response()->json(['error' => 'Property not available for favoriting'], 400);
        }

        // Check for duplicate favorite
        $existing = $user->customerProfile->favorites()->where('property_id', $property->id)->first();
        if ($existing) {
            return response()->json(['error' => 'Already in favorites'], 409);
        }

        // Add to favorites
        $user->customerProfile->favorites()->create([
            'property_id' => $property->id,
        ]);

        return response()->json(['success' => true, 'message' => 'Property added to favorites']);
    }

    /**
     * Remove a property from customer favorites.
     */
    public function removeFavorite(Request $request, Property $property): JsonResponse
    {
        $user = Auth::user();

        if (! $user->isCustomer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $existing = $user->customerProfile->favorites()->where('property_id', $property->id)->first();
        if (! $existing) {
            return response()->json(['error' => 'Not in favorites'], 404);
        }

        $existing->delete();

        return response()->json(['success' => true, 'message' => 'Property removed from favorites']);
    }

    /**
     * Display the customer's inquiry history.
     */
    public function inquiries(): View
    {
        $user = Auth::user();

        // Ensure only customers can access this route
        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        $profile = $user->customerProfile;

        // Display only the authenticated customer's inquiries
        $inquiries = Inquiry::where('customer_profile_id', $profile->id)
            ->latest('created_at')
            ->paginate(12);

        return view('customer.inquiries', [
            'inquiries' => $inquiries,
            'profile' => $profile,
        ]);
    }

    /**
     * Display a specific inquiry detail.
     */
    public function inquiryDetail(Inquiry $inquiry): View
    {
        $user = Auth::user();

        // Ensure only customers can access this route
        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        // Prevent customers from viewing another customer's inquiry
        if ($inquiry->customerProfile->user_id !== $user->id) {
            abort(403, 'Unauthorized access.');
        }

        return view('customer.inquiry-detail', [
            'inquiry' => $inquiry,
            'property' => $inquiry->property,
        ]);
    }

    /**
     * Store a new inquiry for a property.
     */
    public function storeInquiry(Request $request, Property $property): RedirectResponse
    {
        $user = Auth::user();

        // Ensure only customers can submit inquiries
        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        // Only eligible published and available properties may receive inquiries
        if ($property->publication_status !== 'published' || $property->availability_status !== 'available') {
            abort(404, 'Property not available for inquiries.');
        }

        // Validate inquiry fields that exist in the Inquiry schema
        $validated = $request->validate([
            'contact_name' => ['sometimes', 'required', 'string', 'max:255'],
            'contact_email' => ['sometimes', 'required', 'string', 'email', 'max:255'],
            'contact_phone' => ['sometimes', 'string', 'max:32'],
            'message' => ['sometimes', 'required', 'string'],
            'source' => ['sometimes', 'required', 'string', 'in:website,phone,whatsapp,walk_in,referral'],
        ]);

        // Set initial status to 'new' per business rules
        // Associate with the authenticated customer's profile
        $inquiry = Inquiry::create([
            'customer_profile_id' => $user->customerProfile->id,
            'property_id' => $property->id,
            'contact_name' => $validated['contact_name'] ?? auth()->user()->name,
            'contact_email' => $validated['contact_email'] ?? auth()->user()->email,
            'contact_phone' => $validated['contact_phone'] ?? '',
            'message' => $validated['message'] ?? '',
            'source' => $validated['source'] ?? 'website',
            'status' => 'new',
        ]);

        app(EmailNotificationService::class)->sendInquirySubmitted($inquiry);
        app(EmailNotificationService::class)->sendInquiryNewAdminAlert($inquiry);

        return redirect()
            ->route('customer.inquiries')
            ->with('success', __('ui.inquiry_submitted_successfully'));
    }
}

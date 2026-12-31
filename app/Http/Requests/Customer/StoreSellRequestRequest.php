<?php

namespace App\Http\Requests\Customer;

use App\Enums\MeasurementUnit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSellRequestRequest extends FormRequest
{
    /**
     * Determine if the authenticated user is authorized to submit a sell request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isCustomer() && $user->customerProfile !== null;
    }

    /**
     * Handle a failed authorization attempt with a localized message.
     */
    protected function failedAuthorization(): void
    {
        throw new AuthorizationException(__('ui.unauthorized_access'));
    }

    /**
     * Get the validation rules that apply to customer sell requests.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'owner_name' => ['required', 'string', 'max:160'],
            'contact_phone' => ['required', 'string', 'max:32'],
            'contact_email' => ['nullable', 'email', 'max:254'],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
            'property_address' => ['nullable', 'string', 'max:1000'],
            'land_size' => ['required', 'numeric', 'gt:0', 'max:9999999999.9999'],
            'measurement_unit' => ['required', 'string', Rule::enum(MeasurementUnit::class)],
            'expected_price' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'currency' => ['required', 'string', Rule::in(['LKR', 'USD'])],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Get localized validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'owner_name.required' => __('ui.request_owner_name_required'),
            'contact_phone.required' => __('ui.request_contact_phone_required'),
            'contact_email.email' => __('ui.request_contact_email_invalid'),
            'city_id.exists' => __('ui.request_location_hierarchy_invalid'),
            'land_size.required' => __('ui.request_land_size_required'),
            'land_size.gt' => __('ui.request_land_size_positive'),
            'measurement_unit.required' => __('ui.request_measurement_unit_required'),
            'measurement_unit.enum' => __('ui.request_measurement_unit_invalid'),
            'expected_price.required' => __('ui.request_expected_price_required'),
            'expected_price.gt' => __('ui.request_expected_price_positive'),
            'currency.required' => __('ui.request_currency_invalid'),
            'currency.in' => __('ui.request_currency_invalid'),
            'description.max' => __('ui.request_details_max'),
        ];
    }
}

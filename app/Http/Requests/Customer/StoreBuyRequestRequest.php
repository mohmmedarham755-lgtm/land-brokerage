<?php

namespace App\Http\Requests\Customer;

use App\Enums\MeasurementUnit;
use App\Models\City;
use App\Models\District;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBuyRequestRequest extends FormRequest
{
    /**
     * Determine if the authenticated user is authorized to submit a buy request.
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
     * Get the validation rules that apply to customer buy requests.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'preferred_province_id' => ['nullable', 'integer', Rule::exists('provinces', 'id')],
            'preferred_district_id' => ['nullable', 'integer', Rule::exists('districts', 'id')],
            'preferred_city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
            'property_category_id' => [
                'nullable',
                'integer',
                Rule::exists('property_categories', 'id')->where('is_active', true),
            ],
            'budget_min' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'budget_max' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'currency' => ['required', 'string', Rule::in(['LKR', 'USD'])],
            'land_size_min' => ['nullable', 'numeric', 'gt:0', 'max:9999999999.9999'],
            'land_size_max' => ['nullable', 'numeric', 'gt:0', 'max:9999999999.9999'],
            'measurement_unit' => ['nullable', 'string', Rule::enum(MeasurementUnit::class)],
            'purpose' => ['nullable', 'string', 'max:120'],
            'additional_requirements' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Configure additional location hierarchy and range validators.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $provinceId = $this->filled('preferred_province_id') ? $this->integer('preferred_province_id') : null;
                $districtId = $this->filled('preferred_district_id') ? $this->integer('preferred_district_id') : null;
                $cityId = $this->filled('preferred_city_id') ? $this->integer('preferred_city_id') : null;

                if ($districtId !== null) {
                    $district = District::query()->select(['id', 'province_id'])->find($districtId);

                    if ($district && $provinceId !== null && (int) $district->province_id !== $provinceId) {
                        $validator->errors()->add('preferred_district_id', __('ui.request_location_hierarchy_invalid'));
                    }
                }

                if ($cityId !== null) {
                    $city = City::query()->with('district:id,province_id')->select(['id', 'district_id'])->find($cityId);

                    if ($city) {
                        if ($districtId !== null && (int) $city->district_id !== $districtId) {
                            $validator->errors()->add('preferred_city_id', __('ui.request_location_hierarchy_invalid'));
                        } elseif ($provinceId !== null && (int) $city->district?->province_id !== $provinceId) {
                            $validator->errors()->add('preferred_city_id', __('ui.request_location_hierarchy_invalid'));
                        }
                    }
                }

                if ($this->filled('budget_min') && $this->filled('budget_max')) {
                    if ((float) $this->input('budget_max') < (float) $this->input('budget_min')) {
                        $validator->errors()->add('budget_max', __('ui.request_budget_range_invalid'));
                    }
                }

                if ($this->filled('land_size_min') && $this->filled('land_size_max')) {
                    if ((float) $this->input('land_size_max') < (float) $this->input('land_size_min')) {
                        $validator->errors()->add('land_size_max', __('ui.request_land_size_range_invalid'));
                    }
                }

                if (($this->filled('land_size_min') || $this->filled('land_size_max')) && ! $this->filled('measurement_unit')) {
                    $validator->errors()->add('measurement_unit', __('ui.request_measurement_unit_required'));
                }
            },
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
            'currency.required' => __('ui.request_currency_invalid'),
            'currency.in' => __('ui.request_currency_invalid'),
            'preferred_province_id.exists' => __('ui.request_location_hierarchy_invalid'),
            'preferred_district_id.exists' => __('ui.request_location_hierarchy_invalid'),
            'preferred_city_id.exists' => __('ui.request_location_hierarchy_invalid'),
            'property_category_id.exists' => __('ui.request_category_invalid'),
            'measurement_unit.enum' => __('ui.request_measurement_unit_invalid'),
            'purpose.max' => __('ui.request_purpose_max'),
            'additional_requirements.max' => __('ui.request_details_max'),
        ];
    }
}

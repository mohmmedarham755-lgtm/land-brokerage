<?php

namespace App\Http\Requests\Customer;

use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use App\Models\Inquiry;
use App\Models\Property;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSiteVisitRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to submit this site visit request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->isCustomer() || ! $user->customerProfile) {
            return false;
        }

        if ($this->filled('inquiry_id') && is_numeric($this->input('inquiry_id'))) {
            $inquiry = Inquiry::query()
                ->select(['id', 'customer_profile_id'])
                ->find($this->integer('inquiry_id'));

            if ($inquiry && (int) $inquiry->customer_profile_id !== (int) $user->customerProfile->id) {
                return false;
            }
        }

        return true;
    }

    /**
     * Handle a failed authorization attempt with a localized message.
     */
    protected function failedAuthorization(): void
    {
        throw new AuthorizationException(__('ui.unauthorized_access'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'property_id' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')->whereNull('deleted_at'),
            ],
            'inquiry_id' => [
                'nullable',
                'integer',
                Rule::exists('inquiries', 'id')->whereNull('deleted_at'),
            ],
            'preferred_date' => ['required', 'date_format:Y-m-d'],
            'preferred_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Get custom validation messages for site visit submissions.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'property_id.required' => __('ui.visit_property_required'),
            'property_id.integer' => __('ui.property_not_available_for_visit'),
            'property_id.exists' => __('ui.property_not_available_for_visit'),
            'inquiry_id.integer' => __('ui.visit_inquiry_invalid'),
            'inquiry_id.exists' => __('ui.visit_inquiry_invalid'),
            'preferred_date.required' => __('ui.visit_preferred_date_required'),
            'preferred_date.date_format' => __('ui.visit_preferred_date_invalid'),
            'preferred_time.required' => __('ui.visit_preferred_time_required'),
            'preferred_time.date_format' => __('ui.visit_preferred_time_invalid'),
            'notes.max' => __('ui.visit_notes_max'),
        ];
    }

    /**
     * Perform cross-field and domain eligibility validation after base rules.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validatePropertyEligibility($validator);
                $this->validateInquiryPropertyMatch($validator);
                $this->validateFuturePreferredDateTime($validator);
            },
        ];
    }

    /**
     * Parse the validated preferred date and time in the application timezone.
     */
    public function preferredDateTime(): Carbon
    {
        $date = (string) $this->validated('preferred_date');
        $time = (string) $this->validated('preferred_time');

        return Carbon::createFromFormat('Y-m-d H:i', $date.' '.$time, config('app.timezone'))->seconds(0);
    }

    private function validatePropertyEligibility(Validator $validator): void
    {
        if ($validator->errors()->has('property_id')) {
            return;
        }

        $property = Property::query()
            ->select(['id', 'publication_status', 'availability_status'])
            ->find($this->integer('property_id'));

        if (
            ! $property
            || $property->publication_status !== PublicationStatus::Published
            || $property->availability_status !== AvailabilityStatus::Available
        ) {
            $validator->errors()->add('property_id', __('ui.property_not_available_for_visit'));
        }
    }

    private function validateInquiryPropertyMatch(Validator $validator): void
    {
        if (! $this->filled('inquiry_id') || $validator->errors()->hasAny(['inquiry_id', 'property_id'])) {
            return;
        }

        $profile = $this->user()?->customerProfile;

        if (! $profile) {
            return;
        }

        $inquiry = Inquiry::query()
            ->select(['id', 'customer_profile_id', 'property_id'])
            ->where('customer_profile_id', $profile->id)
            ->find($this->integer('inquiry_id'));

        if (! $inquiry) {
            $validator->errors()->add('inquiry_id', __('ui.visit_inquiry_invalid'));

            return;
        }

        if ($inquiry->property_id !== null && (int) $inquiry->property_id !== $this->integer('property_id')) {
            $validator->errors()->add('inquiry_id', __('ui.visit_inquiry_property_mismatch'));
        }
    }

    private function validateFuturePreferredDateTime(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['preferred_date', 'preferred_time'])) {
            return;
        }

        $date = (string) $this->input('preferred_date');
        $time = (string) $this->input('preferred_time');
        $dateTimeString = $date.' '.$time;
        $timezone = config('app.timezone');

        $preferredAt = Carbon::createFromFormat('Y-m-d H:i', $dateTimeString, $timezone);

        if (! $preferredAt || $preferredAt->format('Y-m-d H:i') !== $dateTimeString) {
            $validator->errors()->add('preferred_date', __('ui.visit_preferred_date_invalid'));

            return;
        }

        $now = Carbon::now($timezone);

        if ($preferredAt->lte($now)) {
            $errorField = $date === $now->format('Y-m-d') ? 'preferred_time' : 'preferred_date';
            $validator->errors()->add($errorField, __('ui.visit_preferred_datetime_future'));
        }
    }
}

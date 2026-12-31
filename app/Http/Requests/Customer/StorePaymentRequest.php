<?php

namespace App\Http\Requests\Customer;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    /**
     * Determine if the authenticated user is authorized to submit a payment.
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
     * Get the validation rules that apply to customer payment submissions.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'property_id' => ['nullable', 'integer', Rule::exists('properties', 'id')],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'currency' => ['required', 'string', Rule::in(['LKR', 'USD'])],
            'reference_number' => ['nullable', 'string', 'max:64', Rule::unique('payments', 'reference_number')],
            'paid_at' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Configure additional validators for payment date consistency.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $paidAt = $this->filled('paid_at') ? $this->input('paid_at') : null;

                if ($paidAt !== null) {
                    $paidAtDate = \DateTime::createFromFormat('Y-m-d', $paidAt);
                    if ($paidAtDate === false || $paidAtDate->format('Y-m-d') !== $paidAt) {
                        $validator->errors()->add('paid_at', __('ui.payment_invalid_date'));
                    }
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
            'property_id.exists' => __('ui.payment_invalid_property'),
            'amount.required' => __('ui.payment_amount_required'),
            'amount.numeric' => __('ui.payment_amount_numeric'),
            'amount.min' => __('ui.payment_amount_positive'),
            'currency.required' => __('ui.payment_currency_required'),
            'currency.in' => __('ui.payment_currency_invalid'),
            'reference_number.unique' => __('ui.payment_reference_duplicate'),
            'reference_number.max' => __('ui.payment_reference_max'),
            'paid_at.date' => __('ui.payment_invalid_date'),
            'paid_at.before_or_equal' => __('ui.payment_date_future'),
            'notes.max' => __('ui.payment_notes_max'),
        ];
    }
}

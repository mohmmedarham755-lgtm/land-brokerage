<?php

namespace App\Http\Requests\Admin;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isAdmin()
            && $user->hasPermission('finances.manage');
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException(__('ui.unauthorized_access'));
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'currency' => ['required', 'string', Rule::in(['LKR', 'USD'])],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'reference_number' => ['nullable', 'string', 'max:64', Rule::unique('expenses', 'reference_number')->ignore($this->route('expense'))],
            'receipt_path' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => __('ui.expense_category_required'),
            'category.max' => __('ui.expense_category_max'),
            'description.required' => __('ui.expense_description_required'),
            'description.max' => __('ui.expense_description_max'),
            'amount.required' => __('ui.expense_amount_required'),
            'amount.numeric' => __('ui.expense_amount_numeric'),
            'amount.min' => __('ui.expense_amount_positive'),
            'currency.required' => __('ui.expense_currency_required'),
            'currency.in' => __('ui.expense_currency_invalid'),
            'expense_date.required' => __('ui.expense_date_required'),
            'expense_date.date' => __('ui.expense_date_invalid'),
            'expense_date.before_or_equal' => __('ui.expense_date_future'),
            'reference_number.unique' => __('ui.expense_reference_duplicate'),
            'reference_number.max' => __('ui.expense_reference_max'),
            'receipt_path.max' => __('ui.expense_receipt_max'),
        ];
    }
}

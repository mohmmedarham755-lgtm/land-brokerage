<?php

namespace App\Http\Requests\Admin;

use App\Enums\SiteVisitStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminSiteVisitFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to browse and filter site visits.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isAdmin()
            && $user->hasPermission('site_visits.manage');
    }

    /**
     * Handle a failed authorization attempt with a localized message.
     */
    protected function failedAuthorization(): void
    {
        throw new AuthorizationException(__('ui.unauthorized_access'));
    }

    /**
     * Get the validation rules that apply to admin site visit filters.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', Rule::enum(SiteVisitStatus::class)],
            'property_id' => ['nullable', 'integer', Rule::exists('properties', 'id')],
            'customer_profile_id' => ['nullable', 'integer', Rule::exists('customer_profiles', 'id')],
            'assigned_staff_id' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === 'unassigned') {
                        return;
                    }

                    if (! is_numeric($value) || (int) $value <= 0) {
                        $fail(__('ui.admin_visit_staff_invalid'));
                    }
                },
            ],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}

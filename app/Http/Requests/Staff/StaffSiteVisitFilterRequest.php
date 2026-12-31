<?php

namespace App\Http\Requests\Staff;

use App\Enums\SiteVisitStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffSiteVisitFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to browse their assigned site visits.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isStaff()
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
     * Get the validation rules that apply to staff site visit filters.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', Rule::enum(SiteVisitStatus::class)],
            'property_id' => ['nullable', 'integer', Rule::exists('properties', 'id')],
            'visit_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}

<?php

namespace App\Http\Requests\Staff;

use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequestFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to browse assigned buy/sell requests.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isStaff()
            && $user->hasPermission('requests.manage');
    }

    /**
     * Handle a failed authorization attempt with a localized message.
     */
    protected function failedAuthorization(): void
    {
        throw new AuthorizationException(__('ui.unauthorized_access'));
    }

    /**
     * Get the validation rules that apply to staff assigned request filters.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', Rule::enum(RequestStatus::class)],
            'verification_status' => ['nullable', 'string', Rule::enum(VerificationStatus::class)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}

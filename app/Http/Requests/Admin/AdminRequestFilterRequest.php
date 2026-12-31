<?php

namespace App\Http\Requests\Admin;

use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminRequestFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to browse and filter buy/sell requests.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isAdmin()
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
     * Get the validation rules that apply to admin buy/sell request filters.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', Rule::enum(RequestStatus::class)],
            'verification_status' => ['nullable', 'string', Rule::enum(VerificationStatus::class)],
            'assigned_staff_id' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === 'unassigned') {
                        return;
                    }

                    if (! is_numeric($value) || (int) $value <= 0) {
                        $fail(__('ui.request_staff_invalid'));
                    }
                },
            ],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}

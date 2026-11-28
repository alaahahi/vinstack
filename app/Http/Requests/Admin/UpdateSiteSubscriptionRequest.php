<?php

namespace App\Http\Requests\Admin;

use App\Enums\SiteSubscriptionStatus;
use App\Support\SiteSubscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiteSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', SiteSubscription::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(SiteSubscriptionStatus::class)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ];
    }
}

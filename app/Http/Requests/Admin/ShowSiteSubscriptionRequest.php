<?php

namespace App\Http\Requests\Admin;

use App\Support\SiteSubscription;
use Illuminate\Foundation\Http\FormRequest;

class ShowSiteSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', SiteSubscription::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}

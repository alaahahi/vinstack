<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShowSiteSubscriptionRequest;
use App\Http\Requests\Admin\UpdateSiteSubscriptionRequest;
use App\Http\Resources\Admin\SiteSubscriptionResource;
use App\Services\SiteSubscriptionService;
use Illuminate\Http\JsonResponse;

class SiteSubscriptionController extends Controller
{
    public function __construct(
        private readonly SiteSubscriptionService $subscriptions,
    ) {}

    public function show(ShowSiteSubscriptionRequest $request): JsonResponse
    {
        return (new SiteSubscriptionResource($this->subscriptions->current()))
            ->response();
    }

    public function update(UpdateSiteSubscriptionRequest $request): JsonResponse
    {
        $subscription = $this->subscriptions->update($request->validated());

        return (new SiteSubscriptionResource($subscription))
            ->additional(['message' => 'Site subscription saved.'])
            ->response();
    }
}

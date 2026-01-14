<?php

namespace App\Http\Controllers\Api;

use App\Domain\Billing\Models\BillingProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\BillingProfile\StoreBillingProfileRequest;
use App\Http\Requests\BillingProfile\UpdateBillingProfileRequest;
use App\Http\Resources\BillingProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BillingProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', BillingProfile::class);

        $query = BillingProfile::query();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('legal_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_default')) {
            $query->where('is_default', $request->boolean('is_default'));
        }

        $query->orderBy('is_default', 'desc')->orderBy('name');

        $perPage = $request->input('per_page', 15);
        $billingProfiles = $query->paginate($perPage);

        return BillingProfileResource::collection($billingProfiles);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBillingProfileRequest $request): JsonResponse
    {
        $this->authorize('create', BillingProfile::class);

        $billingProfile = BillingProfile::create($request->validated());

        return (new BillingProfileResource($billingProfile))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(BillingProfile $billingProfile): BillingProfileResource
    {
        $this->authorize('view', $billingProfile);

        return new BillingProfileResource($billingProfile->load(['creator', 'updater']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBillingProfileRequest $request, BillingProfile $billingProfile): BillingProfileResource
    {
        $this->authorize('update', $billingProfile);

        $billingProfile->update($request->validated());

        return new BillingProfileResource($billingProfile);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BillingProfile $billingProfile): JsonResponse
    {
        $this->authorize('delete', $billingProfile);

        $billingProfile->delete();

        return response()->json(['message' => 'Billing profile deleted successfully'], 200);
    }

    /**
     * Restore a soft-deleted billing profile.
     */
    public function restore(int $id): JsonResponse
    {
        $billingProfile = BillingProfile::withTrashed()->findOrFail($id);

        $this->authorize('restore', $billingProfile);

        $billingProfile->restore();

        return response()->json([
            'message' => 'Billing profile restored successfully',
            'data' => new BillingProfileResource($billingProfile),
        ], 200);
    }
}

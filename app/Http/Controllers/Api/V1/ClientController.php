<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Payment;
use App\Domain\Shared\Models\Tag;
use App\Events\ClientCreated;
use App\Events\ClientUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\ImportClientsRequest;
use App\Http\Requests\Client\StoreClientRequest;
use App\Http\Requests\Client\UpdateClientRequest;
use App\Http\Requests\Tag\AttachTagsRequest;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\ClientResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\ProjectResource;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    protected array $allowedIncludes = [
        'projects',
        'activities',
        'tags',
        'creator',
        'updater',
    ];

    protected array $allowedSorts = [
        'name',
        'status',
        'type',
        'created_at',
        'updated_at',
    ];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Client::class);

        $query = Client::query()->accessibleTo($request->user());

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        $includes = $this->parseIncludes($request);
        if (! empty($includes)) {
            $query->with($includes);
        }

        $sort = $request->input('sort', 'created_at');
        $order = $request->input('order', 'desc');
        if (in_array($sort, $this->allowedSorts, true)) {
            $query->orderBy($sort, $order === 'asc' ? 'asc' : 'desc');
        }

        $clients = $query->paginate($request->input('per_page', 15));

        return ClientResource::collection($clients);
    }

    public function store(StoreClientRequest $request)
    {
        $this->authorize('create', Client::class);

        $client = Client::create($request->validated());

        $client->load($this->parseIncludes($request));

        // Dispatch webhook event
        event(new ClientCreated($client));

        return (new ClientResource($client))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Client $client)
    {
        $this->authorize('view', $client);

        $client->load($this->parseIncludes($request));

        return new ClientResource($client);
    }

    public function update(UpdateClientRequest $request, Client $client)
    {
        $this->authorize('update', $client);

        $client->update($request->validated());
        $client = $client->fresh()->load($this->parseIncludes($request));

        // Dispatch webhook event
        event(new ClientUpdated($client));

        return new ClientResource($client);
    }

    public function destroy(Client $client)
    {
        $this->authorize('delete', $client);

        $client->delete();

        return response()->json([
            'success' => true,
            'message' => 'Client deleted successfully.',
        ]);
    }

    public function restore(int $id)
    {
        $client = Client::withTrashed()->findOrFail($id);
        $this->authorize('restore', $client);

        $client->restore();

        return new ClientResource($client);
    }

    public function projects(Request $request, Client $client)
    {
        $this->authorize('view', $client);

        $query = $client->projects();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $projects = $query->paginate($request->input('per_page', 15));

        return ProjectResource::collection($projects);
    }

    public function activities(Request $request, Client $client)
    {
        $this->authorize('view', $client);

        $activities = $client->activities()
            ->with('causer')
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 15));

        return ActivityResource::collection($activities);
    }

    public function uploadLogo(Request $request, Client $client)
    {
        $this->authorize('update', $client);

        $request->validate([
            'logo' => 'required|image|mimes:jpeg,jpg,png,svg,webp|max:2048',
        ]);

        // Delete old logo if exists
        if ($client->logo) {
            $client->deleteOldLogo();
        }

        // Upload new logo
        $imageService = new ImageUploadService();
        $logoFilename = $imageService->uploadLogo($request->file('logo'), 'client', $client->id);

        $client->update(['logo' => $logoFilename]);

        return new ClientResource($client);
    }

    public function deleteLogo(Client $client)
    {
        $this->authorize('update', $client);

        if ($client->logo) {
            $client->deleteOldLogo();
            $client->update(['logo' => null]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Logo deleted successfully.',
        ]);
    }

    public function import(ImportClientsRequest $request)
    {
        $this->authorize('create', Client::class);

        $created = [];
        $updated = [];
        $failed = [];

        foreach ($request->input('clients') as $index => $clientData) {
            try {
                // Check if client exists by email
                $existingClient = null;
                if (!empty($clientData['email'])) {
                    $existingClient = Client::where('email', $clientData['email'])
                        ->where('created_by', $request->user()->id)
                        ->first();
                }

                if ($existingClient) {
                    // Update existing
                    $existingClient->update($clientData);
                    $updated[] = [
                        'index' => $index,
                        'client' => new ClientResource($existingClient->fresh()),
                    ];
                } else {
                    // Create new
                    $client = Client::create(array_merge($clientData, [
                        'created_by' => $request->user()->id,
                    ]));
                    $created[] = [
                        'index' => $index,
                        'client' => new ClientResource($client),
                    ];

                    event(new ClientCreated($client));
                }
            } catch (\Exception $e) {
                $failed[] = [
                    'index' => $index,
                    'data' => $clientData,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'created' => $created,
            'updated' => $updated,
            'failed' => $failed,
            'counts' => [
                'created' => count($created),
                'updated' => count($updated),
                'failed' => count($failed),
            ],
        ]);
    }

    public function payments(Request $request, Client $client)
    {
        $this->authorize('view', $client);

        // Get all payments through client's projects
        $query = Payment::query()
            ->whereHas('project', function ($q) use ($client) {
                $q->where('client_id', $client->id);
            })
            ->with(['project', 'receivedBy']);

        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $payments = $query->orderBy('payment_date', 'desc')->paginate($perPage);

        return PaymentResource::collection($payments);
    }

    public function attachTags(AttachTagsRequest $request, Client $client)
    {
        $this->authorize('update', $client);

        $tagIds = Tag::whereIn('name', $request->input('tags'))->pluck('id');
        $client->tags()->syncWithoutDetaching($tagIds);

        $client->load('tags');

        return new ClientResource($client);
    }

    protected function parseIncludes(Request $request): array
    {
        $includes = collect(explode(',', (string) $request->input('include')))
            ->map(fn (string $include) => trim($include))
            ->filter()
            ->intersect($this->allowedIncludes)
            ->values();

        return $includes->all();
    }
}

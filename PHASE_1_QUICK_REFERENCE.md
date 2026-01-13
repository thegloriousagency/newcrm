# Phase 1: Quick Reference Guide

## What Was Fixed

### The Problem
Before Phase 1, any authenticated user could:
- Access ANY client, project, payment, or activity by ID
- See ALL records in index endpoints
- View global financial reports showing all users' data

### The Solution
Implemented comprehensive authorization and data scoping:
- ✅ Policies enforce "who can do what"
- ✅ Query scopes enforce "what you can see"
- ✅ Tests verify isolation between users

## Key Files

### Policies (app/Policies/)
- `ClientPolicy.php` - Client authorization rules
- `ProjectPolicy.php` - Project authorization rules
- `PaymentPolicy.php` - Payment authorization (via project)
- `ActivityPolicy.php` - Activity authorization (via subject)

### Controllers (app/Http/Controllers/Api/V1/)
- `ClientController.php` - Added authorize() + accessibleTo()
- `ProjectController.php` - Added authorize() + accessibleTo()
- `PaymentController.php` - Added authorize() checks
- `ActivityController.php` - Added subject-aware filtering
- `FinancialReportController.php` - Added report scoping

### Tests (tests/Feature/Api/)
- `ClientAuthorizationTest.php` - 7 test cases
- `ProjectAuthorizationTest.php` - 6 test cases
- `PaymentAuthorizationTest.php` - 6 test cases
- `ActivityAuthorizationTest.php` - 4 test cases
- `FinancialReportAuthorizationTest.php` - 3 test cases

## Authorization Rules

### Clients
**Who can access:** User who created it OR user with access to client's projects
```php
// Created by user
$client->created_by === $user->id

// OR has access via projects
$client->projects()->accessibleTo($user)->exists()
```

### Projects
**Who can access:** Project manager, creator, or team member
```php
$project->project_manager_id === $user->id
|| $project->created_by === $user->id
|| $project->team()->where('user_id', $user->id)->exists()
```

### Payments
**Who can access:** Anyone who can view the parent project
```php
Gate::allows('view', $payment->project)
```

### Activities
**Who can access:** Anyone who can view the activity's subject
```php
// For Client subjects
Gate::allows('view', $activity->subject) // where subject is Client

// For Project subjects
Gate::allows('view', $activity->subject) // where subject is Project

// For Task subjects
Gate::allows('view', $activity->subject) // where subject is Task
```

## Common Patterns

### Adding Authorization to a New Endpoint

```php
// In Controller
public function myNewMethod(Request $request, Model $model)
{
    // 1. Authorize the action
    $this->authorize('view', $model);

    // 2. Do your logic
    // ...

    return new ModelResource($model);
}

// For index endpoints, also scope the query
public function index(Request $request)
{
    $this->authorize('viewAny', Model::class);

    $query = Model::query()->accessibleTo($request->user());

    // Add filters, sorts, etc.

    return ModelResource::collection($query->paginate(15));
}
```

### Creating a Policy

```php
// app/Policies/MyModelPolicy.php
class MyModelPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // Scoped in controller
    }

    public function view(User $user, MyModel $model): bool
    {
        return $model->user_id === $user->id;
    }

    public function update(User $user, MyModel $model): bool
    {
        return $model->user_id === $user->id;
    }
}

// Register in AuthServiceProvider
protected $policies = [
    MyModel::class => MyModelPolicy::class,
];
```

### Writing an Authorization Test

```php
public function test_user_cannot_access_other_users_resource()
{
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $resource = MyModel::factory()->create([
        'user_id' => $userB->id,
    ]);

    $response = $this->actingAs($userA, 'sanctum')
        ->getJson("/api/v1/resources/{$resource->id}");

    $response->assertForbidden();
}
```

## Testing Your Changes

```bash
# Run all authorization tests
./vendor/bin/phpunit --filter=AuthorizationTest

# Run specific test
./vendor/bin/phpunit --filter=test_user_cannot_view_other_users_client

# Run with coverage
./vendor/bin/phpunit --coverage-html coverage --filter=AuthorizationTest
```

## Debugging Authorization Issues

### Check if policy exists
```bash
php artisan policy:show
# or
ls -l app/Policies/
```

### Check if policy is registered
```bash
grep "MyModel" app/Providers/AuthServiceProvider.php
```

### Test authorization in tinker
```bash
php artisan tinker

$user = User::find(1);
$client = Client::find(1);
Gate::allows('view', $client); // returns true/false
```

### Check what authorize() will do
```php
// In controller method
try {
    $this->authorize('view', $model);
    return "Authorized";
} catch (\Illuminate\Auth\Access\AuthorizationException $e) {
    return "Denied: " . $e->getMessage();
}
```

## Response Codes

| Code | Meaning | When |
|------|---------|------|
| 200 | OK | Authorized request succeeded |
| 201 | Created | Resource created successfully |
| 403 | Forbidden | Policy denied the action |
| 404 | Not Found | Resource doesn't exist OR user can't access it |

## Checklist for New Endpoints

- [ ] Add policy method if needed
- [ ] Add `$this->authorize()` call in controller
- [ ] Use `->accessibleTo($user)` for queries
- [ ] Write test for unauthorized access (403)
- [ ] Write test for authorized access (200)
- [ ] Update API documentation

## Common Mistakes to Avoid

❌ **Forgetting to authorize**
```php
public function show(Client $client) {
    return new ClientResource($client); // WRONG!
}
```

✅ **Correct**
```php
public function show(Client $client) {
    $this->authorize('view', $client);
    return new ClientResource($client);
}
```

❌ **Not scoping queries**
```php
public function index() {
    return Client::all(); // Returns ALL clients!
}
```

✅ **Correct**
```php
public function index(Request $request) {
    $this->authorize('viewAny', Client::class);
    return Client::query()
        ->accessibleTo($request->user())
        ->paginate(15);
}
```

❌ **Bypassing policies**
```php
public function forceDelete(Client $client) {
    // Don't do this unless absolutely necessary
    Gate::forUser($admin)->allows('delete', $client);
}
```

## Performance Considerations

### Eager Loading with Authorization
```php
// Load relationships that will be accessed
$clients = Client::query()
    ->accessibleTo($user)
    ->with(['projects', 'activities']) // Eager load
    ->paginate(15);
```

### N+1 Query Prevention
```php
// Good: Load all projects upfront
$accessibleProjectIds = Project::query()
    ->accessibleTo($user)
    ->pluck('id');

// Then use in subquery
$payments = Payment::whereIn('project_id', $accessibleProjectIds)->get();
```

## Rollback Plan (If Needed)

If Phase 1 causes issues in production:

1. **Revert policies** (remove authorize() calls):
```bash
git revert <commit-hash>
```

2. **Or temporarily disable authorization**:
```php
// In policy (NOT RECOMMENDED for production)
public function view(User $user, Client $client): bool
{
    return true; // Temporarily allow all
}
```

3. **Re-deploy previous version**:
```bash
git checkout <previous-stable-tag>
php artisan config:clear
php artisan cache:clear
```

## Support

- Full documentation: [PHASE_1_IMPLEMENTATION_SUMMARY.md](PHASE_1_IMPLEMENTATION_SUMMARY.md)
- Verification script: `./verify-phase1.sh`
- Test suite: `php artisan test --filter=AuthorizationTest`

## Phase 2: Token Management (Completed)

Phase 2 added self-service token management:
- ✅ `POST /api/v1/tokens` - Create tokens without artisan/tinker
- ✅ `GET /api/v1/tokens` - List your tokens
- ✅ `DELETE /api/v1/tokens/{id}` - Revoke tokens
- ✅ Token abilities/scopes support
- ✅ Cross-user isolation (you can only manage your own tokens)
- ✅ Plaintext token only exposed once at creation

### Quick Start: Creating a Token

```bash
# Using an existing token to create a new one
curl -X POST \
  -H "Authorization: Bearer {your-existing-token}" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Zapier Integration"}' \
  https://your-domain.test/api/v1/tokens
```

Response includes plaintext token (save it!):
```json
{
  "data": {
    "id": 5,
    "name": "Zapier Integration",
    "token": "5|AbCdEfGhIjKlMnOpQrStUvWxYz1234567890",
    "abilities": ["*"],
    "created_at": "2026-01-12T10:30:00Z"
  }
}
```

### Use Cases

**Zapier/n8n Integrations:**
```bash
# Create dedicated token for automation
curl -X POST -H "Authorization: Bearer {token}" \
  -d '{"name":"Zapier CRM Sync","abilities":["*"]}' \
  https://your-domain.test/api/v1/tokens

# Use the returned token in Zapier's authentication
```

**CI/CD Pipelines:**
```bash
# Create read-only token for monitoring
curl -X POST -H "Authorization: Bearer {token}" \
  -d '{"name":"CI Status Check","abilities":["projects:read"]}' \
  https://your-domain.test/api/v1/tokens
```

**Temporary Access:**
```bash
# Create token, use it, then revoke
curl -X POST -H "Authorization: Bearer {token}" \
  -d '{"name":"Temporary Script Access"}' \
  https://your-domain.test/api/v1/tokens

# Later, revoke it
curl -X DELETE -H "Authorization: Bearer {token}" \
  https://your-domain.test/api/v1/tokens/5
```

### Security Features

1. **User Isolation:** You can only see and revoke your own tokens
2. **One-time Exposure:** Plaintext token shown only at creation
3. **Revocation:** Revoked tokens immediately stop working
4. **Abilities/Scopes:** Limit token permissions (e.g., read-only)

See [API_DOCUMENTATION.md](API_DOCUMENTATION.md#token-management) for full details.

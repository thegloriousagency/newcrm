# Testing Instructions for Phase 1 Implementation

## Prerequisites

Before running tests, ensure you have:

1. **Composer dependencies installed**:
   ```bash
   composer install
   ```

2. **Environment configured**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Database configured** (SQLite by default):
   ```bash
   touch database/database.sqlite
   php artisan migrate
   ```

## Running Authorization Tests

### Option 1: Run All Authorization Tests
```bash
./vendor/bin/phpunit --filter=AuthorizationTest
```

Expected output: All tests should pass (26 test cases)

### Option 2: Run Individual Test Suites

**Client Authorization Tests:**
```bash
./vendor/bin/phpunit tests/Feature/Api/ClientAuthorizationTest.php
```
Expected: 7 tests, 7 assertions

**Project Authorization Tests:**
```bash
./vendor/bin/phpunit tests/Feature/Api/ProjectAuthorizationTest.php
```
Expected: 6 tests

**Payment Authorization Tests:**
```bash
./vendor/bin/phpunit tests/Feature/Api/PaymentAuthorizationTest.php
```
Expected: 6 tests

**Activity Authorization Tests:**
```bash
./vendor/bin/phpunit tests/Feature/Api/ActivityAuthorizationTest.php
```
Expected: 4 tests

**Financial Report Authorization Tests:**
```bash
./vendor/bin/phpunit tests/Feature/Api/FinancialReportAuthorizationTest.php
```
Expected: 3 tests

### Option 3: Run All Tests (Including Existing)
```bash
./vendor/bin/phpunit
```

This will run all tests in the test suite, including the new authorization tests.

## Understanding Test Results

### ✅ Passing Test Example
```
✓ user can only see their accessible clients in index
✓ user cannot view other users client
✓ user cannot update other users client
```

### ❌ Failing Test Example
If you see failures like:
```
✗ user cannot view other users client
Expected response code 403 but received 200
```

This indicates the authorization is not working correctly. Check:
1. Policy is registered in AuthServiceProvider
2. Controller has `$this->authorize()` call
3. Policy method returns correct boolean

## Common Issues & Solutions

### Issue: "Class ClientPolicy not found"
**Solution:** Run `composer dump-autoload`

### Issue: "Table 'clients' doesn't exist"
**Solution:** Run `php artisan migrate`

### Issue: Tests fail with database errors
**Solution:**
```bash
# Reset test database
php artisan migrate:fresh --env=testing
# Or use in-memory SQLite (already configured in phpunit.xml)
```

### Issue: "Call to undefined method authorize"
**Solution:** Ensure controller extends `App\Http\Controllers\Controller` which includes `AuthorizesRequests` trait

## Test Coverage Analysis

To generate code coverage report:

```bash
./vendor/bin/phpunit --coverage-html coverage --filter=AuthorizationTest
```

Then open `coverage/index.html` in your browser.

Expected coverage for Phase 1 files:
- ✅ ClientPolicy.php: 100%
- ✅ ProjectPolicy.php: 100%
- ✅ PaymentPolicy.php: 100%
- ✅ ActivityPolicy.php: 100%
- ✅ ClientController.php: Authorization methods covered
- ✅ ProjectController.php: Authorization methods covered
- ✅ PaymentController.php: Authorization methods covered
- ✅ ActivityController.php: Filtering logic covered
- ✅ FinancialReportController.php: Scoping covered

## Manual Testing with API Requests

If you prefer to test via API requests:

### 1. Create Two Test Users

```bash
php artisan tinker
```

```php
$userA = User::factory()->create(['email' => 'usera@test.com']);
$userB = User::factory()->create(['email' => 'userb@test.com']);

// Create tokens
$tokenA = $userA->createToken('test')->plainTextToken;
$tokenB = $userB->createToken('test')->plainTextToken;

echo "User A Token: $tokenA\n";
echo "User B Token: $tokenB\n";
```

### 2. Create Test Data

```php
use App\Domain\Client\Models\Client;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;

$clientA = Client::create([
    'name' => 'Client A',
    'type' => ClientType::COMPANY,
    'status' => ClientStatus::ACTIVE,
    'created_by' => $userA->id,
]);

$clientB = Client::create([
    'name' => 'Client B',
    'type' => ClientType::COMPANY,
    'status' => ClientStatus::ACTIVE,
    'created_by' => $userB->id,
]);

echo "Client A ID: {$clientA->id}\n";
echo "Client B ID: {$clientB->id}\n";
```

### 3. Test Cross-User Access (Should Fail)

```bash
# Try to access User B's client with User A's token
curl -X GET "http://localhost:8000/api/v1/clients/{CLIENT_B_ID}" \
  -H "Authorization: Bearer {USER_A_TOKEN}" \
  -H "Accept: application/json"
```

**Expected Response:** 403 Forbidden
```json
{
  "message": "This action is unauthorized."
}
```

### 4. Test Own Access (Should Work)

```bash
# Access User A's client with User A's token
curl -X GET "http://localhost:8000/api/v1/clients/{CLIENT_A_ID}" \
  -H "Authorization: Bearer {USER_A_TOKEN}" \
  -H "Accept: application/json"
```

**Expected Response:** 200 OK with client data

### 5. Test Index Scoping

```bash
# List clients as User A (should only see Client A)
curl -X GET "http://localhost:8000/api/v1/clients" \
  -H "Authorization: Bearer {USER_A_TOKEN}" \
  -H "Accept: application/json"
```

**Expected Response:** 200 OK with only Client A in data array

## Verification Checklist

Use this checklist to verify Phase 1 implementation:

- [ ] All 4 policies exist and are registered
- [ ] All 5 test files exist
- [ ] Run `./verify-phase1.sh` - all checks pass
- [ ] Run `./vendor/bin/phpunit --filter=AuthorizationTest` - all tests pass
- [ ] Manually test: User A cannot access User B's client (403)
- [ ] Manually test: User A can access their own client (200)
- [ ] Manually test: Index only shows user's accessible records
- [ ] Check financial reports only show user's data
- [ ] Check activities only show accessible subjects
- [ ] Verify no breaking changes for authorized users

## Next Steps After Tests Pass

1. ✅ Review implementation summary: [PHASE_1_IMPLEMENTATION_SUMMARY.md](PHASE_1_IMPLEMENTATION_SUMMARY.md)
2. ✅ Review quick reference: [PHASE_1_QUICK_REFERENCE.md](PHASE_1_QUICK_REFERENCE.md)
3. ✅ Commit changes to version control
4. ✅ Deploy to staging environment
5. ✅ Run smoke tests in staging
6. ✅ Deploy to production

## Support

If you encounter issues:
1. Check the test output for specific failures
2. Review the policy logic in `app/Policies/`
3. Verify controller authorization calls
4. Check that queries use `accessibleTo()` scoping
5. Ensure database is migrated and seeded with test data

## Alternative: Pest Testing (If Preferred)

If your project uses Pest instead of PHPUnit:

```bash
./vendor/bin/pest --filter=AuthorizationTest
```

The tests are compatible with both PHPUnit and Pest.

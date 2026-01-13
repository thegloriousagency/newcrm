# Phase 3 & 4 Setup and Testing Guide

## Prerequisites

You mentioned everything is working, so you should have:
- ✅ PHP installed and working
- ✅ Laravel 11.47.0
- ✅ Composer dependencies installed

## Step 1: Run Migrations

Phase 4 added a new `idempotency_keys` table that needs to be migrated:

```bash
php artisan migrate
```

Expected output:
```
Running migrations.
2026_01_16_000001_create_idempotency_keys_table ................. DONE
```

## Step 2: Run Tests

### Phase 3 Tests (Consistency & Standards)

```bash
# Payment pagination tests (7 tests)
php artisan test tests/Feature/Api/PaymentPaginationTest.php

# Tag validation tests (13 tests)
php artisan test tests/Feature/Api/TagValidationTest.php

# Error response tests (11 tests)
php artisan test tests/Feature/Api/ErrorResponseTest.php
```

### Phase 4 Tests (Idempotency)

```bash
# Client idempotency tests (9 tests)
php artisan test tests/Feature/Api/ClientIdempotencyTest.php

# General idempotency tests (11 tests)
php artisan test tests/Feature/Api/IdempotencyTest.php
```

### Run All Tests

```bash
php artisan test
```

## Step 3: Manual Testing

### Test Idempotency with curl

```bash
# 1. Create a user and get a token (using tinker)
php artisan tinker
>>> $user = User::factory()->create(['email' => 'test@example.com']);
>>> $token = $user->createToken('Test Token')->plainTextToken;
>>> echo $token;
# Copy the token

# 2. Test idempotent client creation
IDEMPOTENCY_KEY="client-test-$(uuidgen)"
TOKEN="your-token-here"

# First request
curl -X POST http://localhost:8000/api/v1/clients \
  -H "Authorization: Bearer $TOKEN" \
  -H "Idempotency-Key: $IDEMPOTENCY_KEY" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"Test Client","type":"company","status":"active"}'

# Second request (should return same client, no duplicate)
curl -X POST http://localhost:8000/api/v1/clients \
  -H "Authorization: Bearer $TOKEN" \
  -H "Idempotency-Key: $IDEMPOTENCY_KEY" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"Test Client","type":"company","status":"active"}'

# Third request with different payload (should return 409)
curl -X POST http://localhost:8000/api/v1/clients \
  -H "Authorization: Bearer $TOKEN" \
  -H "Idempotency-Key: $IDEMPOTENCY_KEY" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"Different Client","type":"individual","status":"active"}'
```

### Test Pagination

```bash
# Test default pagination (15 items)
curl -X GET "http://localhost:8000/api/v1/projects/1/payments" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

# Test custom pagination
curl -X GET "http://localhost:8000/api/v1/projects/1/payments?per_page=50" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

# Test max clamp (requests 200, gets 100)
curl -X GET "http://localhost:8000/api/v1/projects/1/payments?per_page=200" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

### Test Standardized Error Responses

```bash
# Test 401 Unauthenticated
curl -X GET http://localhost:8000/api/v1/clients \
  -H "Accept: application/json"
# Should return: {"code":"AUTH_UNAUTHENTICATED","status":401}

# Test 422 Validation Error
curl -X POST http://localhost:8000/api/v1/clients \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{}'
# Should return: {"code":"VALIDATION_FAILED","status":422}

# Test 404 Not Found
curl -X GET http://localhost:8000/api/v1/clients/99999 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
# Should return: {"code":"RESOURCE_NOT_FOUND","status":404}
```

## Step 4: Verify Routes

Check that idempotency middleware is applied:

```bash
php artisan route:list --path=clients
```

Should show:
```
POST  api/v1/clients ........... clients.store › Api\V1\ClientController@store › idempotency
```

## Step 5: Database Verification

Check that idempotency keys are being stored:

```bash
php artisan tinker
>>> DB::table('idempotency_keys')->count();
>>> DB::table('idempotency_keys')->latest()->first();
```

## Troubleshooting

### Issue: "Table 'idempotency_keys' doesn't exist"
**Solution:**
```bash
php artisan migrate
```

### Issue: Tests fail with "Class IdempotencyMiddleware not found"
**Solution:**
```bash
composer dump-autoload
```

### Issue: "SQLSTATE[HY000]: General error: 1 no such table"
**Solution:**
```bash
# Reset test database
php artisan migrate:fresh --env=testing
```

### Issue: Idempotency not working
**Solution:**
1. Check middleware is registered in `bootstrap/app.php`
2. Verify routes have `->middleware('idempotency')`
3. Check you're sending `Idempotency-Key` header
4. Verify key is 10-255 characters

## Quick Verification Checklist

- [ ] Migrations ran successfully
- [ ] All Phase 3 tests pass (31 tests)
- [ ] All Phase 4 tests pass (20 tests)
- [ ] Manual idempotency test works (no duplicates)
- [ ] Pagination works with custom per_page
- [ ] Error responses have standardized format
- [ ] Idempotency keys stored in database

## What Was Implemented

### Phase 3: Consistency & Standards
- ✅ Payment pagination with per_page support (min 1, max 100)
- ✅ Tag validation moved to FormRequest classes
- ✅ Standardized error responses with error codes
- ✅ 31 comprehensive tests

### Phase 4: Idempotency Support
- ✅ Idempotency middleware for POST requests
- ✅ Database-backed key storage (no Redis required)
- ✅ 24-hour key expiration
- ✅ Conflict detection (409 on key reuse)
- ✅ Applied to: Clients, Projects, Payments, Tasks, Tokens
- ✅ 20 comprehensive tests

## Next Steps

Once everything is verified:
1. Review implementation summaries:
   - [PHASE_3_IMPLEMENTATION_SUMMARY.md](PHASE_3_IMPLEMENTATION_SUMMARY.md)
   - [PHASE_4_IMPLEMENTATION_SUMMARY.md](PHASE_4_IMPLEMENTATION_SUMMARY.md)
2. Deploy to staging environment
3. Update Zapier/n8n workflows with idempotency keys
4. Setup scheduled cleanup for expired keys
5. Consider Phase 5: Webhooks (optional)

## Support

If you encounter any issues, the implementation files are:
- Phase 3: PaymentController, TagController, bootstrap/app.php
- Phase 4: IdempotencyMiddleware, IdempotencyKey model, routes/api.php

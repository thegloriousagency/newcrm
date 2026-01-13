# CRM API v1 Error Codes Reference

This document provides a comprehensive reference for all error codes returned by the CRM API v1, matching Phase 3 standardized error response format.

## Error Response Format

All error responses follow this structure:

```json
{
  "message": "Human-readable error message",
  "errors": {},
  "code": "ERROR_CODE",
  "status": 400
}
```

## Authentication Errors (4xx)

### `AUTH_UNAUTHENTICATED` (401)
**HTTP Status:** 401 Unauthorized

**Description:** Missing or invalid authentication token.

**When it occurs:**
- No `Authorization` header provided
- Invalid or expired bearer token
- Token format is incorrect

**Example Response:**
```json
{
  "message": "Unauthenticated.",
  "errors": {},
  "code": "AUTH_UNAUTHENTICATED",
  "status": 401
}
```

**Resolution:**
- Include valid `Authorization: Bearer {token}` header
- Generate new token via `POST /api/v1/tokens`
- Ensure token has required abilities

### `AUTH_FORBIDDEN` (403)
**HTTP Status:** 403 Forbidden

**Description:** Authenticated but insufficient permissions to access resource.

**When it occurs:**
- Accessing another user's client/project/task
- Insufficient token abilities
- Policy denies access to resource

**Example Response:**
```json
{
  "message": "This action is unauthorized.",
  "errors": {},
  "code": "AUTH_FORBIDDEN",
  "status": 403
}
```

**Resolution:**
- Ensure token has appropriate abilities
- Access only your own resources
- Check user permissions

## Resource Errors (4xx)

### `RESOURCE_NOT_FOUND` (404)
**HTTP Status:** 404 Not Found

**Description:** Requested resource does not exist or inaccessible.

**When it occurs:**
- Resource ID doesn't exist
- Route doesn't exist
- Resource belongs to another user

**Example Response:**
```json
{
  "message": "Client not found.",
  "errors": {},
  "code": "RESOURCE_NOT_FOUND",
  "status": 404
}
```

**Resolution:**
- Verify resource ID exists
- Check resource permissions
- Use valid API routes

### `VALIDATION_FAILED` (422)
**HTTP Status:** 422 Unprocessable Entity

**Description:** Request data failed validation rules.

**When it occurs:**
- Required fields missing
- Invalid data format
- Business rule violations
- Unique constraint violations

**Example Response:**
```json
{
  "message": "The name field is required.",
  "errors": {
    "name": ["The name field is required."],
    "email": ["The email must be a valid email address."]
  },
  "code": "VALIDATION_FAILED",
  "status": 422
}
```

**Resolution:**
- Check `errors` object for specific validation failures
- Provide all required fields
- Use correct data formats

## Rate Limiting Errors (4xx)

### `RATE_LIMITED` (429)
**HTTP Status:** 429 Too Many Requests

**Description:** Rate limit exceeded for the requesting user/IP.

**When it occurs:**
- Exceeding reports endpoint limit (60/minute)
- Exceeding bulk operations limit (10/minute)
- Exceeding import operations limit (10/minute)

**Example Response:**
```json
{
  "message": "Too many requests. Please try again later.",
  "errors": {},
  "code": "RATE_LIMITED",
  "status": 429
}
```

**Resolution:**
- Implement exponential backoff in client applications
- Reduce request frequency
- Batch operations where possible
- Check specific endpoint rate limits

### `RATE_LIMITED_REPORTS` (429)
**HTTP Status:** 429 Too Many Requests

**Description:** Rate limit exceeded specifically for report endpoints.

**When it occurs:**
- Exceeding report endpoint thresholds
- Too many concurrent report requests

**Affected Endpoints:**
- `GET /reports/summary`
- `GET /reports/financials/monthly`
- `GET /reports/financials/outstanding`
- `GET /reports/financials/summary`
- `GET /reports/financials/by-client`
- `GET /reports/tasks/completion-rate`

**Resolution:**
- Cache report responses client-side
- Use longer refresh intervals
- Implement pagination for large datasets

## Server Errors (5xx)

### `SERVER_ERROR` (500)
**HTTP Status:** 500 Internal Server Error

**Description:** Unexpected server-side error.

**When it occurs:**
- Database connection issues
- Unhandled exceptions
- Third-party service failures
- System resource constraints

**Example Response (Production):**
```json
{
  "message": "Something went wrong.",
  "errors": {},
  "code": "SERVER_ERROR",
  "status": 500
}
```

**Example Response (Development):**
```json
{
  "message": "SQLSTATE[HY000] [2002] Connection refused",
  "errors": {},
  "code": "SERVER_ERROR",
  "status": 500,
  "debug": {
    "file": "/app/vendor/laravel/framework/src/Illuminate/Database/Connectors/Connector.php",
    "line": 70
  }
}
```

**Resolution:**
- Retry request with exponential backoff
- Check API status page if available
- Report issue to API maintainers

## Webhook-Specific Errors

### `WEBHOOK_VALIDATION_FAILED` (422)
**HTTP Status:** 422 Unprocessable Entity

**Description:** Webhook creation/update validation failed.

**When it occurs:**
- Invalid webhook URL format
- Non-HTTPS URL provided
- Invalid events array
- Empty events array
- Missing required fields

**Example Response:**
```json
{
  "message": "The url format is invalid.",
  "errors": {
    "url": ["The url format is invalid.", "The url must start with https://"],
    "events": ["The events must be an array.", "At least one event must be selected."]
  },
  "code": "WEBHOOK_VALIDATION_FAILED",
  "status": 422
}
```

**Resolution:**
- Use valid HTTPS URL
- Provide at least one valid event
- Use correct event names from available options

### `WEBHOOK_SIGNATURE_INVALID` (401)
**HTTP Status:** 401 Unauthorized

**Description:** Webhook signature verification failed.

**When it occurs:**
- Receiving webhook with invalid HMAC signature
- Signature header missing or malformed
- Timestamp outside acceptable range
- Payload tampering detected

**Resolution (for webhook recipients):**
- Verify `X-Webhook-Signature` header
- Check `X-Webhook-Timestamp` is recent
- Reprocess signature verification
- Ensure correct secret key is used

## Bulk Operation Errors

### `BULK_OPERATION_FAILED` (422)
**HTTP Status:** 422 Unprocessable Entity

**Description:** Bulk operation contained invalid items.

**When it occurs:**
- Items array exceeds maximum size (100)
- Individual item validation failures
- Mixed authorization results

**Example Response:**
```json
{
  "message": "Some items failed to process.",
  "errors": {},
  "code": "BULK_OPERATION_FAILED",
  "status": 422,
  "counts": {
    "updated": 2,
    "failed": 1
  },
  "failed_items": [
    {
      "id": 3,
      "error": "Not authorized to update this task."
    }
  ]
}
```

**Resolution:**
- Check `failed_items` array for details
- Verify authorization for all items
- Reduce batch size if needed
- Retry failed items individually

## Idempotency Errors

### `IDEMPOTENCY_KEY_REQUIRED` (400)
**HTTP Status:** 400 Bad Request

**Description:** Missing required Idempotency-Key header for idempotent endpoints.

**When it occurs:**
- POST request to idempotent endpoint without header
- Empty or malformed Idempotency-Key

**Affected Endpoints:**
- `POST /clients`
- `POST /projects`
- `POST /projects/{project}/payments`
- `POST /tasks`

**Resolution:**
- Include `Idempotency-Key` header with unique value
- Use UUID or timestamp-based unique keys
- Reuse same key for retry attempts

## Client-Specific Error Handling

### JavaScript/Node.js Example

```javascript
class CRMAPIError extends Error {
  constructor(response) {
    super(response.message);
    this.name = 'CRMAPIError';
    this.code = response.code;
    this.status = response.status;
    this.errors = response.errors;
  }
}

async function apiRequest(endpoint, options = {}) {
  const response = await fetch(`${BASE_URL}${endpoint}`, {
    headers: {
      'Authorization': `Bearer ${API_TOKEN}`,
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      ...options.headers,
    },
    ...options,
  });

  if (!response.ok) {
    const errorData = await response.json();
    throw new CRMAPIError(errorData);
  }

  return response.json();
}

// Usage with error handling
try {
  const result = await apiRequest('/clients/123');
} catch (error) {
  if (error instanceof CRMAPIError) {
    switch (error.code) {
      case 'AUTH_UNAUTHENTICATED':
        // Redirect to login or refresh token
        break;
      case 'AUTH_FORBIDDEN':
        // Show access denied message
        break;
      case 'VALIDATION_FAILED':
        // Display validation errors to user
        console.log('Validation errors:', error.errors);
        break;
      case 'RATE_LIMITED':
        // Implement exponential backoff
        await new Promise(resolve => setTimeout(resolve, 1000));
        break;
      default:
        // Handle unexpected errors
        console.error('API Error:', error);
    }
  }
}
```

### PHP/Laravel Example

```php
class CRMAPIException extends Exception
{
    public $code;
    public $errors;
    public $status;

    public function __construct(array $response)
    {
        parent::__construct($response['message'] ?? 'API Error');
        $this->code = $response['code'];
        $this->errors = $response['errors'] ?? [];
        $this->status = $response['status'];
    }
}

class CRMAPIClient
{
    public function request(string $method, string $endpoint, array $data = [])
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->{$method}("{$this->baseUrl}{$endpoint}", $data);

        if ($response->failed()) {
            $errorData = $response->json();
            throw new CRMAPIException($errorData);
        }

        return $response->json();
    }

    public function handleException(CRMAPIException $e)
    {
        switch ($e->code) {
            case 'AUTH_UNAUTHENTICATED':
                // Redirect to login or refresh token
                Auth::logout();
                return redirect('/login');
                
            case 'VALIDATION_FAILED':
                // Return validation errors to form
                return back()->withErrors($e->errors);
                
            case 'RATE_LIMITED':
                // Implement retry logic
                sleep(1);
                return $this->retryRequest();
                
            default:
                // Log and show generic error
                Log::error('CRM API Error', [
                    'code' => $e->code,
                    'message' => $e->getMessage(),
                    'status' => $e->status
                ]);
                
                session()->flash('error', 'An unexpected error occurred');
                return back();
        }
    }
}
```

## Testing Error Responses

### Error Response Test Suite

```php
// tests/Feature/Api/ErrorResponseTest.php

/** @test */
public function it_returns_correct_error_format_for_unauthenticated_requests()
{
    $response = $this->getJson('/api/v1/user');

    $response->assertUnauthorized();
    $response->assertJsonStructure([
        'message',
        'errors',
        'code',
        'status'
    ]);
    $response->assertJson([
        'code' => 'AUTH_UNAUTHENTICATED',
        'status' => 401
    ]);
}

/** @test */
public function it_returns_forbidden_error_for_unauthorized_resource_access()
{
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherClient = Client::factory()->create(['created_by' => $otherUser->id]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson("/api/v1/clients/{$otherClient->id}");

    $response->assertForbidden();
    $response->assertJson([
        'code' => 'AUTH_FORBIDDEN',
        'status' => 403
    ]);
}
```

## Best Practices for Error Handling

1. **Always check status codes** - Don't rely solely on response body
2. **Implement retry logic** for rate limiting and transient errors
3. **Log unexpected errors** for debugging and monitoring
4. **Display user-friendly messages** while maintaining technical details for developers
5. **Handle network connectivity** issues gracefully
6. **Validate client-side** to minimize validation errors
7. **Use exponential backoff** for retry mechanisms

## Response Headers for Errors

Error responses include the following headers:

- `Content-Type: application/json`
- `X-Request-ID: unique-request-identifier` (for debugging)
- `Retry-After: 60` (for rate limiting errors)

## Monitoring and Alerts

Monitor for the following error patterns:

- **High AUTH_UNAUTHENTICATED rates**: May indicate token expiration issues
- **High RATE_LIMITED rates**: May indicate aggressive client behavior
- **High VALIDATION_FAILED rates**: May indicate client-side validation issues
- **Increased SERVER_ERROR rates**: May indicate system health issues

This comprehensive error codes reference ensures consistent error handling across all CRM API v1 client implementations.
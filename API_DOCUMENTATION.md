# CRM API v1 Documentation

## Base URL
- `https://your-domain.test/api/v1`

## Authentication
- Use Sanctum bearer tokens.
- Generate token via API (recommended for automations):
  - `POST /api/v1/tokens` (see Token Management section)
- Or generate via command line:
  - `php artisan api:generate-token admin@crm.test`
- Send header:
  - `Authorization: Bearer {token}`
  - `Accept: application/json`

## Response Format

### Successful Responses
Successful resource responses use JSON API resources with Laravel's default `data` wrapper.

Example success:
```json
{
  "data": {
    "id": 1,
    "name": "Acme Corp",
    "status": "active"
  }
}
```

### Error Responses (Phase 3: Standardized)
All error responses follow a consistent format:

```json
{
  "message": "Human-readable error message",
  "errors": {},
  "code": "ERROR_CODE",
  "status": 400
}
```

**Error Codes:**
- `AUTH_UNAUTHENTICATED` (401): Missing or invalid bearer token
- `AUTH_FORBIDDEN` (403): Authorization policy denied access
- `RESOURCE_NOT_FOUND` (404): Resource doesn't exist
- `VALIDATION_FAILED` (422): Request validation failed
- `RATE_LIMITED` (429): Too many requests
- `SERVER_ERROR` (500): Internal server error

Example validation error (422):
```json
{
  "message": "The name field is required.",
  "errors": {
    "name": ["The name field is required."]
  },
  "code": "VALIDATION_FAILED",
  "status": 422
}
```

Example authorization error (403):
```json
{
  "message": "This action is unauthorized.",
  "errors": {},
  "code": "AUTH_FORBIDDEN",
  "status": 403
}
```

## Common Query Parameters
- `include`: comma-separated relationships (e.g. `?include=projects,activities`)
- `search`: free-text search (name/email for clients, name/description/code for projects)
- `status`, `type`, `priority`, `client_id`, `project_manager_id`: filters per endpoint
- `sort`: field name (default `created_at`)
- `order`: `asc` or `desc` (default `desc`)
- `per_page`: pagination size (default 15, min 1, max 100) - **Phase 3: Standardized**

## Health Check
- `GET /health`
  - Public
  - Response: `{ "status": "ok" }`

## Authenticated Endpoints

### User
- `GET /user`
  - Returns current user

### Token Management
Manage API tokens for automation and third-party integrations (Zapier, n8n, etc.)

- `POST /tokens`
  - Create a new API token
  - **Important:** Plaintext token is only shown once at creation
  - Body:
    - `name` (required, string, max 255): Token name/description
    - `abilities` (optional, array of strings): Token scopes, defaults to `['*']` (all permissions)
  - Response: `201 Created`
    ```json
    {
      "data": {
        "id": 1,
        "name": "Zapier Integration",
        "token": "1|AbCdEfGhIjKlMnOpQrStUvWxYz1234567890",
        "abilities": ["*"],
        "created_at": "2026-01-12T10:30:00Z"
      }
    }
    ```
  - **Security:** Save the `token` value immediately - it cannot be retrieved again

- `GET /tokens`
  - List all your tokens
  - Response: `200 OK`
    ```json
    {
      "data": [
        {
          "id": 1,
          "name": "Zapier Integration",
          "abilities": ["*"],
          "last_used_at": "2026-01-12T10:30:00Z",
          "created_at": "2026-01-12T09:00:00Z"
        }
      ]
    }
    ```
  - **Note:** Plaintext tokens are never included in listings

- `DELETE /tokens/{id}`
  - Revoke a token (cannot be undone)
  - Response: `200 OK`
    ```json
    {
      "success": true,
      "message": "Token revoked successfully."
    }
    ```
  - **Security:** You can only revoke your own tokens

Example - Create token for Zapier:
```bash
curl -X POST \
  -H "Authorization: Bearer {your-existing-token}" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Zapier Integration","abilities":["*"]}' \
  https://your-domain.test/api/v1/tokens
```

Example - Create token with limited scopes:
```bash
curl -X POST \
  -H "Authorization: Bearer {your-existing-token}" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Read-Only Integration","abilities":["clients:read","projects:read"]}' \
  https://your-domain.test/api/v1/tokens
```

Example - Revoke token:
```bash
curl -X DELETE \
  -H "Authorization: Bearer {your-existing-token}" \
  -H "Accept: application/json" \
  https://your-domain.test/api/v1/tokens/1
```

### Clients
- `GET /clients`
  - Filters: `status`, `type`, `search`
  - Includes: `projects,activities,tags,creator,updater`
- `POST /clients`
  - Body: `name` (required), `email`, `type`, `status`, `phone`, `website`, `address`, `city`, `state`, `postal_code`, `country`, `notes`, `metadata`
- `GET /clients/{client}`
  - Optional `include`
- `PUT /clients/{client}`
- `DELETE /clients/{client}`
- `POST /clients/{id}/restore`
- `GET /clients/{client}/projects`
  - Filters: `status`
- `GET /clients/{client}/activities`

Example create:
```bash
curl -X POST \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Acme Corp","type":"company","status":"active"}' \
  https://your-domain.test/api/v1/clients
```

### Projects
- `GET /projects`
  - Filters: `status`, `priority`, `client_id`, `project_manager_id`, `search`
  - Includes: `client,team,projectManager,activities,tags,creator,updater`
- `POST /projects`
  - Body: `client_id` (required), `name` (required), `status`, `priority`, `start_date`, `end_date`, `deadline`, `budget`, `actual_cost`, `currency`, `project_manager_id`, `description`, `notes`, `metadata`
- `GET /projects/{project}`
- `PUT /projects/{project}`
- `DELETE /projects/{project}`
- `POST /projects/{id}/restore`
- `PUT /projects/{project}/status`
  - Body: `status`
- `POST /projects/{project}/team`
  - Body: `user_id` (required), `role` (`member|lead|observer`)
- `DELETE /projects/{project}/team/{user}`
- `GET /projects/{project}/activities`

### Payments
- `GET /projects/{project}/payments`
  - **Phase 3: Supports pagination** with `?per_page` (default 15, min 1, max 100)
  - Ordered by `payment_date` descending (newest first)
  - Includes: `receivedBy`
- `POST /projects/{project}/payments`
  - Body: `amount` (required), `payment_date` (required), `payment_method`, `reference_number`, `notes`, `received_by`
- `GET /payments/{payment}`
- `PUT /payments/{payment}`
- `DELETE /payments/{payment}`

Example - Get payments with custom pagination:
```bash
curl -X GET \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json" \
  https://your-domain.test/api/v1/projects/1/payments?per_page=50
```

### Activities (read-only)
- `GET /activities`
  - Filters: `subject_type`, `subject_id`, `type`, `causer_id`, `from`, `to`
- `GET /activities/{activity}`

### Tags
- `GET /tags`
  - Filters: `type`, `search`
  - Supports: `sort` (name, created_at, updated_at), `order` (asc/desc), `per_page`
- `POST /tags`
  - Body: `name` (required, unique, max 255), `type` (optional, max 255), `color` (optional, max 20)
  - **Phase 3: Validation moved to FormRequest**
- `GET /tags/{tag}`
- `PUT /tags/{tag}`
  - Body: `name` (required, unique excluding self), `type`, `color`
  - **Phase 3: Validation moved to FormRequest**
- `DELETE /tags/{tag}`

### Webhooks (Phase 5)
Manage webhook subscriptions to receive real-time HTTP callbacks when events occur in your account.

**Available Events:**
- `client.created`, `client.updated`, `client.deleted`
- `project.created`, `project.status_changed`, `project.completed`
- `task.created`, `task.completed`, `task.overdue`
- `payment.received`, `payment.deleted`

#### List Webhooks
```
GET /webhooks
```

Response:
```json
{
  "data": [
    {
      "id": 1,
      "url": "https://example.com/webhook",
      "events": ["client.created", "payment.received"],
      "active": true,
      "last_triggered_at": "2026-01-17T10:30:00Z",
      "failed_attempts": 0,
      "created_at": "2026-01-15T12:00:00Z"
    }
  ]
}
```

#### Create Webhook
```
POST /webhooks
```

Body:
- `url` (required, string, HTTPS only): Webhook endpoint URL
- `events` (required, array of strings, min 1): Events to subscribe to
- `active` (optional, boolean, default true): Whether webhook is active

Example:
```bash
curl -X POST \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"url":"https://example.com/webhook","events":["client.created","payment.received"]}' \
  https://your-domain.test/api/v1/webhooks
```

Response (201 Created):
```json
{
  "data": {
    "id": 1,
    "url": "https://example.com/webhook",
    "events": ["client.created", "payment.received"],
    "active": true,
    "secret": "abc123...xyz789",
    "failed_attempts": 0,
    "created_at": "2026-01-17T10:30:00Z"
  }
}
```

**Important:** The `secret` field is only returned once during creation. Store it securely to verify webhook signatures.

#### Show Webhook
```
GET /webhooks/{id}
```

#### Update Webhook
```
PUT /webhooks/{id}
```

Body: Same as create, all fields optional

#### Delete Webhook
```
DELETE /webhooks/{id}
```

Response:
```json
{
  "success": true,
  "message": "Webhook deleted successfully."
}
```

#### View Delivery Logs
```
GET /webhooks/{id}/deliveries
GET /webhooks/{id}/deliveries?success=true
GET /webhooks/{id}/deliveries?success=false
```

Response:
```json
{
  "data": [
    {
      "id": 1,
      "webhook_id": 1,
      "event": "client.created",
      "payload": {...},
      "response_code": 200,
      "response_body": "OK",
      "success": true,
      "attempted_at": "2026-01-17T10:30:00Z"
    }
  ],
  "links": {...},
  "meta": {...}
}
```

#### Webhook Delivery Format

When an event occurs, the CRM will send a POST request to your webhook URL with:

**Headers:**
- `Content-Type: application/json`
- `X-Webhook-Event: event.name` (e.g., "client.created")
- `X-Webhook-Timestamp: 1705492800` (Unix timestamp)
- `X-Webhook-Signature: abc123...` (HMAC-SHA256 signature)
- `User-Agent: CRM-Webhook/1.0`

**Payload:**
```json
{
  "event": "client.created",
  "occurred_at": "2026-01-17T10:30:00Z",
  "resource_type": "Client",
  "resource_id": 123,
  "data": {
    "id": 123,
    "name": "Acme Corp",
    "email": "contact@acme.com",
    ...
  }
}
```

#### Signature Verification

Verify the webhook signature to ensure authenticity:

**PHP Example:**
```php
$signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'];
$timestamp = $_SERVER['HTTP_X_WEBHOOK_TIMESTAMP'];
$payload = file_get_contents('php://input');

$expectedSignature = hash_hmac('sha256', $timestamp . '.' . $payload, $webhookSecret);

if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(401);
    exit('Invalid signature');
}

// Signature valid, process webhook
```

**Node.js Example:**
```javascript
const crypto = require('crypto');

const signature = req.headers['x-webhook-signature'];
const timestamp = req.headers['x-webhook-timestamp'];
const payload = JSON.stringify(req.body);

const expectedSignature = crypto
  .createHmac('sha256', webhookSecret)
  .update(timestamp + '.' + payload)
  .digest('hex');

if (signature !== expectedSignature) {
  res.status(401).send('Invalid signature');
  return;
}

// Signature valid, process webhook
```

#### Retry Logic

- **Attempts:** 3 total attempts
- **Backoff:** 60s, 300s, 900s (1 min, 5 min, 15 min)
- **Auto-deactivation:** After 10 consecutive failures
- **Success criteria:** HTTP 2xx response code

#### Security Requirements

- **HTTPS Only:** HTTP URLs are rejected at validation
- **Signature Verification:** Always verify `X-Webhook-Signature` header
- **Replay Protection:** Check `X-Webhook-Timestamp` is recent (within 5 minutes)
- **Secret Storage:** Store webhook secret securely (encrypted database, secrets manager)

See [PHASE_5_IMPLEMENTATION_SUMMARY.md](PHASE_5_IMPLEMENTATION_SUMMARY.md) for comprehensive webhook documentation.

## Status Codes (Phase 3: Standardized)

All error responses include `code` and `status` fields for programmatic handling.

- `200` OK - Request successful
- `201` Created - Resource created successfully
- `401` Unauthorized (`AUTH_UNAUTHENTICATED`) - Missing or invalid bearer token
- `403` Forbidden (`AUTH_FORBIDDEN`) - Authorization policy denied access
- `404` Not Found (`RESOURCE_NOT_FOUND`) - Resource doesn't exist or route not found
- `422` Validation Error (`VALIDATION_FAILED`) - Request validation failed
- `429` Rate Limited (`RATE_LIMITED`) - Too many requests (60 requests/min per user)
- `500` Server Error (`SERVER_ERROR`) - Internal server error (production only)

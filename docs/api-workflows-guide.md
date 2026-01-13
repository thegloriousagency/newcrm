# CRM API v1 - Workflows and Automation Guide

This guide provides practical workflows and curl examples for common automation scenarios using the CRM API v1.

## Authentication Workflow

### 1. Create Authentication Token

```bash
# Generate API token for automation
curl -X POST http://localhost:8000/api/v1/tokens \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Automation Script",
    "abilities": ["*"]
  }'

# Save the token value - it won't be shown again!
export API_TOKEN="1|your_token_here"
```

### 2. Test Authentication

```bash
# Verify token works by fetching current user
curl -X GET http://localhost:8000/api/v1/user \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"
```

## Client Management Workflow

### 3. Create Client with Idempotency

```bash
# Create client with idempotency to prevent duplicates
IDEMPOTENCY_KEY=$(uuidgen)
curl -X POST http://localhost:8000/api/v1/clients \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -H "Idempotency-Key: $IDEMPOTENCY_KEY" \
  -d '{
    "name": "Acme Corporation",
    "email": "contact@acme.com",
    "type": "company",
    "status": "active",
    "phone": "+1-555-0123",
    "website": "https://acme.com",
    "address": "123 Main St",
    "city": "Anytown",
    "state": "CA",
    "postal_code": "12345",
    "country": "USA",
    "notes": "Premium client from referral"
  }'
```

### 4. Search and Filter Clients

```bash
# Search clients by name/email with filtering
curl -X GET "http://localhost:8000/api/v1/clients?search=acme&status=active&type=company&per_page=50" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Get client details with related projects and activities
curl -X GET "http://localhost:8000/api/v1/clients/1?include=projects,activities" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"
```

### 5. Bulk Import Clients

```bash
# Import multiple clients at once (rate limited to 10/min)
curl -X POST http://localhost:8000/api/v1/clients/import \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -d '{
    "clients": [
      {
        "name": "Client A",
        "email": "client.a@example.com",
        "type": "company",
        "status": "active"
      },
      {
        "name": "Client B", 
        "email": "client.b@example.com",
        "type": "individual",
        "status": "pending"
      }
    ]
  }'
```

## Project Management Workflow

### 6. Create Project for Client

```bash
IDEMPOTENCY_KEY=$(uuidgen)
curl -X POST http://localhost:8000/api/v1/projects \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -H "Idempotency-Key: $IDEMPOTENCY_KEY" \
  -d '{
    "client_id": 1,
    "name": "Website Redesign",
    "status": "planning",
    "priority": "high",
    "start_date": "2026-02-01",
    "deadline": "2026-04-01",
    "budget": 15000.00,
    "description": "Complete website redesign with new features and responsive design",
    "notes": "Client approved budget, awaiting contract signature"
  }'
```

### 7. Get Project Tasks and Status

```bash
# List all tasks for a project
curl -X GET "http://localhost:8000/api/v1/projects/1/tasks?status=todo&per_page=100" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Update project status
curl -X PUT http://localhost:8000/api/v1/projects/1/status \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -d '{"status": "in_progress"}'
```

### 8. Bulk Project Status Update

```bash
# Update multiple project statuses at once
curl -X POST http://localhost:8000/api/v1/projects/bulk-status \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -d '{
    "items": [
      {"id": 1, "status": "in_progress"},
      {"id": 2, "status": "completed"},
      {"id": 3, "status": "on_hold"}
    ]
  }'
```

## Task Management Workflow

### 9. Create Task with Due Date

```bash
IDEMPOTENCY_KEY=$(uuidgen)
curl -X POST http://localhost:8000/api/v1/tasks \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -H "Idempotency-Key: $IDEMPOTENCY_KEY" \
  -d '{
    "title": "Setup client kickoff meeting",
    "description": "Coordinate with client stakeholders to schedule project kickoff meeting",
    "status": "todo",
    "priority": "high",
    "due_date": "2026-01-20",
    "project_id": 1
  }'
```

### 10. Get Task Views for Dashboard

```bash
# Get inbox tasks (today + overdue + no due date)
curl -X GET http://localhost:8000/api/v1/tasks/views/inbox \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Get today's tasks
curl -X GET http://localhost:8000/api/v1/tasks/views/today \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Get upcoming tasks (next 7 days)
curl -X GET http://localhost:8000/api/v1/tasks/views/upcoming \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"
```

### 11. Bulk Task Operations

```bash
# Bulk complete tasks
curl -X POST http://localhost:8000/api/v1/tasks/bulk-complete \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -d '{"ids": [1, 2, 3, 4, 5]}'

# Bulk update task properties
curl -X POST http://localhost:8000/api/v1/tasks/bulk-update \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -d '{
    "items": [
      {"id": 1, "priority": "high"},
      {"id": 2, "status": "in_progress"},
      {"id": 3, "due_date": "2026-02-01"}
    ]
  }'
```

## Payment Management Workflow

### 12. Record Payment

```bash
IDEMPOTENCY_KEY=$(uuidgen)
curl -X POST http://localhost:8000/api/v1/projects/1/payments \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -H "Idempotency-Key: $IDEMPOTENCY_KEY" \
  -d '{
    "amount": 5000.00,
    "payment_date": "2026-01-15",
    "payment_method": "bank_transfer",
    "reference_number": "INV-2026-001",
    "notes": "Initial deposit for project kickoff"
  }'
```

### 13. Get Client Payment History

```bash
# List all payments for a client
curl -X GET "http://localhost:8000/api/v1/clients/1/payments?per_page=100" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Get payment details
curl -X GET http://localhost:8000/api/v1/payments/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"
```

## Webhook Automation Workflow

### 14. Setup Webhook for Automation

```bash
# Create webhook for real-time notifications
curl -X POST http://localhost:8000/api/v1/webhooks \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN" \
  -d '{
    "url": "https://your-automation-service.com/webhooks/crm",
    "events": [
      "client.created",
      "project.created", 
      "payment.received",
      "task.completed"
    ],
    "active": true
  }'

# Save the SECRET from the response immediately!
# It will not be shown again.
```

### 15. Monitor Webhook Deliveries

```bash
# List all webhooks
curl -X GET http://localhost:8000/api/v1/webhooks \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# View delivery logs for a webhook
curl -X GET "http://localhost:8000/api/v1/webhooks/1/deliveries?success=false" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"
```

## Reports and Analytics Workflow

### 16. Generate Financial Reports

```bash
# Get overall financial summary
curl -X GET http://localhost:8000/api/v1/reports/summary \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Get monthly financial breakdown
curl -X GET "http://localhost:8000/api/v1/reports/financials/monthly?year=2026" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Get financials by client
curl -X GET http://localhost:8000/api/v1/reports/financials/by-client \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"
```

### 17. Productivity Reports

```bash
# Task completion rate analytics
curl -X GET http://localhost:8000/api/v1/reports/tasks/completion-rate \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Outstanding balances report
curl -X GET http://localhost:8000/api/v1/reports/financials/outstanding \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"
```

## Advanced Features

### 18. Using Includes for Efficient Queries

```bash
# Get client with projects and recent activities
curl -X GET "http://localhost:8000/api/v1/clients/1?include=projects,activities,tags" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Get project with team and tasks
curl -X GET "http://localhost:8000/api/v1/projects/1?include=team,tasks,activities" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"
```

### 19. Sorting and Pagination

```bash
# Sort clients by creation date (newest first)
curl -X GET "http://localhost:8000/api/v1/clients?sort=created_at&order=desc&per_page=50" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"

# Sort tasks by due date (oldest first)
curl -X GET "http://localhost:8000/api/v1/tasks?sort=due_date&order=asc&per_page=100" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $API_TOKEN"
```

## Error Handling Examples

### 20. Handle API Errors Gracefully

```bash
#!/bin/bash

# Function to make API call with error handling
api_call() {
    local method=$1
    local endpoint=$2
    local data=$3
    
    response=$(curl -s -w "%{http_code}" -X "$method" "http://localhost:8000/api/v1/$endpoint" \
        -H "Content-Type: application/json" \
        -H "Accept: application/json" \
        -H "Authorization: Bearer $API_TOKEN" \
        -d "$data")
    
    http_code=${response: -3}
    body=${response:0:${#response}-3}
    
    case $http_code in
        200|201|204)
            echo "Success: $body"
            ;;
        401)
            echo "Error: Authentication failed - check your token"
            exit 1
            ;;
        403)
            echo "Error: Access denied - insufficient permissions"
            ;;
        422)
            echo "Error: Validation failed - check your input data"
            echo "Details: $body"
            ;;
        429)
            echo "Error: Rate limit exceeded - wait before retrying"
            ;;
        *)
            echo "Error: HTTP $http_code - $body"
            ;;
    esac
}

# Usage example
api_call "POST" "clients" '{"name": "Test Client"}'
```

## Environment Setup Script

### 21. Complete Automation Setup

```bash
#!/bin/bash

# CRM API Automation Setup Script
set -e

# Configuration
BASE_URL="http://localhost:8000/api/v1"
TOKEN_NAME="Automation Script $(date +%Y%m%d_%H%M%S)"

# Generate unique idempotency key function
gen_idempotency_key() {
    echo "$(date +%s)_$(uuidgen)"
}

# Create API token
echo "Creating API token..."
TOKEN_RESPONSE=$(curl -s -X POST "$BASE_URL/tokens" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d "{\"name\": \"$TOKEN_NAME\", \"abilities\": [\"*\"]}")

# Extract token from response
API_TOKEN=$(echo "$TOKEN_RESPONSE" | grep -o '"token":"[^"]*' | cut -d'"' -f4)

if [ -z "$API_TOKEN" ]; then
    echo "ERROR: Failed to create API token"
    exit 1
fi

echo "API Token created successfully: $API_TOKEN"
echo "Save this token securely - it will not be shown again!"

# Export token for use in other scripts
export CRM_API_TOKEN="$API_TOKEN"
export CRM_API_BASE_URL="$BASE_URL"

# Create environment file
cat > .crm.env << EOF
CRM_API_TOKEN=$API_TOKEN
CRM_API_BASE_URL=$BASE_URL
EOF

echo "Environment file created: .crm.env"
echo "Setup complete!"
```

## Rate Limiting Considerations

Remember that certain endpoints have rate limits:
- Reports endpoints: Limit requests/minute
- Bulk operations: Limit to 10 requests/minute  
- Import endpoints: Limit to 10 requests/minute

Always implement retry logic with exponential backoff for production applications.

## Best Practices

1. **Always use idempotency keys** for POST operations to prevent duplicates
2. **Handle pagination** properly by checking response metadata
3. **Implement error handling** with appropriate retry logic
4. **Monitor rate limits** and adjust request frequency accordingly
5. **Secure webhook secrets** and implement signature verification
6. **Use filtering and sorting** to reduce bandwidth and improve performance
7. **Test with real data** before moving to production automation
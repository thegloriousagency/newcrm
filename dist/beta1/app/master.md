# CRM MVP - Project Context

## Project Overview
Building a production-ready CRM system with Clients → Projects as core entities.
Target: Shared hosting deployment (cPanel/Plesk)
Integration: n8n automation via REST API

## Tech Stack
- **Backend**: Laravel 11
- **Frontend**: Livewire 3
- **Database**: MySQL 8.0
- **Auth**: Laravel Sanctum
- **UI**: Tailwind CSS + Alpine.js

## Core Architecture Principles
1. API-first design (every feature has REST endpoint)
2. Domain-driven structure (app/Domain/{Client,Project,Shared})
3. Activity logging for audit trails
4. Polymorphic relationships for flexibility
5. Shared hosting compatible (no custom services, limited CLI)

## Database Schema Overview

### Clients Table
- id, name, slug, email, phone, website
- address, city, state, postal_code, country
- type (individual/company), status (active/inactive/archived)
- notes, metadata (JSON)
- created_by, updated_by, timestamps, soft deletes

### Projects Table
- id, client_id, name, slug, code
- description, status, priority
- start_date, end_date, deadline
- budget, actual_cost, currency
- project_manager_id
- metadata (JSON), notes
- created_by, updated_by, timestamps, soft deletes

### Supporting Tables
- project_user (pivot - team assignments)
- activities (polymorphic audit trail)
- tags + taggables (polymorphic tagging)
- custom_fields + custom_field_values (flexible fields)

## API Standards
- Base URL: /api/v1/
- Authentication: Bearer token (Sanctum)
- Response format: JSON with success/data/message structure
- Pagination: 15 items per page default
- Filtering: ?status=active&sort=name&order=desc
- Including relations: ?include=projects,activities

## File Structureapp/
├── Domain/
│   ├── Client/Models/
│   ├── Project/Models/
│   └── Shared/Models/
├── Http/
│   ├── Controllers/Api/V1/
│   ├── Requests/{Client,Project}/
│   └── Resources/
├── Livewire/{Clients,Projects}/
└── Observers/

## Coding Standards
- Laravel 11 conventions
- PSR-12 code style
- Form Requests for validation
- API Resources for responses
- Policies for authorization
- Observers for side effects
- Database transactions for multi-step operations
- Comprehensive error handling
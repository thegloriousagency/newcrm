# CRM MVP

Production-ready CRM system built with Laravel 11 and Livewire 3.

## Tech Stack
- Laravel 11
- Livewire 3
- Tailwind CSS
- MySQL 8.0
- Laravel Sanctum (API Auth)
- Spatie Permissions
- Spatie Activity Log

## Local Setup

1. Clone repository
2. Copy `.env.example` to `.env`
3. Configure database credentials
4. Run setup:

```bash
composer install
npm install
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

5. Login with:
   - Email: `admin@crm.test`
   - Password: `password`

## Features (Roadmap)
- ✅ Authentication (Login/Register)
- ⏳ Client Management
- ⏳ Project Management
- ⏳ Activity Tracking
- ⏳ RESTful API (v1)
- ⏳ Role-based Permissions

## Development

### Run Dev Server
```bash
php artisan serve
# Access at http://localhost:8000
```

### Watch Assets
```bash
npm run dev
```

### Run Tests
```bash
php artisan test
```

## API Documentation
Base URL: `/api/v1`
Authentication: Bearer token (Sanctum)

_API documentation will be added as endpoints are created._

## Database Schema

### Current Tables
- `users` - User accounts with authentication
- `personal_access_tokens` - API tokens (Sanctum)
- `roles` & `permissions` - Role-based access control (Spatie)
- `activity_log` - Audit trail for all actions (Spatie)
- `cache`, `jobs`, `sessions` - Laravel system tables

### Planned Tables (Phase 2)
- `clients` - Client/Company management
- `projects` - Project management with client relationships
- `tags` - Flexible categorization system
- `custom_fields` - Dynamic field system
- Additional supporting tables

## Project Structure

```
app/
├── Http/
│   ├── Controllers/     # API and web controllers
│   └── Middleware/      # Custom middleware
├── Livewire/            # Livewire components
│   ├── Actions/         # Reusable actions (Logout, etc.)
│   └── Forms/           # Form objects
├── Models/              # Eloquent models
└── View/
    └── Components/      # Blade components

database/
├── migrations/          # Database migrations
├── seeders/             # Database seeders
└── factories/           # Model factories

resources/
├── css/                 # Tailwind CSS
├── js/                  # JavaScript/Alpine.js
└── views/               # Blade templates
    └── livewire/        # Livewire views

routes/
├── web.php              # Web routes
├── auth.php             # Authentication routes
└── console.php          # Console routes
```

## Environment Variables

Key `.env` configurations:

```env
APP_NAME="CRM MVP"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_DATABASE=crm_mvp
DB_USERNAME=crm_user
DB_PASSWORD=your_password

SESSION_DRIVER=database
QUEUE_CONNECTION=database

SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
```

## Deployment

See the implementation plan in [plan.md](plan.md) for:
- Shared hosting deployment steps
- Security hardening checklist
- Performance optimization tips
- Production environment setup

## Next Steps

1. **Review Architecture Plan** - See [plan.md](plan.md) for complete CRM architecture
2. **Create Domain Structure** - Set up `app/Domain/` folder structure
3. **Implement Core Entities**:
   - Clients module (models, controllers, Livewire components)
   - Projects module with client relationships
   - Activity tracking integration
4. **Build API Layer** - RESTful API with Sanctum authentication
5. **Add UI Components** - Livewire components for CRUD operations

## Contributing

This is a private project. For questions or suggestions, contact the development team.

## License

Proprietary - Internal Use Only

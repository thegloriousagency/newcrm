# Logo Upload Implementation - Complete Guide

## Overview
This document describes the complete logo upload implementation for the Laravel 11 + Livewire 3 CRM system. This feature allows uploading and displaying logos for both Clients and Projects.

## What Was Implemented

### 1. Database Migrations
Created migrations to add `logo` column to both tables:
- [2026_01_12_000003_add_logo_to_clients_table.php](database/migrations/2026_01_12_000003_add_logo_to_clients_table.php)
- [2026_01_12_000004_add_logo_to_projects_table.php](database/migrations/2026_01_12_000004_add_logo_to_projects_table.php)

### 2. Image Upload Service
Created centralized image handling service:
- **File**: [app/Services/ImageUploadService.php](app/Services/ImageUploadService.php)
- **Features**:
  - Uploads and resizes images (max 500x500)
  - Creates thumbnails (100x100)
  - Compresses images to 85% quality JPG
  - Stores in `storage/app/public/logos/{type}s/`
  - Generates unique filenames
  - Handles deletion of old logos

### 3. Model Updates

#### Client Model
- **File**: [app/Domain/Client/Models/Client.php](app/Domain/Client/Models/Client.php)
- Added `logo` to fillable fields
- Added accessors:
  - `logo_url` - Full logo URL
  - `logo_thumb_url` - Thumbnail URL
  - `initials` - Fallback initials from name
- Added `deleteOldLogo()` method

#### Project Model
- **File**: [app/Domain/Project/Models/Project.php](app/Domain/Project/Models/Project.php)
- Same structure as Client model
- All logo-related functionality mirrored

### 4. Livewire Components

#### Client Components
- **ClientForm** ([app/Livewire/Clients/ClientForm.php](app/Livewire/Clients/ClientForm.php)):
  - Added file upload handling with `WithFileUploads` trait
  - Upload validation (image, max 2MB, specific formats)
  - Logo upload/replacement logic in `save()` method
  - `removeLogo()` method for deletion

- **ClientsList** ([resources/views/livewire/clients/clients-list.blade.php](resources/views/livewire/clients/clients-list.blade.php)):
  - Added avatar column showing logos/initials
  - Desktop and mobile responsive views

- **ClientDetails** ([resources/views/livewire/clients/client-details.blade.php](resources/views/livewire/clients/client-details.blade.php)):
  - Large logo display in header with avatar component

#### Project Components
- **ProjectForm** ([app/Livewire/Projects/ProjectForm.php](app/Livewire/Projects/ProjectForm.php)):
  - Same structure as ClientForm
  - Full upload/delete functionality

- **ProjectsList** ([resources/views/livewire/projects/projects-list.blade.php](resources/views/livewire/projects/projects-list.blade.php)):
  - Avatar column with logos/initials

- **ProjectDetails** ([resources/views/livewire/projects/project-details.blade.php](resources/views/livewire/projects/project-details.blade.php)):
  - Large logo in header

### 5. Reusable Avatar Component
- **File**: [resources/views/components/avatar.blade.php](resources/views/components/avatar.blade.php)
- **Features**:
  - Shows logo if available, otherwise initials
  - Multiple sizes: sm, md, lg, xl
  - Color-coded initials based on name
  - Used across all list and detail views

### 6. API Updates

#### API Resources
- **ClientResource** ([app/Http/Resources/ClientResource.php](app/Http/Resources/ClientResource.php)):
  - Added: `logo`, `logo_url`, `logo_thumb_url`, `initials`

- **ProjectResource** ([app/Http/Resources/ProjectResource.php](app/Http/Resources/ProjectResource.php)):
  - Added: `logo`, `logo_url`, `logo_thumb_url`, `initials`

#### API Controllers
- **ClientController** ([app/Http/Controllers/Api/V1/ClientController.php](app/Http/Controllers/Api/V1/ClientController.php)):
  - `uploadLogo()` - POST /api/v1/clients/{client}/logo
  - `deleteLogo()` - DELETE /api/v1/clients/{client}/logo

- **ProjectController** ([app/Http/Controllers/Api/V1/ProjectController.php](app/Http/Controllers/Api/V1/ProjectController.php)):
  - `uploadLogo()` - POST /api/v1/projects/{project}/logo
  - `deleteLogo()` - DELETE /api/v1/projects/{project}/logo

#### API Routes
- **File**: [routes/api.php](routes/api.php)
- Added routes for logo upload/delete for both clients and projects

### 7. Storage Structure
Created directory structure:
```
storage/app/public/logos/
├── clients/
│   ├── .gitkeep
│   └── thumbs/
└── projects/
    ├── .gitkeep
    └── thumbs/
```

## Required Package Installation

**IMPORTANT**: You must install Intervention Image before running the application:

```bash
composer require intervention/image
```

This package is required for image resizing and optimization.

## Setup Steps (To Be Completed)

### Step 1: Install Intervention Image
```bash
composer require intervention/image
```

### Step 2: Run Migrations
```bash
php artisan migrate
```

This will add the `logo` column to both `clients` and `projects` tables.

### Step 3: Create Storage Symlink
```bash
php artisan storage:link
```

This creates a symbolic link from `public/storage` to `storage/app/public`, making uploaded logos accessible via browser.

**Verify the symlink:**
```bash
ls -la public/storage
```

You should see: `public/storage -> ../storage/app/public`

### Step 4: Verify Directory Permissions
Ensure the web server can write to storage:
```bash
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

## How It Works

### Upload Flow
1. User selects image in form (max 2MB, JPG/PNG/SVG/WebP)
2. Livewire uploads to temporary location
3. Preview shown using `temporaryUrl()`
4. On save, `ImageUploadService::uploadLogo()` is called:
   - Resizes to max 500x500 (maintains aspect ratio)
   - Compresses to 85% quality JPG
   - Creates 100x100 thumbnail
   - Saves both to storage
   - Returns filename
5. Filename stored in database `logo` column
6. Old logo (if exists) is deleted

### Display Flow
1. Models provide accessors:
   - `$client->logo_url` → Full URL to logo
   - `$client->logo_thumb_url` → Thumbnail URL
   - `$client->initials` → Fallback initials
2. Avatar component used everywhere:
   ```blade
   <x-avatar :src="$client->logo_url" :name="$client->name" size="md" />
   ```
3. If logo exists, shows image; otherwise shows colored circle with initials

### API Usage

**Upload Logo:**
```bash
curl -X POST https://your-domain.com/api/v1/clients/1/logo \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "logo=@path/to/logo.png"
```

**Delete Logo:**
```bash
curl -X DELETE https://your-domain.com/api/v1/clients/1/logo \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Get Client with Logo:**
```bash
curl https://your-domain.com/api/v1/clients/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

Response includes:
```json
{
  "data": {
    "id": 1,
    "name": "Acme Corp",
    "logo": "client-1-1673456789.jpg",
    "logo_url": "http://your-domain.com/storage/logos/clients/client-1-1673456789.jpg",
    "logo_thumb_url": "http://your-domain.com/storage/logos/clients/thumbs/client-1-1673456789.jpg",
    "initials": "AC",
    ...
  }
}
```

## Validation Rules
- **Formats**: jpeg, jpg, png, svg, webp
- **Max Size**: 2MB (2048 KB)
- **Processing**: All images converted to JPG (except SVG)
- **Dimensions**: Any (will be resized to max 500x500)

## Shared Hosting Deployment

This implementation is optimized for shared hosting:

### 1. File Storage
- Uses local `storage/app/public` (not S3 or external services)
- Files persist across deployments
- No custom PHP extensions required (uses GD or Imagick)

### 2. Symbolic Link
If `php artisan storage:link` doesn't work on shared hosting:

**Option A**: Manual symlink via SSH
```bash
ln -s ../storage/app/public public/storage
```

**Option B**: cPanel File Manager
1. Navigate to `public` directory
2. Create symbolic link to `../storage/app/public`
3. Name it `storage`

**Option C**: Copy files (less secure but works)
```bash
cp -r storage/app/public/* public/storage/
```

### 3. Permissions
Set via FTP or cPanel:
- `storage/app/public/logos`: 755
- Individual files: 644

### 4. Backup Strategy
Include in backups:
- `storage/app/public/logos/`

## Testing Checklist

Before deploying to production, test:

### Upload Tests
- [ ] Upload JPG logo for client
- [ ] Upload PNG logo for project
- [ ] Upload SVG logo
- [ ] Upload WebP logo
- [ ] Try uploading file >2MB (should fail with validation error)
- [ ] Try uploading non-image file (should fail)

### Display Tests
- [ ] Logo shows in clients list (thumbnail)
- [ ] Logo shows in client details (full size)
- [ ] Logo shows in projects list (thumbnail)
- [ ] Logo shows in project details (full size)
- [ ] Initials show when no logo (colored circle)

### Management Tests
- [ ] Replace existing logo (old one deleted)
- [ ] Remove logo (file deleted from storage)
- [ ] Edit client/project form shows existing logo

### API Tests
- [ ] Upload logo via API
- [ ] Delete logo via API
- [ ] Logo URLs returned in JSON responses

### Storage Tests
- [ ] Files saved in correct directories
- [ ] Thumbnails generated
- [ ] Symbolic link working (`/storage/logos/...` accessible)
- [ ] Images compressed (check file sizes)

### Performance Tests
- [ ] Page loads don't hang on image upload
- [ ] Multiple images can be uploaded
- [ ] Large images are resized/compressed

## Troubleshooting

### Images Not Showing
1. Check symbolic link: `ls -la public/storage`
2. Run: `php artisan storage:link`
3. Verify permissions: `chmod -R 775 storage`
4. Check file exists: `ls storage/app/public/logos/clients/`

### Upload Failing
1. Check PHP `upload_max_filesize` and `post_max_size` in php.ini
2. Ensure GD or Imagick extension installed: `php -m | grep -i gd`
3. Check Intervention Image installed: `composer show intervention/image`
4. Verify storage is writable: `touch storage/app/public/test.txt`

### Old Logos Not Deleting
- Check `Storage::disk('public')->delete()` permissions
- Verify files actually exist before deletion
- Check error logs

### API Upload Not Working
- Verify Sanctum authentication
- Check `Content-Type: multipart/form-data` header
- Ensure file field name is `logo`

## Files Modified/Created

### Created Files (8)
1. `database/migrations/2026_01_12_000003_add_logo_to_clients_table.php`
2. `database/migrations/2026_01_12_000004_add_logo_to_projects_table.php`
3. `app/Services/ImageUploadService.php`
4. `resources/views/components/avatar.blade.php`
5. `storage/app/public/logos/clients/.gitkeep`
6. `storage/app/public/logos/projects/.gitkeep`
7. This documentation file

### Modified Files (16)
1. `app/Domain/Client/Models/Client.php`
2. `app/Domain/Project/Models/Project.php`
3. `app/Livewire/Clients/ClientForm.php`
4. `resources/views/livewire/clients/client-form.blade.php`
5. `resources/views/livewire/clients/clients-list.blade.php`
6. `resources/views/livewire/clients/client-details.blade.php`
7. `app/Livewire/Projects/ProjectForm.php`
8. `resources/views/livewire/projects/project-form.blade.php`
9. `resources/views/livewire/projects/projects-list.blade.php`
10. `resources/views/livewire/projects/project-details.blade.php`
11. `app/Http/Resources/ClientResource.php`
12. `app/Http/Resources/ProjectResource.php`
13. `app/Http/Controllers/Api/V1/ClientController.php`
14. `app/Http/Controllers/Api/V1/ProjectController.php`
15. `routes/api.php`

## Success Criteria

✅ All features implemented:
- Logo upload for clients and projects
- Logo display in all views (list, details, forms)
- Initials fallback when no logo
- Image optimization (resize, compress, thumbnails)
- API endpoints for logo management
- Reusable Avatar component
- Proper validation and error handling

## Next Steps

1. **Install Intervention Image**: `composer require intervention/image`
2. **Run migrations**: `php artisan migrate`
3. **Create symlink**: `php artisan storage:link`
4. **Test thoroughly** using the checklist above
5. **Deploy** to staging/production
6. **Update API documentation** with logo endpoints
7. **Train users** on logo upload feature

## Support

For issues or questions:
- Check error logs: `storage/logs/laravel.log`
- Verify package installed: `composer show intervention/image`
- Test symlink: Access `http://your-domain.com/storage/logos/clients/` directly
- Review this documentation

---

**Implementation Date**: January 11, 2026
**Laravel Version**: 11
**Livewire Version**: 3
**Intervention Image**: Latest compatible version

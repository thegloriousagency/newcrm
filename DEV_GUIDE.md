# Development Guide

## The "Lost Login After Tests" Problem

### What Happens?
When you run tests (e.g., `php artisan test --filter InvoiceCreateTest`), the `RefreshDatabase` trait:
1. **Drops all database tables**
2. **Re-runs migrations** (creating empty tables)
3. **Does NOT automatically restore your data**

This leaves you unable to login with `admin@crm.test` because the user no longer exists.

### Why Does This Happen?
Laravel's `RefreshDatabase` trait is designed to give tests a clean slate. It's by design, not a bug. However, it's inconvenient during active development.

---

## 🚀 Quick Solutions

### Option 1: Restore Admin User Only (Fastest)
After tests wipe your database, simply run:

```bash
php artisan dev:restore
```

This restores just the admin user (`admin@crm.test` / `password`) without any fake data.

**Aliases:**
```bash
composer restore
# or
php artisan db:seed --class=AdminUserSeeder
```

---

### Option 2: Restore with Full Fake Data
If you want to restore the admin user AND generate fake clients/projects/tasks:

```bash
php artisan dev:restore --full
```

This runs the full `DatabaseSeeder` which creates:
- 1 admin user
- 10 test users
- 50 clients
- Multiple projects per client
- Tasks, payments, etc.

---

### Option 3: Fresh Start with Data
To completely reset the database and seed it:

```bash
composer fresh
# or
php artisan migrate:fresh && php artisan db:seed --class=DevelopmentSeeder
```

---

## 🔐 Default Credentials

After restoring, you can always login with:
- **Email:** `admin@crm.test`
- **Password:** `password`

---

## 🧪 Running Tests Without Losing Data

### Best Practice: Use Separate Test Database

To prevent tests from wiping your development data, configure a separate test database.

**✅ Already configured!** Your `.env.testing` is set up to use `crm_mvp_test` database.

#### Setup (One-time only)

**Option 1: Run the setup script**
```bash
./setup-test-db.sh
# Enter your MySQL root password when prompted
```

**Option 2: Manual setup**
```bash
mysql -u root -p
# Then run these commands:
CREATE DATABASE crm_mvp_test;
GRANT ALL PRIVILEGES ON crm_mvp_test.* TO 'crm_user'@'localhost';
FLUSH PRIVILEGES;
exit
```

#### Run Tests Safely
After setup, tests will use the separate database:
```bash
php artisan test
# Tests use crm_mvp_test, your dev data is safe!
```

---

## 📝 Seeders Explained

### `AdminUserSeeder`
- Creates/restores only the admin user
- Safe to run multiple times (uses `firstOrCreate`)
- **Run with:** `php artisan db:seed --class=AdminUserSeeder`

### `DevelopmentSeeder`
- Creates/restores admin user
- Minimal setup for development
- **Run with:** `php artisan db:seed --class=DevelopmentSeeder`

### `DatabaseSeeder`
- Full seeder with fake data
- Creates 50 clients, projects, tasks, payments, etc.
- **Run with:** `php artisan db:seed` or `php artisan db:seed --class=DatabaseSeeder`

---

## 🛠️ Artisan Commands

### `php artisan dev:restore`
Restores the development environment after tests wipe the database.

**Options:**
- `--full` - Also seed fake data

**Examples:**
```bash
# Just restore admin user
php artisan dev:restore

# Restore admin user + fake data
php artisan dev:restore --full
```

---

## 💡 Tips

1. **Always use `dev:restore` after running tests** if you forgot to use a separate test database
2. **Add test data to `DevelopmentSeeder`** instead of manually creating it each time
3. **Use `.env.testing`** to prevent this issue entirely
4. **Bookmark this command:** `php artisan dev:restore` (saves you from typing the long seeder command)

---

## 🐛 Troubleshooting

### "SQLSTATE[HY000]: General error: 1 no such table: users"
Your database was wiped. Run:
```bash
php artisan migrate
php artisan dev:restore
```

### "These credentials do not match our records"
The user was deleted. Run:
```bash
php artisan dev:restore
```

### "I want my test data back"
Add your test data creation to `DevelopmentSeeder`, then you can restore it anytime with:
```bash
php artisan dev:restore --full
```

---

## 🔄 Development Workflow

**Recommended workflow to avoid losing data:**

1. **Use separate test database** (see above)
2. **When testing locally:**
   ```bash
   php artisan test  # Uses :memory: database
   ```
3. **If you accidentally ran tests without `.env.testing`:**
   ```bash
   php artisan dev:restore
   ```

That's it! No more losing your login credentials after running tests. 🎉

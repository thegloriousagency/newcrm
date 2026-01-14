# Toast Notification System

A global, production-ready toast notification system for the CRM application. Provides consistent user feedback across Livewire components, traditional controllers, validation failures, authorization failures, and unexpected errors.

## Overview

The Toast system is a single source of truth for all user notifications. It displays toasts in the bottom-left corner of the screen with automatic dismissal, pause-on-hover, and full accessibility support.

### Features

- ✅ Works in Livewire components (instant feedback)
- ✅ Works in controllers (via redirects)
- ✅ Global error handling (419, 403, 500)
- ✅ Accessible (ARIA live regions, keyboard navigation)
- ✅ Responsive and mobile-friendly
- ✅ Pause on hover, manual close
- ✅ Multiple toast types (success, error, warning, info)
- ✅ Stacked display (max 5 visible)
- ✅ No external dependencies

---

## Quick Start

### From Livewire Components

```php
<?php

namespace App\Livewire\Clients;

use Livewire\Component;

class ClientForm extends Component
{
    public function save()
    {
        // After successful operation
        toast()->success('Client created successfully');

        // With optional title
        toast()->success('Operation complete', 'Success');

        // With custom timeout (milliseconds)
        toast()->success('Saved', 'Success', 8000);

        $this->redirect(route('clients.show', $client->id));
    }

    public function delete()
    {
        // Error notification
        toast()->error('Failed to delete client', 'Error');
    }

    public function archive()
    {
        // Warning notification
        toast()->warning('This action cannot be undone');
    }

    public function showInfo()
    {
        // Info notification
        toast()->info('This feature is coming soon');
    }
}
```

### From Controllers

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function store(Request $request)
    {
        // Create client...

        return redirect()
            ->route('clients.index')
            ->withToastSuccess('Client created successfully');
    }

    public function update(Request $request, $id)
    {
        // Update client...

        return redirect()
            ->route('clients.show', $id)
            ->withToastSuccess('Changes saved', 'Updated');
    }

    public function destroy($id)
    {
        // Delete client...

        return redirect()
            ->route('clients.index')
            ->withToastError('Cannot delete client with active invoices', 'Error');
    }

    public function export()
    {
        // Export data...

        return back()->withToastInfo('Export started. You will be notified when ready.');
    }

    public function someAction()
    {
        // Warning message
        return back()->withToastWarning('Please backup your data before proceeding');
    }
}
```

---

## API Reference

### Helper Function

```php
toast() : ToastService
```

Returns the `ToastService` instance for displaying toasts.

### ToastService Methods

#### `success(string $message, ?string $title = null, ?int $timeout = null): self`

Display a success toast (green).

```php
toast()->success('Client saved');
toast()->success('Operation complete', 'Success');
toast()->success('Saved', null, 3000); // 3 second timeout
```

#### `error(string $message, ?string $title = null, ?int $timeout = null): self`

Display an error toast (red).

```php
toast()->error('Failed to save');
toast()->error('Invalid data', 'Validation Error');
```

#### `warning(string $message, ?string $title = null, ?int $timeout = null): self`

Display a warning toast (yellow).

```php
toast()->warning('This action cannot be undone');
toast()->warning('Low disk space', 'Warning');
```

#### `info(string $message, ?string $title = null, ?int $timeout = null): self`

Display an info toast (blue).

```php
toast()->info('New feature available');
toast()->info('Check your email', 'Verification Sent');
```

### Redirect Response Macros

All redirect responses now have toast helper methods:

#### `withToastSuccess(string $message, ?string $title = null, ?int $timeout = null)`
#### `withToastError(string $message, ?string $title = null, ?int $timeout = null)`
#### `withToastWarning(string $message, ?string $title = null, ?int $timeout = null)`
#### `withToastInfo(string $message, ?string $title = null, ?int $timeout = null)`

```php
return redirect()->route('home')->withToastSuccess('Welcome back!');
return back()->withToastError('Something went wrong');
```

---

## Global Error Handling

The system automatically displays toasts for common error scenarios:

### CSRF Token Mismatch (419)

When a user's session expires and they submit a form:

- **Toast**: "Your session expired. Please refresh and try again." (Error)
- **Action**: Redirects back with form input preserved

### Authorization Failure (403)

When a user tries to access a resource they don't have permission for:

- **Toast**: "You do not have permission to perform this action." (Error)
- **Action**: Redirects back

### Server Error (500)

When an unexpected error occurs in production (`APP_DEBUG=false`):

- **Toast**: "An unexpected error occurred. Please try again." (Error)
- **Action**: Logs error with correlation ID, redirects back
- **Note**: Debug mode shows the full Laravel error page (not a toast)

---

## Configuration

### Config File

Edit `config/toast.php`:

```php
return [
    // Default timeout in milliseconds (default: 5000 = 5 seconds)
    'default_timeout' => env('TOAST_TIMEOUT', 5000),

    // Maximum visible toasts at once (default: 5)
    'max_visible' => env('TOAST_MAX_VISIBLE', 5),

    // Toast position (default: bottom-left)
    // Options: bottom-left, bottom-right, top-left, top-right
    'position' => env('TOAST_POSITION', 'bottom-left'),
];
```

### Environment Variables

Add to `.env`:

```env
TOAST_TIMEOUT=6000
TOAST_MAX_VISIBLE=3
TOAST_POSITION=bottom-left
```

---

## Advanced Usage

### Multiple Toasts

You can queue multiple toasts in a single request:

```php
toast()->info('Processing your request...');
toast()->success('Step 1 complete');
toast()->success('Step 2 complete');
```

They will stack vertically with the newest on top. Older toasts automatically dismiss when the limit is reached.

### Custom Timeouts

Different types of messages may need different timeouts:

```php
// Quick confirmation (3 seconds)
toast()->success('Saved', null, 3000);

// Important error (10 seconds)
toast()->error('Critical failure - please contact support', 'Error', 10000);

// Permanent until user closes (null = no auto-dismiss - not recommended)
// Note: The component currently doesn't support permanent toasts
```

### Client-Side Triggering (Advanced)

You can manually trigger toasts from JavaScript:

```javascript
window.dispatchEvent(new CustomEvent('toast:show', {
    detail: {
        id: 'unique-id-' + Date.now(),
        type: 'success',
        message: 'Operation complete',
        title: 'Success',
        timeout: 5000
    }
}));
```

---

## Architecture

### Components

1. **ToastService** (`app/Services/ToastService.php`)
   - Core service with fluent API
   - Detects Livewire vs full page requests
   - Flashes toasts to session

2. **Helper Function** (`app/helpers.php`)
   - Global `toast()` function for easy access

3. **ToastServiceProvider** (`app/Providers/ToastServiceProvider.php`)
   - Registers redirect response macros

4. **Toast Container Component** (`resources/views/components/toast-container.blade.php`)
   - Alpine.js-powered UI component
   - Handles display, animations, and interactions

5. **Exception Handler** (`bootstrap/app.php`)
   - Global error catching for 419, 403, 500

6. **Configuration** (`config/toast.php`)
   - Centralized settings

### Data Flow

#### Livewire Request
1. Component calls `toast()->success('Message')`
2. Service flashes to session
3. Container reads from session on next render
4. Alpine displays toast with animation

#### Controller Redirect
1. Controller returns `redirect()->withToastSuccess('Message')`
2. Macro flashes to session
3. Next page load renders toast container
4. Alpine displays toast from session data

#### Global Exception
1. Exception occurs (e.g., 419 CSRF)
2. Exception handler catches it
3. Handler calls `toast()->error('Message')`
4. User redirected back with toast in session

---

## Accessibility

The toast system is fully accessible:

- **ARIA Live Regions**: `aria-live="polite"` for info/success, `aria-live="assertive"` for errors/warnings
- **Keyboard Navigation**: Close buttons are keyboard accessible with visible focus
- **Screen Reader Support**: Toasts announce to screen readers automatically
- **Color Contrast**: All toast types meet WCAG AA standards
- **Focus Management**: Doesn't steal focus from current user interaction

---

## Browser Event API

The toast container listens for the `toast:show` window event. This allows integration with external libraries or custom JavaScript.

### Event Payload

```javascript
{
    id: 'unique-string',         // Optional: auto-generated if not provided
    type: 'success',              // Required: 'success' | 'error' | 'warning' | 'info'
    message: 'Your message',      // Required: The notification message
    title: 'Optional Title',      // Optional: Bold title above message
    timeout: 5000                 // Optional: Auto-dismiss timeout in ms
}
```

---

## Testing

### Manual Testing Checklist

See the implementation plan for a comprehensive manual testing checklist covering:
- Livewire success toasts
- Controller redirect toasts
- Validation errors
- Authorization failures (403)
- CSRF failures (419)
- Server errors (500)
- Multiple toasts
- Accessibility features

### Feature Tests

Example test for controller toasts:

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class ToastTest extends TestCase
{
    public function test_controller_redirect_with_toast()
    {
        $response = $this->post('/some-route');

        $response->assertSessionHas('toasts');
        $toasts = session('toasts');

        $this->assertCount(1, $toasts);
        $this->assertEquals('success', $toasts[0]['type']);
        $this->assertEquals('Operation successful', $toasts[0]['message']);
    }
}
```

---

## Troubleshooting

### Toasts Not Appearing

1. **Check composer autoload**: Run `composer dump-autoload`
2. **Clear cache**: Run `php artisan config:clear && php artisan view:clear`
3. **Check layout**: Ensure `<x-toast-container />` is in `app.blade.php`
4. **Check Alpine**: Ensure Alpine.js is loaded (should be via Laravel Breeze)

### Toasts Appearing Twice

1. **Duplicate calls**: Check if you're calling both `toast()` and `session()->flash()`
2. **Multiple containers**: Ensure only one `<x-toast-container />` in layout

### API Routes Showing Toasts

The exception handler specifically excludes `/api/*` routes. If you see toasts on API responses:

1. Check your route is under `/api` prefix
2. Verify `bootstrap/app.php` has the `!$request->is('api/*')` check

### Styling Issues

Toasts use Tailwind utility classes. If styles are missing:

1. Run `npm run build` to rebuild assets
2. Check Tailwind configuration includes component paths

---

## Migration from Old Flash Messages

### Finding Old Flash Messages

Search your codebase:

```bash
grep -r "session()->flash('message'" app/
grep -r "session()->flash('error'" app/
grep -r "->with('message'" app/
```

### Replacement Guide

**Before:**
```php
session()->flash('message', 'Client created');
session()->flash('error', 'Failed to save');
return redirect()->route('home')->with('message', 'Welcome');
```

**After:**
```php
toast()->success('Client created');
toast()->error('Failed to save');
return redirect()->route('home')->withToastSuccess('Welcome');
```

---

## Future Enhancements

Potential improvements for future iterations:

- [ ] Toast queue with priority system
- [ ] Custom toast icons
- [ ] Action buttons in toasts (e.g., "Undo")
- [ ] Progress bars for long operations
- [ ] Sound notifications (optional, accessibility-considered)
- [ ] Toast history/log viewer
- [ ] Per-user toast preferences

---

## Support

For issues or questions:

1. Check this documentation
2. Review the implementation in `app/Services/ToastService.php`
3. Check browser console for JavaScript errors
4. Review Laravel logs for server-side issues

---

## Credits

Built for the CRM application using:
- Laravel 11
- Livewire 3
- Alpine.js
- Tailwind CSS

Inspired by industry-standard toast patterns from GitHub, Vercel, and Linear.

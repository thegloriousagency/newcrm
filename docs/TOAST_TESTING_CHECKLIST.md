# Toast Notification System - Testing Checklist

Use this checklist to verify that the Toast notification system is working correctly across all scenarios.

---

## Prerequisites

Before testing:
- [ ] Run `composer dump-autoload` (completed automatically)
- [ ] Run `php artisan config:clear`
- [ ] Run `php artisan view:clear`
- [ ] Ensure development server is running
- [ ] Open browser with DevTools console

---

## 1. Livewire Success Toast

**Test Case**: Create or update a client through the Livewire form

**Steps**:
1. Navigate to Create Client page (`/clients/create`)
2. Fill in the form with valid data:
   - Name: "Test Client"
   - Email: "test@example.com"
   - Type: Company
   - Status: Active
3. Click "Save" button
4. Observe the behavior

**Expected Results**:
- [ ] Page redirects to client detail page
- [ ] Toast appears in bottom-left corner
- [ ] Toast has green background (success style)
- [ ] Toast displays "Client created successfully"
- [ ] Toast has a checkmark icon
- [ ] Toast auto-dismisses after ~5 seconds
- [ ] No page refresh occurs (Livewire navigation)

**Hover Test**:
1. Before toast auto-dismisses, hover over it
2. Keep hovering for more than 5 seconds
3. Move mouse away

**Expected Results**:
- [ ] Toast does NOT dismiss while hovering
- [ ] Toast timer restarts when mouse leaves
- [ ] Toast dismisses after timeout when not hovering

---

## 2. Controller Redirect Toast

**Test Case**: Trigger a controller action that redirects with a toast

**Setup**: Create a test route (or use an existing one):

```php
// In routes/web.php
Route::get('/test-toast', function () {
    return redirect()->route('dashboard')->withToastSuccess('Test successful!');
})->middleware('auth');
```

**Steps**:
1. Navigate to `/test-toast`
2. Observe the behavior

**Expected Results**:
- [ ] Redirects to dashboard
- [ ] Toast appears with "Test successful!" message
- [ ] Toast has success (green) styling
- [ ] Refresh the page

**After Refresh**:
- [ ] Toast does NOT appear again (flash data consumed)

**Test All Types**:
Test with:
- `->withToastSuccess('Success message')`
- `->withToastError('Error message')`
- `->withToastWarning('Warning message')`
- `->withToastInfo('Info message')`

**Expected Results**:
- [ ] Success: green background
- [ ] Error: red background
- [ ] Warning: yellow background
- [ ] Info: blue background
- [ ] Each has appropriate icon

---

## 3. Validation Error Toast

**Test Case**: Submit invalid form data

**Steps**:
1. Navigate to Create Client page
2. Leave "Name" field empty (required field)
3. Click "Save"
4. Observe behavior

**Expected Results**:
- [ ] Form does NOT submit
- [ ] Inline validation errors appear on form fields
- [ ] Toast may appear with first validation error (optional based on implementation)
- [ ] Toast type is warning or error
- [ ] User can still see form errors

**Note**: Current implementation does not auto-show validation toasts. This is intentional to avoid duplicate error messages. Inline form errors are sufficient.

---

## 4. Authorization Failure (403)

**Test Case**: Attempt an unauthorized action

**Setup Options**:

**Option A - Manual Test Route**:
```php
// In routes/web.php
Route::get('/test-403', function () {
    abort(403, 'You cannot access this resource');
})->middleware('auth');
```

**Option B - Actual Permission Test**:
Use an existing protected route that you don't have permission for.

**Steps**:
1. Navigate to the protected route
2. Observe behavior

**Expected Results**:
- [ ] Redirected back to previous page
- [ ] Toast appears with error (red) style
- [ ] Toast message: "You do not have permission to perform this action."
- [ ] Toast title: "Access Denied"
- [ ] No stack trace or technical details shown
- [ ] Page remains functional

---

## 5. CSRF Token Mismatch (419)

**Test Case**: Session expires and user submits form

**Setup**:
This is tricky to test naturally. Use one of these methods:

**Method A - Manual CSRF Token Removal**:
1. Navigate to Create Client page
2. Open browser DevTools → Console
3. Run: `document.querySelector('[name="_token"]').value = 'invalid'`
4. Fill form and submit

**Method B - Session Timeout**:
1. Set `SESSION_LIFETIME=1` in `.env` (1 minute)
2. Run `php artisan config:clear`
3. Navigate to Create Client page
4. Wait 2 minutes
5. Submit the form

**Expected Results**:
- [ ] User redirected back to form
- [ ] Toast appears with error (red) style
- [ ] Toast message: "Your session expired. Please refresh and try again."
- [ ] Toast title: "Session Expired"
- [ ] Form input is preserved (if using `withInput()`)
- [ ] No scary error page shown

**Cleanup**: Reset `SESSION_LIFETIME` in `.env` back to original value.

---

## 6. Server Error (500) - Production Mode

**Test Case**: Unexpected exception in production

**Setup**:
1. Set `APP_DEBUG=false` in `.env`
2. Create a test route that throws an exception:

```php
// In routes/web.php
Route::get('/test-500', function () {
    throw new \Exception('Intentional test error');
})->middleware('auth');
```

**Steps**:
1. Navigate to `/test-500`
2. Observe behavior

**Expected Results**:
- [ ] Redirected back to previous page
- [ ] Toast appears with error (red) style
- [ ] Toast message: "An unexpected error occurred. Please try again."
- [ ] Toast title: "Error"
- [ ] NO stack trace visible to user
- [ ] NO technical details shown
- [ ] Check `storage/logs/laravel.log` for error with correlation ID

**Cleanup**: Set `APP_DEBUG=true` for development.

---

## 7. Server Error (500) - Debug Mode

**Test Case**: Exception should show debug screen in development

**Setup**:
1. Ensure `APP_DEBUG=true` in `.env`
2. Use same test route from Test #6

**Steps**:
1. Navigate to `/test-500`
2. Observe behavior

**Expected Results**:
- [ ] Laravel debug error page appears (Ignition)
- [ ] Full stack trace visible
- [ ] NO toast appears (debug mode takes precedence)
- [ ] Error is helpful for debugging

---

## 8. Multiple Toasts

**Test Case**: Display multiple toasts in quick succession

**Setup**:
```php
// In routes/web.php
Route::get('/test-multiple-toasts', function () {
    toast()->info('Processing request...');
    toast()->success('Step 1 complete');
    toast()->success('Step 2 complete');
    toast()->warning('Please review the results');

    return redirect()->route('dashboard');
})->middleware('auth');
```

**Steps**:
1. Navigate to `/test-multiple-toasts`
2. Observe behavior

**Expected Results**:
- [ ] All 4 toasts appear
- [ ] Toasts are stacked vertically
- [ ] Newest toast appears on top
- [ ] Toasts are spaced appropriately (no overlap)
- [ ] Each toast is readable
- [ ] Maximum of 5 toasts visible (if more than 5, oldest hidden)
- [ ] Toasts dismiss independently
- [ ] Oldest toasts dismiss first

**Stacking Test**:
1. Trigger 6+ toasts quickly
2. Observe behavior

**Expected Results**:
- [ ] Only 5 toasts visible at once
- [ ] Oldest toasts automatically removed when limit reached

---

## 9. Accessibility - Keyboard Navigation

**Test Case**: Toasts are keyboard accessible

**Steps**:
1. Trigger a toast (any method)
2. Press `Tab` key repeatedly
3. Observe focus behavior

**Expected Results**:
- [ ] Close button (X) can receive focus
- [ ] Focus indicator is clearly visible
- [ ] Press `Enter` or `Space` on close button dismisses toast
- [ ] Tab order is logical
- [ ] Focus doesn't get trapped in toast

---

## 10. Accessibility - Screen Reader

**Test Case**: Toasts announce to screen readers

**Setup**: Enable screen reader (VoiceOver on Mac, NVDA on Windows, etc.)

**Steps**:
1. Enable screen reader
2. Trigger a success toast
3. Trigger an error toast
4. Listen to announcements

**Expected Results**:
- [ ] Screen reader announces toast messages
- [ ] Success/info toasts use polite announcement (doesn't interrupt)
- [ ] Error/warning toasts use assertive announcement (interrupts current speech)
- [ ] Message content is clear and understandable
- [ ] Close button has proper label ("Close notification")

---

## 11. Accessibility - ARIA Attributes

**Test Case**: Proper ARIA attributes present

**Steps**:
1. Trigger any toast
2. Open browser DevTools → Elements
3. Inspect the toast container and individual toast elements

**Expected Results**:
- [ ] Container has `aria-live="polite"`
- [ ] Individual toasts have `role="alert"`
- [ ] Error/warning toasts have `aria-live="assertive"`
- [ ] Close button has `aria-label="Close notification"`

---

## 12. Manual Close Button

**Test Case**: User can manually close toasts

**Steps**:
1. Trigger a toast
2. Immediately click the close button (X)
3. Observe behavior

**Expected Results**:
- [ ] Toast dismisses immediately
- [ ] Smooth fade-out animation
- [ ] Toast completely removed from DOM
- [ ] No errors in console

---

## 13. Responsive Design

**Test Case**: Toasts work on mobile devices

**Steps**:
1. Open DevTools → Responsive Design Mode
2. Set viewport to mobile (375px width)
3. Trigger a toast with a long message

**Expected Results**:
- [ ] Toast appears in bottom-left
- [ ] Toast is fully visible (not cut off)
- [ ] Text wraps appropriately
- [ ] Close button is accessible
- [ ] Touch-friendly (close button is tappable)
- [ ] No horizontal scroll caused
- [ ] Multiple toasts stack without overflow

---

## 14. API Routes Unaffected

**Test Case**: API routes return JSON, not toasts

**Setup**:
```php
// In routes/api.php
Route::get('/test-error', function () {
    abort(403, 'API access denied');
})->middleware('auth:sanctum');
```

**Steps**:
1. Make API request: `GET /api/test-error`
2. Use Postman, curl, or browser with Accept: application/json header

**Expected Results**:
- [ ] Response is JSON (not HTML)
- [ ] Response has proper API error structure
- [ ] NO session flash data set
- [ ] NO toast would appear if rendered in browser
- [ ] Existing API error handling still works

**Test with curl**:
```bash
curl -H "Accept: application/json" http://yourapp.test/api/test-error
```

---

## 15. Toast with Title

**Test Case**: Toasts can display both title and message

**Setup**:
```php
Route::get('/test-title', function () {
    toast()->success('Your changes have been saved successfully.', 'Success!');
    toast()->error('The server encountered an error.', 'Server Error', 10000);

    return redirect()->route('dashboard');
})->middleware('auth');
```

**Steps**:
1. Navigate to `/test-title`
2. Observe toasts

**Expected Results**:
- [ ] Success toast shows "Success!" in bold
- [ ] Success toast shows message below title
- [ ] Error toast shows "Server Error" in bold
- [ ] Error toast shows message below title
- [ ] Visual hierarchy is clear (title more prominent)
- [ ] Both toasts are readable

---

## 16. Custom Timeout

**Test Case**: Toasts respect custom timeout values

**Setup**:
```php
Route::get('/test-timeout', function () {
    toast()->info('Quick message', null, 2000);  // 2 seconds
    toast()->warning('Long message', null, 10000); // 10 seconds

    return redirect()->route('dashboard');
})->middleware('auth');
```

**Steps**:
1. Navigate to `/test-timeout`
2. Use a stopwatch or timer
3. Observe when each toast dismisses

**Expected Results**:
- [ ] Info toast dismisses after ~2 seconds
- [ ] Warning toast dismisses after ~10 seconds
- [ ] Timings are approximately correct (±500ms acceptable)

---

## 17. Configuration Changes

**Test Case**: Config values are respected

**Steps**:
1. Edit `config/toast.php`:
   ```php
   'default_timeout' => 3000,  // 3 seconds
   'max_visible' => 3,
   ```
2. Run `php artisan config:clear`
3. Trigger multiple toasts without custom timeout

**Expected Results**:
- [ ] Toasts auto-dismiss after 3 seconds (not 5)
- [ ] Maximum of 3 toasts visible at once
- [ ] Oldest toasts removed when 4th appears

**Cleanup**: Reset config to defaults.

---

## 18. Z-Index and Layering

**Test Case**: Toasts appear above other UI elements

**Steps**:
1. Open a modal dialog (if available in your app)
2. Trigger a toast while modal is open
3. Observe z-index behavior

**Expected Results**:
- [ ] Toast appears above modal
- [ ] Toast is fully visible
- [ ] Toast doesn't interfere with modal interaction
- [ ] Both toast and modal are functional

**Test with Dropdowns**:
1. Open a dropdown menu
2. Trigger a toast
3. Observe behavior

**Expected Results**:
- [ ] Toast appears above dropdown
- [ ] Dropdown still functional

---

## 19. Page Navigation

**Test Case**: Toasts work with Livewire navigation

**Steps**:
1. On a page with Livewire navigation (wire:navigate)
2. Trigger a toast
3. Navigate to another page using wire:navigate
4. Navigate back

**Expected Results**:
- [ ] Toast persists during navigation (session-based)
- [ ] Toast appears on target page
- [ ] No duplicate toasts
- [ ] Navigation is smooth

---

## 20. Error Handling - Missing Toast Service

**Test Case**: Graceful degradation if helper fails

This shouldn't happen in normal operation, but good to verify:

**Steps**:
1. Temporarily comment out the `toast()` helper in `app/helpers.php`
2. Run `composer dump-autoload`
3. Trigger a route that uses `toast()`
4. Observe error

**Expected Results**:
- [ ] Laravel shows a clear error (function not found)
- [ ] Application doesn't crash completely
- [ ] Error is logged

**Cleanup**: Uncomment the helper and run `composer dump-autoload` again.

---

## Summary Checklist

After completing all tests, verify:

- [ ] All 20 test scenarios passed
- [ ] No JavaScript console errors
- [ ] No PHP errors in logs
- [ ] Performance is acceptable (no lag)
- [ ] UI looks polished and professional
- [ ] Accessibility requirements met
- [ ] Works across browsers (Chrome, Firefox, Safari)
- [ ] Works on mobile and desktop
- [ ] API routes still return proper JSON
- [ ] Existing functionality not broken

---

## Common Issues and Solutions

### Toasts Not Appearing
- Clear cache: `php artisan config:clear && php artisan view:clear`
- Check browser console for JavaScript errors
- Verify `<x-toast-container />` is in layout
- Ensure Alpine.js is loaded

### Toasts Appearing Twice
- Check for duplicate toast calls
- Verify only one `<x-toast-container />` in layout
- Clear browser cache

### Styling Issues
- Run `npm run build` to rebuild Tailwind
- Clear browser cache
- Check for CSS conflicts

### API Toasts (Shouldn't Happen)
- Verify route is under `/api` prefix
- Check exception handler logic in `bootstrap/app.php`

---

## Next Steps

After all tests pass:
1. Deploy to staging environment
2. Run tests again in staging
3. Monitor logs for any errors
4. Gather user feedback
5. Consider implementing optional enhancements (action buttons, progress bars, etc.)

---

## Notes

- Keep this checklist updated as new features are added
- Run full test suite after any toast-related changes
- Document any edge cases discovered during testing

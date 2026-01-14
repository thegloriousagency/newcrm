<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Activities\ActivitiesList;
use App\Livewire\Clients\ClientDetails;
use App\Livewire\Clients\ClientForm;
use App\Livewire\Clients\ClientsList;
use App\Livewire\Invoices\InvoiceShow;
use App\Livewire\Invoices\InvoicesList;
use App\Livewire\Projects\ProjectDetails;
use App\Livewire\Projects\ProjectForm;
use App\Livewire\Projects\ProjectsList;
use App\Livewire\Reports\MonthlyFinancials;
use App\Livewire\Reports\OutstandingBalances;
use App\Livewire\Settings\AccountSettings;
use App\Livewire\Tasks\AllTasks;
use App\Livewire\Tasks\ByProject;
use App\Livewire\Tasks\Completed;
use App\Livewire\Tasks\Inbox;
use App\Livewire\Tasks\Today;
use App\Livewire\Tasks\Upcoming;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::get('clients', ClientsList::class)->name('clients.index');
    Route::get('clients/create', ClientForm::class)->name('clients.create');
    Route::get('clients/{client}', ClientDetails::class)->name('clients.show');
    Route::get('clients/{client}/edit', ClientForm::class)->name('clients.edit');

    Route::get('projects', ProjectsList::class)->name('projects.index');
    Route::get('projects/create', ProjectForm::class)->name('projects.create');
    Route::get('projects/{project}', ProjectDetails::class)->name('projects.show');
    Route::get('projects/{project}/edit', ProjectForm::class)->name('projects.edit');

    Route::get('invoices', InvoicesList::class)->name('invoices.index');
    Route::get('invoices/create', \App\Livewire\Invoices\InvoiceCreate::class)->name('invoices.create');
    Route::get('invoices/{invoice}', InvoiceShow::class)->name('invoices.show');
    Route::get('invoices/{invoice}/edit', \App\Livewire\Invoices\InvoiceEdit::class)->name('invoices.edit');
    
    // Invoice PDF routes
    Route::get('invoices/{invoice}/render', [\App\Http\Controllers\Web\InvoiceRenderController::class, '__invoke'])
        ->name('invoices.render');
    Route::get('invoices/{invoice}/pdf', [\App\Http\Controllers\Web\InvoicePdfController::class, 'download'])
        ->name('invoices.pdf.download');
    Route::get('invoices/{invoice}/pdf/{version}', [\App\Http\Controllers\Web\InvoicePdfController::class, 'download'])
        ->name('invoices.pdf.download.version');
    Route::post('invoices/{invoice}/pdf/regenerate', [\App\Http\Controllers\Web\InvoicePdfController::class, 'regenerate'])
        ->name('invoices.pdf.regenerate');
    Route::get('invoices/{invoice}/pdf/status', [\App\Http\Controllers\Web\InvoicePdfController::class, 'status'])
        ->name('invoices.pdf.status');

    Route::get('activities', ActivitiesList::class)->name('activities.index');

    Route::get('reports/financials/monthly', MonthlyFinancials::class)->name('reports.financials.monthly');
    Route::get('reports/financials/outstanding', OutstandingBalances::class)->name('reports.financials.outstanding');

    Route::get('settings/account', AccountSettings::class)->name('settings.account');

    Route::get('billing-profiles', \App\Livewire\BillingProfiles\BillingProfilesList::class)->name('billing-profiles.index');
    Route::get('billing-profiles/create', \App\Livewire\BillingProfiles\BillingProfileForm::class)->name('billing-profiles.create');
    Route::get('billing-profiles/{billingProfile}', \App\Livewire\BillingProfiles\BillingProfileShow::class)->name('billing-profiles.show');
    Route::get('billing-profiles/{billingProfile}/edit', \App\Livewire\BillingProfiles\BillingProfileForm::class)->name('billing-profiles.edit');

    Route::get('tasks/inbox', Inbox::class)->name('tasks.inbox');
    Route::get('tasks/today', Today::class)->name('tasks.today');
    Route::get('tasks/all', AllTasks::class)->name('tasks.all');
    Route::get('tasks/create', AllTasks::class)->name('tasks.create');
    Route::get('tasks/upcoming', Upcoming::class)->name('tasks.upcoming');
    Route::get('tasks/completed', Completed::class)->name('tasks.completed');
    Route::get('tasks/by-project', ByProject::class)->name('tasks.byProject');
});

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';

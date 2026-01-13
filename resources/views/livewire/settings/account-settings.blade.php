<div class="space-y-6">
<div class="">
<div>
<h2 class="text-lg font-semibold text-gray-900">Change Email</h2>
<p class="text-sm text-gray-500">Update the email address used to sign in.</p>
</div>
<form wire:submit.prevent="updateEmail" class="space-y-4">
<div>
<x-input-label for="settings_email" value="Email" />
<x-text-input id="settings_email" type="email" class="mt-1 block w-full" wire:model.live="email" autocomplete="email" />
<x-input-error class="mt-2" :messages="$errors->get('email')" />
</div>
<div>
<x-input-label for="settings_current_password_email" value="Current Password" />
<x-text-input id="settings_current_password_email" type="password" class="mt-1 block w-full" wire:model.live="currentPasswordForEmail" autocomplete="current-password" />
<x-input-error class="mt-2" :messages="$errors->get('currentPasswordForEmail')" />
</div>
<div class="flex justify-end">
<x-button type="submit">Save Email</x-button>
</div>
</form>
</div>
<div class="">
<div>
<h2 class="text-lg font-semibold text-gray-900">Currency Settings</h2>
<p class="text-sm text-gray-500">Control reporting currency and exchange rates for display.</p>
</div>
<form wire:submit.prevent="updateCurrencySettings" class="space-y-4">
<div>
<x-input-label for="settings_reporting_currency" value="Reporting Currency" />
<select id="settings_reporting_currency" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="reportingCurrency">
@foreach (\App\Domain\Shared\Enums\Currency::cases() as $option)
<option value="{{ $option->value }}">{{ $option->label() }}</option>
@endforeach
</select>
<x-input-error class="mt-2" :messages="$errors->get('reportingCurrency')" />
</div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
<div>
<x-input-label for="settings_usd_to_cad" value="USD → CAD Rate" />
<x-text-input id="settings_usd_to_cad" type="number" step="0.000001" class="mt-1 block w-full" wire:model.live="usdToCadRate" />
<x-input-error class="mt-2" :messages="$errors->get('usdToCadRate')" />
</div>
<div>
<x-input-label for="settings_cad_to_usd" value="CAD → USD Rate" />
<x-text-input id="settings_cad_to_usd" type="number" step="0.000001" class="mt-1 block w-full" wire:model.live="cadToUsdRate" />
<x-input-error class="mt-2" :messages="$errors->get('cadToUsdRate')" />
</div>
</div>
<div class="flex justify-end">
<x-button type="submit">Save Currency Settings</x-button>
</div>
</form>
</div>
<div class="">
<div>
<h2 class="text-lg font-semibold text-gray-900">Change Password</h2>
<p class="text-sm text-gray-500">Use a strong password to secure your account.</p>
</div>
<form wire:submit.prevent="updatePassword" class="space-y-4">
<div>
<x-input-label for="settings_current_password" value="Current Password" />
<x-text-input id="settings_current_password" type="password" class="mt-1 block w-full" wire:model.live="currentPassword" autocomplete="current-password" />
<x-input-error class="mt-2" :messages="$errors->get('currentPassword')" />
</div>
<div>
<x-input-label for="settings_password" value="New Password" />
<x-text-input id="settings_password" type="password" class="mt-1 block w-full" wire:model.live="password" autocomplete="new-password" />
<x-input-error class="mt-2" :messages="$errors->get('password')" />
</div>
<div>
<x-input-label for="settings_password_confirmation" value="Confirm Password" />
<x-text-input id="settings_password_confirmation" type="password" class="mt-1 block w-full" wire:model.live="password_confirmation" autocomplete="new-password" />
<x-input-error class="mt-2" :messages="$errors->get('password_confirmation')" />
</div>
<div class="flex justify-end">
<x-button type="submit">Save Password</x-button>
</div>
</form>
</div>
</div>

<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
 /**
 * Log the current user out of the application.
 */
 public function logout(Logout $logout): void
 {
 $logout();

 $this->redirect('/', navigate: true);
 }
}; ?>
<div
 x-data="{
 expanded: false,
 isMobile() {
 return window.innerWidth < 768;
 }
 }"
>
<!-- Backdrop for mobile (when expanded) -->
<div
 x-show="expanded && isMobile()"
 @click="expanded = false"
 x-transition:enter="transition-opacity ease-out duration-200"
 x-transition:enter-start="opacity-0"
 x-transition:enter-end="opacity-100"
 x-transition:leave="transition-opacity ease-in duration-150"
 x-transition:leave-start="opacity-100"
 x-transition:leave-end="opacity-0"
 class="fixed inset-0 bg-black/50 z-40 lg:hidden"
 ></div>
<!-- Sidebar -->
<aside
 @mouseenter="!isMobile() && (expanded = true)"
 @mouseleave="!isMobile() && (expanded = false)"
 @click="isMobile() && (expanded = !expanded)"
 :class="expanded ? 'w-60' : 'w-[60px]'"
 class="fixed left-0 top-0 h-screen bg-slate-800 transition-all duration-300 ease-in-out overflow-hidden z-50 flex-shrink-0"
 >
<!-- Navigation Items Container -->
<nav class="flex flex-col h-full py-4">
<!-- Top Navigation Items -->
<div class="flex-1 space-y-1 px-2">
<!-- Dashboard -->
<a
 href="{{ route('dashboard') }}"
 wire:navigate
 class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}"
 >
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
<path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
</svg>
<span
 x-show="expanded"
 x-transition:enter="transition ease-out duration-200"
 x-transition:enter-start="opacity-0 transform -translate-x-2"
 x-transition:enter-end="opacity-100 transform translate-x-0"
 class="label"
 >
 Dashboard
 </span>
</a>
<!-- Clients -->
<a
 href="{{ route('clients.index') }}"
 wire:navigate
 class="nav-item {{ request()->routeIs('clients.*') ? 'active' : '' }}"
 >
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
</svg>
<span
 x-show="expanded"
 x-transition:enter="transition ease-out duration-200"
 x-transition:enter-start="opacity-0 transform -translate-x-2"
 x-transition:enter-end="opacity-100 transform translate-x-0"
 class="label"
 >
 Clients
 </span>
</a>
<!-- Projects -->
<a
 href="{{ route('projects.index') }}"
 wire:navigate
 class="nav-item {{ request()->routeIs('projects.*') ? 'active' : '' }}"
 >
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0M12 12.75h.008v.008H12v-.008Z" />
</svg>
<span
 x-show="expanded"
 x-transition:enter="transition ease-out duration-200"
 x-transition:enter-start="opacity-0 transform -translate-x-2"
 x-transition:enter-end="opacity-100 transform translate-x-0"
 class="label"
 >
 Projects
 </span>
</a>
<!-- Invoices -->
<a
 href="{{ route('invoices.index') }}"
 wire:navigate
 class="nav-item {{ request()->routeIs('invoices.*') ? 'active' : '' }}"
 >
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
</svg>
<span
 x-show="expanded"
 x-transition:enter="transition ease-out duration-200"
 x-transition:enter-start="opacity-0 transform -translate-x-2"
 x-transition:enter-end="opacity-100 transform translate-x-0"
 class="label"
 >
 Invoices
 </span>
</a>
<!-- Tasks -->
<a
 href="{{ route('tasks.inbox') }}"
 wire:navigate
 class="nav-item {{ request()->routeIs('tasks.*') ? 'active' : '' }}"
 >
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 6.75A2.25 2.25 0 0 1 6.75 4.5h10.5A2.25 2.25 0 0 1 19.5 6.75v10.5A2.25 2.25 0 0 1 17.25 19.5H6.75A2.25 2.25 0 0 1 4.5 17.25V6.75Zm3 3.75h9m-9 3.75h6" />
</svg>
<span
 x-show="expanded"
 x-transition:enter="transition ease-out duration-200"
 x-transition:enter-start="opacity-0 transform -translate-x-2"
 x-transition:enter-end="opacity-100 transform translate-x-0"
 class="label"
 >
 Tasks
 </span>
</a>
<div class="ml-6 space-y-1" x-show="expanded">
<a href="{{ route('tasks.inbox') }}" wire:navigate class="block text-xs text-slate-300 hover:text-white {{ request()->routeIs('tasks.inbox') ? 'text-white' : '' }}">Inbox</a>
<a href="{{ route('tasks.today') }}" wire:navigate class="block text-xs text-slate-300 hover:text-white {{ request()->routeIs('tasks.today') ? 'text-white' : '' }}">Today</a>
<a href="{{ route('tasks.upcoming') }}" wire:navigate class="block text-xs text-slate-300 hover:text-white {{ request()->routeIs('tasks.upcoming') ? 'text-white' : '' }}">Upcoming</a>
<a href="{{ route('tasks.all') }}" wire:navigate class="block text-xs text-slate-300 hover:text-white {{ request()->routeIs('tasks.all') ? 'text-white' : '' }}">All Tasks</a>
<a href="{{ route('tasks.completed') }}" wire:navigate class="block text-xs text-slate-300 hover:text-white {{ request()->routeIs('tasks.completed') ? 'text-white' : '' }}">Completed</a>
<a href="{{ route('tasks.byProject') }}" wire:navigate class="block text-xs text-slate-300 hover:text-white {{ request()->routeIs('tasks.byProject') ? 'text-white' : '' }}">By Project</a>
</div>
<!-- Divider -->
<div class="border-t border-slate-700 my-2"></div>
<!-- Reports -->
<a
 href="{{ route('reports.financials.monthly') }}"
 wire:navigate
 class="nav-item {{ request()->routeIs('reports.*') ? 'active' : '' }}"
 >
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
</svg>
<span
 x-show="expanded"
 x-transition:enter="transition ease-out duration-200"
 x-transition:enter-start="opacity-0 transform -translate-x-2"
 x-transition:enter-end="opacity-100 transform translate-x-0"
 class="label"
 >
 Reports
 </span>
</a>
</div>
<!-- Bottom Navigation Items -->
<div class="space-y-1 px-2 border-t border-slate-700 pt-4">
<!-- Settings -->
<a
    href="{{ route('settings.account') }}"
    wire:navigate
    class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}"
    >
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
<path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
</svg>
<span
    x-show="expanded"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 transform -translate-x-2"
    x-transition:enter-end="opacity-100 transform translate-x-0"
    class="label"
    >
  Settings
  </span>
</a>

<div class="ml-6 space-y-1" x-show="expanded">
    <a href="{{ route('billing-profiles.index') }}" wire:navigate class="block text-xs text-slate-300 hover:text-white {{ request()->routeIs('billing-profiles.*') ? 'text-white' : '' }}">Billing Profiles</a>
</div>
<!-- Logout -->
<button
 wire:click="logout"
 class="nav-item w-full text-left"
 >
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
<path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15m-3 0-3-3m0 0 3-3m-3 3H15" />
</svg>
<span
 x-show="expanded"
 x-transition:enter="transition ease-out duration-200"
 x-transition:enter-start="opacity-0 transform -translate-x-2"
 x-transition:enter-end="opacity-100 transform translate-x-0"
 class="label"
 >
 Logout
 </span>
</button>
</div>
</nav>
</aside>
</div>

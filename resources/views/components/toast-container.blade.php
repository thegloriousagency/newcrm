@php
    $toasts = app(\App\Services\ToastService::class)->getToasts();
@endphp

<div
    x-data="toastManager"
    x-init="initToasts(@js($toasts))"
    class="fixed bottom-4 left-4 z-[9999] w-full max-w-md pointer-events-none"
    style="position: fixed; bottom: 1rem; left: 1rem;"
    aria-live="polite"
>
    <div class="flex flex-col-reverse gap-2">
        <template x-for="(toast, index) in toasts" :key="toast.id || index">
            <div
                x-show="true"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 transform translate-y-2"
                x-transition:enter-end="opacity-100 transform translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 transform translate-y-0"
                x-transition:leave-end="opacity-0 transform translate-y-2"
                @mouseenter="pauseTimer(toast.id)"
                @mouseleave="resumeTimer(toast.id)"
                class="pointer-events-auto rounded-lg border shadow-lg p-4 flex items-start gap-3 w-full"
                :class="{
                    'bg-green-50 border-green-200 text-green-800': toast.type === 'success',
                    'bg-red-50 border-red-200 text-red-800': toast.type === 'error',
                    'bg-yellow-50 border-yellow-200 text-yellow-800': toast.type === 'warning',
                    'bg-blue-50 border-blue-200 text-blue-800': toast.type === 'info'
                }"
                role="alert"
                :aria-live="toast.type === 'error' || toast.type === 'warning' ? 'assertive' : 'polite'"
            >
                <!-- Icon -->
                <div class="flex-shrink-0" :class="{
                    'text-green-500': toast.type === 'success',
                    'text-red-500': toast.type === 'error',
                    'text-yellow-500': toast.type === 'warning',
                    'text-blue-500': toast.type === 'info'
                }">
                    <!-- Success Icon -->
                    <svg x-show="toast.type === 'success'" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <!-- Error Icon -->
                    <svg x-show="toast.type === 'error'" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                    </svg>
                    <!-- Warning Icon -->
                    <svg x-show="toast.type === 'warning'" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <!-- Info Icon -->
                    <svg x-show="toast.type === 'info'" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                </div>

                <!-- Content -->
                <div class="flex-1 min-w-0">
                    <p x-show="toast.title" x-text="toast.title" class="text-sm font-semibold"></p>
                    <p x-text="toast.message" class="text-sm" :class="{ 'mt-1': toast.title }"></p>
                </div>

                <!-- Close Button -->
                <button
                    @click="remove(toast.id)"
                    type="button"
                    class="flex-shrink-0 inline-flex text-gray-400 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 rounded"
                    aria-label="Close notification"
                >
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                    </svg>
                </button>
            </div>
        </template>
    </div>
</div>

@push('scripts')
<script>
if (!window.toastManagerInitialized) {
    window.toastManagerInitialized = true;

    document.addEventListener('alpine:init', () => {
        Alpine.data('toastManager', () => ({
            toasts: [],
            hoveredId: null,
            timers: {},
            eventListenerAdded: false,

            initToasts(initialToasts) {
                console.log('Toast manager initialized', initialToasts);
                this.toasts = initialToasts || [];

                // Ensure each toast has an ID
                this.toasts.forEach(toast => {
                    if (!toast.id) toast.id = this.generateId();
                    if (!toast.timeout) toast.timeout = {{ config('toast.default_timeout', 5000) }};
                    this.startTimer(toast.id, toast.timeout);
                });

                // Only add event listener once
                if (!this.eventListenerAdded) {
                    this.eventListenerAdded = true;
                    window.addEventListener('toast:show', (e) => {
                        console.log('Toast event received', e.detail);
                        this.add(e.detail);
                    });
                }
            },

            add(toast) {
                // Ensure unique ID
                if (!toast.id) {
                    toast.id = this.generateId();
                }

                // Check if toast with this ID already exists
                if (this.toasts.find(t => t.id === toast.id)) {
                    console.log('Toast with ID already exists, skipping', toast.id);
                    return;
                }

                if (!toast.timeout) {
                    toast.timeout = {{ config('toast.default_timeout', 5000) }};
                }

                console.log('Adding toast', toast);
                this.toasts.unshift(toast);

                const maxVisible = {{ config('toast.max_visible', 5) }};
                if (this.toasts.length > maxVisible) {
                    const removed = this.toasts.splice(maxVisible);
                    removed.forEach(t => this.clearTimer(t.id));
                }

                this.startTimer(toast.id, toast.timeout);
            },

            remove(id) {
                console.log('Removing toast', id);
                this.toasts = this.toasts.filter(t => t.id !== id);
                this.clearTimer(id);
            },

            clearTimer(id) {
                if (this.timers[id]) {
                    clearTimeout(this.timers[id]);
                    delete this.timers[id];
                }
            },

            startTimer(id, timeout) {
                this.clearTimer(id);
                this.timers[id] = setTimeout(() => {
                    if (this.hoveredId !== id) {
                        this.remove(id);
                    }
                }, timeout);
            },

            pauseTimer(id) {
                this.hoveredId = id;
                this.clearTimer(id);
            },

            resumeTimer(id) {
                this.hoveredId = null;
                const toast = this.toasts.find(t => t.id === id);
                if (toast) {
                    this.startTimer(id, toast.timeout);
                }
            },

            generateId() {
                return 'toast-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
            }
        }));
    });
}
</script>
@endpush

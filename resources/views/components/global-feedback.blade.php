
@php
    $initialMessages = [];

    foreach (['success', 'error', 'warning', 'info'] as $type) {
        if (session()->has($type)) {
            $initialMessages[] = [
                'type' => $type,
                'message' => session($type),
            ];
        }
    }

    if ($errors->any()) {
        $initialMessages[] = [
            'type' => 'error',
            'message' => $errors->first(),
        ];
    }
@endphp

<div
    x-data="globalFeedback(@js($initialMessages))"
    @submit.window="handleSubmit($event)"
    @click.window="handleClick($event)"
>
    {{-- Global Toast Messages --}}
    <div
        class="fixed top-5 right-5 z-[10000] flex flex-col gap-3 w-[calc(100%-2rem)] max-w-sm pointer-events-none"
        aria-live="polite"
        aria-atomic="false"
    >
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-cloak
                x-show="toast.visible"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-x-5"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0 translate-x-5"
                class="pointer-events-auto flex items-start gap-3 p-4 rounded-xl shadow-xl border bg-white"
                :class="{
                    'border-green-200': toast.type === 'success',
                    'border-red-200': toast.type === 'error',
                    'border-yellow-200': toast.type === 'warning',
                    'border-blue-200': toast.type === 'info'
                }"
                role="alert"
            >
                <div
                    class="w-10 h-10 flex items-center justify-center rounded-full shrink-0"
                    :class="{
                        'bg-green-100 text-green-600': toast.type === 'success',
                        'bg-red-100 text-red-600': toast.type === 'error',
                        'bg-yellow-100 text-yellow-600': toast.type === 'warning',
                        'bg-blue-100 text-blue-600': toast.type === 'info'
                    }"
                >
                    <i
                        class="fas"
                        :class="{
                            'fa-check': toast.type === 'success',
                            'fa-times': toast.type === 'error',
                            'fa-exclamation': toast.type === 'warning',
                            'fa-info': toast.type === 'info'
                        }"
                    ></i>
                </div>

                <div class="flex-1 min-w-0">
                    <p
                        class="font-bold text-gray-800 capitalize"
                        x-text="toast.type"
                    ></p>

                    <p
                        class="text-sm text-gray-600 mt-1 break-words"
                        x-text="toast.message"
                    ></p>
                </div>

                <button
                    type="button"
                    @click="removeToast(toast.id)"
                    class="text-gray-400 hover:text-gray-700"
                    aria-label="Close notification"
                >
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </template>
    </div>

    {{-- Global Loading Overlay --}}
    <div
        x-cloak
        x-show="loading"
        x-transition.opacity
        class="fixed inset-0 z-[9999] bg-gray-900/40 backdrop-blur-sm flex items-center justify-center"
        role="status"
        aria-live="polite"
    >
        <div class="bg-white rounded-2xl shadow-2xl px-8 py-7 flex flex-col items-center min-w-[180px]">

            <div class="relative w-14 h-14">
                <div class="absolute inset-0 rounded-full border-4 border-green-100"></div>

                <div class="absolute inset-0 rounded-full border-4 border-transparent border-t-green-600 animate-spin"></div>
            </div>

            <p
                class="mt-4 text-gray-800 font-semibold"
                x-text="loadingMessage"
            ></p>

            <p class="text-sm text-gray-400 mt-1">
                Please wait...
            </p>
        </div>
    </div>
</div>

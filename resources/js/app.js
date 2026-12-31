
import Alpine from 'alpinejs';

window.Alpine = Alpine;

/*
|--------------------------------------------------------------------------
| Global Feedback API
|--------------------------------------------------------------------------
| Available throughout Backend and Frontend.
*/

const dispatchFeedbackEvent = (eventName, detail = {}) => {
    window.dispatchEvent(
        new CustomEvent(eventName, { detail })
    );
};

window.GlobalFeedback = {
    /*
    |--------------------------------------------------------------------------
    | Loading Counter
    |--------------------------------------------------------------------------
    */

    loadingCount: 0,

    startLoading(message = 'Loading...') {
        this.loadingCount++;

        this.showLoading(message);
    },

    stopLoading() {
        this.loadingCount = Math.max(0, this.loadingCount - 1);

        if (this.loadingCount === 0) {
            this.hideLoading();
        }
    },

    /*
    |--------------------------------------------------------------------------
    | Toast Notifications
    |--------------------------------------------------------------------------
    */

    success(message) {
        dispatchFeedbackEvent('global-feedback:toast', {
            type: 'success',
            message,
        });
    },

    error(message) {
        dispatchFeedbackEvent('global-feedback:toast', {
            type: 'error',
            message,
        });
    },

    warning(message) {
        dispatchFeedbackEvent('global-feedback:toast', {
            type: 'warning',
            message,
        });
    },

    info(message) {
        dispatchFeedbackEvent('global-feedback:toast', {
            type: 'info',
            message,
        });
    },

    /*
    |--------------------------------------------------------------------------
    | Manual Loading
    |--------------------------------------------------------------------------
    */

    showLoading(message = 'Loading...') {
        dispatchFeedbackEvent('global-feedback:loading', {
            visible: true,
            message,
        });
    },

    hideLoading() {
        dispatchFeedbackEvent('global-feedback:loading', {
            visible: false,
        });
    },

    /*
    |--------------------------------------------------------------------------
    | Global Fetch API
    |--------------------------------------------------------------------------
    */

    async request(url, options = {}) {
        const {
            loadingMessage = 'Processing...',
            successMessage = null,
            errorMessage = null,
            showLoading = true,
            showError = true,
            ...fetchOptions
        } = options;

        if (showLoading) {
            window.GlobalFeedback.startLoading(loadingMessage);
        }

        try {
            const headers = new Headers(fetchOptions.headers || {});

            headers.set('Accept', 'application/json');
            headers.set('X-Requested-With', 'XMLHttpRequest');

            const csrfToken = document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute('content');

            if (csrfToken) {
                headers.set('X-CSRF-TOKEN', csrfToken);
            }

            const response = await fetch(url, {
                ...fetchOptions,
                headers,
                credentials: fetchOptions.credentials || 'same-origin',
            });

            const contentType = response.headers.get('content-type') || '';

            let data = null;

            if (contentType.includes('application/json')) {
                data = await response.json();
            } else {
                data = await response.text();
            }

            if (!response.ok) {
                let message = data?.message || 'Request failed.';

                if (data?.errors) {
                    const firstError = Object.values(data.errors)
                        .flat()
                        .find(Boolean);

                    if (firstError) {
                        message = firstError;
                    }
                }

                throw new Error(message);
            }

            if (successMessage) {
                window.GlobalFeedback.success(successMessage);
            }

            return data;

        } catch (error) {
            if (showError) {
                window.GlobalFeedback.error(
                    errorMessage ||
                    error.message ||
                    'Something went wrong.'
                );
            }

            throw error;

        } finally {
            if (showLoading) {
                window.GlobalFeedback.stopLoading();
            }
        }
    },

    /*
    |--------------------------------------------------------------------------
    | Global AJAX Form Submit
    |--------------------------------------------------------------------------
    */

    async submitForm(form, options = {}) {
        if (!(form instanceof HTMLFormElement)) {
            throw new Error('Invalid form element.');
        }

        if (form.dataset.ajaxSubmitting === 'true') {
            return null;
        }

        if (!form.reportValidity()) {
            return null;
        }

        form.dataset.ajaxSubmitting = 'true';

        const submitButtons = Array.from(
            form.querySelectorAll(
                'button[type="submit"], input[type="submit"]'
            )
        );

        submitButtons.forEach(button => {
            button.disabled = true;
        });

        try {
            const formData = new FormData(form);

            const methodOverride = formData.get('_method');

            const method = String(
                methodOverride || form.method || 'POST'
            ).toUpperCase();

            const url = options.url || form.action;

            const result = await window.GlobalFeedback.request(url, {
                method,

                body: ['GET', 'HEAD'].includes(method)
                    ? undefined
                    : formData,

                loadingMessage: options.loadingMessage || 'Submitting...',

                successMessage: options.successMessage || null,

                errorMessage: options.errorMessage || null,

                showLoading: options.showLoading !== false,

                showError: options.showError !== false,
            });

            if (typeof options.onSuccess === 'function') {
                await options.onSuccess(result);
            }

            return result;

        } catch (error) {
            if (typeof options.onError === 'function') {
                await options.onError(error);
            }

            return null;

        } finally {
            form.dataset.ajaxSubmitting = 'false';

            submitButtons.forEach(button => {
                button.disabled = false;
            });
        }
    },
};

/*
|--------------------------------------------------------------------------
| Global Feedback Alpine Component
|--------------------------------------------------------------------------
*/

Alpine.data('globalFeedback', (initialMessages = []) => ({
    toasts: [],

    loading: false,

    loadingMessage: 'Loading...',

    init() {
        // Initial Laravel Session Flash Messages
        initialMessages.forEach(item => {
            this.showToast(item.type, item.message);
        });

        // Listen for Toast Events
        window.addEventListener('global-feedback:toast', event => {
            this.showToast(
                event.detail.type,
                event.detail.message
            );
        });

        // Listen for Loading Events
        window.addEventListener('global-feedback:loading', event => {
            this.loading = Boolean(event.detail.visible);

            if (event.detail.message) {
                this.loadingMessage = event.detail.message;
            }
        });

        // Reset Loading when returning through Browser History
        window.addEventListener('pageshow', () => {
            this.loading = false;

            window.GlobalFeedback.loadingCount = 0;
        });
    },

    /*
    |--------------------------------------------------------------------------
    | Toast Management
    |--------------------------------------------------------------------------
    */

    showToast(type, message) {
        const id = Date.now() + Math.random();

        this.toasts.push({
            id,
            type,
            message: String(message),
            visible: true,
        });

        setTimeout(() => {
            this.removeToast(id);
        }, 5000);
    },

    removeToast(id) {
        const toast = this.toasts.find(
            item => item.id === id
        );

        if (!toast) return;

        toast.visible = false;

        setTimeout(() => {
            this.toasts = this.toasts.filter(
                item => item.id !== id
            );
        }, 300);
    },

    /*
    |--------------------------------------------------------------------------
    | Automatic Form Loading
    |--------------------------------------------------------------------------
    */

    handleSubmit(event) {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) return;

        if (form.dataset.noLoading !== undefined) return;

        // AJAX Forms manage their own Loading state
        if (form.dataset.ajaxSubmitting === 'true') return;

        const method = (form.method || 'GET').toUpperCase();

        if (method === 'GET') return;

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';

        this.loadingMessage = 'Submitting...';

        this.loading = true;

        // Fallback if navigation is cancelled or interrupted
        setTimeout(() => {
            if (document.contains(form)) {
                form.dataset.submitting = 'false';

                this.loading = false;
            }
        }, 30000);
    },

    /*
    |--------------------------------------------------------------------------
    | Automatic Page Navigation Loading
    |--------------------------------------------------------------------------
    */

    handleClick(event) {
        if (!(event.target instanceof Element)) return;

        const link = event.target.closest('a');

        if (!link) return;

        if (link.dataset.noLoading !== undefined) return;

        if (event.defaultPrevented) return;

        if (event.button !== 0) return;

        if (
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        if (
            link.target === '_blank' ||
            link.hasAttribute('download') ||
            link.hasAttribute('disabled')
        ) {
            return;
        }

        const url = new URL(link.href, window.location.href);

        if (url.origin !== window.location.origin) return;

        // Ignore empty links and JavaScript-only links.
        if (
            !link.getAttribute('href') ||
            link.getAttribute('href') === '#' ||
            link.getAttribute('href')?.startsWith('javascript:')
        ) {
            return;
        }

        // Ignore same-page hash navigation.
        if (
            url.pathname === window.location.pathname &&
            url.search === window.location.search &&
            url.hash
        ) {
            return;
        }

        // Ignore links pointing to the current page.
        if (
            url.pathname === window.location.pathname &&
            url.search === window.location.search &&
            !url.hash
        ) {
            return;
        }

        this.loadingMessage = 'Loading page...';
        this.loading = true;
    },
}));

/*
|--------------------------------------------------------------------------
| Start Alpine
|--------------------------------------------------------------------------
*/

Alpine.start();

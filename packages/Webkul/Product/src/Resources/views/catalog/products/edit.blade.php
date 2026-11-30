<x-admin::layouts>
    <x-slot:title>
        @lang('catalog::app.products.edit.title')
    </x-slot>

    <form
        method="POST"
        action="{{ route('admin.catalog.products.update', $product->id) }}"
    >
        @csrf
        @method('PUT')

        <div class="flex flex-col gap-4">
            <!-- Sticky page header -->
            <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
                <div class="flex flex-col gap-2">
                    <x-admin::breadcrumbs
                        name="admin.catalog.products.edit"
                        :entity="$product"
                    />

                    <div class="text-xl font-bold dark:text-white">
                        @lang('catalog::app.products.edit.title')
                    </div>
                </div>

                <div class="flex items-center gap-x-2.5">
                    {{-- Separate from the update form: a DELETE must never ride the submit button. --}}
                    <button
                        type="button"
                        data-delete-offering
                        data-confirm-title="@lang('catalog::app.products.delete-confirm.title')"
                        data-confirm-message="@lang('catalog::app.products.delete-confirm.message', ['name' => $product->name])"
                        data-confirm-agree="@lang('catalog::app.products.delete-confirm.agree-btn')"
                        data-confirm-disagree="@lang('catalog::app.products.delete-confirm.disagree-btn')"
                        class="transparent-button !text-red-600 hover:!bg-red-50 dark:!text-red-500"
                    >
                        <span class="icon-delete text-xl"></span>

                        <span>@lang('catalog::app.products.delete-btn')</span>
                    </button>

                    <a
                        href="{{ route('admin.catalog.products.index') }}"
                        class="secondary-button"
                    >
                        @lang('catalog::app.products.cancel-btn')
                    </a>

                    <button
                        type="submit"
                        class="primary-button"
                    >
                        @lang('catalog::app.products.save-btn')
                    </button>
                </div>
            </div>

            @include('catalog::catalog.products.form')
        </div>
    </form>

    {{-- Target of the confirm modal; lives outside the update form so it cannot be submitted with it. --}}
    <form
        id="catalog-product-delete-form"
        data-delete-form
        method="POST"
        action="{{ route('admin.catalog.products.destroy', $product->id) }}"
        class="hidden"
    >
        @csrf
        @method('DELETE')
    </form>

    @push('scripts')
        <script>
            (() => {
                const initialize = () => {
                    const button = document.querySelector('[data-delete-offering]');
                    const form = document.querySelector('[data-delete-form]');

                    if (! button || ! form || button.dataset.initialized) {
                        return;
                    }

                    button.dataset.initialized = 'true';

                    button.addEventListener('click', () => {
                        const agree = () => form.submit();

                        // The confirm modal is rendered by the admin layout; fall back to
                        // the native dialog if the admin bundle has not booted yet.
                        if (! window.emitter || typeof window.emitter.emit !== 'function') {
                            if (window.confirm(button.dataset.confirmMessage)) {
                                agree();
                            }

                            return;
                        }

                        window.emitter.emit('open-confirm-modal', {
                            title: button.dataset.confirmTitle,
                            message: button.dataset.confirmMessage,
                            options: {
                                btnDisagree: button.dataset.confirmDisagree,
                                btnAgree: button.dataset.confirmAgree,
                            },
                            agree,
                        });
                    });
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initialize);
                } else {
                    initialize();
                }
            })();
        </script>
    @endpush
</x-admin::layouts>

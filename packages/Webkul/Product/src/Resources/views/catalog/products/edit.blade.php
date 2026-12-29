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
</x-admin::layouts>

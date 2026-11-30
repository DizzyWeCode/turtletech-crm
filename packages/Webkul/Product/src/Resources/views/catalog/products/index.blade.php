<x-admin::layouts>
    <x-slot:title>
        @lang('catalog::app.menu.products')
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="text-xl font-bold dark:text-white">@lang('catalog::app.menu.products')</div>
            <a href="{{ route('admin.catalog.products.create') }}" class="primary-button">Create</a>
        </div>

        <div class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <x-admin::datagrid :src="route('admin.catalog.products.index')" ref="catalogProductsDatagrid" />
        </div>
    </div>
</x-admin::layouts>
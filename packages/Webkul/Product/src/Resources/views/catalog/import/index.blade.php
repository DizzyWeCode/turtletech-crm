<x-admin::layouts>
    <x-slot:title>Import website mapping</x-slot:title>

    <div class="flex flex-col gap-4">
        <div class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <p class="mb-4 text-sm">
                Imports the TurtleTech website services mapping CSV into the catalog.
            </p>

            <form method="POST" action="{{ route('admin.catalog.import.store') }}">
                @csrf
                <button type="submit" class="primary-button">Run import</button>
            </form>
        </div>
    </div>
</x-admin::layouts>
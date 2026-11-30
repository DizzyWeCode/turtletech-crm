<x-admin::layouts>
    <x-slot:title>Categories</x-slot:title>

    <div class="flex flex-col gap-4">
        <div class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <form method="POST" action="{{ route('admin.catalog.categories.store') }}" class="flex items-end gap-3">
                @csrf
                <div class="flex-1">
                    <label class="block text-sm font-medium">Name</label>
                    <input type="text" name="name" required class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2" />
                </div>
                <button type="submit" class="primary-button">Add</button>
            </form>

            <table class="mt-6 w-full text-sm">
                <thead>
                    <tr class="text-left">
                        <th class="py-2">Name</th>
                        <th class="py-2">Slug</th>
                        <th class="py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr class="border-t border-gray-200 dark:border-gray-800">
                            <td class="py-2">{{ $category->name }}</td>
                            <td class="py-2">{{ $category->slug }}</td>
                            <td class="py-2 text-right">
                                <form method="POST" action="{{ route('admin.catalog.categories.destroy', $category->id) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
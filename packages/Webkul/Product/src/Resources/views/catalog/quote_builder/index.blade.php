<x-admin::layouts>
    <x-slot:title>Quote builder</x-slot:title>

    @php
        $inputClass = 'mt-1 w-full rounded border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300';
    @endphp

    <form id="catalog-quote-form" method="POST" action="{{ route('admin.catalog.quote_builder.create') }}" class="flex flex-col gap-4 dark:text-gray-300">
        @csrf
        <div class="flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 dark:border-gray-800 dark:bg-gray-900">
            <h1 class="text-xl font-bold dark:text-white">Quote builder</h1>
            <button type="submit" class="primary-button">Generate quote</button>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded border border-red-300 p-4 text-sm text-red-600">
                <p>Please correct the following errors.</p>
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="quote-lead" class="block text-sm font-medium">Lead *</label>
                    <select id="quote-lead" name="lead_id" required class="{{ $inputClass }}">
                        @foreach ($leads as $lead)
                            <option value="{{ $lead->id }}" @selected(old('lead_id') == $lead->id)>{{ $lead->title }}</option>
                        @endforeach
                    </select>
                    @error('lead_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="quote-subject" class="block text-sm font-medium">Subject *</label>
                    <input id="quote-subject" name="subject" required maxlength="255" value="{{ old('subject') }}" class="{{ $inputClass }}">
                    @error('subject')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="mt-4">
                <label for="quote-description" class="block text-sm font-medium">Description</label>
                <textarea id="quote-description" name="description" rows="3" class="{{ $inputClass }}">{{ old('description') }}</textarea>
                @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </section>

        @foreach (['catalog_rows' => 'Catalog offerings', 'custom_lines' => 'Custom lines'] as $kind => $heading)
            <section class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold dark:text-white">{{ $heading }}</h2>
                    <button type="button" data-add="{{ $kind }}" class="secondary-button">{{ $kind === 'catalog_rows' ? 'Add offering' : 'Add custom line' }}</button>
                </div>
                @if ($kind === 'catalog_rows')
                    <p class="mb-3 text-sm text-gray-500">Leave unit price blank to use the catalog sell price. Parts expand automatically; a price override is the final offering price.</p>
                @endif
                @error($kind)<p class="mb-2 text-sm text-red-600">{{ $message }}</p>@enderror
                <div data-rows="{{ $kind }}" class="flex flex-col gap-3">
                    @foreach (old($kind, []) as $index => $line)
                        @include('catalog::catalog.quote_builder.row', compact('kind', 'index', 'line'))
                    @endforeach
                </div>
            </section>
        @endforeach
    </form>

    @foreach (['catalog_rows', 'custom_lines'] as $kind)
        <template id="{{ $kind }}-template">
            @include('catalog::catalog.quote_builder.row', ['kind' => $kind, 'index' => '__INDEX__', 'line' => []])
        </template>
    @endforeach

    @push('scripts')
        <script>
            (() => {
                const initialize = () => {
                    const form = document.getElementById('catalog-quote-form');
                    if (!form || form.dataset.initialized) return;
                    form.dataset.initialized = 'true';
                    for (const kind of ['catalog_rows', 'custom_lines']) {
                        const rows = form.querySelector('[data-rows="' + kind + '"]');
                        let nextIndex = Math.max(-1, ...Array.from(rows.children, row => Number(row.dataset.index))) + 1;
                        form.querySelector('[data-add="' + kind + '"]').addEventListener('click', () => {
                            rows.insertAdjacentHTML('beforeend', document.getElementById(kind + '-template').innerHTML.replaceAll('__INDEX__', String(nextIndex++)));
                            rows.lastElementChild.querySelector('input, select').focus();
                        });
                        rows.addEventListener('click', event => {
                            const button = event.target.closest('[data-remove]');
                            if (button) button.closest('[data-line]').remove();
                        });
                        rows.addEventListener('change', event => {
                            if (!event.target.matches('[data-offering]')) return;
                            const option = event.target.selectedOptions[0];
                            event.target.closest('[data-line]').querySelector('[data-price]').placeholder = option.dataset.price || 'Catalog price';
                        });
                    }
                };
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
                else initialize();
            })();
        </script>
    @endpush
</x-admin::layouts>

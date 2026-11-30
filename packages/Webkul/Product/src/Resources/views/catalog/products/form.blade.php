@php
    $product = $product ?? null;
    $inputClass = 'w-full rounded border border-gray-300 px-2.5 py-2 text-sm font-normal text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400';
    $labelClass = 'mb-1.5 block text-sm font-medium text-gray-800 dark:text-white';
    $parts = old('parts', $product ? $product->bundleComponents->toArray() : []);
@endphp

<div id="catalog-product-form" class="flex flex-col gap-4 dark:text-gray-300">
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-700 dark:border-red-800 dark:bg-red-950 dark:text-red-300">
            <p class="mb-2 font-semibold">@lang('catalog::app.products.errors-title')</p>

            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex gap-2.5 max-xl:flex-wrap">
        <!-- Left column -->
        <div class="flex flex-1 flex-col gap-2.5 max-xl:flex-auto">
            <!-- General -->
            <div class="box-shadow rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                    @lang('catalog::app.products.general')
                </p>

                <div class="grid grid-cols-1 gap-x-4 md:grid-cols-2">
                    <!-- SKU -->
                    <div class="mb-4">
                        <label for="product-sku" class="{{ $labelClass }}">
                            @lang('catalog::app.products.fields.sku')
                        </label>

                        <input
                            id="product-sku"
                            name="sku"
                            type="text"
                            value="{{ old('sku', $product?->sku) }}"
                            maxlength="64"
                            class="{{ $inputClass }}"
                        >

                        @error('sku')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Name -->
                    <div class="mb-4">
                        <label for="product-name" class="{{ $labelClass }}">
                            @lang('catalog::app.products.fields.name')
                            <span class="text-red-600">*</span>
                        </label>

                        <input
                            id="product-name"
                            name="name"
                            type="text"
                            value="{{ old('name', $product?->name) }}"
                            maxlength="255"
                            required
                            class="{{ $inputClass }}"
                        >

                        @error('name')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Unit -->
                    <div class="mb-4">
                        <label for="product-unit" class="{{ $labelClass }}">
                            @lang('catalog::app.products.fields.unit')
                        </label>

                        <input
                            id="product-unit"
                            name="unit"
                            type="text"
                            value="{{ old('unit', $product?->unit) }}"
                            maxlength="32"
                            class="{{ $inputClass }}"
                        >

                        @error('unit')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Base price -->
                    <div class="mb-4">
                        <label for="product-price" class="{{ $labelClass }}">
                            @lang('catalog::app.products.fields.price')
                        </label>

                        <input
                            id="product-price"
                            name="price"
                            type="number"
                            min="0"
                            max="99999999.9999"
                            step="0.0001"
                            value="{{ old('price', $product?->price) }}"
                            class="{{ $inputClass }}"
                        >

                        @error('price')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Type -->
                    <div class="mb-4">
                        <label for="product-type" class="{{ $labelClass }}">
                            @lang('catalog::app.products.fields.type')
                            <span class="text-red-600">*</span>
                        </label>

                        <select id="product-type" name="type" required class="{{ $inputClass }}">
                            @foreach (['good', 'service', 'subscription'] as $type)
                                <option value="{{ $type }}" @selected(old('type', $product?->type ?? 'service') === $type)>
                                    @lang('catalog::app.products.types.'.$type)
                                </option>
                            @endforeach
                        </select>

                        @error('type')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Description -->
                    <div class="mb-4 md:col-span-2">
                        <label for="product-description" class="{{ $labelClass }}">
                            @lang('catalog::app.products.fields.description')
                        </label>

                        <textarea
                            id="product-description"
                            name="description"
                            rows="4"
                            class="{{ $inputClass }}"
                        >{{ old('description', $product?->description) }}</textarea>

                        @error('description')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Subscription billing -->
                    <div
                        data-billing
                        class="md:col-span-2"
                        @if (old('type', $product?->type ?? 'service') !== 'subscription') hidden @endif
                    >
                        <div class="grid grid-cols-1 gap-x-4 md:grid-cols-2">
                            <div class="mb-4">
                                <label for="billing-interval" class="{{ $labelClass }}">
                                    @lang('catalog::app.products.fields.billing-interval')
                                </label>

                                <input
                                    id="billing-interval"
                                    name="billing_interval"
                                    maxlength="16"
                                    value="{{ old('billing_interval', $product?->billing_interval) }}"
                                    placeholder="@lang('catalog::app.products.fields.billing-interval-placeholder')"
                                    class="{{ $inputClass }}"
                                >

                                @error('billing_interval')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="billing-term" class="{{ $labelClass }}">
                                    @lang('catalog::app.products.fields.billing-term')
                                </label>

                                <input
                                    id="billing-term"
                                    type="number"
                                    min="1"
                                    step="1"
                                    name="billing_term_months"
                                    value="{{ old('billing_term_months', $product?->billing_term_months) }}"
                                    class="{{ $inputClass }}"
                                >

                                @error('billing_term_months')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Parts -->
            <div class="box-shadow rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-1 flex items-center justify-between gap-2">
                    <p class="text-base font-semibold text-gray-800 dark:text-white">
                        @lang('catalog::app.products.parts')
                    </p>

                    <button
                        type="button"
                        data-add-part
                        class="secondary-button"
                    >
                        @lang('catalog::app.products.add-part')
                    </button>
                </div>

                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                    @lang('catalog::app.products.parts-help')
                </p>

                @error('parts')
                    <p class="mb-2 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <div data-parts class="flex flex-col gap-3">
                    @foreach ($parts as $index => $part)
                        @include('catalog::catalog.products.part', compact('index', 'part'))
                    @endforeach
                </div>

                <div data-custom-price class="mt-4" @if (! count($parts)) hidden @endif>
                    <input type="hidden" name="price_is_custom" value="0">

                    <label class="inline-flex items-center gap-2 text-sm text-gray-800 dark:text-gray-300">
                        <input
                            type="checkbox"
                            name="price_is_custom"
                            value="1"
                            @checked(old('price_is_custom', $product?->price_is_custom ?? false))
                        >

                        <span>@lang('catalog::app.products.fields.price-is-custom')</span>
                    </label>

                    @error('price_is_custom')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Rolled-up sell price -->
                <div class="mt-4 flex items-center justify-between gap-3 rounded-md border border-gray-300 bg-gray-50 px-3 py-2.5 dark:border-gray-800 dark:bg-gray-950">
                    <div>
                        <p class="text-sm font-medium text-gray-800 dark:text-white">
                            @lang('catalog::app.products.fields.sell-price')
                        </p>

                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            @lang('catalog::app.products.fields.sell-price-help')
                        </p>
                    </div>

                    <p class="text-base font-semibold text-gray-800 dark:text-white" data-sell-price>
                        {{ core()->formatBasePrice($sellPrice ?? 0) }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Right column -->
        <div class="flex w-[360px] max-w-full flex-col gap-2.5 max-sm:w-full">
            <x-admin::accordion>
                <x-slot:header>
                    <div class="flex items-center justify-between">
                        <p class="p-2.5 text-base font-semibold text-gray-800 dark:text-white">
                            @lang('catalog::app.products.settings')
                        </p>
                    </div>
                </x-slot>

                <x-slot:content>
                    <!-- Categories -->
                    <div class="mb-4">
                        <p class="{{ $labelClass }}">
                            @lang('catalog::app.products.fields.categories')
                        </p>

                        @php
                            $selectedCategories = array_map('intval', old('categories', $product ? $product->categories->pluck('id')->all() : []));
                        @endphp

                        <div class="mt-1 flex max-h-48 flex-col gap-2 overflow-y-auto rounded border border-gray-300 p-2.5 dark:border-gray-800">
                            @forelse ($categories as $category)
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-800 dark:text-gray-300">
                                    <input
                                        type="checkbox"
                                        name="categories[]"
                                        value="{{ $category->id }}"
                                        @checked(in_array($category->id, $selectedCategories))
                                    >

                                    <span>{{ $category->name }}</span>
                                </label>
                            @empty
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    @lang('catalog::app.products.fields.categories-empty')
                                </p>
                            @endforelse
                        </div>

                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            @lang('catalog::app.products.fields.categories-help')
                        </p>

                        @error('categories')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div class="mb-0">
                        <label class="{{ $labelClass }}">
                            @lang('catalog::app.products.fields.active')
                        </label>

                        <input type="hidden" name="active" value="0">

                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-800 dark:text-gray-300">
                            <input
                                type="checkbox"
                                name="active"
                                value="1"
                                @checked(old('active', $product?->active ?? true))
                            >

                            <span>@lang('catalog::app.products.fields.active')</span>
                        </label>

                        @error('active')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </x-slot>
            </x-admin::accordion>
        </div>
    </div>
</div>

<template id="catalog-part-template">
    @include('catalog::catalog.products.part', ['index' => '__INDEX__', 'part' => []])
</template>

@push('scripts')
<script>
    (() => {
        const money = (() => {
            const meta = document.querySelector('meta[name="currency"]');
            const localeMeta = document.querySelector('meta[http-equiv="content-language"]');
            const currency = meta ? JSON.parse(meta.content) : null;
            const locale = localeMeta ? localeMeta.content.replace(/([a-z]{2})_([A-Z]{2})/g, '$1-$2') : 'en';

            return price => currency
                ? new Intl.NumberFormat(locale, { style: 'currency', currency: currency.code }).format(price)
                : price.toFixed(2);
        })();

        // Searchable offering picker. The native select stays in the DOM and keeps
        // submitting the value; the picker only mirrors the select's own options so
        // it can also be used on rows cloned from the part template.
        const setupOfferingPicker = picker => {
            if (picker.dataset.ready) return;
            picker.dataset.ready = 'true';

            const row = picker.closest('[data-part]');
            const select = row.querySelector('select[data-offering-native]');
            const toggle = picker.querySelector('[data-offering-toggle]');
            const label = picker.querySelector('[data-offering-label]');
            const panel = picker.querySelector('[data-offering-panel]');
            const search = picker.querySelector('[data-offering-search]');
            const list = picker.querySelector('[data-offering-list]');
            const empty = picker.querySelector('[data-offering-empty]');

            const placeholder = select.options.length ? select.options[0].textContent.trim() : '';
            const options = Array.from(select.options)
                .filter(option => option.value !== '')
                .map(option => ({ value: option.value, label: option.textContent.trim() }));

            const syncLabel = () => {
                const selected = select.selectedOptions[0];
                const chosen = Boolean(selected && selected.value !== '');

                label.textContent = chosen ? selected.textContent.trim() : placeholder;
                label.classList.toggle('text-gray-500', !chosen);
                label.classList.toggle('dark:text-gray-400', !chosen);
            };

            const render = query => {
                const needle = query.trim().toLowerCase();
                const matches = options.filter(option => option.label.toLowerCase().includes(needle));

                list.replaceChildren(...matches.map(option => {
                    const item = document.createElement('li');
                    item.setAttribute('role', 'option');
                    item.dataset.value = option.value;
                    item.className = 'cursor-pointer px-3 py-1.5 text-sm text-gray-800 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800';

                    if (option.value === select.value) {
                        item.setAttribute('aria-selected', 'true');
                        item.classList.add('bg-gray-100', 'dark:bg-gray-800');
                    }

                    item.textContent = option.label;

                    return item;
                }));

                empty.classList.toggle('hidden', matches.length > 0);
            };

            const open = () => {
                panel.classList.remove('hidden');
                toggle.setAttribute('aria-expanded', 'true');
                search.value = '';
                render('');
                search.focus();
            };

            const close = () => {
                panel.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
            };

            const choose = value => {
                select.value = value;
                toggle.classList.remove('!border-red-500');
                syncLabel();
                close();
                select.dispatchEvent(new Event('change', { bubbles: true }));
                toggle.focus();
            };

            toggle.addEventListener('click', () => (panel.classList.contains('hidden') ? open() : close()));
            toggle.addEventListener('keydown', event => {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    open();
                }
            });
            search.addEventListener('input', () => render(search.value));
            search.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    close();
                    toggle.focus();
                }

                if (event.key === 'Enter') {
                    event.preventDefault();
                    const first = list.querySelector('li[data-value]');
                    if (first) choose(first.dataset.value);
                }
            });
            list.addEventListener('click', event => {
                const item = event.target.closest('li[data-value]');
                if (item) choose(item.dataset.value);
            });

            const labelFor = row.querySelector('label[for="' + select.id + '"]');
            if (labelFor) labelFor.addEventListener('click', event => { event.preventDefault(); open(); });

            // Enhanced mode validates through the submit guard below, so the native
            // constraint must not fire on a select the user cannot see.
            select.required = false;
            picker.classList.remove('hidden');
            select.classList.add('hidden');
            syncLabel();
        };

        const initialize = () => {
            const form = document.getElementById('catalog-product-form');
            if (!form || form.dataset.initialized) return;
            form.dataset.initialized = 'true';
            const rows = form.querySelector('[data-parts]');
            const sellPrice = form.querySelector('[data-sell-price]');
            let nextIndex = Math.max(-1, ...Array.from(rows.children, row => Number(row.dataset.index))) + 1;

            // Mirrors QuoteService::resolveSellPrice(): base price, plus non-included
            // parts (row price fallback to the offering price) times quantity.
            const updateSellPrice = () => {
                const base = Number(form.querySelector('[name="price"]').value) || 0;
                const custom = form.querySelector('[type="checkbox"][name="price_is_custom"]').checked;
                let total = base;

                if (!custom) {
                    Array.from(rows.children).forEach(row => {
                        const included = row.querySelector('input[name$="[included]"]:checked');
                        if (included && included.value === '1') return;

                        const priceInput = row.querySelector('input[name$="[price]"]');
                        const quantityInput = row.querySelector('input[name$="[quantity]"]');
                        const select = row.querySelector('select[name$="[component_product_id]"]');
                        const option = select ? select.selectedOptions[0] : null;
                        const unit = priceInput && priceInput.value !== ''
                            ? Number(priceInput.value)
                            : Number(option && option.dataset.price ? option.dataset.price : 0);
                        const quantity = Math.max(1, Number(quantityInput ? quantityInput.value : 1) || 1);

                        total += (unit || 0) * quantity;
                    });
                }

                if (sellPrice) sellPrice.textContent = money(total);
            };

            const refresh = () => {
                const hasParts = rows.children.length > 0;
                form.querySelector('[data-custom-price]').hidden = !hasParts;
                if (!hasParts) form.querySelector('[type="checkbox"][name="price_is_custom"]').checked = false;
                Array.from(rows.children).forEach((row, sort) => row.querySelector('[data-sort]').value = sort);
                rows.querySelectorAll('[data-offering-picker]').forEach(setupOfferingPicker);
                updateSellPrice();
            };
            form.querySelector('[data-add-part]').addEventListener('click', () => {
                rows.insertAdjacentHTML('beforeend', document.getElementById('catalog-part-template').innerHTML.replaceAll('__INDEX__', String(nextIndex++)));
                refresh();
            });
            rows.addEventListener('click', event => {
                const button = event.target.closest('button');
                if (!button) return;
                const row = button.closest('[data-part]');
                if (button.hasAttribute('data-remove')) row.remove();
                if (button.hasAttribute('data-up') && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
                if (button.hasAttribute('data-down') && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
                refresh();
            });
            document.addEventListener('click', event => {
                rows.querySelectorAll('[data-offering-picker]').forEach(picker => {
                    if (picker.contains(event.target)) return;
                    picker.querySelector('[data-offering-panel]').classList.add('hidden');
                    picker.querySelector('[data-offering-toggle]').setAttribute('aria-expanded', 'false');
                });
            });
            form.addEventListener('submit', event => {
                const missing = Array.from(rows.children).find(row => {
                    const select = row.querySelector('select[data-offering-native]');
                    return select && !select.value;
                });
                const toggle = missing ? missing.querySelector('[data-offering-toggle]') : null;
                if (!toggle) return;
                event.preventDefault();
                toggle.classList.add('!border-red-500');
                toggle.scrollIntoView({ block: 'center', behavior: 'smooth' });
                toggle.click();
            });
            const billing = () => {
                const section = form.querySelector('[data-billing]');
                section.hidden = form.querySelector('[name="type"]').value !== 'subscription';
                section.querySelectorAll('input').forEach(input => input.disabled = section.hidden);
            };
            form.querySelector('[name="type"]').addEventListener('change', billing);
            form.addEventListener('input', updateSellPrice);
            form.addEventListener('change', updateSellPrice);
            billing();
            refresh();
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
        else initialize();
    })();
</script>
@endpush

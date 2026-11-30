<div
    data-part
    data-index="{{ $index }}"
    class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-950"
>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-semibold text-gray-800 dark:text-white">
            @lang('catalog::app.products.part.title')
        </p>

        <div class="flex items-center gap-1">
            <button
                type="button"
                data-up
                class="cursor-pointer rounded-md p-1.5 transition-all hover:bg-gray-100 dark:hover:bg-gray-800"
                aria-label="@lang('catalog::app.products.part.move-up')"
            >
                <span class="icon-up-arrow text-2xl"></span>
            </button>

            <button
                type="button"
                data-down
                class="cursor-pointer rounded-md p-1.5 transition-all hover:bg-gray-100 dark:hover:bg-gray-800"
                aria-label="@lang('catalog::app.products.part.move-down')"
            >
                <span class="icon-down-arrow text-2xl"></span>
            </button>

            <button
                type="button"
                data-remove
                class="cursor-pointer rounded-md p-1.5 text-red-600 transition-all hover:bg-red-50 dark:hover:bg-gray-800"
                aria-label="@lang('catalog::app.products.part.remove')"
            >
                <span class="icon-delete text-2xl"></span>
            </button>
        </div>
    </div>

    @php
        $componentProductId = $part['component_product_id'] ?? '';
        $selectedOffering = $componentProductId ? $offerings->firstWhere('id', (int) $componentProductId) : null;
        $offeringLabel = $selectedOffering
            ? $selectedOffering->name.($selectedOffering->sku ? ' ('.$selectedOffering->sku.')' : '')
            : ($componentProductId ? __('catalog::app.products.part.unavailable-offering', ['id' => $componentProductId]) : '');
    @endphp

    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <!-- Offering -->
        <div>
            <label for="part-{{ $index }}-offering" class="{{ $labelClass }}">
                @lang('catalog::app.products.part.offering')
                <span class="text-red-600">*</span>
            </label>

            {{--
                The native select stays the source of truth: it is server-rendered,
                carries every option and submits the value. The picker below is a
                progressive enhancement — without JavaScript the select is used
                untouched, with it the select is hidden and driven by the picker.
            --}}
            <div data-offering-picker class="relative hidden">
                <button
                    type="button"
                    data-offering-toggle
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-controls="part-{{ $index }}-offering-panel"
                    class="{{ $inputClass }} flex w-full items-center justify-between gap-2 text-left"
                >
                    <span
                        data-offering-label
                        class="truncate @if (! $offeringLabel) text-gray-500 dark:text-gray-400 @endif"
                    >{{ $offeringLabel ?: __('catalog::app.products.part.offering-placeholder') }}</span>

                    <span class="icon-down-arrow shrink-0 text-2xl text-gray-500 dark:text-gray-400"></span>
                </button>

                <div
                    id="part-{{ $index }}-offering-panel"
                    data-offering-panel
                    class="absolute z-20 mt-1 hidden w-full overflow-hidden rounded border border-gray-300 bg-white shadow-lg dark:border-gray-800 dark:bg-gray-900"
                >
                    <div class="flex items-center gap-2 border-b border-gray-300 px-2.5 dark:border-gray-800">
                        <span class="icon-search text-xl text-gray-500 dark:text-gray-400"></span>

                        <input
                            type="search"
                            data-offering-search
                            autocomplete="off"
                            aria-label="@lang('catalog::app.products.part.offering-search')"
                            placeholder="@lang('catalog::app.products.part.offering-search')"
                            class="w-full border-0 bg-transparent px-0 py-2 text-sm font-normal text-gray-800 focus:ring-0 dark:bg-transparent dark:text-gray-300"
                        >
                    </div>

                    <ul data-offering-list role="listbox" class="max-h-56 overflow-y-auto py-1"></ul>

                    <p data-offering-empty class="hidden px-3 py-2 text-sm text-gray-500 dark:text-gray-400">
                        @lang('catalog::app.products.part.offering-search-empty')
                    </p>
                </div>
            </div>

            <select
                id="part-{{ $index }}-offering"
                name="parts[{{ $index }}][component_product_id]"
                data-offering-native
                required
                class="{{ $inputClass }}"
            >
                <option value="">@lang('catalog::app.products.part.offering-placeholder')</option>

                @if (! empty($part['component_product_id']) && ! $offerings->contains('id', $part['component_product_id']))
                    <option value="{{ $part['component_product_id'] }}" data-price="0" selected>
                        @lang('catalog::app.products.part.unavailable-offering', ['id' => $part['component_product_id']])
                    </option>
                @endif

                @foreach ($offerings as $offering)
                    <option
                        value="{{ $offering->id }}"
                        data-price="{{ (float) $offering->price }}"
                        @selected(($part['component_product_id'] ?? '') == $offering->id)
                    >
                        {{ $offering->name }}{{ $offering->sku ? ' ('.$offering->sku.')' : '' }}
                    </option>
                @endforeach
            </select>

            @error("parts.$index.component_product_id")
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Quantity -->
        <div>
            <label for="part-{{ $index }}-quantity" class="{{ $labelClass }}">
                @lang('catalog::app.products.part.quantity')
                <span class="text-red-600">*</span>
            </label>

            <input
                id="part-{{ $index }}-quantity"
                type="number"
                min="1"
                step="1"
                required
                name="parts[{{ $index }}][quantity]"
                value="{{ $part['quantity'] ?? 1 }}"
                class="{{ $inputClass }}"
            >

            @error("parts.$index.quantity")
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Row price -->
        <div>
            <label for="part-{{ $index }}-price" class="{{ $labelClass }}">
                @lang('catalog::app.products.part.row-price')
            </label>

            <input
                id="part-{{ $index }}-price"
                type="number"
                min="0"
                max="99999999.9999"
                step="0.0001"
                name="parts[{{ $index }}][price]"
                value="{{ $part['price'] ?? '' }}"
                placeholder="@lang('catalog::app.products.part.row-price-placeholder')"
                class="{{ $inputClass }}"
            >

            @error("parts.$index.price")
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
        <fieldset class="flex gap-4">
            <legend class="sr-only">@lang('catalog::app.products.part.pricing')</legend>

            <label class="inline-flex items-center gap-2 text-sm text-gray-800 dark:text-gray-300">
                <input
                    type="radio"
                    name="parts[{{ $index }}][included]"
                    value="0"
                    @checked(! ($part['included'] ?? false))
                >

                <span>@lang('catalog::app.products.part.added-to-price')</span>
            </label>

            <label class="inline-flex items-center gap-2 text-sm text-gray-800 dark:text-gray-300">
                <input
                    type="radio"
                    name="parts[{{ $index }}][included]"
                    value="1"
                    @checked($part['included'] ?? false)
                >

                <span>@lang('catalog::app.products.part.included')</span>
            </label>
        </fieldset>

        <input data-sort type="hidden" name="parts[{{ $index }}][sort]" value="{{ $part['sort'] ?? 0 }}">
    </div>

    @error("parts.$index")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    @error("parts.$index.included")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    @error("parts.$index.sort")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
</div>

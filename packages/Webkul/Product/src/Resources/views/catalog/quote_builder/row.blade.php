<div data-line data-index="{{ $index }}" class="rounded border border-gray-300 p-3 dark:border-gray-800">
    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <div>
            @if ($kind === 'catalog_rows')
                <label for="{{ $kind }}-{{ $index }}-id" class="block text-sm font-medium">Offering *</label>
                <select data-offering id="{{ $kind }}-{{ $index }}-id" name="catalog_rows[{{ $index }}][id]" required class="{{ $inputClass }}">
                    <option value="">Select offering</option>
                    @if (! empty($line['id']) && ! $products->contains('id', $line['id']))
                        <option value="{{ $line['id'] }}" selected>Unavailable offering #{{ $line['id'] }} — select another</option>
                    @endif
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" data-price="{{ $sellPrices[$product->id] }}" @selected(($line['id'] ?? '') == $product->id)>{{ $product->name }}{{ $product->sku ? ' ('.$product->sku.')' : '' }} — {{ number_format($sellPrices[$product->id], 4) }}</option>
                    @endforeach
                </select>
                @error("$kind.$index.id")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            @else
                <label for="{{ $kind }}-{{ $index }}-name" class="block text-sm font-medium">Name *</label>
                <input id="{{ $kind }}-{{ $index }}-name" name="custom_lines[{{ $index }}][name]" required maxlength="255" value="{{ $line['name'] ?? '' }}" class="{{ $inputClass }}">
                @error("$kind.$index.name")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            @endif
        </div>
        <div>
            <label for="{{ $kind }}-{{ $index }}-quantity" class="block text-sm font-medium">Quantity *</label>
            <input id="{{ $kind }}-{{ $index }}-quantity" type="number" min="0.01" step="0.01" required name="{{ $kind }}[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? 1 }}" class="{{ $inputClass }}">
            @error("$kind.$index.quantity")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="{{ $kind }}-{{ $index }}-price" class="block text-sm font-medium">Unit price{{ $kind === 'custom_lines' ? ' *' : ' (optional override)' }}</label>
            <input data-price id="{{ $kind }}-{{ $index }}-price" type="number" min="0" max="99999999.9999" step="0.0001" name="{{ $kind }}[{{ $index }}][unit_price]" value="{{ $line['unit_price'] ?? '' }}" @required($kind === 'custom_lines') placeholder="{{ $kind === 'catalog_rows' ? ($sellPrices[$line['id'] ?? ''] ?? 'Catalog price') : '0.00' }}" class="{{ $inputClass }}">
            @error("$kind.$index.unit_price")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        @if ($kind === 'custom_lines')
            <div>
                <label for="{{ $kind }}-{{ $index }}-unit" class="block text-sm font-medium">Unit</label>
                <input id="{{ $kind }}-{{ $index }}-unit" name="custom_lines[{{ $index }}][unit]" maxlength="32" value="{{ $line['unit'] ?? '' }}" class="{{ $inputClass }}">
                @error("$kind.$index.unit")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="md:col-span-2">
                <label for="{{ $kind }}-{{ $index }}-description" class="block text-sm font-medium">Description</label>
                <textarea id="{{ $kind }}-{{ $index }}-description" name="custom_lines[{{ $index }}][description]" rows="2" class="{{ $inputClass }}">{{ $line['description'] ?? '' }}</textarea>
                @error("$kind.$index.description")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        @endif
    </div>
    @error("$kind.$index")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    <div class="mt-3 flex justify-end"><button type="button" data-remove class="secondary-button">Remove</button></div>
</div>

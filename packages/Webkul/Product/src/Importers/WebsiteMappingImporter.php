<?php

namespace Webkul\Product\Importers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Webkul\Product\Repositories\CatalogCategoryRepository;
use Webkul\Product\Repositories\CatalogProductRepository;

/**
 * Converts the website-services CSV into catalog offerings, categories and bundles.
 */
class WebsiteMappingImporter
{
    public function __construct(
        protected CatalogProductRepository $catalogProductRepository,
        protected CatalogCategoryRepository $catalogCategoryRepository
    ) {}

    /**
     * Import a CSV file (or an explicit rows array) into the catalog.
     *
     * The whole batch is atomic: one bad row rolls every create/update back instead of
     * leaving a half-published catalog.
     *
     * @return array{created:int, updated:int, bundles:int, categories:int}
     */
    public function import(?string $path = null, array $rows = []): array
    {
        if (empty($rows)) {
            $rows = $this->readCsv($path ?: $this->defaultPath());
        }

        $created = 0;
        $updated = 0;
        $bundleCount = 0;
        $categories = collect();

        return DB::transaction(function () use ($rows, &$created, &$updated, &$bundleCount, &$categories) {
            foreach ($rows as $row) {
                $category = $this->ensureCategory($row['category'] ?? null);

                if ($category) {
                    $categories->push($category->id);
                }

                $attributes = $this->decodeJson($row['attributes'] ?? null);

                $payload = [
                    'sku' => $row['sku'] ?? null,
                    'name' => $row['name'],
                    'type' => ($row['type'] ?? 'service') === 'bundle' ? 'service' : ($row['type'] ?? 'service'),
                    'description' => $row['description'] ?? null,
                    'unit' => $row['unit'] ?? null,
                    'price' => isset($row['price']) && $row['price'] !== '' ? $row['price'] : null,
                    'price_is_custom' => filter_var($row['price_is_custom'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'billing_interval' => $row['billing_interval'] ?? null,
                    'billing_term_months' => isset($row['billing_term_months']) && $row['billing_term_months'] !== '' ? (int) $row['billing_term_months'] : null,
                    'attributes' => $attributes,
                    'active' => true,
                ];

                /**
                 * Without a category the payload carries no `categories` key, so the repository
                 * leaves an offering's shelf assignments untouched on update.
                 */
                if ($category) {
                    $payload['categories'] = $this->categoriesFor($row, $category);
                }

                $this->resolveParts($row, $payload);

                $existing = $this->catalogProductRepository->findOneWhere(['sku' => $payload['sku']]);

                if ($existing) {
                    $this->catalogProductRepository->update($payload, $existing->id);
                    $updated++;
                } else {
                    $this->catalogProductRepository->create($payload);
                    $created++;
                }

                if (array_key_exists('parts', $payload) && $payload['parts']) {
                    $bundleCount++;
                }
            }

            return [
                'created' => $created,
                'updated' => $updated,
                'bundles' => $bundleCount,
                'categories' => $categories->unique()->count(),
            ];
        });
    }

    /**
     * Category assignment for one row: a create keeps its own category, while an update
     * *adds* the row's category without dropping the offerings an earlier import or the
     * product form gave it — catalog republishing never narrows an offering's shelf.
     */
    protected function categoriesFor(array $row, object $category): array
    {
        $sku = $row['sku'] ?? null;

        $existing = $sku ? $this->catalogProductRepository->findOneWhere(['sku' => $sku]) : null;

        if ($existing) {
            return $existing->categories->pluck('id')->push($category->id)->unique()->values()->all();
        }

        return [$category->id];
    }

    /**
     * Resolve the row's composition into the payload.
     *
     * A parts column left out of the batch changes nothing — sync style merges keep the
     * existing composition, so a partial republish cannot silently dismantle offerings.
     * A string cell set to `none` (or `-`) is the explicit "no parts" marker that clears
     * one; structured rows pass their parts array straight through.
     */
    protected function resolveParts(array $row, array &$payload): void
    {
        $cell = $row['parts'] ?? $row['components'] ?? null;

        if (is_string($cell) && in_array(mb_strtolower(trim($cell)), ['none', '-'], true)) {
            $payload['parts'] = [];

            return;
        }

        $components = $this->decodeJson($cell);

        if ($components === null) {
            return;
        }

        $payload['parts'] = array_map(function (array $component) {
            if (isset($component['component_sku'])) {
                $child = $this->catalogProductRepository->findOneWhere(['sku' => $component['component_sku']]);

                if (! $child) {
                    throw ValidationException::withMessages([
                        'components' => sprintf('Unknown component SKU "%s"; import components before their composition.', $component['component_sku']),
                    ]);
                }

                $component['component_product_id'] = $child->id;
                unset($component['component_sku']);
            }

            return $component;
        }, $components);
    }

    protected function ensureCategory(?string $name): ?object
    {
        if (empty($name)) {
            return null;
        }

        $slug = Str::slug($name);

        $existing = $this->catalogCategoryRepository->findOneWhere(['slug' => $slug]);

        if ($existing) {
            return $existing;
        }

        return $this->catalogCategoryRepository->create([
            'name' => $name,
            'slug' => $slug,
        ]);
    }

    protected function decodeJson($value): ?array
    {
        if (is_array($value)) {
            return $value;
        }

        if (empty($value)) {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }

    protected function readCsv(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new \InvalidArgumentException(sprintf('CSV file is not readable: %s', $path));
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new \RuntimeException(sprintf('Cannot open CSV file: %s', $path));
        }

        try {
            $header = fgetcsv($handle, null, ',', '"', '');

            if (! $header) {
                return [];
            }

            $header = array_map(fn ($column) => trim((string) $column), $header);
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

            if (count(array_unique($header)) !== count($header) || in_array('', $header, true)
                || array_diff(['sku', 'name'], $header)) {
                throw new \InvalidArgumentException('CSV headers must be unique, nonempty, and include sku and name.');
            }

            $rows = [];
            $record = 1;

            while (($line = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $record++;

                if (count($line) === 1 && $line[0] === null) {
                    continue;
                }

                if (count($line) > count($header)) {
                    throw new \InvalidArgumentException(sprintf(
                        'CSV record %d has %d fields; expected %d. Check quoting and trailing delimiters in %s.',
                        $record, count($line), count($header), $path
                    ));
                }

                $row = array_combine($header, array_pad($line, count($header), null));

                if (trim((string) $row['sku']) === '' || trim((string) $row['name']) === '') {
                    throw new \InvalidArgumentException(sprintf('CSV record %d requires a nonempty sku and name.', $record));
                }

                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    protected function defaultPath(): string
    {
        return dirname(__DIR__, 2).'/resources/mapping/website_services.csv';
    }
}

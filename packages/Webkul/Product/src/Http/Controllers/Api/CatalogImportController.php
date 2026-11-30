<?php

namespace Webkul\Product\Http\Controllers\Api;

use Illuminate\Http\Request;
use Webkul\Product\Importers\WebsiteMappingImporter;

class CatalogImportController
{
    public function __construct(protected WebsiteMappingImporter $importer) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'rows' => 'nullable|array',
        ]);

        $result = empty($data['rows'])
            ? $this->importer->import()
            : $this->importer->import(null, $data['rows']);

        return response()->json($result, 200);
    }
}

<?php

namespace Webkul\Product\Http\Controllers\Admin;

use Webkul\Product\Importers\WebsiteMappingImporter;

class ImportController
{
    public function __construct(protected WebsiteMappingImporter $importer) {}

    public function index()
    {
        return view('catalog::catalog.import.index');
    }

    public function store()
    {
        $result = $this->importer->import();

        return redirect()->route('admin.catalog.import.index')
            ->with('success', sprintf(
                'Imported %d created / %d updated offerings, %d bundles, %d categories.',
                $result['created'],
                $result['updated'],
                $result['bundles'],
                $result['categories']
            ));
    }
}

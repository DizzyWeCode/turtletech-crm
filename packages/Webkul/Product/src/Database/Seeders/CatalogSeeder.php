<?php

namespace Webkul\Product\Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Product\Importers\WebsiteMappingImporter;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        app(WebsiteMappingImporter::class)->import();
    }
}

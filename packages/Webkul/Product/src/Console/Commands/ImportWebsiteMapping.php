<?php

namespace Webkul\Product\Console\Commands;

use Illuminate\Console\Command;
use Webkul\Product\Importers\WebsiteMappingImporter;

class ImportWebsiteMapping extends Command
{
    protected $signature = 'product-catalog:import-website-mapping {--path=}';

    protected $description = 'Import the TurtleTech website services mapping into the catalog';

    public function handle(WebsiteMappingImporter $importer): int
    {
        $result = $importer->import($this->option('path'));

        $this->info(sprintf(
            'Imported %d created / %d updated offerings, %d bundles, %d categories.',
            $result['created'],
            $result['updated'],
            $result['bundles'],
            $result['categories']
        ));

        return self::SUCCESS;
    }
}

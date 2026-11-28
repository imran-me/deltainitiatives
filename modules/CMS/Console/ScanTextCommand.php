<?php

namespace Modules\CMS\Console;

use Illuminate\Console\Command;
use Modules\CMS\Support\TextScanner;

class ScanTextCommand extends Command
{
    protected $signature = 'cms:scan-text';

    protected $description = 'Visit every static public page and list its text in Admin -> Page text';

    public function handle(TextScanner $scanner): int
    {
        $result = $scanner->scan();
        $this->components->info("Scanned {$result['pages']} pages, {$result['texts']} new texts.");

        return self::SUCCESS;
    }
}

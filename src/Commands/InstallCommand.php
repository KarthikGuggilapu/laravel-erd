<?php

namespace KarthikGuggilapu\LaravelErd\Commands;

use Illuminate\Console\Command;
use KarthikGuggilapu\LaravelErd\Services\SchemaAnalyzer;

class InstallCommand extends Command
{
    protected $signature = 'erd:install';

    protected $description = 'Install and initialize Laravel ERD';

    public function handle(SchemaAnalyzer $analyzer): int
    {
        if (!config('erd.enabled')) {
            $this->error('Laravel ERD is disabled.');

            return self::FAILURE;
        }

        $result = $analyzer->analyze();

        $this->info('Laravel ERD installed successfully.');
        $this->newLine();
        $this->line('ERD URL: /' . config('erd.route.prefix', 'erd'));
        $this->line('Storage: ' . config('erd.storage.path'));
        $this->line('Migrations discovered: ' . count($result['migrations']));
        $this->line('Models discovered: ' . count($result['models']));
        $this->line('Relations discovered: ' . count($result['relations']));

        return self::SUCCESS;
    }
}

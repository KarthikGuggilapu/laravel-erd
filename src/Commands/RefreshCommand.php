<?php

namespace KarthikGuggilapu\LaravelErd\Commands;

use Illuminate\Console\Command;
use KarthikGuggilapu\LaravelErd\Services\SchemaAnalyzer;

class RefreshCommand extends Command
{
    protected $signature = 'erd:refresh';

    protected $description = 'Refresh Laravel ERD schema registry';

    public function handle(SchemaAnalyzer $analyzer): int
    {
        if (!config('erd.enabled')) {
            $this->error('Laravel ERD is disabled.');

            return self::FAILURE;
        }

        $this->info('Analyzing migrations, models, relations, and history...');

        $result = $analyzer->analyze();

        $this->info('Migrations discovered: ' . count($result['migrations']));
        $this->info('Models discovered: ' . count($result['models']));
        $this->info('Relations discovered: ' . count($result['relations']));
        $this->info('Table histories built: ' . count($result['history']));
        $this->info('ERD schema registry updated successfully.');

        return self::SUCCESS;
    }
}

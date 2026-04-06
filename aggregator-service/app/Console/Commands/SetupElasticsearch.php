<?php

namespace App\Console\Commands;

use App\Models\UserProgress;
use App\Services\ElasticsearchService;
use Illuminate\Console\Command;

class SetupElasticsearch extends Command
{
    protected $signature = 'es:setup {--fresh : Delete and recreate the index}';
    protected $description = 'Create Elasticsearch index and index all user_progress data';

    public function handle(ElasticsearchService $es): int
    {
        $fresh = $this->option('fresh');

        $this->info($fresh ? 'Recreating Elasticsearch index...' : 'Creating Elasticsearch index...');
        $es->createIndex($fresh);

        $records = UserProgress::whereNotNull('license_id')->get();
        $this->info("Indexing {$records->count()} documents...");

        $bar = $this->output->createProgressBar($records->count());
        $bar->start();

        foreach ($records as $record) {
            $es->indexDocument($record);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Elasticsearch setup complete.');

        return self::SUCCESS;
    }
}

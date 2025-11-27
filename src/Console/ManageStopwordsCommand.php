<?php

namespace Developer\FastSearch\Console;

use Illuminate\Console\Command;
use Developer\FastSearch\Models\Stopword;

class ManageStopwordsCommand extends Command
{
    protected $signature = 'search:stopwords 
                            {action : Action to perform (add|remove|list|seed)}
                            {word? : Word to add/remove}
                            {--language=en : Language code}';

    protected $description = 'Manage stopwords in database';

    public function handle()
    {
        $action = $this->argument('action');
        $language = $this->option('language');

        switch ($action) {
            case 'add':
                $this->addStopword($language);
                break;
            case 'remove':
                $this->removeStopword($language);
                break;
            case 'list':
                $this->listStopwords($language);
                break;
            case 'seed':
                $this->seedStopwords($language);
                break;
            default:
                $this->error("Invalid action. Use: add, remove, list, or seed");
                return 1;
        }

        return 0;
    }

    protected function addStopword($language)
    {
        $word = $this->argument('word');
        
        if (!$word) {
            $word = $this->ask('Enter word to add');
        }

        if (Stopword::add($word, $language)) {
            $this->info("Added stopword: {$word}");
        } else {
            $this->warn("Stopword already exists: {$word}");
        }
    }

    protected function removeStopword($language)
    {
        $word = $this->argument('word');
        
        if (!$word) {
            $word = $this->ask('Enter word to remove');
        }

        if (Stopword::remove($word, $language)) {
            $this->info("Removed stopword: {$word}");
        } else {
            $this->warn("Stopword not found: {$word}");
        }
    }

    protected function listStopwords($language)
    {
        $stopwords = Stopword::where('language', $language)
            ->orderBy('word')
            ->pluck('word')
            ->toArray();

        if (empty($stopwords)) {
            $this->info("No stopwords found for language: {$language}");
            return;
        }

        $this->info("Stopwords for language '{$language}':");
        $this->line(implode(', ', $stopwords));
        $this->info("\nTotal: " . count($stopwords));
    }

    protected function seedStopwords($language)
    {
        $defaultStopwords = \Developer\FastSearch\Helpers\DefaultStopwords::get($language);
        
        if (empty($defaultStopwords)) {
            $this->warn("No default stopwords found for language: {$language}");
            return;
        }

        $this->info("Seeding stopwords for language: {$language}");
        $bar = $this->output->createProgressBar(count($defaultStopwords));
        $bar->start();

        $added = 0;
        foreach ($defaultStopwords as $word) {
            if (Stopword::add($word, $language)) {
                $added++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Added {$added} stopwords. " . (count($defaultStopwords) - $added) . " already existed.");
    }
}


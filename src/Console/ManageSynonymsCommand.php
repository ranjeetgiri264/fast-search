<?php

namespace Developer\FastSearch\Console;

use Illuminate\Console\Command;
use Developer\FastSearch\Models\Synonym;

class ManageSynonymsCommand extends Command
{
    protected $signature = 'search:synonyms 
                            {action : Action to perform (add|remove|list|seed)}
                            {word? : Word}
                            {synonym? : Synonym word}
                            {--language=en : Language code}';

    protected $description = 'Manage synonyms in database';

    public function handle()
    {
        $action = $this->argument('action');
        $language = $this->option('language');

        switch ($action) {
            case 'add':
                $this->addSynonym($language);
                break;
            case 'remove':
                $this->removeSynonym($language);
                break;
            case 'list':
                $this->listSynonyms($language);
                break;
            case 'seed':
                $this->seedSynonyms($language);
                break;
            default:
                $this->error("Invalid action. Use: add, remove, list, or seed");
                return 1;
        }

        return 0;
    }

    protected function addSynonym($language)
    {
        $word = $this->argument('word');
        $synonym = $this->argument('synonym');
        
        if (!$word) {
            $word = $this->ask('Enter word');
        }
        
        if (!$synonym) {
            $synonym = $this->ask('Enter synonym');
        }

        Synonym::add($word, $synonym, $language);
        $this->info("Added synonym: {$word} <-> {$synonym}");
    }

    protected function removeSynonym($language)
    {
        $word = $this->argument('word');
        $synonym = $this->argument('synonym');
        
        if (!$word) {
            $word = $this->ask('Enter word');
        }

        if ($synonym) {
            Synonym::remove($word, $synonym, $language);
            $this->info("Removed synonym relationship: {$word} <-> {$synonym}");
        } else {
            Synonym::remove($word, null, $language);
            $this->info("Removed all synonyms for: {$word}");
        }
    }

    protected function listSynonyms($language)
    {
        $synonyms = Synonym::where('language', $language)
            ->orderBy('word')
            ->get()
            ->groupBy('word');

        if ($synonyms->isEmpty()) {
            $this->info("No synonyms found for language: {$language}");
            return;
        }

        $this->info("Synonyms for language '{$language}':");
        foreach ($synonyms as $word => $items) {
            $synonymList = $items->pluck('synonym')->implode(', ');
            $this->line("  {$word} <-> {$synonymList}");
        }
        $this->info("\nTotal relationships: " . Synonym::where('language', $language)->count());
    }

    protected function seedSynonyms($language)
    {
        // Synonyms are now managed only in database
        // No default synonyms in config - users add them as needed
        $this->info("No default synonyms to seed.");
        $this->info("Add synonyms using: php artisan search:synonyms add {word} {synonym}");
    }
}


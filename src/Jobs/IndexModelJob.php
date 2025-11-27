<?php

namespace Developer\FastSearch\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Developer\FastSearch\Engine\Indexer;
use Illuminate\Database\Eloquent\Model;

class IndexModelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The model instance to index.
     * We store the model class and ID instead of the full model
     * to avoid serialization issues with large models.
     */
    public string $modelClass;
    public int|string $modelId;

    /**
     * Create a new job instance.
     *
     * @param Model $model The model to index
     */
    public function __construct(Model $model)
    {
        $this->modelClass = get_class($model);
        $this->modelId = $model->getKey();
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        // Reload the model from database to ensure we have latest data
        if (!class_exists($this->modelClass)) {
            Log::warning("Model class {$this->modelClass} does not exist. Skipping indexing.");
            return;
        }

        $model = $this->modelClass::find($this->modelId);
        
        if (!$model) {
            Log::warning("Model {$this->modelClass} with ID {$this->modelId} not found. Skipping indexing.");
            return;
        }

        // Index the model
        Indexer::indexModel($model);
    }

    /**
     * Handle a job failure.
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception)
    {
        Log::error("Failed to index model {$this->modelClass} (ID: {$this->modelId}): " . $exception->getMessage());
    }
}


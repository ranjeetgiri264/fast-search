<?php

namespace Developer\FastSearch\Models;

use Illuminate\Database\Eloquent\Model;

class SearchIndex extends Model
{
    protected $table = 'search_index';
    
    // Use the default database connection (don't force any specific connection)
    // This ensures compatibility with MySQL, PostgreSQL, SQLite, SQL Server, etc.

    protected $fillable = [
        'model',
        'model_id',
        'content',
        'phonetic'
    ];

    protected $casts = [
        'model_id' => 'integer',
    ];

    /**
     * Get the actual model instance from the indexed model
     *
     * @return Model|null
     */
    public function getModelInstance()
    {
        if (!class_exists($this->model)) {
            return null;
        }

        return $this->model::find($this->model_id);
    }

    /**
     * Scope to filter by model class
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $modelClass
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForModel($query, string $modelClass)
    {
        return $query->where('model', $modelClass);
    }

    /**
     * Scope to search content
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $keyword
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearchContent($query, string $keyword)
    {
        // Normalize the keyword the same way content is normalized when indexing
        $clean = \Developer\FastSearch\Helpers\TextNormalizer::clean($keyword);
        return $query->where('content', 'LIKE', "%{$clean}%");
    }

    /**
     * Scope to search phonetic
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $keyword
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearchPhonetic($query, string $keyword)
    {
        // Normalize the keyword the same way content is normalized when indexing
        $clean = \Developer\FastSearch\Helpers\TextNormalizer::clean($keyword);
        $phonetic = \Developer\FastSearch\Engine\Phonetic::encode($clean);
        return $query->where('phonetic', 'LIKE', "%{$phonetic}%");
    }
}

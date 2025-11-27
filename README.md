# Fast-Search - Lightweight Meilisearch-like Search Engine for Laravel

A powerful, database-backed search engine package for Laravel 8-10 that provides Meilisearch-like functionality without requiring external services. Perfect for e-commerce sites, blogs, and any application needing fast, fuzzy search capabilities.

**⭐ Quick Start:** `Product::search('query')->get()` - That's it!

## Table of Contents

- [Features](#features)
- [Installation](#installation)
- [Quick Start](#quick-start)
- [Usage Guide](#usage-guide)
- [Advanced Features](#advanced-features)
- [Configuration](#configuration)
- [Artisan Commands](#artisan-commands)
- [API Examples](#api-examples)
- [Troubleshooting](#troubleshooting)
- [Requirements](#requirements)
- [License](#license)

---

## Features

### Core Features

- 🔍 **Fuzzy Search** - Like Flipkart/Amazon! Handles typos, word variations, and partial matches
- 🎯 **Relevance Scoring** - Best matches first with intelligent prioritization:
  - **Priority 1**: Exact full phrase matches
  - **Priority 2**: Full word matches (exact word boundaries)
  - **Priority 3**: Partial word matches
  - **Priority 4**: Fuzzy matching (Levenshtein distance)
  - **Priority 5**: Phonetic matching (Metaphone/Soundex)
- ⚡ **Fast Database-Backed** - No external services needed (MySQL, PostgreSQL, SQLite, SQL Server)
- 🔄 **Automatic Indexing** - Auto-indexes on model create/update/delete
- 📦 **Easy Integration** - Simple trait-based implementation
- 🎯 **Flexible Configuration** - Customize searchable fields per model

### Advanced Features

- 🎨 **Prefix Matching** - Find results that start with search term
- 🚫 **Stopwords** - Automatically filters common words (database-managed)
- 🔄 **Synonyms** - Configure word replacements for better matching (database-managed)
- 🔊 **Phonetic Algorithms** - Metaphone and Soundex support
- 📄 **Pagination** - Built-in pagination support
- ✨ **Highlighting** - Highlight matched words in results
- 💡 **Suggestions** - Autocomplete suggestions based on prefix
- ⚙️ **Queueable Indexing** - Queue jobs for large datasets
- 🎯 **Model Filtering** - Filter results by model type
- 📊 **Search Analytics** - Track search patterns and learn from user behavior

---

## Installation

### Method 1: Local Path (Development)

```bash
# 1. Copy package to your Laravel project
cp -r /path/to/fast-search /path/to/laravel-project/packages/Developer/fast-search

# 2. Add to composer.json
composer config repositories.fast-search path /path/to/fast-search
composer require developer/searchengine-fast-search:@dev
```

### Method 2: Git Repository

Add to your `composer.json`:

```json
{
    "repositories": [{
        "type": "vcs",
        "url": "https://github.com/yourusername/fast-search.git"
    }],
    "require": {
        "developer/searchengine-fast-search": "dev-main"
    }
}
```

Then run:

```bash
composer require developer/searchengine-fast-search:dev-main
```

---

## Quick Start

### Step 1: Install Package

```bash
composer require developer/searchengine-fast-search:@dev
```

### Step 2: Publish Config and Migrations

```bash
php artisan vendor:publish --provider="Developer\FastSearch\FastSearchServiceProvider" --tag=config
php artisan vendor:publish --provider="Developer\FastSearch\FastSearchServiceProvider" --tag=migrations
```

### Step 3: Run Migrations

```bash
php artisan migrate
```

### Step 4: Add Searchable Trait to Your Model

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Developer\FastSearch\Traits\Searchable;

class Product extends Model
{
    use Searchable;
    
    protected $fillable = ['title', 'description', 'price'];
    
    // Define which fields should be searchable
    protected $searchable = ['title', 'description'];
    
    // Or use a method for more flexibility
    public function searchableFields(): array
    {
        return ['title', 'description', 'category'];
    }
}
```

### Step 5: Index Your Data

```bash
# Index all models
php artisan search:index

# Seed default stopwords (optional)
php artisan search:stopwords seed
```

### Step 6: Start Searching!

```php
use App\Models\Product;

// Basic search
$products = Product::search('laptop')->get();

// Search with fuzzy matching - handles typos!
$products = Product::search('dogg drop n house')->get();
// ✅ Finds "Doggy drop 'N' House" even with typos
```

---

## Usage Guide

### Method 1: Direct Model Search (Recommended) ⭐

This is the **easiest and cleanest** way to search:

```php
use App\Models\Product;

// Basic search
$products = Product::search('laptop')->get();

// Get first result
$product = Product::search('laptop')->first();

// Count results
$count = Product::search('laptop')->count();

// Paginate results
$products = Product::search('laptop')->paginate(20);

// Chain with other Eloquent methods
$products = Product::search('laptop')
    ->where('price', '>', 100)
    ->where('stock', '>', 0)
    ->orderBy('price', 'asc')
    ->paginate(20);
```

### Method 2: Using SearchEngine

```php
use Developer\FastSearch\Engine\SearchEngine;

// Basic search
$results = SearchEngine::search('laptop');

// Get model instances
foreach ($results as $index) {
    $product = $index->getModelInstance();
    echo $product->title;
}

// Advanced search with relevance (recommended)
$results = SearchEngine::searchWithRelevance('doggy drop n house', [
    'limit' => 20,
    'highlight' => true,
]);

// Paginated search
$results = SearchEngine::searchPaginated('laptop', 15, [
    'model' => Product::class,
]);

// Get suggestions (for autocomplete)
$suggestions = SearchEngine::getSuggestions('dog', 10);
// Returns: ['doggy', 'doghouse', 'dogfood', ...]
```

### Search Options

```php
// Limit results
$products = Product::search('laptop', ['limit' => 10])->get();

// Use simple search (faster, less accurate)
$products = Product::searchSimple('laptop')->get();

// Use relevance search explicitly
$products = Product::searchRelevance('laptop')->get();
```

### Search with Filters

```php
// Search and filter
$products = Product::search('laptop')
    ->where('price', '>', 500)
    ->where('stock', '>', 0)
    ->get();

// Search with relationships
$products = Product::search('tablet')
    ->with('category', 'reviews')
    ->get();

// Complex search with multiple conditions
$products = Product::search('laptop', ['limit' => 50])
    ->where(function($q) {
        $q->where('price', '>=', 500)
          ->orWhere('discount', '>', 0);
    })
    ->whereHas('category', function($q) {
        $q->whereIn('name', ['Electronics', 'Computers']);
    })
    ->with('reviews', 'images', 'specifications')
    ->orderBy('created_at', 'desc')
    ->get();
```

---

## Advanced Features

### Fuzzy Search (Flipkart/Amazon Style)

The search engine handles typos and variations automatically:

```php
// These all find "Doggy drop 'N' House":
Product::search("doggy drop 'n' house")->get();
Product::search("doggy drop n house")->get();
Product::search("dogg drop and house")->get();  // Typo + word replacement
Product::search("doggy drop and house")->get(); // Word replacement
Product::search("dog drop house")->get();       // Partial match
```

### Relevance Scoring

Results are automatically sorted by relevance with the following priority:

1. **Exact full phrase match** (100 points)
2. **Full word matches** (45 points per word - 1.5x weight)
3. **Partial word matches** (15 points per word - 0.5x weight)
4. **Variation matches** (80 points)
5. **Fuzzy matching** (25 points, reduced if exact matches exist)
6. **Phonetic matching** (20 points, lowest priority)

### Stopwords Management

Stopwords are stored in the database and automatically filtered during search:

```bash
# Add stopword
php artisan search:stopwords add the

# Remove stopword
php artisan search:stopwords remove the

# List all stopwords
php artisan search:stopwords list

# Seed default stopwords
php artisan search:stopwords seed
```

**Programmatically:**

```php
use Developer\FastSearch\Models\Stopword;

// Add
Stopword::add('the', 'en');

// Remove
Stopword::remove('the', 'en');

// Check if stopword
if (Stopword::isStopword('the', 'en')) {
    // ...
}

// Get all stopwords
$stopwords = Stopword::getWords('en');
```

### Synonyms Management

Synonyms are bidirectional and stored in the database:

```bash
# Add synonym (bidirectional: tv ↔ television)
php artisan search:synonyms add tv television

# Remove specific relationship
php artisan search:synonyms remove tv television

# Remove all synonyms for a word
php artisan search:synonyms remove tv

# List all synonyms
php artisan search:synonyms list

# Seed from config
php artisan search:synonyms seed
```

**Programmatically:**

```php
use Developer\FastSearch\Models\Synonym;

// Add (bidirectional)
Synonym::add('tv', 'television', 'en');

// Get synonyms for a word
$synonyms = Synonym::getSynonyms('tv', 'en');
// Returns: ['television', 'telly', ...]

// Get replacement
$replacement = Synonym::getReplacement('tv', 'en');
// Returns: 'television'

// Remove
Synonym::remove('tv', 'television', 'en');
```

### Search Suggestions (Autocomplete)

```php
use Developer\FastSearch\Engine\SearchEngine;

// Get autocomplete suggestions
$suggestions = SearchEngine::getSuggestions('dog', 10);
// Returns: ['doggy', 'doghouse', 'dogfood', ...]
```

### Highlighting

```php
$results = SearchEngine::searchWithRelevance('doggy', [
    'highlight' => true
]);

// Highlighted text is available in result metadata
```

### Queueable Indexing

For large datasets, enable queueable indexing:

**In `config/fast-search.php`:**

```php
'queue' => [
    'enabled' => true,
    'connection' => null, // Use default
    'queue' => 'default',
],
```

**Then run:**

```bash
php artisan search:index:queue
php artisan queue:work
```

---

## Configuration

All configuration is in `config/fast-search.php`. Below is a detailed explanation of each configuration option:

### Models to Index

```php
'models' => [
    \App\Models\Product::class,
    \App\Models\Article::class,
],
```

**What it does:** Lists Eloquent models that should be automatically indexed when using `php artisan search:index`.

**Note:** If you use the `Searchable` trait on your models, you don't need to add them here. The trait automatically handles indexing.

---

### Default Searchable Fields

```php
'default_fields' => ['name', 'title', 'description'],
```

**What it does:** Default fields to index if not specified in the model's `$searchable` property or `searchableFields()` method.

**Example:** If your model doesn't define `$searchable`, these fields will be used for indexing.

---

### Search Settings

```php
'search' => [
    'max_results' => 1000,        // Maximum results to return (0 = unlimited)
    'per_page' => 20,             // Default pagination size
    'prefix_search' => true,      // Enable prefix matching
    'typo_tolerance' => true,     // Enable typo tolerance
],
```

**What each option does:**

- **`max_results`**: Maximum number of results to return in a single search. Set to `0` for unlimited results.
- **`per_page`**: Default number of results per page when using pagination.
- **`prefix_search`**: When `true`, finds results that start with the search term. Example: searching "dog" finds "doggy", "doghouse", etc.
- **`typo_tolerance`**: When `true`, enables fuzzy matching to handle typos. Example: "dogg" finds "doggy".

---

### Typo Tolerance / Fuzzy Matching

```php
'typo_tolerance' => [
    'enabled' => true,            // Enable/disable fuzzy matching
    'max_distance' => 2,          // Maximum Levenshtein distance (1-3 recommended)
    'min_word_length' => 3,       // Minimum word length for fuzzy matching
],
```

**What each option does:**

- **`enabled`**: When `true`, enables fuzzy matching using Levenshtein distance algorithm.
- **`max_distance`**: Maximum character differences allowed for a match.
  - `1` = Very strict (only 1 character difference)
  - `2` = Balanced (default, recommended)
  - `3` = More lenient (may return more irrelevant results)
- **`min_word_length`**: Words shorter than this won't use fuzzy matching (prevents matching "a" with "i").

**Example:** With `max_distance => 2`, searching "dogg" will find "doggy" (distance: 2).

---

### Ranking Rules (Scoring Weights)

```php
'ranking' => [
    'enabled' => true,
    'weights' => [
        'exact_match' => 100,      // Exact phrase match
        'variation_match' => 80,   // Word variation match (e.g., "and" <-> "n")
        'word_match' => 30,        // Individual word match
        'fuzzy_match' => 25,       // Levenshtein distance match
        'phonetic_match' => 20,    // Phonetic (sound-alike) match
        'prefix_match' => 15,      // Prefix match bonus
    ],
],
```

**What each weight does:**

- **`exact_match`**: Score for exact phrase matches. Highest priority.
- **`variation_match`**: Score for word variations (handles "and" ↔ "n" replacements).
- **`word_match`**: Score per individual word that matches.
- **`fuzzy_match`**: Score for fuzzy matches (typo tolerance).
- **`phonetic_match`**: Score for phonetic matches (similar-sounding words).
- **`prefix_match`**: Bonus score for prefix matches.

**How it works:** Results are sorted by total score. Higher weights = more important matches. You can adjust these to prioritize exact matches over fuzzy matches, etc.

---

### Stopwords

```php
'stopwords' => [
    'enabled' => true,            // Enable stopword filtering
    'default_language' => 'en',   // Default language code
],
```

**What it does:** Stopwords are common words (like "the", "and", "a") that are automatically filtered during search.

**When `enabled => true`:** Stopwords are removed from search queries before searching. Example: "the dog" becomes "dog".

**Note:** Stopwords are managed in the database. Use `php artisan search:stopwords` commands to manage them.

---

### Synonyms

```php
'synonyms' => [
    'enabled' => true,            // Enable synonym expansion
    'default_language' => 'en',   // Default language code
],
```

**What it does:** Synonyms allow searching for one word to also find results with its synonyms.

**When `enabled => true`:** During indexing and searching, synonyms are automatically applied. Example: If "tv" → "television" is configured, searching "tv" will also find "television".

**Note:** Synonyms are managed in the database. Use `php artisan search:synonyms` commands to manage them.

---

### Phonetic Matching

```php
'phonetic' => [
    'enabled' => true,
    'algorithm' => 'metaphone',   // 'metaphone', 'soundex', or 'dual'
],
```

**What each option does:**

- **`enabled`**: When `true`, enables phonetic matching to find similar-sounding words.
- **`algorithm`**: 
  - `'metaphone'` - Better for English, handles more variations
  - `'soundex'` - Simpler algorithm, faster but less accurate
  - `'dual'` - Uses both algorithms for maximum coverage

**Example:** With phonetic matching enabled, searching "fone" might find "phone".

---

### Indexing Settings

```php
'indexing' => [
    'auto_index' => true,         // Auto-index on model events
    'chunk_size' => 100,          // Chunk size for bulk indexing
],
```

**What each option does:**

- **`auto_index`**: When `true`, models are automatically indexed when created, updated, or deleted. When `false`, you must manually index using `php artisan search:index`.
- **`chunk_size`**: Number of records to process at once during bulk indexing. Lower = less memory usage, higher = faster indexing.

---

### Queue Configuration

```php
'queue' => [
    'enabled' => false,           // Enable queueable indexing
    'connection' => null,         // Queue connection (null = default)
    'queue' => 'default',         // Queue name
],
```

**What each option does:**

- **`enabled`**: When `true`, indexing jobs are queued instead of running immediately. Useful for large datasets to avoid blocking requests.
- **`connection`**: Queue connection to use. `null` uses Laravel's default connection.
- **`queue`**: Queue name to use.

**When to enable:** Enable this when you have many models to index and want to process them in the background.

**Usage:** After enabling, use `php artisan search:index:queue` and run `php artisan queue:work` to process jobs.

---

### Highlighting

```php
'highlight' => [
    'enabled' => false,           // Enable highlighting in results
    'tag' => 'mark',              // HTML tag to wrap matches
    'class' => 'highlight',       // CSS class for highlighted matches
],
```

**What each option does:**

- **`enabled`**: When `true`, matched words are wrapped in HTML tags in search results.
- **`tag`**: HTML tag to use (default: `<mark>`).
- **`class`**: CSS class to add to highlighted matches.

**Example:** With highlighting enabled, "dog" in "doggy" becomes `<mark class="highlight">dog</mark>gy`.

---

### Suggestions / Autocomplete

```php
'suggestions' => [
    'enabled' => true,            // Enable suggestions
    'min_prefix_length' => 2,     // Minimum prefix length
    'max_suggestions' => 10,      // Maximum suggestions to return
],
```

**What each option does:**

- **`enabled`**: When `true`, enables autocomplete suggestions.
- **`min_prefix_length`**: Minimum number of characters required before suggestions are generated.
- **`max_suggestions`**: Maximum number of suggestions to return.

**Example:** With `min_prefix_length => 2`, typing "do" will generate suggestions like "dog", "doggy", "doghouse".

---

### Search Analytics

```php
'analytics' => [
    'enabled' => true,                    // Enable search tracking
    'auto_learn_stopwords' => false,      // Auto-add suggested stopwords
    'auto_learn_synonyms' => false,       // Auto-add suggested synonyms
    'min_search_count' => 5,              // Minimum searches for suggestions
],
```

**What each option does:**

- **`enabled`**: When `true`, all search queries are tracked in the `search_analytics` table. This data is used for analytics and suggestions.

- **`auto_learn_stopwords`**: When `true`, the system automatically adds suggested stopwords to the database without manual approval.
  - **What happens:** When you run `php artisan search:analyze suggest-stopwords --auto-add`, suggested stopwords are automatically added.
  - **Use case:** Useful for automatically improving search quality over time.
  - **Warning:** Review suggestions first before enabling auto-add in production.

- **`auto_learn_synonyms`**: When `true`, the system automatically adds suggested synonyms to the database without manual approval.
  - **What happens:** When you run `php artisan search:analyze suggest-synonyms --auto-add`, suggested synonyms are automatically added.
  - **Use case:** Useful for automatically learning user search patterns.
  - **Warning:** Review suggestions first before enabling auto-add in production.

- **`min_search_count`**: Minimum number of times a query must be searched before it's considered for stopword/synonym suggestions.

**Example Workflow:**
1. Set `enabled => true` to start tracking searches
2. Users search for "the dog", "the cat", "the house" multiple times
3. Run `php artisan search:analyze suggest-stopwords` to see suggestions
4. If `auto_learn_stopwords => true`, suggestions are auto-added
5. If `auto_learn_stopwords => false`, manually review and add using `php artisan search:stopwords add the`

---

## Artisan Commands

### Index Management

```bash
# Rebuild full search index
php artisan search:index

# Queue indexing jobs for large datasets
php artisan search:index:queue

# Clear all indexed data
php artisan search:flush

# Show index statistics
php artisan search:status

# View indexed data
php artisan search:view
```

### Stopwords Management

```bash
# Seed stopwords from config
php artisan search:stopwords seed

# Add stopword
php artisan search:stopwords add {word}
php artisan search:stopwords add {word} --language=en

# Remove stopword
php artisan search:stopwords remove {word}
php artisan search:stopwords remove {word} --language=en

# List all stopwords
php artisan search:stopwords list
php artisan search:stopwords list --language=en
```

### Synonyms Management

```bash
# Seed synonyms from config
php artisan search:synonyms seed

# Add synonym (bidirectional)
php artisan search:synonyms add {word} {synonym}
php artisan search:synonyms add tv television --language=en

# Remove synonym relationship
php artisan search:synonyms remove {word} [synonym]
php artisan search:synonyms remove tv television

# Remove all synonyms for a word
php artisan search:synonyms remove tv

# List all synonyms
php artisan search:synonyms list
php artisan search:synonyms list --language=en
```

### Search Analytics (AnalyzeSearchCommand)

The `search:analyze` command analyzes search patterns and provides insights to improve search quality. It requires search analytics to be enabled (`analytics.enabled => true`).

#### Available Actions

**1. Suggest Stopwords**

```bash
# Analyze and suggest stopwords from search data
php artisan search:analyze suggest-stopwords

# Auto-add suggested stopwords (requires auto_learn_stopwords => true in config)
php artisan search:analyze suggest-stopwords --auto-add
```

**What it does:**
- Analyzes all tracked search queries
- Identifies short words (≤3 characters) that appear frequently in searches
- Suggests these as potential stopwords
- Shows a table with word, search count, and whether it's already added

**Example Output:**
```
+------+---------------+------------------+
| Word | Search Count  | Status           |
+------+---------------+------------------+
| the  | 150           | New suggestion   |
| and  | 120           | ✓ Already added  |
| a    | 100           | New suggestion   |
+------+---------------+------------------+
```

**When to use:**
- After collecting search data for a while
- When you notice common words appearing in many searches
- To improve search relevance by filtering noise words

**How it works:**
1. Looks at all search queries with count ≥ `min_search_count` (default: 5)
2. Extracts words ≤3 characters from each query
3. Counts how many times each word appears across all searches
4. Suggests the most frequent short words as stopwords

---

**2. Suggest Synonyms**

```bash
# Analyze and suggest synonyms from search patterns
php artisan search:analyze suggest-synonyms

# Auto-add suggested synonyms (requires auto_learn_synonyms => true in config)
php artisan search:analyze suggest-synonyms --auto-add
```

**What it does:**
- Analyzes search queries that return similar results
- Identifies word pairs that might be synonyms
- Suggests synonym relationships based on search patterns
- Shows a table with word pairs, total searches, and status

**Example Output:**
```
+--------+--------+-----------------+------------------+
| Word 1 | Word 2 | Total Searches  | Status           |
+--------+--------+-----------------+------------------+
| tv     | television | 85          | New suggestion   |
| phone  | mobile    | 60          | ✓ Already added  |
+--------+--------+-----------------+------------------+
```

**When to use:**
- When users search for different terms but expect similar results
- To improve search coverage (e.g., "tv" and "television" should find same products)
- After collecting enough search data to identify patterns

**How it works:**
1. Compares top 100 most searched queries
2. Finds queries that return similar number of results (within 2 results)
3. Identifies queries that differ by only one word
4. Suggests those word pairs as potential synonyms

**Example:** If "tv shows" and "television shows" both return 50 results, it suggests "tv" ↔ "television" as synonyms.

---

**3. Show Zero Results Queries**

```bash
# Show queries that returned no results
php artisan search:analyze zero-results
```

**What it does:**
- Lists search queries that returned zero results
- Shows query, search count, and last searched time
- Helps identify missing content or needed synonyms

**Example Output:**
```
+------------------+---------------+------------------+
| Query            | Search Count  | Last Searched    |
+------------------+---------------+------------------+
| xyz product      | 15            | 2 hours ago      |
| missing item     | 8             | 1 day ago        |
+------------------+---------------+------------------+
```

**When to use:**
- To identify content gaps (products/content users are searching for but don't exist)
- To find queries that need synonyms configured
- To improve indexing (maybe content exists but isn't indexed properly)

**How it works:**
1. Filters queries where `results_count = 0`
2. Only shows queries searched at least 3 times (to filter out typos)
3. Orders by search count (most searched first)

---

**4. Show Search Statistics**

```bash
# Display comprehensive search statistics
php artisan search:analyze stats
```

**What it does:**
- Shows overall search analytics statistics
- Displays top 10 most searched queries
- Provides insights into search patterns

**Example Output:**
```
Search Analytics Statistics:
Total unique queries: 1,250
Total searches: 15,430
Average results per query: 12.5
Queries with zero results: 45

Top 10 Searched Queries:
+------------------+-------+-------------+------------------+
| Query            | Count | Avg Results | Last Searched    |
+------------------+-------+-------------+------------------+
| laptop           | 450   | 25.3        | 5 minutes ago    |
| dog food         | 320   | 18.2        | 1 hour ago       |
+------------------+-------+-------------+------------------+
```

**When to use:**
- To understand search usage patterns
- To identify popular search terms
- To monitor search performance
- To track search quality metrics

**Statistics shown:**
- **Total unique queries**: Number of different search terms used
- **Total searches**: Total number of searches performed
- **Average results per query**: Average number of results returned
- **Queries with zero results**: Number of queries that found nothing
- **Top queries**: Most frequently searched terms with their metrics

---

#### Complete Workflow Example

**Step 1: Enable Analytics**
```php
// config/fast-search.php
'analytics' => [
    'enabled' => true,
    'auto_learn_stopwords' => false,  // Review first, then enable
    'auto_learn_synonyms' => false,   // Review first, then enable
    'min_search_count' => 5,
],
```

**Step 2: Collect Search Data**
Let users search for a while (days/weeks) to build up analytics data.

**Step 3: Analyze Patterns**
```bash
# Check overall statistics
php artisan search:analyze stats

# Find problematic queries
php artisan search:analyze zero-results

# Get stopword suggestions
php artisan search:analyze suggest-stopwords

# Get synonym suggestions
php artisan search:analyze suggest-synonyms
```

**Step 4: Review and Apply**
```bash
# Manually add stopwords (recommended)
php artisan search:stopwords add the
php artisan search:stopwords add and

# Manually add synonyms (recommended)
php artisan search:synonyms add tv television
php artisan search:synonyms add phone mobile

# OR enable auto-add and use --auto-add flag
php artisan search:analyze suggest-stopwords --auto-add
php artisan search:analyze suggest-synonyms --auto-add
```

**Step 5: Monitor and Iterate**
Repeat the analysis periodically to continuously improve search quality.

---

## API Examples

### Simple Search Controller

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->get('q', '');
        
        if (empty($query)) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a search query',
                'results' => []
            ], 400);
        }
        
        // Search directly on model
        $products = Product::search($query)->get();
        
        return response()->json([
            'success' => true,
            'query' => $query,
            'count' => $products->count(),
            'results' => $products,
        ]);
    }
}
```

### Search with Filters

```php
public function searchWithFilters(Request $request)
{
    $query = $request->get('q', '');
    $minPrice = $request->get('min_price');
    $maxPrice = $request->get('max_price');
    
    $products = Product::search($query)
        ->when($minPrice, fn($q) => $q->where('price', '>=', $minPrice))
        ->when($maxPrice, fn($q) => $q->where('price', '<=', $maxPrice))
        ->where('stock', '>', 0)
        ->get();
    
    return response()->json([
        'success' => true,
        'query' => $query,
        'count' => $products->count(),
        'results' => $products,
    ]);
}
```

### Paginated Search

```php
public function searchPaginated(Request $request)
{
    $query = $request->get('q', '');
    $perPage = $request->get('per_page', 20);
    
    $products = Product::search($query)
        ->paginate($perPage);
    
    return response()->json([
        'success' => true,
        'query' => $query,
        'data' => $products->items(),
        'pagination' => [
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'per_page' => $products->perPage(),
            'total' => $products->total(),
        ],
    ]);
}
```

### Route Setup

```php
// routes/api.php
use App\Http\Controllers\SearchController;

Route::get('/search', [SearchController::class, 'search']);
Route::get('/search/filters', [SearchController::class, 'searchWithFilters']);
Route::get('/search/paginated', [SearchController::class, 'searchPaginated']);
```

### Usage Examples

```bash
# Basic search
GET /api/search?q=laptop

# Search with filters
GET /api/search/filters?q=laptop&min_price=100&max_price=1000

# Paginated search
GET /api/search/paginated?q=laptop&per_page=20
```

---

## Troubleshooting

### Models Not Indexing Automatically

**Solutions:**
1. Make sure the model uses the `Searchable` trait
2. Check that `$searchable` property is set
3. Verify the model is in `config/fast-search.php` if not using trait
4. Rebuild index manually: `php artisan search:index`

### Search Returns No Results

**Solutions:**
1. Check if data is indexed: `php artisan search:status`
2. Rebuild the index: `php artisan search:index`
3. View indexed data: `php artisan search:view`
4. Check in tinker:
   ```bash
   php artisan tinker
   >>> \Developer\FastSearch\Models\SearchIndex::count()
   >>> \Developer\FastSearch\Models\SearchIndex::first()
   ```

### Database Connection Issues

The package works with **ANY** database (MySQL, PostgreSQL, SQLite, SQL Server). Make sure your `.env` is configured correctly:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### Package Not Found

**Solution:**
```bash
composer require developer/searchengine-fast-search:@dev
```

Or add to `composer.json`:
```json
{
    "minimum-stability": "dev",
    "prefer-stable": true
}
```

### Commands Not Available

**Solution:**
```bash
php artisan config:clear
php artisan cache:clear
composer dump-autoload
```

### Slow Search Queries

**Solutions:**
1. Add database indexes (if not already present in migrations)
2. Use full-text indexes if your database supports it (MySQL, PostgreSQL)
3. Limit search results: `Product::search('query', ['limit' => 50])->get()`

---

## Requirements

- PHP >= 7.4
- Laravel 8.0+
- Any database supported by Laravel (MySQL, PostgreSQL, SQLite, SQL Server, etc.)

---

## License

MIT

---

## Support

For issues, questions, or contributions, please check the test files in `tests/` for usage examples or review the source code.

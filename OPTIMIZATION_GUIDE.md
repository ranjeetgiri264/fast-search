# Search Index Table Optimization Guide

## Overview

This guide explains the optimization strategies for the `search_index` table, including indexing and partitioning options.

## Current Query Patterns

The search index table is queried in the following ways:

1. **Filter by Model** (Most Common)
   ```sql
   WHERE model = 'App\Models\Product'
   ```

2. **Lookup by Model + Model ID** (Very Common)
   ```sql
   WHERE model = 'App\Models\Product' AND model_id = 123
   ```

3. **Search Content** (Most Common - Performance Critical)
   ```sql
   WHERE content LIKE '%keyword%'
   WHERE content LIKE 'keyword%'
   ```

4. **Search Phonetic** (Common)
   ```sql
   WHERE phonetic LIKE '%phonetic_code%'
   ```

## Indexing Strategy

### ✅ Recommended Indexes (Already Implemented)

1. **`idx_model`** - Single column index on `model`
   - **Purpose**: Fast filtering by model type
   - **Query**: `WHERE model = ?`
   - **Benefit**: Speeds up model-specific searches

2. **`idx_model_model_id`** - Composite index on `['model', 'model_id']`
   - **Purpose**: Fast lookups for specific model instances
   - **Query**: `WHERE model = ? AND model_id = ?`
   - **Benefit**: Essential for update/delete operations

3. **`idx_model_id`** - Single column index on `model_id`
   - **Purpose**: Reverse lookups and joins
   - **Query**: `WHERE model_id = ?`
   - **Benefit**: Useful for some edge cases

4. **`idx_phonetic`** - Index on `phonetic`
   - **Purpose**: Fast phonetic searches
   - **Query**: `WHERE phonetic LIKE ?`
   - **Benefit**: Speeds up typo-tolerant searches

5. **`fulltext_content`** (MySQL/MariaDB) or **`idx_content_gin`** (PostgreSQL)
   - **Purpose**: Fulltext search on content
   - **Query**: `WHERE content LIKE '%keyword%'`
   - **Benefit**: Optimizes content searches (best for MySQL/PostgreSQL)

### Index Performance Impact

| Index | Query Type | Performance Gain | When to Use |
|-------|-----------|------------------|-------------|
| `idx_model` | Filter by model | ⭐⭐⭐⭐⭐ | Always |
| `idx_model_model_id` | Lookup specific record | ⭐⭐⭐⭐⭐ | Always |
| `idx_model_id` | Reverse lookup | ⭐⭐ | Optional |
| `idx_phonetic` | Phonetic search | ⭐⭐⭐⭐ | Always |
| `fulltext_content` | Content LIKE queries | ⭐⭐⭐⭐⭐ | MySQL/PostgreSQL |

## Partitioning Strategy

### ⚠️ Partitioning Analysis

**Question**: Should you partition by model?

**Short Answer**: **Generally NO** - Not recommended for most use cases.

### When Partitioning Might Help

Partitioning by model could be beneficial if:
- ✅ You have **millions of records per model** (e.g., 10M+ products, 5M+ articles)
- ✅ You **always filter by model** in queries
- ✅ You have **many different models** (10+)
- ✅ You're using **MySQL 5.7+** or **PostgreSQL 10+**

### When Partitioning WON'T Help

Partitioning is NOT recommended if:
- ❌ You have **less than 1 million records per model**
- ❌ You search **across multiple models** frequently
- ❌ You use **LIKE queries on content** (partitioning doesn't help with these)
- ❌ You're using **SQLite** (not supported)
- ❌ You want **simplicity** (adds maintenance overhead)

### Partitioning and LIKE Queries - Important Clarification

**✅ LIKE queries WILL WORK with partitions** (functionally, they don't break)
**❌ BUT partitioning DOESN'T IMPROVE LIKE query performance** (in most cases)

#### How Partitioning Affects LIKE Queries

1. **LIKE queries without partition key filter:**
   ```sql
   -- This query searches ALL partitions (no benefit)
   WHERE content LIKE '%keyword%'
   ```
   - MySQL/PostgreSQL must search **ALL partitions**
   - No partition pruning possible
   - Performance is same or worse than non-partitioned table

2. **LIKE queries WITH partition key filter:**
   ```sql
   -- This query CAN use partition pruning
   WHERE model = 'App\Models\Product' AND content LIKE '%keyword%'
   ```
   - MySQL/PostgreSQL can use partition pruning on `model`
   - Only searches the relevant partition(s)
   - **This is where partitioning helps!**

3. **Best Practice:**
   - Use **fulltext indexes** for LIKE queries (works with or without partitions)
   - Partitioning only helps if you **always filter by model** first

#### Example Performance Comparison

| Query | Without Partitioning | With Partitioning | Winner |
|-------|---------------------|-------------------|--------|
| `WHERE content LIKE '%keyword%'` | Full table scan | All partitions scan | Tie (no benefit) |
| `WHERE model = ? AND content LIKE '%keyword%'` | Full table scan | Single partition scan | **Partitioning** ✅ |
| `WHERE content LIKE 'keyword%'` (prefix) | Can use index | All partitions scan | No partitioning |

### Partitioning Limitations

1. **Doesn't Help with LIKE Queries (unless filtered by partition key)**
   - `LIKE '%keyword%'` queries search all partitions
   - Only helps when combined with `WHERE model = ?`
   - Fulltext indexes are better for content searches

2. **Adds Complexity**
   - Requires careful maintenance
   - Can complicate queries
   - Harder to debug

3. **Not Universal**
   - SQLite doesn't support partitioning
   - Different syntax for MySQL vs PostgreSQL

4. **Maintenance Overhead**
   - Need to manage partition pruning
   - Can cause issues with auto-increment IDs

### Performance Comparison

| Scenario | Without Partitioning | With Partitioning | Winner |
|----------|---------------------|-------------------|--------|
| Filter by model (1M records) | Fast (uses index) | Slightly faster | Partitioning (minor) |
| LIKE query on content | Slow (full scan) | Still slow | Tie (no benefit) |
| Cross-model search | Fast | Slower (multiple partitions) | No partitioning |
| Simple queries | Fast | Fast | Tie |
| Maintenance | Simple | Complex | No partitioning |

### Recommendation

**For 99% of use cases**: **Use indexes, skip partitioning**

Indexes provide 90% of the performance benefit with 10% of the complexity.

## Implementation

### Option 1: Use Optimized Indexes (Recommended)

The optimized migration adds all necessary indexes:

```bash
php artisan migrate
```

This will:
- Add `idx_model` index
- Add `idx_model_id` index
- Ensure composite index exists
- Add fulltext index (MySQL/PostgreSQL)

### Option 2: Add Partitioning (Advanced - Not Recommended)

Only if you have millions of records per model:

1. Enable in config:
```php
// config/fast-search.php
'indexing' => [
    'enable_partitioning' => true,
    'partition_count' => 10, // Number of partitions
],
```

2. Run migration:
```bash
php artisan migrate
```

**Warning**: This is irreversible without data migration!

## Performance Testing

### Test Query Performance

```php
// Test 1: Filter by model
$start = microtime(true);
SearchIndex::where('model', Product::class)->count();
$time1 = microtime(true) - $start;

// Test 2: Search content
$start = microtime(true);
SearchIndex::where('content', 'LIKE', '%keyword%')->count();
$time2 = microtime(true) - $start;

// Test 3: Composite lookup
$start = microtime(true);
SearchIndex::where('model', Product::class)
    ->where('model_id', 123)
    ->first();
$time3 = microtime(true) - $start;
```

### Expected Performance (with indexes)

- **Filter by model**: < 10ms (even with 1M records)
- **Content LIKE**: 50-200ms (depends on fulltext index)
- **Composite lookup**: < 1ms

## Best Practices

1. **Always use indexes** - They're essential for performance
2. **Use fulltext indexes** - For MySQL/PostgreSQL content searches
3. **Skip partitioning** - Unless you have a specific need
4. **Monitor query performance** - Use Laravel query logging
5. **Regular maintenance** - Analyze tables periodically

## Database-Specific Notes

### MySQL/MariaDB
- ✅ Fulltext indexes work great
- ✅ Partitioning supported (but not recommended)
- ✅ All indexes work well

### PostgreSQL
- ✅ GIN indexes for fulltext (better than MySQL)
- ✅ Partitioning supported (but complex)
- ✅ All indexes work well

### SQLite
- ⚠️ No fulltext indexes (uses LIKE)
- ❌ No partitioning support
- ✅ Basic indexes work

### SQL Server
- ✅ Fulltext indexes supported
- ✅ Partitioning supported
- ✅ All indexes work well

## Conclusion

**Recommended Setup**:
1. ✅ Use all recommended indexes
2. ✅ Use fulltext index (MySQL/PostgreSQL)
3. ❌ Skip partitioning (unless you have 10M+ records per model)

This gives you **90% of the performance benefit** with **minimal complexity**.


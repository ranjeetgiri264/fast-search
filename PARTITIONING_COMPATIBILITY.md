# Partitioning Compatibility & Error Handling

## ✅ Good News: Your Code Works the Same Way!

**You don't need to write different methods** - the code automatically handles partitioning availability.

## How It Works

### 1. **Automatic Detection**

The migration automatically detects:
- ✅ Database driver (MySQL, PostgreSQL, SQLite, etc.)
- ✅ Whether partitioning is supported
- ✅ Whether partitioning is enabled in config
- ✅ Whether table is already partitioned

### 2. **Graceful Fallback**

If partitioning is unavailable or fails:
- ✅ Migration continues without error
- ✅ Table works normally (no partitioning)
- ✅ All queries work exactly the same
- ✅ No code changes needed

### 3. **No Code Changes Required**

Your search code works identically whether partitioning is enabled or not:

```php
// This code works the same with or without partitioning
SearchIndex::where('model', Product::class)
    ->where('content', 'LIKE', '%keyword%')
    ->get();

// No changes needed!
```

## Database Compatibility

| Database | Partitioning Support | Behavior |
|----------|---------------------|----------|
| **MySQL 5.7+** | ✅ Supported | Partitions if enabled |
| **MariaDB 10.2+** | ✅ Supported | Partitions if enabled |
| **PostgreSQL 10+** | ✅ Supported | Requires manual setup |
| **SQLite** | ❌ Not supported | Works normally (no partitioning) |
| **SQL Server** | ✅ Supported | Not auto-implemented |

## Error Handling

### Scenario 1: SQLite (No Partitioning Support)

```php
// Config
'enable_partitioning' => true,  // User enables it

// Migration runs
// ✅ Detects SQLite
// ✅ Logs: "SQLite does not support partitioning"
// ✅ Continues normally
// ✅ Table works perfectly
```

**Result:** Table works normally, no errors.

### Scenario 2: Partitioning Fails

```php
// Possible reasons:
// - MySQL version too old
// - Missing permissions
// - Table structure incompatible
// - Already partitioned

// Migration runs
// ✅ Catches exception
// ✅ Logs warning
// ✅ Continues normally
// ✅ Table works perfectly
```

**Result:** Table works normally, no errors.

### Scenario 3: Partitioning Succeeds

```php
// Config enabled + MySQL 5.7+ + proper permissions

// Migration runs
// ✅ Creates partitions
// ✅ Logs success
// ✅ Table is partitioned
```

**Result:** Table is partitioned, queries work the same.

## Code Examples

### Your Search Code (No Changes Needed)

```php
// Example 1: Search with model filter
$results = SearchIndex::where('model', Product::class)
    ->where('content', 'LIKE', '%keyword%')
    ->get();
// ✅ Works with or without partitioning

// Example 2: Search without model filter
$results = SearchIndex::where('content', 'LIKE', '%keyword%')
    ->get();
// ✅ Works with or without partitioning

// Example 3: Using SearchEngine
$results = SearchEngine::search('keyword', [
    'model' => Product::class
]);
// ✅ Works with or without partitioning
```

### Migration Behavior

```php
// Migration automatically handles everything:

// 1. Checks if partitioning is enabled
if (!config('fast-search.indexing.enable_partitioning', false)) {
    return; // Skip partitioning
}

// 2. Checks database driver
if ($driver === 'sqlite') {
    // SQLite doesn't support partitioning
    // ✅ Table works normally
    return;
}

// 3. Attempts partitioning with error handling
try {
    // Create partitions
} catch (\Exception $e) {
    // ✅ Logs warning
    // ✅ Continues normally
    // ✅ Table works without partitioning
}
```

## Testing Partitioning Availability

### Check if Partitioning is Available

```php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Check database driver
$driver = DB::connection()->getDriverName();
$supportsPartitioning = in_array($driver, ['mysql', 'mariadb', 'pgsql']);

// Check if table is partitioned (MySQL)
if ($driver === 'mysql' || $driver === 'mariadb') {
    $isPartitioned = DB::select("
        SELECT COUNT(*) as count 
        FROM information_schema.PARTITIONS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'search_index' 
        AND PARTITION_NAME IS NOT NULL
    ");
    
    $isPartitioned = $isPartitioned[0]->count > 0;
}
```

### Check Partitioning Status

```bash
# MySQL: Check partitions
mysql> SHOW CREATE TABLE search_index\G

# Or check partition info
mysql> SELECT * FROM information_schema.PARTITIONS 
       WHERE TABLE_NAME = 'search_index';
```

## Best Practices

### 1. **Don't Worry About Partitioning**

- ✅ Code works the same either way
- ✅ Migration handles errors gracefully
- ✅ No special code needed

### 2. **Enable Only If Needed**

```php
// Only enable if you have:
// - 10M+ records per model
// - MySQL 5.7+ or MariaDB 10.2+
// - Always filter by model in queries

'enable_partitioning' => false,  // Default: disabled
```

### 3. **Monitor Logs**

Check Laravel logs after migration:
```bash
tail -f storage/logs/laravel.log
```

Look for:
- ✅ "Successfully partitioned" - Partitioning worked
- ⚠️ "Failed to partition" - Partitioning failed, but table works
- ℹ️ "SQLite does not support" - Normal for SQLite

## Summary

| Question | Answer |
|----------|--------|
| Do I need different code? | ❌ **NO** - Same code works everywhere |
| What if partitioning fails? | ✅ **No problem** - Table works normally |
| What if database doesn't support it? | ✅ **No problem** - Table works normally |
| Do I need error handling? | ❌ **NO** - Already handled in migration |
| Can I test without partitioning? | ✅ **YES** - Just disable in config |

## Conclusion

**You don't need to do anything special!**

- ✅ Code works identically with or without partitioning
- ✅ Migration handles all edge cases
- ✅ Errors are caught and logged
- ✅ Table always works normally

Just use the code normally - partitioning is completely transparent to your application code.


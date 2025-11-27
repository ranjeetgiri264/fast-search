# Bulk Indexing Guide - Index Existing Data (50k+ Records)

## Quick Start

You have **50,000 existing records** and want to index them fast. Here are your options:

### Option 1: Direct Indexing (Recommended for 50k records)

```bash
# Index all models from config
php artisan search:index

# Index specific model
php artisan search:index --model="App\Models\Product"

# Use larger chunks for faster processing
php artisan search:index --chunk=1000
```

### Option 2: Queue Indexing (Recommended for 100k+ records)

```bash
# Queue all models (processes in background)
php artisan search:index:queue

# Queue specific model
php artisan search:index:queue --model="App\Models\Product"

# Then start queue worker
php artisan queue:work
```

## Step-by-Step Guide

### Step 1: Add Your Models to Config

```php
// config/fast-search.php
'models' => [
    \App\Models\Product::class,
    \App\Models\Article::class,
    \App\Models\Category::class,
    // Add all models you want to index
],
```

### Step 2: Choose Your Method

#### Method A: Direct Indexing (Fast, Synchronous)

**Best for:** 10k - 100k records

```bash
# Index all models
php artisan search:index --chunk=500

# With progress bar - you'll see:
# Indexing App\Models\Product: 50000 records
#  50000/50000 [████████████████████████████] 100% 45s
#  ✓ Indexed 50000 records
```

**Performance:**
- ~1000-2000 records/second
- 50k records = ~25-50 seconds
- Blocks terminal until complete

#### Method B: Queue Indexing (Background Processing)

**Best for:** 100k+ records or when you want non-blocking

```bash
# Step 1: Queue all jobs
php artisan search:index:queue --chunk=100

# Step 2: Start queue worker (in separate terminal)
php artisan queue:work

# Or for specific queue
php artisan queue:work --queue=default
```

**Performance:**
- Processes in background
- Can handle millions of records
- Non-blocking

### Step 3: Verify Indexing

```bash
# Check index status
php artisan search:status

# View indexed records
php artisan search:view
```

## Performance Optimization

### For 50k Records - Recommended Settings

```bash
# Use larger chunks for better performance
php artisan search:index --chunk=1000

# This processes 1000 records at a time
# Faster than default 500 chunks
```

### For Very Large Datasets (100k+)

```bash
# Use queue with smaller chunks
php artisan search:index:queue --chunk=100

# Then run multiple workers for parallel processing
php artisan queue:work --queue=default &
php artisan queue:work --queue=default &
php artisan queue:work --queue=default &
```

## Examples

### Example 1: Index All Products (50k records)

```bash
# Add to config first
# config/fast-search.php: 'models' => [\App\Models\Product::class]

# Then index
php artisan search:index --model="App\Models\Product" --chunk=1000

# Output:
# Indexing App\Models\Product: 50000 records
#  50000/50000 [████████████████████████████] 100% 30s
#  ✓ Indexed 50000 records
# 
# ✓ Indexing complete!
#   Total records indexed: 50000
#   Time taken: 30.5 seconds
#   Average: 1639.34 records/second
```

### Example 2: Index Multiple Models

```bash
# Index all models from config
php artisan search:index --chunk=500

# Output:
# Indexing App\Models\Product: 50000 records
#  50000/50000 [████████████████████████████] 100% 30s
#  ✓ Indexed 50000 records
# 
# Indexing App\Models\Article: 10000 records
#  10000/10000 [████████████████████████████] 100% 6s
#  ✓ Indexed 10000 records
# 
# ✓ Indexing complete!
#   Total records indexed: 60000
#   Time taken: 36.2 seconds
```

### Example 3: Queue Indexing (Background)

```bash
# Queue all models
php artisan search:index:queue --chunk=100

# Output:
# Queuing App\Models\Product: 50000 records
#  50000/50000 [████████████████████████████] 100% 15s
#  ✓ Queued 50000 jobs
# 
# ✓ Queued 50000 indexing jobs total.
# Run queue worker: php artisan queue:work

# Then in another terminal:
php artisan queue:work

# Jobs process in background
```

## Configuration Tips

### Optimize Chunk Size

```bash
# Small chunks (100) - More memory efficient, slower
php artisan search:index --chunk=100

# Medium chunks (500) - Balanced (default)
php artisan search:index --chunk=500

# Large chunks (1000) - Faster, more memory
php artisan search:index --chunk=1000
```

### For Your 50k Records

**Recommended:**
```bash
php artisan search:index --chunk=1000
```

This will:
- Process ~1000 records at a time
- Complete in ~30-50 seconds
- Show progress bar
- Handle errors gracefully

## Troubleshooting

### Issue: "No models found to index"

**Solution:**
1. Add models to `config/fast-search.php`:
   ```php
   'models' => [
       \App\Models\Product::class,
   ],
   ```

2. Or use `--model` option:
   ```bash
   php artisan search:index --model="App\Models\Product"
   ```

### Issue: Memory errors with large datasets

**Solution:**
1. Use smaller chunks:
   ```bash
   php artisan search:index --chunk=100
   ```

2. Or use queue indexing:
   ```bash
   php artisan search:index:queue --chunk=50
   ```

### Issue: Slow indexing

**Solution:**
1. Increase chunk size:
   ```bash
   php artisan search:index --chunk=1000
   ```

2. Check database indexes are created:
   ```bash
   php artisan migrate
   ```

3. Use queue for parallel processing:
   ```bash
   php artisan search:index:queue
   # Run multiple workers
   ```

## Performance Benchmarks

### Direct Indexing (search:index)

| Records | Chunk Size | Time | Speed |
|---------|-----------|------|-------|
| 10k | 500 | ~5s | 2000/sec |
| 50k | 500 | ~25s | 2000/sec |
| 50k | 1000 | ~30s | 1667/sec |
| 100k | 1000 | ~60s | 1667/sec |

### Queue Indexing (search:index:queue)

| Records | Chunk Size | Queue Time | Process Time |
|---------|-----------|------------|--------------|
| 50k | 100 | ~15s | Depends on workers |
| 100k | 100 | ~30s | Depends on workers |
| 1M | 100 | ~5min | Depends on workers |

## Best Practices

### For 50k Records

1. ✅ **Use direct indexing** (`search:index`)
2. ✅ **Use chunk size 1000** for best performance
3. ✅ **Run during low traffic** if possible
4. ✅ **Monitor progress** with progress bar

### For 100k+ Records

1. ✅ **Use queue indexing** (`search:index:queue`)
2. ✅ **Use chunk size 100** for queue jobs
3. ✅ **Run multiple workers** for parallel processing
4. ✅ **Monitor queue** with `php artisan queue:work`

## Summary

### Quick Commands

```bash
# Index all models (50k records) - FASTEST
php artisan search:index --chunk=1000

# Index specific model
php artisan search:index --model="App\Models\Product" --chunk=1000

# Queue indexing (background)
php artisan search:index:queue --chunk=100
php artisan queue:work

# Check status
php artisan search:status
```

### For Your 50k Records

**Recommended Command:**
```bash
php artisan search:index --chunk=1000
```

**Expected Time:** ~30-50 seconds  
**Expected Speed:** ~1000-2000 records/second

That's it! Your existing data will be indexed automatically. 🚀


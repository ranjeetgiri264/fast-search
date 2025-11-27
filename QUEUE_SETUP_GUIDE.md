# Queue Setup Guide - Automatic Job Handling

## ✅ Good News: Package Handles Everything Automatically!

**You don't need to create any job classes manually** - the package handles it automatically!

## How It Works

### Automatic Job Creation

When you enable queue in config, the package:

1. ✅ **Automatically creates jobs** using `IndexModelJob` class
2. ✅ **Dispatches jobs** to the queue automatically
3. ✅ **Handles all queue logic** - you don't need to write anything

### What Happens When You Enable Queue

```php
// config/fast-search.php
'queue' => [
    'enabled' => true,  // Just enable it!
],
```

**That's it!** The package automatically:
- Creates `IndexModelJob` instances
- Dispatches them to the queue
- Handles serialization
- Processes them in background

## Usage Examples

### Example 1: Automatic Indexing (Queue Enabled)

```php
// Your code - no changes needed!
$product = Product::create([
    'name' => 'New Product',
    'description' => 'Product description'
]);

// What happens automatically:
// 1. Model is created
// 2. IndexModelJob is automatically created
// 3. Job is dispatched to queue
// 4. Indexing happens in background
// ✅ No code changes needed!
```

### Example 2: Bulk Indexing (Queue Enabled)

```bash
# Queue all models for indexing
php artisan search:index:queue

# What happens:
# 1. Creates IndexModelJob for each model
# 2. Dispatches all jobs to queue
# 3. Jobs processed in background
# ✅ Automatic!
```

### Example 3: Manual Indexing (Queue Disabled)

```php
// config/fast-search.php
'queue' => [
    'enabled' => false,  // Queue disabled
],

// Your code - same as before
$product = Product::create(['name' => 'Product']);

// What happens:
// 1. Model is created
// 2. Indexing happens immediately (synchronous)
// ✅ No code changes needed!
```

## Job Class Details

### IndexModelJob (Automatic)

The package includes a built-in job class:

```php
// src/Jobs/IndexModelJob.php
class IndexModelJob implements ShouldQueue
{
    public string $modelClass;
    public int|string $modelId;
    
    public function handle()
    {
        // Automatically indexes the model
        Indexer::indexModel($model);
    }
}
```

**You don't need to create this** - it's already in the package!

## Configuration

### Step 1: Enable Queue in Config

```php
// config/fast-search.php
'queue' => [
    'enabled' => true,           // Enable queue
    'connection' => 'database',  // or 'redis', 'sqs', etc.
    'queue' => 'default',        // Queue name
],
```

### Step 2: Setup Laravel Queue

```bash
# Create jobs table (if using database queue)
php artisan queue:table
php artisan migrate

# Or configure Redis/SQS in config/queue.php
```

### Step 3: Start Queue Worker

```bash
# Start queue worker
php artisan queue:work

# Or for specific queue
php artisan queue:work --queue=default

# Or with connection
php artisan queue:work --connection=database --queue=default
```

### Step 4: Use Your Code Normally

```php
// Just use your code - queue works automatically!
$product = Product::create(['name' => 'Product']);
// ✅ Job automatically queued and processed
```

## Queue Drivers Supported

| Driver | Works? | Notes |
|--------|--------|-------|
| **Database** | ✅ Yes | Recommended for most cases |
| **Redis** | ✅ Yes | Fast, requires Redis |
| **SQS** | ✅ Yes | AWS SQS |
| **Sync** | ✅ Yes | Runs immediately (for testing) |
| **Beanstalkd** | ✅ Yes | Requires Beanstalkd |

## What You DON'T Need to Do

### ❌ Don't Create Job Classes

```php
// ❌ NOT NEEDED - Package handles it!
class IndexProductJob implements ShouldQueue
{
    // Not needed!
}
```

### ❌ Don't Manually Dispatch Jobs

```php
// ❌ NOT NEEDED - Package handles it!
dispatch(new IndexProductJob($product));
```

### ❌ Don't Write Queue Logic

```php
// ❌ NOT NEEDED - Package handles it!
if (config('fast-search.queue.enabled')) {
    Queue::push(...);
}
```

## What Happens Automatically

### When Model is Created/Updated

```php
$product = Product::create(['name' => 'Product']);

// Automatic flow:
// 1. Model event fires
// 2. Package checks: queue enabled?
// 3. If yes: Creates IndexModelJob
// 4. Dispatches to queue
// 5. Queue worker processes it
// ✅ All automatic!
```

### When Using Bulk Index Command

```bash
php artisan search:index:queue

// Automatic flow:
// 1. Reads models from config
// 2. Creates IndexModelJob for each model
// 3. Dispatches all to queue
// 4. Queue worker processes them
// ✅ All automatic!
```

## Troubleshooting

### Jobs Not Processing?

```bash
# Check queue worker is running
php artisan queue:work

# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

### Jobs Failing?

Check Laravel logs:
```bash
tail -f storage/logs/laravel.log
```

Common issues:
- Model class doesn't exist
- Model was deleted before job processed
- Database connection issues

### Queue Not Working?

1. **Check config:**
   ```php
   'queue' => ['enabled' => true]
   ```

2. **Check queue driver:**
   ```php
   // config/queue.php
   'default' => 'database'  // or 'redis', etc.
   ```

3. **Check queue worker:**
   ```bash
   php artisan queue:work
   ```

## Advanced Usage

### Custom Queue Connection

```php
// config/fast-search.php
'queue' => [
    'enabled' => true,
    'connection' => 'redis',  // Use Redis
    'queue' => 'indexing',    // Custom queue name
],
```

### Custom Queue Name

```php
// config/fast-search.php
'queue' => [
    'enabled' => true,
    'queue' => 'search-indexing',  // Custom queue
],

// Process specific queue
php artisan queue:work --queue=search-indexing
```

## Summary

| Question | Answer |
|----------|--------|
| Do I need to create job classes? | ❌ **NO** - Package handles it |
| Do I need to dispatch jobs manually? | ❌ **NO** - Automatic |
| Do I need to write queue logic? | ❌ **NO** - Automatic |
| What do I need to do? | ✅ Just enable in config |
| Does it work with all queue drivers? | ✅ **YES** - Database, Redis, SQS, etc. |

## Conclusion

**You don't need to do anything special!**

1. ✅ Enable queue in config
2. ✅ Setup Laravel queue (database/Redis)
3. ✅ Start queue worker
4. ✅ Use your code normally

**Everything else is automatic!** 🚀

The package creates and dispatches jobs automatically - you just use your code as normal.


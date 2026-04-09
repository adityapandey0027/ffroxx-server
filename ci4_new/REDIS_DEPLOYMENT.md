# Redis Caching Deployment Guide (c963b72)

**Commit**: `c963b72de615f109741f4f72f046e0eadc7a8b16`

---

## Production Server Status: READY

| Requirement | Status |
|-------------|--------|
| Redis server | Running (PONG) |
| PHP-FPM version | 8.2 |
| php8.2-redis | Installed |

**Note**: CLI uses PHP 8.5, but FPM (web) uses PHP 8.2. Redis extension is installed for 8.2.

---

## Summary
This commit implements Redis caching for wallet balances, admin settings, and winning prices. It also switches both cache storage and **session storage** to Redis.

---

## CRITICAL PRODUCTION RISKS

### 1. **Redis Server Required - BLOCKER**
- **Problem**: The code now requires Redis server to be running at `127.0.0.1:6379`
- **Impact**: If Redis is not installed/running:
  - **Sessions will completely fail** - users cannot login
  - Cache will fall back to file, but sessions have no fallback
- **Action Required**: Verify Redis is installed and running on production before deploy:
  ```bash
  redis-cli ping  # Should return "PONG"
  ```

### 2. **All Users Will Be Logged Out**
- **Problem**: Session storage switched from file (`FileHandler`) to Redis (`RedisHandler`)
- **Impact**: All existing session files become invalid immediately upon deploy
- **All currently logged-in users will be logged out**
- **This is unavoidable** but you should schedule deployment during low-traffic time

### 3. **Session Configuration Hardcoded**
- **File**: `ci4_new/app/Config/Session.php:61`
- **Problem**: Redis connection string is hardcoded: `tcp://127.0.0.1:6379?database=0`
- **Risk**: Production may have different Redis host/port/password
- **Fix needed if**: Your production Redis is on a different host or requires authentication

### 4. **Cache Configuration Hardcoded**
- **File**: `ci4_new/app/Config/Cache.php:119-122`
- **Problem**: Redis cache config has `'password' => null`
- **Risk**: If production Redis requires authentication, caching will fail

---

## MODERATE RISKS

### 5. **Stale Balance in Race Condition Window**
- **Location**: `ci4_new/app/Controllers/Api.php:1640`
- **Problem**: Uses `get_balance_cached()` for pre-check before placing bids
- **Scenario**:
  1. User has 100 balance cached
  2. User places 100 bet (passes pre-check, deducts from DB, invalidates cache)
  3. Within milliseconds, same user places another 100 bet
  4. If cache invalidation hasn't propagated, pre-check passes with stale 100 balance
- **Mitigation**: The actual DB deduction uses fresh data and row locking, so this is just a UX issue (user sees success then failure)

### 6. **Wallet TTL of 30 Seconds**
- **File**: `ci4_new/app/Libraries/RedisCache.php:24`
- **Problem**: Wallet balance cached for 30 seconds
- **Risk**: User deposits money, but sees old balance for up to 30 seconds
- **Note**: Cache is invalidated on deposits, so this should be fine unless invalidation fails

---

## WHAT'S ACTUALLY SAFE

1. **Cache fallback to file works** - If Redis cache fails, file cache takes over (for cache only, not sessions)
2. **All cache operations wrapped in try/catch** - Redis errors won't crash the app
3. **Cache invalidation is comprehensive** - All wallet modification methods properly invalidate
4. **Import statements are correct** - All controllers have `use App\Libraries\RedisCache`

---

## ENVIRONMENT CONFIGURATION

The `.env` file has Redis settings (lines 109-127):

```env
# Redis server settings
redis.host = "127.0.0.1"
redis.port = "6379"
redis.password = ""

# Redis database allocation:
# Database 0: Sessions
# Database 1: Cache
redis.session_database = "0"
redis.cache_database = "1"

# Cache TTL settings (in seconds)
cache.wallet_ttl = "30"
cache.settings_ttl = "300"
cache.winning_price_ttl = "300"
```

**Production .env must have these same keys configured.**

---

## PRE-DEPLOYMENT CHECKLIST

1. [x] **Redis installed on production server**
   ```bash
   redis-cli ping  # Returns PONG ✓
   ```

2. [x] **PHP Redis extension installed for PHP-FPM version**
   ```bash
   # Your FPM uses PHP 8.2 (not CLI's 8.5)
   php8.2 -m | grep redis  # Shows "redis" ✓
   ```

3. [ ] **Production .env has Redis configuration**
   - Ensure production `.env` has `redis.*` and `cache.*` settings
   - Update `redis.host`/`redis.password` if production Redis differs from localhost

4. [ ] **Schedule deployment during low-traffic** (all users will be logged out)

5. [ ] **Test Redis connectivity from PHP**
   ```php
   $redis = new Redis();
   $redis->connect('127.0.0.1', 6379);
   echo $redis->ping();  // Should output "+PONG"
   ```

---

## Verification After Deployment

1. Check users can login (sessions working)
2. Check wallet balance displays correctly
3. Test a bid/withdrawal to ensure cache invalidation works
4. Check logs for any Redis connection errors:
   ```bash
   tail -f ci4_new/writable/logs/log-*.log | grep -i redis
   ```

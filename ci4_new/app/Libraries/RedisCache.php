<?php

namespace App\Libraries;

use CodeIgniter\Cache\CacheInterface;

/**
 * RedisCache Library
 * Provides helper methods for caching with automatic invalidation support.
 */
class RedisCache
{
    protected CacheInterface $cache;

    // Cache key prefixes
    const PREFIX_WALLET = 'wallet_balance_';
    const PREFIX_SETTINGS = 'settings_';
    const PREFIX_WINNING_PRICE = 'winning_price_';

    // Default TTL values (can be overridden via .env)
    protected int $walletTtl = 30;
    protected int $settingsTtl = 300;
    protected int $winningPriceTtl = 300;

    public function __construct()
    {
        $this->cache = \Config\Services::cache();

        // Load TTL from environment if available
        $this->walletTtl = (int) (env('cache.wallet_ttl') ?: 30);
        $this->settingsTtl = (int) (env('cache.settings_ttl') ?: 300);
        $this->winningPriceTtl = (int) (env('cache.winning_price_ttl') ?: 300);
    }

    // =========================================================================
    // WALLET BALANCE CACHE
    // =========================================================================

    /**
     * Get wallet cache key for a customer
     */
    public function getWalletKey(string $cust_code, ?int $admin_id = null): string
    {
        $key = self::PREFIX_WALLET . $cust_code;
        if ($admin_id !== null) {
            $key .= '_' . $admin_id;
        }
        return $key;
    }

    /**
     * Get cached wallet balance
     * @return float|null Returns null if not cached
     */
    public function getWalletBalance(string $cust_code, ?int $admin_id = null): ?float
    {
        $key = $this->getWalletKey($cust_code, $admin_id);
        $cached = $this->cache->get($key);

        if ($cached !== null) {
            return (float) $cached;
        }

        return null;
    }

    /**
     * Set wallet balance in cache
     */
    public function setWalletBalance(string $cust_code, float $balance, ?int $admin_id = null): bool
    {
        $key = $this->getWalletKey($cust_code, $admin_id);
        return $this->cache->save($key, $balance, $this->walletTtl);
    }

    /**
     * Invalidate wallet balance cache for a customer
     */
    public function invalidateWallet(string $cust_code, ?int $admin_id = null): bool
    {
        $key = $this->getWalletKey($cust_code, $admin_id);
        return $this->cache->delete($key);
    }

    // =========================================================================
    // SETTINGS CACHE
    // =========================================================================

    /**
     * Get settings cache key for an admin
     */
    public function getSettingsKey(?int $admin_id = null): string
    {
        $key = self::PREFIX_SETTINGS;
        if ($admin_id !== null) {
            $key .= $admin_id;
        } else {
            $key .= 'global';
        }
        return $key;
    }

    /**
     * Get cached settings
     * @return object|null Returns null if not cached
     */
    public function getSettings(?int $admin_id = null): ?object
    {
        $key = $this->getSettingsKey($admin_id);
        $cached = $this->cache->get($key);

        if ($cached !== null) {
            return (object) $cached;
        }

        return null;
    }

    /**
     * Set settings in cache
     */
    public function setSettings($settings, ?int $admin_id = null): bool
    {
        $key = $this->getSettingsKey($admin_id);
        return $this->cache->save($key, $settings, $this->settingsTtl);
    }

    /**
     * Invalidate settings cache for an admin
     */
    public function invalidateSettings(?int $admin_id = null): bool
    {
        $key = $this->getSettingsKey($admin_id);
        return $this->cache->delete($key);
    }

    // =========================================================================
    // WINNING PRICE CACHE
    // =========================================================================

    /**
     * Get winning price cache key
     */
    public function getWinningPriceKey(int $cat_id, string $game_type, int $admin_id): string
    {
        // Suggested format: winning_price_101_5_single
        return self::PREFIX_WINNING_PRICE . $admin_id . '_' . $cat_id . '_' . $game_type;
    }

    /**
     * Get cached winning price
     * @return object|null Returns null if not cached
     */
    public function getWinningPrice(int $cat_id, string $game_type, int $admin_id): ?object
    {
        $key = $this->getWinningPriceKey($cat_id, $game_type, $admin_id);
        $cached = $this->cache->get($key);

        if ($cached !== null) {
            return (object) $cached;
        }

        return null;
    }

    /**
     * Set winning price in cache
     */
    public function setWinningPrice(int $cat_id, string $game_type, $price, int $admin_id): bool
    {
        $key = $this->getWinningPriceKey($cat_id, $game_type, $admin_id);
        return $this->cache->save($key, $price, $this->winningPriceTtl);
    }

    /**
     * Invalidate winning price cache for a category
     */
    public function invalidateWinningPrice(int $cat_id, int $admin_id, ?string $game_type = null): bool
    {
        if ($game_type !== null) {
            $key = $this->getWinningPriceKey($cat_id, $game_type, $admin_id);
            return $this->cache->delete($key);
        }

        $gameTypes = ['Single', 'Patti', 'Jodi', 'CP'];
        foreach ($gameTypes as $type) {
            $key = $this->getWinningPriceKey($cat_id, $type, $admin_id);
            $this->cache->delete($key);
        }
        return true;
    }

    /**
     * Invalidate all winning prices (use when category changes)
     */
    public function invalidateAllWinningPrices(): bool
    {
        // This will require pattern matching which Redis supports
        // For now, we'll rely on TTL expiration for bulk invalidation
        return true;
    }

    // =========================================================================
    // UTILITY METHODS
    // =========================================================================

    /**
     * Check if Redis cache is available
     */
    public function isAvailable(): bool
    {
        try {
            $testKey = 'redis_health_check';
            $this->cache->save($testKey, 'ok', 5);
            $result = $this->cache->get($testKey);
            $this->cache->delete($testKey);
            return $result === 'ok';
        } catch (\Exception $e) {
            log_message('error', 'Redis cache not available: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get cache stats for monitoring
     */
    public function getStats(): array
    {
        return [
            'available' => $this->isAvailable(),
            'wallet_ttl' => $this->walletTtl,
            'settings_ttl' => $this->settingsTtl,
            'winning_price_ttl' => $this->winningPriceTtl,
        ];
    }

    /**
     * Get underlying cache instance for direct operations
     */
    public function getCache(): CacheInterface
    {
        return $this->cache;
    }
}

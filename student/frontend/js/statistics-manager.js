/**
 * Student Statistics Manager
 * Client-side shared state management for statistics across all pages
 * 
 * Features:
 * - Centralized data fetching
 * - Automatic caching with TTL
 * - Event-driven updates
 * - Real-time invalidation
 * - Cross-page state synchronization
 * 
 * Usage:
 * await window.StudentStats.fetch('dashboard');
 * window.StudentStats.on('updated', (data) => { ... });
 * window.StudentStats.invalidate();
 * 
 * Date: 2025-10-10
 */

(function(window) {
    'use strict';

    // Configuration
    const CONFIG = {
        API_ENDPOINT: '/NewFolder/student/backend/api/student_stats.php',
        CACHE_TTL: 300000, // 5 minutes in milliseconds
        RETRY_ATTEMPTS: 3,
        RETRY_DELAY: 1000,
        STORAGE_KEY: 'student_stats_cache'
    };

    /**
     * Statistics Manager Class
     */
    class StatisticsManager {
        constructor() {
            this.cache = new Map();
            this.listeners = new Map();
            this.pendingRequests = new Map();
            this.lastFetch = new Map();
            
            // Initialize from localStorage
            this.loadFromStorage();
            
            // Listen for storage events (cross-tab sync)
            window.addEventListener('storage', (e) => {
                if (e.key === CONFIG.STORAGE_KEY) {
                    this.loadFromStorage();
                    this.emit('synced', this.cache);
                }
            });
            
            // Listen for exam submission events
            window.addEventListener('exam-submitted', () => {
                this.invalidate();
            });
            
            // Listen for course enrollment events
            window.addEventListener('course-enrolled', () => {
                this.invalidate();
            });
        }

        /**
         * Fetch statistics data
         * @param {string} view - View type: summary|dashboard|progress|courses|performance|full
         * @param {boolean} forceRefresh - Force refresh from server
         * @returns {Promise<Object>}
         */
        async fetch(view = 'summary', forceRefresh = false) {
            const cacheKey = `view_${view}`;
            
            // Check cache first
            if (!forceRefresh && this.isCacheValid(cacheKey)) {
                console.log(`[StatisticsManager] Using cached data for view: ${view}`);
                return this.cache.get(cacheKey).data;
            }
            
            // Check if request is already pending
            if (this.pendingRequests.has(cacheKey)) {
                console.log(`[StatisticsManager] Request already pending for view: ${view}`);
                return this.pendingRequests.get(cacheKey);
            }
            
            // Fetch from server
            const requestPromise = this.fetchFromServer(view);
            this.pendingRequests.set(cacheKey, requestPromise);
            
            try {
                const data = await requestPromise;
                
                // Cache the result
                this.cache.set(cacheKey, {
                    data: data,
                    timestamp: Date.now(),
                    view: view
                });
                
                this.lastFetch.set(cacheKey, Date.now());
                this.saveToStorage();
                
                // Emit update event
                this.emit('updated', { view, data });
                this.emit(`updated:${view}`, data);
                
                return data;
            } catch (error) {
                console.error(`[StatisticsManager] Error fetching ${view}:`, error);
                throw error;
            } finally {
                this.pendingRequests.delete(cacheKey);
            }
        }

        /**
         * Fetch data from server with retry logic
         */
        async fetchFromServer(view, attempt = 1) {
            try {
                console.log(`[StatisticsManager] Fetching from server: ${view} (attempt ${attempt})`);
                
                const url = `${CONFIG.API_ENDPOINT}?view=${encodeURIComponent(view)}&t=${Date.now()}`;
                const response = await fetch(url, {
                    method: 'GET',
                    credentials: 'include',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const result = await response.json();
                
                if (!result.success) {
                    throw new Error(result.message || 'API returned error');
                }
                
                return result.data;
                
            } catch (error) {
                if (attempt < CONFIG.RETRY_ATTEMPTS) {
                    console.warn(`[StatisticsManager] Retry ${attempt}/${CONFIG.RETRY_ATTEMPTS} after error:`, error.message);
                    await this.sleep(CONFIG.RETRY_DELAY * attempt);
                    return this.fetchFromServer(view, attempt + 1);
                }
                throw error;
            }
        }

        /**
         * Check if cached data is still valid
         */
        isCacheValid(cacheKey) {
            if (!this.cache.has(cacheKey)) {
                return false;
            }
            
            const cached = this.cache.get(cacheKey);
            const age = Date.now() - cached.timestamp;
            
            return age < CONFIG.CACHE_TTL;
        }

        /**
         * Invalidate cache and fetch fresh data
         * @param {string} view - Specific view to invalidate, or null for all
         */
        async invalidate(view = null) {
            console.log(`[StatisticsManager] Invalidating cache${view ? ` for view: ${view}` : ' (all)'}`);
            
            if (view) {
                const cacheKey = `view_${view}`;
                this.cache.delete(cacheKey);
                this.lastFetch.delete(cacheKey);
            } else {
                this.cache.clear();
                this.lastFetch.clear();
                
                // Invalidate server-side cache
                try {
                    await fetch(`${CONFIG.API_ENDPOINT}?invalidate=1`, {
                        credentials: 'include'
                    });
                } catch (error) {
                    console.warn('[StatisticsManager] Failed to invalidate server cache:', error);
                }
            }
            
            this.saveToStorage();
            this.emit('invalidated', { view });
            
            // Broadcast to other tabs
            this.broadcastInvalidation(view);
        }

        /**
         * Get cached data without fetching
         */
        getCached(view = 'summary') {
            const cacheKey = `view_${view}`;
            if (this.cache.has(cacheKey)) {
                return this.cache.get(cacheKey).data;
            }
            return null;
        }

        /**
         * Prefetch data for faster subsequent access
         */
        async prefetch(views = ['summary', 'dashboard']) {
            console.log('[StatisticsManager] Prefetching views:', views);
            const promises = views.map(view => this.fetch(view).catch(err => {
                console.warn(`[StatisticsManager] Prefetch failed for ${view}:`, err);
            }));
            await Promise.all(promises);
        }

        /**
         * Event listener registration
         */
        on(event, callback) {
            if (!this.listeners.has(event)) {
                this.listeners.set(event, []);
            }
            this.listeners.get(event).push(callback);
            
            // Return unsubscribe function
            return () => {
                const callbacks = this.listeners.get(event);
                const index = callbacks.indexOf(callback);
                if (index > -1) {
                    callbacks.splice(index, 1);
                }
            };
        }

        /**
         * Emit event to listeners
         */
        emit(event, data) {
            if (this.listeners.has(event)) {
                this.listeners.get(event).forEach(callback => {
                    try {
                        callback(data);
                    } catch (error) {
                        console.error(`[StatisticsManager] Error in event listener for ${event}:`, error);
                    }
                });
            }
        }

        /**
         * Save cache to localStorage
         */
        saveToStorage() {
            try {
                const cacheData = {
                    cache: Array.from(this.cache.entries()),
                    lastFetch: Array.from(this.lastFetch.entries()),
                    timestamp: Date.now()
                };
                localStorage.setItem(CONFIG.STORAGE_KEY, JSON.stringify(cacheData));
            } catch (error) {
                console.warn('[StatisticsManager] Failed to save to localStorage:', error);
            }
        }

        /**
         * Load cache from localStorage
         */
        loadFromStorage() {
            try {
                const stored = localStorage.getItem(CONFIG.STORAGE_KEY);
                if (!stored) return;
                
                const cacheData = JSON.parse(stored);
                
                // Check if stored data is not too old (max 1 hour)
                if (Date.now() - cacheData.timestamp > 3600000) {
                    localStorage.removeItem(CONFIG.STORAGE_KEY);
                    return;
                }
                
                this.cache = new Map(cacheData.cache);
                this.lastFetch = new Map(cacheData.lastFetch);
                
                console.log('[StatisticsManager] Loaded cache from localStorage');
            } catch (error) {
                console.warn('[StatisticsManager] Failed to load from localStorage:', error);
            }
        }

        /**
         * Broadcast invalidation to other tabs
         */
        broadcastInvalidation(view) {
            try {
                const event = new CustomEvent('stats-invalidated', {
                    detail: { view, timestamp: Date.now() }
                });
                window.dispatchEvent(event);
                
                // Also use localStorage for cross-tab communication
                localStorage.setItem('stats_invalidation', JSON.stringify({
                    view,
                    timestamp: Date.now()
                }));
                localStorage.removeItem('stats_invalidation');
            } catch (error) {
                console.warn('[StatisticsManager] Failed to broadcast invalidation:', error);
            }
        }

        /**
         * Get cache statistics
         */
        getStats() {
            return {
                cacheSize: this.cache.size,
                cachedViews: Array.from(this.cache.keys()),
                oldestCache: this.getOldestCacheAge(),
                listeners: Array.from(this.listeners.keys())
            };
        }

        /**
         * Get age of oldest cache entry
         */
        getOldestCacheAge() {
            let oldest = 0;
            for (const [key, value] of this.cache.entries()) {
                const age = Date.now() - value.timestamp;
                if (age > oldest) oldest = age;
            }
            return oldest;
        }

        /**
         * Clear all cache and reset
         */
        reset() {
            this.cache.clear();
            this.lastFetch.clear();
            this.pendingRequests.clear();
            localStorage.removeItem(CONFIG.STORAGE_KEY);
            this.emit('reset');
            console.log('[StatisticsManager] Reset complete');
        }

        /**
         * Utility: Sleep function
         */
        sleep(ms) {
            return new Promise(resolve => setTimeout(resolve, ms));
        }
    }

    /**
     * Create singleton instance
     */
    const statisticsManager = new StatisticsManager();

    /**
     * Expose to window
     */
    window.StudentStats = statisticsManager;

    /**
     * Helper functions for common operations
     */
    window.StudentStats.helpers = {
        /**
         * Get summary stats for display
         */
        async getSummary() {
            const data = await statisticsManager.fetch('summary');
            return data;
        },

        /**
         * Get GPA value
         */
        async getGPA() {
            const data = await statisticsManager.fetch('summary');
            return data.gpa?.value ?? null;
        },

        /**
         * Get exam average
         */
        async getExamAverage() {
            const data = await statisticsManager.fetch('summary');
            return data.exam_average?.value ?? null;
        },

        /**
         * Get courses count
         */
        async getCoursesCount() {
            const data = await statisticsManager.fetch('summary');
            return data.courses_completed?.completed ?? 0;
        },

        /**
         * Format GPA for display
         */
        formatGPA(gpa) {
            if (gpa === null || gpa === undefined) return '—';
            return Number(gpa).toFixed(2);
        },

        /**
         * Format percentage for display
         */
        formatPercent(value) {
            if (value === null || value === undefined) return '—';
            return `${Math.round(value)}%`;
        },

        /**
         * Get trend indicator HTML
         */
        getTrendHTML(change) {
            if (change === null || change === undefined || change === 0) return '';
            const icon = change > 0 ? 'fa-arrow-up' : 'fa-arrow-down';
            const color = change > 0 ? 'text-success' : 'text-danger';
            return `<i class="fas ${icon} ${color}"></i> ${Math.abs(change)}`;
        }
    };

    // Log initialization
    console.log('[StatisticsManager] Initialized successfully');
    console.log('[StatisticsManager] Cache stats:', statisticsManager.getStats());

})(window);

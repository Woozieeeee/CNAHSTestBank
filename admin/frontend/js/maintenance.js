document.addEventListener('DOMContentLoaded', function() {
    // Initialize tab switching functionality
    initTabs();
    
    // Initialize maintenance mode form
    initMaintenanceMode();
    
    // Initialize database optimization functionality
    initDatabaseOptimization();
    
    // Initialize cache management functionality
    initCacheManagement();
    
    // Initialize system health functionality
    initSystemHealth();
});

/**
 * Initialize tab switching functionality
 */
function initTabs() {
    const tabs = document.querySelectorAll('.tab');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active class from all tabs
            tabs.forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Hide all tab contents
            tabContents.forEach(content => {
                content.style.display = 'none';
            });
            
            // Show the corresponding tab content
            const tabId = this.getAttribute('data-tab');
            document.getElementById(`${tabId}-tab`).style.display = 'block';
        });
    });
}

/**
 * Initialize maintenance mode functionality
 */
function initMaintenanceMode() {
    const saveButton = document.getElementById('saveMaintenanceSettings');
    if (saveButton) {
        saveButton.addEventListener('click', function() {
            const maintenanceMode = document.getElementById('maintenanceMode').checked;
            const maintenanceMessage = document.getElementById('maintenanceMessage').value;
            const maintenanceStart = document.getElementById('maintenanceStart').value;
            const maintenanceEnd = document.getElementById('maintenanceEnd').value;
            const ipWhitelist = document.getElementById('ipWhitelist').value;
            
            // In a real application, this would be an AJAX call to save settings
            // For demo purposes, we'll just show a success message
            Swal.fire({
                title: 'Settings Saved',
                text: 'Maintenance mode settings have been updated successfully.',
                icon: 'success',
                confirmButtonText: 'OK'
            });
            
            console.log('Maintenance Settings:', {
                enabled: maintenanceMode,
                message: maintenanceMessage,
                startTime: maintenanceStart,
                endTime: maintenanceEnd,
                ipWhitelist: ipWhitelist
            });
        });
    }
}

/**
 * Initialize database optimization functionality
 */
function initDatabaseOptimization() {
    // Optimize Tables button
    const optimizeTablesBtn = document.getElementById('optimizeTables');
    if (optimizeTablesBtn) {
        optimizeTablesBtn.addEventListener('click', function() {
            showLoadingIndicator(this, 'Optimizing...');
            
            // Simulate optimization process
            setTimeout(() => {
                hideLoadingIndicator(this, 'Optimize All Tables');
                Swal.fire({
                    title: 'Tables Optimized',
                    text: 'All database tables have been optimized successfully.',
                    icon: 'success',
                    confirmButtonText: 'OK'
                });
                
                // Update last optimized date
                const today = new Date();
                document.getElementById('dbLastOptimized').textContent = today.toISOString().split('T')[0];
            }, 2000);
        });
    }
    
    // Repair Tables button
    const repairTablesBtn = document.getElementById('repairTables');
    if (repairTablesBtn) {
        repairTablesBtn.addEventListener('click', function() {
            showLoadingIndicator(this, 'Repairing...');
            
            // Simulate repair process
            setTimeout(() => {
                hideLoadingIndicator(this, 'Repair All Tables');
                Swal.fire({
                    title: 'Tables Repaired',
                    text: 'All database tables have been checked and repaired.',
                    icon: 'success',
                    confirmButtonText: 'OK'
                });
            }, 2500);
        });
    }
    
    // Clean Database button
    const cleanDatabaseBtn = document.getElementById('cleanDatabase');
    if (cleanDatabaseBtn) {
        cleanDatabaseBtn.addEventListener('click', function() {
            Swal.fire({
                title: 'Confirm Database Cleanup',
                text: 'This will permanently delete old data based on your selection. Continue?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, clean database',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    showLoadingIndicator(this, 'Cleaning...');
                    
                    // Simulate cleaning process
                    setTimeout(() => {
                        hideLoadingIndicator(this, 'Clean Database');
                        Swal.fire({
                            title: 'Database Cleaned',
                            text: 'Old data has been removed from the database.',
                            icon: 'success',
                            confirmButtonText: 'OK'
                        });
                        
                        // Update database size to simulate space savings
                        document.getElementById('dbSize').textContent = '22.8 MB';
                    }, 3000);
                }
            });
        });
    }
    
    // Create Backup button
    const createBackupBtn = document.getElementById('createBackup');
    if (createBackupBtn) {
        createBackupBtn.addEventListener('click', function() {
            showLoadingIndicator(this, 'Creating backup...');
            
            // Simulate backup process
            setTimeout(() => {
                hideLoadingIndicator(this, 'Create Backup Now');
                Swal.fire({
                    title: 'Backup Created',
                    text: 'Database backup has been created successfully.',
                    icon: 'success',
                    confirmButtonText: 'OK'
                });
            }, 3500);
        });
    }
}

/**
 * Initialize cache management functionality
 */
function initCacheManagement() {
    // Clear App Cache button
    const clearAppCacheBtn = document.getElementById('clearAppCache');
    if (clearAppCacheBtn) {
        clearAppCacheBtn.addEventListener('click', function() {
            clearCache('Application', 'appCacheSize', '0 MB');
        });
    }
    
    // Clear Image Cache button
    const clearImageCacheBtn = document.getElementById('clearImageCache');
    if (clearImageCacheBtn) {
        clearImageCacheBtn.addEventListener('click', function() {
            clearCache('Image', 'imageCacheSize', '0 MB');
        });
    }
    
    // Clear Database Cache button
    const clearDbCacheBtn = document.getElementById('clearDbCache');
    if (clearDbCacheBtn) {
        clearDbCacheBtn.addEventListener('click', function() {
            clearCache('Database', 'dbCacheSize', '0 MB');
        });
    }
    
    // Clear All Cache button
    const clearAllCacheBtn = document.getElementById('clearAllCache');
    if (clearAllCacheBtn) {
        clearAllCacheBtn.addEventListener('click', function() {
            Swal.fire({
                title: 'Clear All Cache?',
                text: 'This will clear all application caches. Continue?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, clear all',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    showLoadingIndicator(this, 'Clearing all caches...');
                    
                    // Simulate clearing all caches
                    setTimeout(() => {
                        hideLoadingIndicator(this, 'Clear All Cache');
                        Swal.fire({
                            title: 'All Caches Cleared',
                            text: 'All application caches have been cleared successfully.',
                            icon: 'success',
                            confirmButtonText: 'OK'
                        });
                        
                        // Update all cache sizes
                        document.getElementById('appCacheSize').textContent = '0 MB';
                        document.getElementById('imageCacheSize').textContent = '0 MB';
                        document.getElementById('dbCacheSize').textContent = '0 MB';
                    }, 3000);
                }
            });
        });
    }
    
    // Save Cache Settings button
    const saveCacheSettingsBtn = document.getElementById('saveCacheSettings');
    if (saveCacheSettingsBtn) {
        saveCacheSettingsBtn.addEventListener('click', function() {
            const cacheLifetime = document.getElementById('cacheLifetime').value;
            const enablePageCache = document.getElementById('enablePageCache').checked;
            const enableQueryCache = document.getElementById('enableQueryCache').checked;
            
            // In a real application, this would be an AJAX call to save settings
            Swal.fire({
                title: 'Cache Settings Saved',
                text: 'Cache settings have been updated successfully.',
                icon: 'success',
                confirmButtonText: 'OK'
            });
            
            console.log('Cache Settings:', {
                lifetime: cacheLifetime,
                pageCache: enablePageCache,
                queryCache: enableQueryCache
            });
        });
    }
}

/**
 * Initialize system health functionality
 */
function initSystemHealth() {
    // Refresh System Health button
    const refreshSystemHealthBtn = document.getElementById('refreshSystemHealth');
    if (refreshSystemHealthBtn) {
        refreshSystemHealthBtn.addEventListener('click', function() {
            showLoadingIndicator(this, 'Refreshing...');
            
            // Simulate refreshing system health data
            setTimeout(() => {
                hideLoadingIndicator(this, 'Refresh System Health');
                Swal.fire({
                    title: 'System Health Refreshed',
                    text: 'System health information has been updated.',
                    icon: 'success',
                    confirmButtonText: 'OK'
                });
                
                // Update some random values to simulate refresh
                document.querySelector('.bg-warning .card-text').textContent = '73% Used';
                document.querySelector('.bg-primary .card-text').textContent = '58% Used';
            }, 2000);
        });
    }
    
    // Download System Report button
    const downloadSystemReportBtn = document.getElementById('downloadSystemReport');
    if (downloadSystemReportBtn) {
        downloadSystemReportBtn.addEventListener('click', function() {
            Swal.fire({
                title: 'Report Generated',
                text: 'System health report has been generated and is ready for download.',
                icon: 'success',
                confirmButtonText: 'Download',
                showCancelButton: true,
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // In a real application, this would trigger a file download
                    console.log('Downloading system report...');
                }
            });
        });
    }
}

/**
 * Helper function to clear a specific cache
 */
function clearCache(cacheType, sizeElementId, newSize) {
    Swal.fire({
        title: `Clear ${cacheType} Cache?`,
        text: `This will clear the ${cacheType.toLowerCase()} cache. Continue?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, clear it',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Simulate clearing cache
            Swal.fire({
                title: 'Clearing Cache',
                text: `Clearing ${cacheType.toLowerCase()} cache...`,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                    setTimeout(() => {
                        Swal.close();
                        document.getElementById(sizeElementId).textContent = newSize;
                        Swal.fire({
                            title: 'Cache Cleared',
                            text: `${cacheType} cache has been cleared successfully.`,
                            icon: 'success',
                            confirmButtonText: 'OK'
                        });
                    }, 1500);
                }
            });
        }
    });
}

/**
 * Helper function to show loading indicator on a button
 */
function showLoadingIndicator(button, loadingText) {
    button.disabled = true;
    button.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> ${loadingText}`;
}

/**
 * Helper function to hide loading indicator on a button
 */
function hideLoadingIndicator(button, originalText) {
    button.disabled = false;
    button.textContent = originalText;
}
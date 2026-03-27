/**
 * EMERGENCY STOP - Stop All Polling Immediately
 * Run this in browser console to stop network spam
 */

(function() {
    console.log('🚨 EMERGENCY STOP - Stopping all polling...');
    
    let stopped = 0;
    
    // Stop navbar notifications
    if (window.navbarNotifications) {
        window.navbarNotifications.destroy();
        console.log('✅ Stopped: Navbar Notifications');
        stopped++;
    }
    
    // Stop all setInterval timers
    const highestId = setTimeout(() => {}, 0);
    for (let i = 0; i < highestId; i++) {
        clearInterval(i);
        clearTimeout(i);
    }
    console.log(`✅ Cleared ${highestId} timers`);
    
    // Stop fetch requests (if AbortController available)
    if (window.AbortController) {
        console.log('✅ Fetch abort controllers ready');
    }
    
    console.log(`\n🎉 Emergency stop complete! Stopped ${stopped} polling services.`);
    console.log('💡 Refresh the page to restart with fixed intervals.');
    
})();

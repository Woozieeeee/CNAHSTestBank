/**
 * Strict Exam Violation Monitoring System
 * Real-time violation detection with immediate exam termination
 */

class ExamViolationMonitor {
    constructor(examSessionId, studentId) {
        this.examSessionId = examSessionId;
        this.studentId = studentId;
        this.violationCount = 0;
        this.isExamTerminated = false;
        this.monitoringInterval = null;
        this.violationThreshold = 2; // Number of violations before termination (changed from 3 to 2)
        this.timeWindow = 5 * 60 * 1000; // 5 minutes in milliseconds
        this.violations = [];
        
        this.initializeMonitoring();
    }
    
    /**
     * Initialize monitoring system
     */
    initializeMonitoring() {
        console.log('Initializing strict exam violation monitoring...');
        
        // Set up event listeners for common violations
        this.setupViolationDetection();
        
        // Start periodic monitoring
        this.startPeriodicMonitoring();
        
        // Monitor tab switching
        this.monitorTabSwitching();
        
        // Monitor window focus
        this.monitorWindowFocus();
        
        // Monitor copy/paste
        this.monitorCopyPaste();
        
        // Monitor right-click
        this.monitorRightClick();
        
        // Monitor developer tools
        this.monitorDeveloperTools();
        
        // Monitor fullscreen changes
        this.monitorFullscreenChanges();
        
        // Monitor multiple monitors/displays
        this.monitorDisplayChanges();
    }
    
    /**
     * Set up violation detection for various activities
     */
    setupViolationDetection() {
        // Monitor visibility changes
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.logViolation('tab_switch', 'high', {
                    message: 'Student switched to another tab',
                    timestamp: new Date().toISOString(),
                    url: document.hidden ? 'hidden' : document.URL
                });
            }
        });
        
        // Monitor beforeunload (attempting to leave page)
        window.addEventListener('beforeunload', (e) => {
            this.logViolation('page_exit_attempt', 'critical', {
                message: 'Student attempted to leave the exam page',
                timestamp: new Date().toISOString()
            });
            
            // Prevent navigation for critical violations
            if (this.isExamTerminated) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    }
    
    /**
     * Monitor tab switching
     */
    monitorTabSwitching() {
        let blurTime = null;
        
        window.addEventListener('blur', () => {
            blurTime = Date.now();
            this.logViolation('window_blur', 'medium', {
                message: 'Exam window lost focus',
                timestamp: new Date().toISOString()
            });
        });
        
        window.addEventListener('focus', () => {
            if (blurTime) {
                const awayTime = Date.now() - blurTime;
                if (awayTime > 1000) { // More than 1 second away
                    this.logViolation('extended_absence', 'high', {
                        message: `Student was away from exam for ${awayTime}ms`,
                        duration: awayTime,
                        timestamp: new Date().toISOString()
                    });
                }
                blurTime = null;
            }
        });
    }
    
    /**
     * Monitor window focus changes
     */
    monitorWindowFocus() {
        window.addEventListener('focus', () => {
            console.log('Exam window focused');
        });
        
        window.addEventListener('blur', () => {
            console.log('Exam window lost focus');
        });
    }
    
    /**
     * Monitor copy/paste activities
     */
    monitorCopyPaste() {
        document.addEventListener('copy', (e) => {
            this.logViolation('copy_attempt', 'high', {
                message: 'Student attempted to copy content',
                timestamp: new Date().toISOString(),
                selection: window.getSelection().toString().substring(0, 100)
            });
            
            // Block copy for terminated exams
            if (this.isExamTerminated) {
                e.preventDefault();
            }
        });
        
        document.addEventListener('paste', (e) => {
            this.logViolation('paste_attempt', 'critical', {
                message: 'Student attempted to paste content',
                timestamp: new Date().toISOString()
            });
            
            // Block paste for terminated exams
            if (this.isExamTerminated) {
                e.preventDefault();
            }
        });
        
        // Monitor clipboard API
        document.addEventListener('cut', (e) => {
            this.logViolation('cut_attempt', 'high', {
                message: 'Student attempted to cut content',
                timestamp: new Date().toISOString()
            });
        });
    }
    
    /**
     * Monitor right-click attempts
     */
    monitorRightClick() {
        document.addEventListener('contextmenu', (e) => {
            this.logViolation('right_click_attempt', 'medium', {
                message: 'Student attempted right-click',
                timestamp: new Date().toISOString(),
                target: e.target.tagName
            });
            
            // Block right-click for terminated exams
            if (this.isExamTerminated) {
                e.preventDefault();
                return false;
            }
        });
    }
    
    /**
     * Monitor developer tools
     */
    monitorDeveloperTools() {
        let devtoolsOpen = false;
        const threshold = 160;
        
        setInterval(() => {
            if (window.outerHeight - window.innerHeight > threshold || 
                window.outerWidth - window.innerWidth > threshold) {
                if (!devtoolsOpen) {
                    devtoolsOpen = true;
                    this.logViolation('developer_tools_opened', 'critical', {
                        message: 'Developer tools detected',
                        timestamp: new Date().toISOString(),
                        height_diff: window.outerHeight - window.innerHeight,
                        width_diff: window.outerWidth - window.innerWidth
                    });
                }
            } else {
                devtoolsOpen = false;
            }
        }, 1000);
        
        // Monitor F12 key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J')) || 
                (e.ctrlKey && e.key === 'U')) {
                this.logViolation('developer_tools_shortcut', 'critical', {
                    message: 'Developer tools shortcut pressed',
                    timestamp: new Date().toISOString(),
                    key: e.key,
                    ctrlKey: e.ctrlKey,
                    shiftKey: e.shiftKey
                });
            }
        });
    }
    
    /**
     * Monitor fullscreen changes
     */
    monitorFullscreenChanges() {
        document.addEventListener('fullscreenchange', () => {
            if (!document.fullscreenElement) {
                this.logViolation('fullscreen_exit', 'high', {
                    message: 'Student exited fullscreen mode',
                    timestamp: new Date().toISOString()
                });
            }
        });
    }
    
    /**
     * Monitor display/monitor changes
     */
    monitorDisplayChanges() {
        if (window.screen) {
            const initialWidth = window.screen.width;
            const initialHeight = window.screen.height;
            
            setInterval(() => {
                if (window.screen.width !== initialWidth || window.screen.height !== initialHeight) {
                    this.logViolation('display_resolution_change', 'high', {
                        message: 'Display resolution changed',
                        timestamp: new Date().toISOString(),
                        old_resolution: `${initialWidth}x${initialHeight}`,
                        new_resolution: `${window.screen.width}x${window.screen.height}`
                    });
                }
            }, 5000);
        }
    }
    
    /**
     * Start periodic monitoring
     */
    startPeriodicMonitoring() {
        this.monitoringInterval = setInterval(() => {
            this.performPeriodicCheck();
        }, 10000); // Check every 10 seconds
    }
    
    /**
     * Perform periodic check
     */
    performPeriodicCheck() {
        if (this.isExamTerminated) {
            return;
        }
        
        // Check if exam is still active
        this.checkExamStatus();
        
        // Monitor for suspicious activities
        this.monitorSuspiciousActivities();
    }
    
    /**
     * Check exam status from server
     */
    async checkExamStatus() {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/exam_violation_monitor.php', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    exam_session_id: this.examSessionId,
                    student_id: this.studentId
                })
            });
            
            const data = await response.json();
            
            if (data.violation_count >= this.violationThreshold) {
                this.terminateExam('Accumulated violations threshold reached');
            }
            
        } catch (error) {
            console.error('Failed to check exam status:', error);
        }
    }
    
    /**
     * Monitor for suspicious activities
     */
    monitorSuspiciousActivities() {
        // Check for multiple mouse cursors (indicating remote access)
        this.checkForRemoteAccess();
        
        // Check for unusual mouse movement patterns
        this.checkMouseMovement();
        
        // Check for screen recording software
        this.checkScreenRecording();
    }
    
    /**
     * Check for remote access indicators
     */
    checkForRemoteAccess() {
        // This is a simplified check - in a real system, you'd use more sophisticated detection
        const suspiciousIndicators = [
            window.navigator.webdriver,
            window.navigator.languages && window.navigator.languages.length > 5,
            window.screen.width < 800 && window.screen.height < 600
        ];
        
        if (suspiciousIndicators.some(indicator => indicator)) {
            this.logViolation('suspicious_remote_access', 'critical', {
                message: 'Potential remote access detected',
                timestamp: new Date().toISOString(),
                indicators: suspiciousIndicators
            });
        }
    }
    
    /**
     * Check mouse movement patterns
     */
    checkMouseMovement() {
        // Track mouse movement and detect unnatural patterns
        let mousePositions = [];
        
        document.addEventListener('mousemove', (e) => {
            mousePositions.push({
                x: e.clientX,
                y: e.clientY,
                time: Date.now()
            });
            
            // Keep only last 100 positions
            if (mousePositions.length > 100) {
                mousePositions.shift();
            }
        });
        
        // Check for linear movement (indicating automation)
        if (mousePositions.length >= 10) {
            const recent = mousePositions.slice(-10);
            const linear = this.isLinearMovement(recent);
            if (linear) {
                this.logViolation('automated_mouse_movement', 'critical', {
                    message: 'Automated mouse movement detected',
                    timestamp: new Date().toISOString(),
                    positions: recent
                });
            }
        }
    }
    
    /**
     * Check for screen recording
     */
    checkScreenRecording() {
        // Check for screen recording APIs being active
        if (navigator.mediaDevices && navigator.mediaDevices.getDisplayMedia) {
            // Monitor for display media requests
            const originalGetDisplayMedia = navigator.mediaDevices.getDisplayMedia;
            navigator.mediaDevices.getDisplayMedia = (...args) => {
                this.logViolation('screen_recording_attempt', 'critical', {
                    message: 'Screen recording attempt detected',
                    timestamp: new Date().toISOString(),
                    args: args
                });
                
                if (this.isExamTerminated) {
                    return Promise.reject(new Error('Screen recording not allowed during terminated exam'));
                }
                
                return originalGetDisplayMedia.apply(navigator.mediaDevices, args);
            };
        }
    }
    
    /**
     * Log violation to server
     */
    async logViolation(type, severity, evidence) {
        if (this.isExamTerminated) {
            return;
        }
        
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/exam_violation_monitor.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    exam_session_id: this.examSessionId,
                    student_id: this.studentId,
                    violation_type: type,
                    severity: severity,
                    evidence: evidence
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.violationCount++;
                this.violations.push({
                    type: type,
                    severity: severity,
                    timestamp: new Date().toISOString(),
                    evidence: evidence
                });
                
                console.log(`Violation logged: ${type} (${severity}) - Total violations: ${this.violationCount}`);
                
                // Check if exam should be terminated (after updating violation count)
                if (data.terminated || severity === 'critical' || this.violationCount >= this.violationThreshold) {
                    this.terminateExam(data.termination_reason || `Violation: ${type}`);
                } else if (this.violationCount === this.violationThreshold - 1) {
                    // Show final warning before termination
                    this.showViolationWarning(type, 'high');
                } else {
                    // Show warning to student
                    this.showViolationWarning(type, severity);
                }
            }
            
        } catch (error) {
            console.error('Failed to log violation:', error);
        }
    }
    
    /**
     * Show violation warning to student
     */
    showViolationWarning(type, severity) {
        let message = '';
        let title = 'Exam Violation Warning';
        
        switch (severity) {
            case 'critical':
                title = 'CRITICAL VIOLATION - EXAM TERMINATED';
                message = 'Your exam has been terminated due to a critical violation. You will receive a score of 0.';
                break;
            case 'high':
                message = 'High severity violation detected. Continued violations will result in exam termination.';
                break;
            case 'medium':
                message = 'Medium severity violation detected. Please focus on your exam.';
                break;
            default:
                message = 'Minor violation detected. Please be more careful.';
        }
        
        // Create warning overlay
        this.createWarningOverlay(title, message, severity);
        
        // Show browser notification if available
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(title, {
                body: message,
                icon: '/favicon.ico'
            });
        }
    }
    
    /**
     * Create warning overlay
     */
    createWarningOverlay(title, message, severity) {
        // Remove existing warning
        const existingWarning = document.getElementById('violation-warning');
        if (existingWarning) {
            existingWarning.remove();
        }
        
        const overlay = document.createElement('div');
        overlay.id = 'violation-warning';
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 999999;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
        `;
        
        const colors = {
            critical: '#dc3545',
            high: '#fd7e14',
            medium: '#ffc107',
            low: '#28a745'
        };
        
        overlay.innerHTML = `
            <div style="
                background: white;
                padding: 30px;
                border-radius: 10px;
                text-align: center;
                max-width: 500px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            ">
                <h2 style="color: ${colors[severity]}; margin-bottom: 15px; font-size: 24px;">
                    ${title}
                </h2>
                <p style="color: #333; font-size: 16px; margin-bottom: 20px;">
                    ${message}
                </p>
                <button onclick="this.parentElement.parentElement.remove()" style="
                    background: ${colors[severity]};
                    color: white;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 5px;
                    cursor: pointer;
                    font-size: 14px;
                ">Acknowledge</button>
            </div>
        `;
        
        document.body.appendChild(overlay);
        
        // Auto-remove after 10 seconds for non-critical violations
        if (severity !== 'critical') {
            setTimeout(() => {
                if (overlay.parentElement) {
                    overlay.remove();
                }
            }, 10000);
        }
    }
    
    /**
     * Terminate exam
     */
    terminateExam(reason) {
        if (this.isExamTerminated) {
            return;
        }
        
        this.isExamTerminated = true;
        console.error('EXAM TERMINATED:', reason);
        
        // Stop monitoring
        if (this.monitoringInterval) {
            clearInterval(this.monitoringInterval);
        }
        
        // Show termination message
        this.showTerminationMessage(reason);
        
        // Submit exam with 0 score
        this.submitTerminatedExam();
        
        // Disable all form inputs
        this.disableExamInterface();
        
        // Log to server
        this.logViolation('exam_terminated', 'critical', {
            message: 'Exam terminated due to violations',
            reason: reason,
            timestamp: new Date().toISOString(),
            total_violations: this.violationCount,
            violations: this.violations
        });
    }
    
    /**
     * Show termination message
     */
    showTerminationMessage(reason) {
        const message = `
            <div style="
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(220, 53, 69, 0.95);
                color: white;
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 9999999;
                font-family: Arial, sans-serif;
                text-align: center;
            ">
                <div style="max-width: 600px; padding: 40px;">
                    <h1 style="font-size: 36px; margin-bottom: 20px;">⚠️ EXAM TERMINATED ⚠️</h1>
                    <p style="font-size: 20px; margin-bottom: 20px;">
                        Your exam has been terminated due to policy violations.
                    </p>
                    <p style="font-size: 16px; margin-bottom: 30px;">
                        <strong>Reason:</strong> ${reason}<br>
                        <strong>Score:</strong> 0 (Automatic Failure)<br>
                        <strong>Violations:</strong> ${this.violationCount}
                    </p>
                    <p style="font-size: 14px; opacity: 0.8;">
                        This incident has been reported to your instructor.
                    </p>
                </div>
            </div>
        `;
        
        document.body.innerHTML = message;
        
        // Play termination sound if available
        this.playTerminationSound();
    }
    
    /**
     * Play termination sound
     */
    playTerminationSound() {
        try {
            const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBSuBzvLZiTYIG2m98OScTgwOUarm7blmGgU7k9n1unEiBC13yO/eizEIHWq+8+OWT');
            audio.play().catch(() => {});
        } catch (e) {
            // Ignore audio errors
        }
    }
    
    /**
     * Submit terminated exam
     */
    async submitTerminatedExam() {
        try {
            console.log('[VIOLATION MONITOR] Submitting terminated exam:', {
                exam_session_id: this.examSessionId,
                student_id: this.studentId,
                violationCount: this.violationCount,
                violations: this.violations
            });
            
            const response = await fetch('/NewFolder/faculty/backend/api/exam_submit.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    exam_session_id: this.examSessionId,
                    student_id: this.studentId,
                    status: 'terminated',
                    score: 0,
                    final_score: 0,
                    termination_reason: 'Policy violations',
                    violations: this.violations
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                console.log('[VIOLATION MONITOR] Terminated exam submitted successfully');
                // Redirect to results page after successful submission
                setTimeout(() => {
                    window.location.href = `/NewFolder/faculty/frontend/views/exam_results.php?session_id=${this.examSessionId}`;
                }, 3000);
            } else {
                console.error('[VIOLATION MONITOR] Failed to submit terminated exam:', data.message);
                // Still redirect even if submission fails, to prevent student from staying on exam page
                setTimeout(() => {
                    window.location.href = `/NewFolder/faculty/frontend/views/exam_results.php?session_id=${this.examSessionId}`;
                }, 3000);
            }
            
        } catch (error) {
            console.error('[VIOLATION MONITOR] Error submitting terminated exam:', error);
            // Still redirect even on error
            setTimeout(() => {
                window.location.href = `/NewFolder/faculty/frontend/views/exam_results.php?session_id=${this.examSessionId}`;
            }, 3000);
        }
    }
    
    /**
     * Disable exam interface
     */
    disableExamInterface() {
        // Disable all form elements
        const formElements = document.querySelectorAll('input, textarea, select, button');
        formElements.forEach(element => {
            element.disabled = true;
            element.style.opacity = '0.5';
            element.style.pointerEvents = 'none';
        });
        
        // Disable navigation
        window.addEventListener('beforeunload', (e) => {
            e.preventDefault();
            e.returnValue = '';
        });
        
        // Clear all intervals and timeouts
        const highestTimeoutId = setTimeout(() => {});
        for (let i = 0; i < highestTimeoutId; i++) {
            clearTimeout(i);
        }
        
        const highestIntervalId = setInterval(() => {});
        for (let i = 0; i < highestIntervalId; i++) {
            clearInterval(i);
        }
    }
    
    /**
     * Helper function to detect linear mouse movement
     */
    isLinearMovement(positions) {
        if (positions.length < 3) return false;
        
        const distances = [];
        for (let i = 1; i < positions.length; i++) {
            const dx = positions[i].x - positions[i-1].x;
            const dy = positions[i].y - positions[i-1].y;
            distances.push(Math.sqrt(dx*dx + dy*dy));
        }
        
        // Check if distances are too uniform (indicating automation)
        const avgDistance = distances.reduce((a, b) => a + b) / distances.length;
        const variance = distances.reduce((sum, dist) => sum + Math.pow(dist - avgDistance, 2), 0) / distances.length;
        
        return variance < 10; // Very low variance indicates automation
    }
}

// Global function to initialize monitoring
function initializeExamMonitoring(examSessionId, studentId) {
    if (!examSessionId || !studentId) {
        console.error('Exam session ID and student ID are required for monitoring');
        return null;
    }
    
    return new ExamViolationMonitor(examSessionId, studentId);
}

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { ExamViolationMonitor, initializeExamMonitoring };
}
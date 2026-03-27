<?php
// Centralized Exam configuration
// Difficulty thresholds and anomaly detection settings
// Usage: include this file and read values from the returned array.

return [
    // Passing rate thresholds per difficulty (percent values 0-100)
    'difficulty_thresholds' => [
        'easy' => 70,
        'medium' => 50,
        'hard' => 30,
        // Map 'very hard' to existing 'expert' in DB schema
        'very_hard' => 20,
        'expert' => 20,
    ],

    // Anomaly detection policy
    'anomaly_detection' => [
        // Master toggle
        'enabled' => true,
        // Rolling window size per difficulty
        'window_size' => 20,
        // Ignore the first N answers in a session to avoid small-sample noise
        'warmup_ignore' => 10,
        // Trigger if pass rate exceeds (threshold + margin) for N consecutive windows
        'margin_percent_points' => 10,
        'consecutive_windows' => 2,
        // Only stop the affected exam session (not all sessions)
        'stop_scope' => 'per_session',
        // Reason code for auto-stop (stored in exam_sessions.auto_stop_reason)
        'reason_code' => 'pass_rate_anomaly',
    ],

    // Notifications routing (in-app + email)
    'notifications' => [
        'in_app' => true,
        'email' => true,
        // Roles to notify when an auto-stop occurs
        'roles' => ['faculty', 'admin', 'super_admin'],
        // Email subject prefix
        'email_subject' => '[Exam Alert] Session auto-stopped for review',
    ],
];

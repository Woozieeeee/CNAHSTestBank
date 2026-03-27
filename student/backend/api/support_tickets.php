<?php
// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';

header('Expires: 0');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Include Database and Notification System
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/shared/lib/Notification.php';

function json_response($code, $data) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/**
 * Generate a unique ticket ID with a prefix.
 * Example: TKT-20250828-155959-3FA9C2
 */
function generate_ticket_id(string $prefix = 'TKT'): string {
    $date = date('Ymd-His');
    try {
        $rand = strtoupper(bin2hex(random_bytes(3))); // 6 hex chars
    } catch (Throwable $e) {
        $rand = strtoupper(substr(md5(uniqid('', true)), 0, 6));
    }
    return sprintf('%s-%s-%s', $prefix, $date, $rand);
}

/**
 * Very small HTML sanitizer for rich text descriptions.
 */
function sanitize_html_description(string $html): string {
    if ($html === '') return '';
    $allowedTags = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'a' => ['href','title','target','rel']
    ];

    // Quick strip of script/style tags if present
    $html = preg_replace('#<\s*(script|style)[^>]*>.*?<\s*/\s*\1\s*>#is', '', $html);

    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    // Wrap in a container to preserve fragments
    $dom->loadHTML('<div id="_wrap">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $walker = function(DOMNode $node) use (&$walker, $allowedTags) {
        if ($node instanceof DOMElement) {
            /** @var DOMElement $el */
            $el = $node;
            $tag = strtolower($el->tagName);
            if (!array_key_exists($tag, $allowedTags)) {
                // Replace disallowed element with its children
                $parent = $el->parentNode;
                while ($el->firstChild) {
                    $parent->insertBefore($el->firstChild, $el);
                }
                $parent->removeChild($el);
                return; // node removed; do not descend
            }
            // Clean attributes
            if ($el->hasAttributes()) {
                $allowedAttrs = $allowedTags[$tag];
                // Collect to avoid mutating while iterating
                $toRemove = [];
                foreach ($el->attributes as $attr) {
                    $name = strtolower($attr->nodeName);
                    if (strpos($name, 'on') === 0) { // remove event handlers
                        $toRemove[] = $name;
                        continue;
                    }
                    if (!in_array($name, $allowedAttrs, true)) {
                        $toRemove[] = $name;
                        continue;
                    }
                    if ($tag === 'a' && $name === 'href') {
                        $val = trim($attr->nodeValue);
                        // Allow http, https, mailto only
                        if (!preg_match('#^(https?:|mailto:)#i', $val)) {
                            $toRemove[] = $name;
                        }
                    }
                }
                foreach ($toRemove as $rn) {
                    $el->removeAttribute($rn);
                }
                // Normalize anchors
                if ($tag === 'a') {
                    // Force safe target and rel
                    $el->setAttribute('target', '_blank');
                    $rel = strtolower($el->getAttribute('rel'));
                    $tokens = array_filter(array_unique(array_merge(
                        explode(' ', $rel), ['noopener','noreferrer','nofollow']
                    )));
                    $el->setAttribute('rel', implode(' ', $tokens));
                }
            }
        }
        // Recurse children (copy list first since we may modify tree)
        $children = [];
        foreach ($node->childNodes as $child) { $children[] = $child; }
        foreach ($children as $child) { $walker($child); }
    };

    $wrap = $dom->getElementById('_wrap');
    if ($wrap) { $walker($wrap); }

    // Extract inner HTML of wrapper
    $result = '';
    if ($wrap) {
        foreach ($wrap->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }
    }
    return $result;
}

function html_has_visible_text(string $html): bool {
    if ($html === '') return false;
    $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    return $text !== '';
}

try {
    // Local auth check (AuthMiddleware not available in this project)
    if (!isset($_SESSION['user_id'])) {
        json_response(401, [ 'success' => false, 'message' => 'Unauthorized: login required.' ]);
    }
    // Enforce role when available in session
    if (isset($_SESSION['role']) && $_SESSION['role'] !== 'student') {
        json_response(403, [ 'success' => false, 'message' => 'Forbidden: student role required.' ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(405, [ 'success' => false, 'message' => 'Method Not Allowed' ]);
    }

    // Basic validation + sanitize HTML description
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $rawDescription = isset($_POST['description']) ? (string)$_POST['description'] : '';
    $sanitizedDescription = sanitize_html_description($rawDescription);

    if ($category === '' || $subject === '' || $rawDescription === '') {
        json_response(400, [ 'success' => false, 'message' => 'Missing required fields.' ]);
    }
    if (!html_has_visible_text($sanitizedDescription)) {
        json_response(400, [ 'success' => false, 'message' => 'Description must contain text.' ]);
    }

    // Prepare attachment handling
    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/resources/uploads/support_tickets';
    $publicPathPrefix = '/NewFolder/resources/uploads/support_tickets';
    if (!is_dir($uploadDir)) {
        // Attempt to create directory tree
        if (!@mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            json_response(500, [ 'success' => false, 'message' => 'Failed to prepare upload directory.' ]);
        }
    }

    $attachmentPath = null;
    $attachmentName = null;

    // Generate ticket ID once (used for both record and attachment naming)
    $ticketId = generate_ticket_id('TKT');

    if (!empty($_FILES['attachment']) && isset($_FILES['attachment']['tmp_name']) && is_uploaded_file($_FILES['attachment']['tmp_name'])) {
        $file = $_FILES['attachment'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            json_response(400, [ 'success' => false, 'message' => 'File upload error.' ]);
        }

        // Validate size (10MB)
        if ($file['size'] > 10 * 1024 * 1024) {
            json_response(400, [ 'success' => false, 'message' => 'Attachment exceeds maximum size of 10MB.' ]);
        }

        // Validate type by extension and mime
        $allowedExt = ['jpg','jpeg','png','pdf'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            json_response(400, [ 'success' => false, 'message' => 'Unsupported attachment type. Allowed: JPG, PNG, PDF.' ]);
        }

        // Detect MIME type (with fallback if fileinfo is unavailable)
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
        } else {
            $mime = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : null;
        }
        $allowedMime = ['image/jpeg','image/png','application/pdf'];
        if (!in_array($mime, $allowedMime, true)) {
            json_response(400, [ 'success' => false, 'message' => 'Invalid file content type.' ]);
        }

        // Sanitize and move
        $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
        $targetName = $safeBase . '_' . $ticketId . '.' . $ext;
        $targetPath = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $targetName;
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            json_response(500, [ 'success' => false, 'message' => 'Failed to store attachment.' ]);
        }
        $attachmentPath = $targetPath;
        $attachmentName = $targetName;
    }

    // --- DB Logic & Notifications ---
    $db = new Database();
    $pdo = $db->getConnection();

    // Ensure table exists (Self-healing)
    $pdo->exec("CREATE TABLE IF NOT EXISTS support_tickets (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        ticket_id VARCHAR(50) NOT NULL UNIQUE,
        user_id BIGINT UNSIGNED NOT NULL,
        category VARCHAR(50) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        attachment VARCHAR(255) NULL,
        status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (user_id),
        INDEX (status)
    )");

    $stmt = $pdo->prepare("INSERT INTO support_tickets (ticket_id, user_id, category, subject, description, attachment) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$ticketId, $_SESSION['user_id'], $category, $subject, $sanitizedDescription, $attachmentName]);

    // 1. Notify Admins
    Notification::broadcast(
        'admin',
        'New Support Ticket',
        "New ticket #$ticketId from student: $subject",
        Notification::TYPE_INFO,
        "/NewFolder/admin/frontend/views/support.php?id=$ticketId", // Assuming admin support page
        Notification::CAT_MENTION
    );

    // 2. Notify Student (Confirmation)
    Notification::send(
        $_SESSION['user_id'],
        'Ticket Received',
        "We received your ticket #$ticketId. Our team will review it shortly.",
        Notification::TYPE_SUCCESS,
        null,
        Notification::CAT_GENERAL
    );

    // Log to file as backup
    $logDir = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }
    $logFile = $logDir . '/support_tickets.log';
    $entry = [
        'time' => date('c'),
        'ticket_id' => $ticketId,
        'user_id' => $_SESSION['user_id'],
        'category' => $category,
        'subject' => $subject,
        'description' => $sanitizedDescription,
        'attachment' => $attachmentName,
    ];
    @file_put_contents($logFile, json_encode($entry) . PHP_EOL, FILE_APPEND | LOCK_EX);

    json_response(200, [
        'success' => true,
        'message' => 'Support ticket submitted successfully.',
        'ticket_id' => $ticketId,
        'attachment' => $attachmentName ? ($publicPathPrefix . '/' . $attachmentName) : null,
    ]);

} catch (Throwable $e) {
    error_log("Ticket Error: " . $e->getMessage());
    json_response(500, [ 'success' => false, 'message' => 'Internal server error.' ]);
}


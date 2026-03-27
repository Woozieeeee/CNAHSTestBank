<?php
/**
 * Faculty Resources Management
 * Requires: Faculty role authentication
 * Session: admin_session
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('faculty');

$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/components';
$currentPage = 'resources';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources Management - Faculty Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/main-content.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link rel="stylesheet" href="/NewFolder/faculty/frontend/css/chatbot.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/NewFolder/node_modules/plyr/dist/plyr.css" />

    <meta name="color-scheme" content="light dark">
    <script src="/NewFolder/faculty/frontend/js/dark-mode-init.js"></script>
    
    <style>
        :root {
            --pdf-color: #0d6efd;
            --video-color: #dc3545;
            --success-color: #198754;
        }

        /* Custom Colors */
        .text-purple {
            color: #6f42c1 !important;
        }
        
        .stat-icon-container {
            background-color: transparent !important;
        }

        /* Resource Cards */
        .resource-card {
            border: 1px solid var(--bs-border-color);
            border-radius: 12px;
            transition: all 0.2s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .resource-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
        }

        /* Enhanced Card Styling */
        .enhanced-card {
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #fff;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .enhanced-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.12);
            border-color: rgba(0,0,0,0.1);
        }

        /* Modern Header Styling */
        .resource-header.pdf-header {
            background-color: #0d6efd;
            color: #ffffff;
        }

        .resource-header.video-header {
            background-color: #dc3545;
            color: #ffffff;
        }

        .resource-header {
            padding: 1rem;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            min-height: 60px;
            position: relative;
            overflow: hidden;
        }

        .resource-header.pdf-header {
            background-color: #0d6efd;
            color: #ffffff;
        }
        .resource-header.pdf-header .resource-title { color: #ffffff; }
        .resource-header.pdf-header .resource-icon {
            background: rgba(255,255,255,0.25);
            color: #ffffff;
        }
        .resource-header.pdf-header .btn-light-transparent {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.25);
            color: #ffffff;
        }

        .resource-header.video-header {
            background-color: #dc3545;
            color: #ffffff;
        }

        .resource-icon {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            backdrop-filter: blur(4px);
        }

        .resource-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            flex: 1;
            margin-left: 0.75rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: white;
            letter-spacing: 0.3px;
        }

        .resource-actions {
            display: flex;
            gap: 0.5rem;
            margin-left: 1rem;
        }

        .btn-light-transparent {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            backdrop-filter: blur(4px);
            transition: all 0.2s ease;
        }

        .btn-light-transparent:hover {
            background: rgba(255,255,255,0.25);
            border-color: rgba(255,255,255,0.3);
            transform: translateY(-1px);
        }

        /* Tags Bar */
        .resource-tags-bar {
            padding: 0.75rem 1.25rem;
            background: #f8f9fa;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .category-badge {
            background: var(--bs-primary);
            color: white;
            font-size: 0.75rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 500;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.2s ease;
        }

        .category-badge:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }

        /* Enhanced Badge Styling */
        .resource-tags-bar .badge {
            font-size: 0.75rem;
            padding: 0.35rem 0.7rem;
            border-radius: 12px;
            transition: all 0.2s ease;
            border: 1px solid transparent;
            font-weight: 500;
        }

        .resource-tags-bar .badge:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .resource-tags-bar .badge.bg-light {
            background: rgba(255,255,255,0.9) !important;
            color: var(--bs-dark) !important;
            border-color: rgba(0,0,0,0.1);
        }

        /* Responsive Improvements */
        @media (max-width: 768px) {
            .resource-header {
                padding: 0.75rem;
            }
            
            .resource-title {
                font-size: 1rem;
            }
            
            .resource-tags-bar {
                padding: 0.5rem 0.75rem;
            }
            
            .resource-body {
                padding: 1rem;
            }
            
            .resource-meta {
                gap: 0.5rem;
                font-size: 0.75rem;
            }
        }

        /* Dark Mode Support */
        [data-bs-theme='dark'] .enhanced-card {
            background: var(--bs-dark);
            border-color: rgba(255,255,255,0.1);
        }

        /* Fix for Resource View Section in Dark Mode */
        [data-bs-theme='dark'] .resource-view-section {
            background-color: #1a2332 !important;
            border-color: #0ea163 !important;
        }

        /* Filter Icon Container */
        .filter-icon-container {
            width: 48px;
            height: 48px;
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        /* Ensure Icons are Visible in Dark Mode */
        [data-bs-theme='dark'] .filter-icon-container.bg-primary {
            background-color: #0d6efd !important;
        }
        [data-bs-theme='dark'] .filter-icon-container.bg-danger {
            background-color: #dc3545 !important;
        }
        [data-bs-theme='dark'] .filter-card-title {
            color: #f9fafb !important;
        }
        [data-bs-theme='dark'] .resource-icon {
            background: rgba(255,255,255,0.2) !important;
            color: #ffffff !important;
        }
        [data-bs-theme='dark'] .resource-header .resource-title {
            color: #ffffff !important;
        }
        [data-bs-theme='dark'] .text-primary {
             color: #0d6efd !important;
        }

        [data-bs-theme='dark'] .resource-tags-bar {
            background-color: rgba(255,255,255,0.05);
            border-bottom-color: rgba(255,255,255,0.1);
        }

        [data-bs-theme='dark'] .resource-description {
            color: var(--bs-light);
        }

        [data-bs-theme='dark'] .resource-meta {
            border-top-color: rgba(255,255,255,0.1);
        }

        [data-bs-theme='dark'] .resource-meta span {
            background: rgba(var(--bs-light-rgb), 0.05);
        }

        .resource-body {
            padding: 1.25rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .resource-description {
            color: #495057;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            line-height: 1.6;
            font-weight: 400;
        }

        .resource-meta {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.5rem;
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid rgba(0,0,0,0.05);
            font-size: 0.8rem;
            color: var(--bs-secondary);
            align-items: center;
            overflow-x: auto;
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
        }
        
        .resource-meta::-webkit-scrollbar {
            display: none;
        }

        .resource-meta span {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.5rem;
            background: rgba(var(--bs-secondary-rgb), 0.05);
            border-radius: 8px;
            transition: all 0.2s ease;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .resource-meta span:hover {
            background: rgba(var(--bs-secondary-rgb), 0.1);
            transform: translateY(-1px);
        }

        .download-indicator {
            margin-left: 0;
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            background: rgba(var(--bs-success-rgb), 0.1);
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .download-indicator:hover {
            background: rgba(var(--bs-success-rgb), 0.15);
            transform: scale(1.1);
        }

        .resource-footer {
            padding: 0;
            background: transparent;
            border: none;
        }

        .btn-open {
            width: 100%;
            padding: 0.875rem 1.25rem;
            border-radius: 0 0 16px 16px;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: all 0.2s ease;
            background-color: var(--bs-primary);
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn-open:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
        }

        .btn-open.video-open {
            background-color: #dc3545;
            color: #ffffff;
        }
        .btn-open.video-open:hover {
            box-shadow: 0 4px 12px rgba(229, 86, 86, 0.35);
        }

        .btn-open::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background-color: rgba(255,255,255,0.2);
            transition: left 0.5s ease;
        }

        .btn-open:hover::before {
            left: 100%;
        }

        /* Categories Sidebar */
        .categories-sidebar .list-group-item {
            border: none;
            border-radius: 8px;
            margin-bottom: 0.25rem;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .categories-sidebar .list-group-item:hover {
            background: var(--bs-light);
            transform: translateX(4px);
        }

        .categories-sidebar .list-group-item.active {
            background: #6f42c1;
            color: white;
            font-weight: 600;
            border-color: #764ba2;
        }

        /* Filter Chips */
        .filter-chips {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .filter-chip {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 2px solid transparent;
        }

        .filter-chip.active {
            background: #667eea !important;
            color: white !important;
            border-color: #667eea;
        }

        /* Override for tab-card style chips to maintain card look */
        .filter-chip.tab-card.active {
            background: #ffffff !important;
            color: #212529 !important;
        }

        .filter-chip:not(.active):hover {
            background: rgba(102, 126, 234, 0.1);
            border-color: rgba(102, 126, 234, 0.3);
            color: #667eea;
        }

        /* Upload Button */
        .btn-upload {
            background-color: var(--success-color);
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .btn-upload:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(25, 135, 84, 0.3);
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--bs-secondary);
        }

        .empty-state i {
            font-size: 4rem;
            opacity: 0.3;
            margin-bottom: 1rem;
        }

        /* Stats Cards */
        .stats-card {
            background-color: #6f42c1;
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            display: block;
        }

        .stat-label {
            font-size: 0.875rem;
            opacity: 0.9;
            margin-top: 0.25rem;
        }

        /* Pagination */
        .pagination-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            padding: 1.25rem;
            background: white;
            border-radius: 12px;
            border: 1px solid var(--bs-border-color);
        }

        .page-number {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            border: 1px solid var(--bs-border-color);
            background: white;
            color: var(--bs-secondary);
            cursor: pointer;
            transition: all 0.2s ease;
            margin: 0 0.25rem;
        }

        .page-number:hover {
            background: var(--bs-light);
        }

        .page-number.active {
            background: var(--success-color);
            color: white;
            border-color: var(--success-color);
        }

        /* Loading State */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .loading-spinner {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
        }

        /* Classroom-style banner cards */
        .banner-track { display: flex; gap: 16px; overflow-x: auto; padding: 6px 2px 10px 2px; scroll-snap-type: x mandatory; }
        .banner-track::-webkit-scrollbar { height: 8px; }
        .banner-track::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 999px; }
        .banner-card { scroll-snap-align: start; flex: 0 0 380px; max-width: 420px; border-radius: 16px; overflow: hidden; border: 1px solid var(--bs-border-color); background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.06); cursor: pointer; transition: transform .15s ease, box-shadow .15s ease; }
        .banner-card:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,.10); }
        .banner-header { position: relative; min-height: 120px; padding: 1rem 1.125rem; color: #374151; display: flex; align-items: center; justify-content: space-between; background-color: #f3f4f6; }
        .banner-header::after { display: none; }
        .banner-title { font-weight: 700; font-size: 1.15rem; line-height: 1.2; margin: 0; color: #ffffff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .banner-sub { font-size: .9rem; opacity: .95; margin-top: .15rem; color: #e5e7eb; }
        .banner-avatar { width: 42px; height: 42px; border-radius: 50%; background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); display: grid; place-items: center; color: #ffffff; font-weight: 700; }
        .banner-body { min-height: 84px; background: #fff; }
        .banner-footer { padding: .55rem .75rem; display: flex; align-items: center; justify-content: flex-end; gap: .5rem; border-top: 1px solid var(--bs-border-color); }
        .banner-footer .btn { border-radius: 8px; }
        .banner-card.is-active { outline: 2px solid #10b981; }

        /* Sections Banner */
        .section-banner {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            padding-bottom: 6px;
            scrollbar-width: thin;
        }
        .section-card {
            min-width: 180px;
            border-radius: 12px;
            padding: 12px 14px;
            border: 1px solid var(--bs-border-color);
            background: #f8f9fa;
            color: #374151;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            cursor: pointer;
            transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
        }
        .section-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(102, 126, 234, 0.25);
            filter: brightness(1.02);
        }
        .section-card.is-active {
            outline: 2px solid #38ef7d;
        }
        .section-card__title {
            font-weight: 700;
        }
        .section-card__code {
            background: rgba(255,255,255,0.2);
            padding: 4px 8px;
            border-radius: 999px;
            font-size: .8rem;
        }

        /* List View Styling */
        .resource-list-item {
            border: 1px solid var(--bs-border-color);
            border-radius: 12px;
            transition: all 0.2s ease;
            background: #fff;
        }
        
        .resource-list-item:hover {
            transform: translateX(4px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border-color: rgba(102, 126, 234, 0.5);
        }

        .resource-icon-small {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            flex-shrink: 0;
        }

        .resource-icon-small.pdf-bg {
            background-color: #0d6efd;
        }

        .resource-icon-small.video-bg {
            background-color: #dc3545;
        }

        /* Fix for layout gap */
        .violation-hero {
            margin-bottom: 1rem !important;
        }
        .content-body {
            padding-top: 0.5rem !important;
        }

        /* Video Player Modal Styles */
        .video-modal-body {
            display: flex;
            flex-direction: column;
            padding: 0;
            overflow: hidden;
            background: #f3f5f7;
        }
        
        .video-main-area {
            background: #000;
            position: relative;
            width: 100%;
            flex-shrink: 0;
        }

        .video-details-panel {
            padding: 1rem;
            background: #fff;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }

        .video-details-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #212529;
        }

        .video-details-meta {
            font-size: 0.85rem;
            color: #6c757d;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .video-comments-section {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #fff;
            overflow: hidden;
        }

        .comments-header {
            padding: 1rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
        }

        .comments-list {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
        }

        /* Modal specific overrides for green theme */
        #videoPlayerModal .modal-header {
            background-color: #198754; /* Success green */
            color: white;
            border-bottom: none;
            padding: 0.75rem 1rem;
        }

        #videoPlayerModal .btn-close {
            filter: brightness(0) invert(1);
            opacity: 0.8;
        }

        #videoPlayerModal .modal-content {
            border: none;
            border-radius: 8px;
            overflow: hidden;
        }

        #videoPlayerModal .modal-body {
            padding: 0;
        }

        @media (min-width: 992px) {
            .video-modal-body {
                height: 85vh; /* Fixed height for desktop */
            }
            .video-comments-section {
                overflow: hidden; /* Ensure flex scrolling works */
            }
        }

        .comment-item {
            margin-bottom: 1rem;
            display: flex;
            gap: 0.75rem;
        }

        .comment-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #495057;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        
        .comment-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .comment-content {
            flex: 1;
            min-width: 0;
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 0.25rem;
        }

        .comment-author {
            font-weight: 600;
            font-size: 0.9rem;
            color: #212529;
        }

        .comment-time {
            font-size: 0.75rem;
            color: #6c757d;
        }

        .comment-text {
            font-size: 0.9rem;
            color: #495057;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .comment-input-area {
            padding: 1rem;
            border-top: 1px solid rgba(0,0,0,0.05);
            background: #f8f9fa;
        }

        .lock-fab {
            position: absolute;
            top: 20px;
            left: 20px;
            z-index: 20;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(0,0,0,0.6);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .lock-fab:hover {
            background: rgba(0,0,0,0.8);
            transform: scale(1.05);
        }

        .lock-fab.locked {
            background: rgba(220, 53, 69, 0.9);
            border-color: rgba(220, 53, 69, 0.5);
        }

        .video-wrapper.locked {
            pointer-events: none;
        }
        
        .video-wrapper.locked .plyr__controls {
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        /* Ensure lock button stays clickable */
        .video-main-area .lock-fab {
            pointer-events: auto;
        }

        /* Resource View Section & Dark Mode Overrides */
        .resource-view-section {
            background: #e8f5e9;
            border: 2px solid #00573f;
            transition: background-color 0.3s ease, border-color 0.3s ease;
        }
        
        .resource-view-title {
            color: #00573f;
            font-weight: 700;
        }
        
        .filter-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .filter-card.active {
            border: 2px solid #00573f;
        }
        
        .filter-card-title {
            color: #111827;
            font-weight: 600;
        }
        
        .filter-card-desc {
            color: #6c757d;
        }

        /* Analytics & Search Card Styles */
        .analytics-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }
        
        .analytics-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        }

        .analytics-title {
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .analytics-value {
            font-weight: 700;
            font-size: 2rem;
        }

        .stat-icon-container {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }

        .stat-icon-size {
            font-size: 24px;
        }

        .analytics-label {
            font-weight: 500;
        }

        .search-card {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-radius: 12px;
        }

        .search-input-group-text {
            border-radius: 10px 0 0 10px;
        }

        .search-input-control {
            border-radius: 0 10px 10px 0;
        }

        .section-filter-select {
            border-radius: 10px;
        }

        .section-filter-label {
            font-size: 0.85rem;
        }

        .section-filter-help {
            font-size: 0.75rem;
        }

        .modal-body-min-height {
            min-height: 60vh;
        }

        .resource-view-title {
            color: #00573f;
            font-weight: 700;
        }

        .pagination-select {
            width: auto;
            border-radius: 8px;
        }

        .empty-state-icon {
            font-size: 5rem;
            color: #e5e7eb;
            margin-bottom: 1.5rem;
        }

        .empty-state-title {
            font-weight: 700;
            color: #1f2937;
        }

        .upload-btn {
            border-radius: 10px;
        }

        .resources-hero {
            background-color: #00573f;
        }

        /* Dark Mode Overrides */
        [data-bs-theme="dark"] .resource-view-section {
            background: #1a2332 !important;
            border-color: #2d3748 !important;
        }
        
        [data-bs-theme="dark"] .resource-view-title {
            color: #e2e8f0 !important;
        }
        
        [data-bs-theme="dark"] .filter-card {
            background: #2d3748 !important;
            border-color: #4a5568 !important;
        }
        
        [data-bs-theme="dark"] .filter-card.active {
            border-color: #0d6efd !important;
            background: #1e293b !important;
        }
        
        [data-bs-theme="dark"] .filter-card-title {
            color: #f8f9fa !important;
        }

        [data-bs-theme="dark"] .filter-card-desc {
            color: #a0aec0 !important;
        }
        
        [data-bs-theme="dark"] .enhanced-card {
            background: #1a2332 !important;
            border-color: #2d3748 !important;
        }
        
        [data-bs-theme="dark"] .resource-description {
            color: #a0aec0 !important;
        }

        [data-bs-theme="dark"] .card,
        [data-bs-theme="dark"] .analytics-card {
            background-color: var(--card-bg, #1a2332) !important;
            border: 1px solid var(--card-border, #2d3748) !important;
            color: var(--bs-body-color, #e0e0e0);
        }

        [data-bs-theme="dark"] .analytics-card {
            box-shadow: none !important;
        }

        [data-bs-theme="dark"] .text-muted {
            color: #9ca3af !important;
        }

        [data-bs-theme="dark"] .input-group-text,
        [data-bs-theme="dark"] .form-control,
        [data-bs-theme="dark"] .form-select {
            background-color: var(--input-bg, #0f172a) !important;
            border-color: var(--input-border, #2d3748) !important;
            color: var(--input-color, #e2e8f0) !important;
        }

        [data-bs-theme="dark"] .btn-outline-secondary {
            color: #cbd5e1;
            border-color: #475569;
        }

        [data-bs-theme="dark"] .btn-outline-secondary:hover,
        [data-bs-theme="dark"] .btn-outline-secondary.active {
            background-color: #475569;
            color: #fff;
            border-color: #475569;
        }

        [data-bs-theme="dark"] .resources-hero {
            background-color: #0f172a !important;
        }
        
        [data-bs-theme="dark"] .empty-state-icon {
            color: #4b5563 !important;
        }

        [data-bs-theme="dark"] .empty-state-title {
            color: #f3f4f6 !important;
        }

        .card-green-border {
            border: 1px solid #00573f !important;
        }

        .table-border-green {
            border: 2px solid #00573f !important;
        }

        html[data-bs-theme='dark'] .table-border-green {
            border: 2px solid #0ea163 !important;
        }

        /* PDF Viewer Modal Styles */
        #pdfViewerModal .modal-dialog {
            height: 90vh; /* Occupy 90% of viewport height */
            max-width: 95vw; /* Make it wider too if needed, or stick to modal-xl */
            transition: all 0.3s ease-out;
        }
        
        #pdfViewerModal .modal-content {
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        #pdfViewerModal .modal-body {
            flex: 1;
            padding: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            min-height: 0; /* Important for flex child scrolling */
        }

        /* Mobile Response for PDF Viewer */
        @media (max-width: 768px) {
            #pdfViewerModal .modal-dialog {
                height: 100%;
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
            #pdfViewerModal .modal-content {
                height: 100%;
                border-radius: 0;
                border: none;
            }
        }

        /* Dark Mode Text Color Fixes */
        [data-bs-theme="dark"] .text-purple {
            color: #a78bfa !important;
        }
        [data-bs-theme="dark"] .text-danger {
            color: #ff5252 !important;
        }
        [data-bs-theme="dark"] .text-success {
            color: #34d399 !important;
        }
        [data-bs-theme="dark"] .text-primary {
            color: #60a5fa !important;
        }
    </style>
</head>

<body class="faculty-portal">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>
    
    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Hero Section -->
        <div class="violation-hero dashboard-hero" style="background-color: #00573f;">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-folder-open"></i>
                </div>
                <div class="hero-text">
                    <h1>Resources Management</h1>
                    <p class="lead">Upload and manage learning materials for your students</p>
                </div>
                <div class="hero-actions">
                    <button class="btn btn-light" onclick="showUploadModal('pdf')">
                        <i class="fas fa-file-pdf me-2"></i>Upload PDF
                    </button>
                    <button class="btn btn-outline-light" onclick="showUploadModal('video')">
                        <i class="fas fa-video me-2"></i>Upload Video
                    </button>
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Back to Sections (Hidden by default, shown when viewing resources) -->
            <div class="mb-4 d-none" id="backToSectionsContainer">
                <button class="btn btn-outline-secondary" id="backToSectionsBtn">
                    <i class="fas fa-arrow-left me-2"></i>Back to Sections
                </button>
            </div>

            <!-- Course Cards Home (Google Classroom-style) -->
            <div class="mb-3" id="facultyCourseCardsHome">
                <div class="row g-3">
                    <div class="col-12">
                        <div id="facultySectionCourseGrid" class="banner-track"></div>
                    </div>
                </div>
            </div>
            <!-- Statistics Cards -->
            <div class="row mb-4" id="facultyStatsRow">
                <div class="col-md-3">
                    <div class="card analytics-card card-green-border">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1 analytics-title">Total Resources</h6>
                                    <h3 class="mb-0 analytics-value text-purple" id="totalResources">0</h3>
                                </div>
                                <div class="stat-icon stat-icon-container">
                                    <i class="fas fa-file-alt text-purple stat-icon-size"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-3 mb-0 analytics-label">
                                <i class="fas fa-arrow-up text-success me-1"></i> All uploaded files
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card card-green-border">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1 analytics-title">PDF Documents</h6>
                                    <h3 class="mb-0 analytics-value text-primary" id="totalPDFs">0</h3>
                                </div>
                                <div class="stat-icon stat-icon-container">
                                    <i class="fas fa-file-pdf text-primary stat-icon-size"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-3 mb-0 analytics-label">
                                <i class="fas fa-file text-primary me-1"></i> PDF files
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card card-green-border">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1 analytics-title">Video Lectures</h6>
                                    <h3 class="mb-0 analytics-value text-danger" id="totalVideos">0</h3>
                                </div>
                                <div class="stat-icon stat-icon-container">
                                    <i class="fas fa-video text-danger stat-icon-size"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-3 mb-0 analytics-label">
                                <i class="fas fa-play text-danger me-1"></i> Video files
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card card-green-border">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title text-muted mb-1 analytics-title">Total Views</h6>
                                    <h3 class="mb-0 analytics-value text-success" id="totalViews">0</h3>
                                </div>
                                <div class="stat-icon stat-icon-container">
                                    <i class="fas fa-eye text-success stat-icon-size"></i>
                                </div>
                            </div>
                            <p class="small text-muted mt-3 mb-0 analytics-label">
                                <i class="fas fa-chart-line text-success me-1"></i> Student views
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search Bar -->
            <div class="card mb-4 search-card card-green-border" id="facultySearchCard">
                <div class="card-body py-3">
                    <div class="row align-items-center g-3">
                        <div class="col-lg-7 col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0" style="border-radius: 10px 0 0 10px;">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input type="text" id="searchInput" class="form-control border-start-0 ps-0" placeholder="Search resources by title or description..." style="border-radius: 0 10px 10px 0;">
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <label for="sectionFilter" class="form-label fw-semibold mb-1 text-muted" style="font-size: 0.85rem;">Section</label>
                            <select class="form-select" id="sectionFilter" style="border-radius: 10px;" disabled>
                                <option>Loading sections...</option>
                            </select>
                            <small class="text-muted" id="sectionFilterHelp" style="font-size: 0.75rem;">Only your assigned sections will appear here.</small>
                        </div>
                        <div class="col-lg-1 col-md-4 col-sm-6">
                            <div class="btn-group w-100" role="group">
                                <button type="button" class="btn btn-outline-secondary active" id="gridViewBtn">
                                    <i class="fas fa-th"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="listViewBtn">
                                    <i class="fas fa-list"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="row" id="facultyMainRow">
                <!-- Resources Grid -->
                <div class="col-md-12">
                    <div class="card mb-4 resource-view-section table-border-green">
                        <div class="card-body">
                            <h5 class="mb-3" style="color: #00573f; font-weight: 700;">
                                <i class="fas fa-layer-group me-2"></i>RESOURCE VIEW
                            </h5>
                            <div class="row g-3">
                                <!-- All Resources -->
                                <div class="col-md-4">
                                    <div class="d-flex align-items-center p-3 bg-white rounded-3 shadow-sm tab-card filter-card active" 
                                         data-type="all"
                                         data-active-color="#00573f">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center filter-icon-container bg-primary">
                                                <i class="fas fa-layer-group text-white"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-1 filter-card-title">All Resources</h6>
                                            <p class="mb-0 filter-card-desc small">View all materials</p>
                                        </div>
                                        <i class="fas fa-check-circle status-icon status-icon-active"></i>
                                    </div>
                                </div>
                                <!-- PDF Files -->
                                <div class="col-md-4">
                                    <div class="d-flex align-items-center p-3 bg-white rounded-3 shadow-sm tab-card filter-card" 
                                         data-type="pdf"
                                         data-active-color="#00573f">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center filter-icon-container bg-primary">
                                                <i class="fas fa-file-pdf text-white"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-1 filter-card-title">PDF Files</h6>
                                            <p class="mb-0 filter-card-desc small">View documents only</p>
                                        </div>
                                        <i class="fas fa-chevron-right text-muted status-icon"></i>
                                    </div>
                                </div>
                                <!-- Video Files -->
                                <div class="col-md-4">
                                    <div class="d-flex align-items-center p-3 bg-white rounded-3 shadow-sm tab-card filter-card" 
                                         data-type="video"
                                         data-active-color="#00573f">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center filter-icon-container bg-danger">
                                                <i class="fas fa-video text-white"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-1 filter-card-title">Video Files</h6>
                                            <p class="mb-0 filter-card-desc small">View videos only</p>
                                        </div>
                                        <i class="fas fa-chevron-right text-muted status-icon"></i>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Resources Grid -->
                            <div class="row g-4 mt-3" id="resourcesGrid">
                        <!-- Resources will be loaded here -->
                    </div>

                    <!-- Empty State -->
                    <div id="emptyState" class="text-center py-5" style="display: none;">
                        <i class="fas fa-folder-open empty-state-icon"></i>
                        <h5 class="empty-state-title">No Resources Found</h5>
                        <p class="text-muted">Upload your first resource to get started!</p>
                        <button class="btn btn-primary upload-btn" onclick="showUploadModal('pdf')">
                            <i class="fas fa-cloud-upload-alt me-2"></i>Upload Resource
                        </button>
                    </div>

                    <!-- Pagination -->
                    <div class="pagination-toolbar d-flex justify-content-between align-items-center mt-4" id="allUsersPagination">
                        <div class="d-flex align-items-center gap-3">
                            <div class="pagination-toolbar__info text-muted small" id="paginationInfo">0 - 0 of 0</div>
                        </div>
                        <div class="pagination-toolbar__nav" id="paginationNav">
                            <button type="button" class="pagination-button btn-sm" data-action="first" id="paginationFirst" title="First Page">
                                <i class="fas fa-angle-double-left"></i>
                            </button>
                            <button type="button" class="pagination-button btn-sm" data-action="prev" id="paginationPrev" title="Previous Page">
                                <i class="fas fa-angle-left"></i>
                            </button>
                            <div class="pagination-pages mx-2" id="paginationPages"></div>
                            <button type="button" class="pagination-button btn-sm" data-action="next" id="paginationNext" title="Next Page">
                                <i class="fas fa-angle-right"></i>
                            </button>
                            <button type="button" class="pagination-button btn-sm" data-action="last" id="paginationLast" title="Last Page">
                                <i class="fas fa-angle-double-right"></i>
                            </button>
                        </div>
                        <div class="pagination-toolbar__page-size">
                            <select class="form-select form-select-sm" id="itemsPerPageSelect" style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none; padding-right: 0.5rem; text-align: center; width: auto; cursor: pointer;">
                                <option value="10">10 / page</option>
                                <option value="20">20 / page</option>
                                <option value="30">30 / page</option>
                                <option value="50">50 / page</option>
                            </select>
                        </div>
                    </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Viewer Modals -->
    <div class="modal fade" id="pdfViewerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">PDF Viewer</h5>
                    <div class="d-flex align-items-center gap-2" data-modal-submenu></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center text-muted">PDF viewer will appear here.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="videoPlayerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Video Player</h5>
                    <div class="d-flex align-items-center gap-2" data-modal-submenu></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center text-muted">Video player will appear here.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chatbot -->
    <?php include $basePath . '/chatbot.php'; ?>

    <!-- Footer -->
    <?php include $basePath . '/footer.php'; ?>

    <!-- Scripts -->
    <?php
        $facultyResourcesJsPath = realpath($_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/js/resources.js');
        $facultyResourcesJsVer = ($facultyResourcesJsPath && file_exists($facultyResourcesJsPath)) ? @filemtime($facultyResourcesJsPath) : time();
        $paginationJsPath = realpath($_SERVER['DOCUMENT_ROOT'] . '/NewFolder/faculty/frontend/js/pagination.js');
        $paginationJsVer = ($paginationJsPath && file_exists($paginationJsPath)) ? @filemtime($paginationJsPath) : time();
    ?>
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="/NewFolder/node_modules/plyr/dist/plyr.polyfilled.min.js"></script>
    <script src="/NewFolder/faculty/frontend/js/pagination.js?v=<?= htmlspecialchars((string)$paginationJsVer, ENT_QUOTES) ?>"></script>
    <script src="/NewFolder/faculty/frontend/js/resources.js?v=<?= htmlspecialchars((string)$facultyResourcesJsVer, ENT_QUOTES) ?>"></script>
    <script src="/NewFolder/shared/js/notifications.js"></script>
    <script src="/NewFolder/faculty/frontend/js/faculty_chatbot.js"></script>
    <script src="/NewFolder/faculty/frontend/js/sidebar-common.js"></script>
</body>
</html>

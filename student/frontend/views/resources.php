<?php
// Use the student session cookie set by OTP flow
session_name('user_session');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// Enforce authentication and role with centralized middleware (includes inactivity timeout)
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
AuthMiddleware::requireRole('student');

// Define the base path for easier file inclusion
$basePath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/components';
$currentPage = 'resources';

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources - Student Portal</title>
    <link href="/NewFolder/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/NewFolder/node_modules/@fortawesome/fontawesome-free/css/all.min.css" rel="stylesheet">
    <?php
        $mainCssPath = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/css/main-content.css';
        $mainCssVer = (file_exists($mainCssPath) ? @filemtime($mainCssPath) : time());
    ?>
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/main-content.css?v=<?= htmlspecialchars((string)$mainCssVer, ENT_QUOTES) ?>">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/exams_cards.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/modern-activity.css">
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/modern-stats.css">
    <!-- Reuse hero + section-card styles -->
    <link rel="stylesheet" href="/NewFolder/student/frontend/css/violation-history.css">
    <link href="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Plyr modern video player -->
    <link href="/NewFolder/node_modules/plyr/dist/plyr.css" rel="stylesheet">
    
    <meta name="color-scheme" content="light dark">
    <script>
        // Apply saved theme preference immediately to prevent flash of wrong theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);

        window.fetchCoreCategoryChoices = async function fetchCoreCategoryChoices(forceRefresh = false) {
            try {
                if (!forceRefresh) {
                    const cachedAll = window.__coreCategoryChoicesAll;
                    if (Array.isArray(cachedAll) && cachedAll.length) {
                        window.__coreCategoryChoices = cachedAll.slice();
                        return cachedAll.slice();
                    }
                }

                const res = await fetch('/NewFolder/student/backend/api/categories.php', {
                    credentials: 'include',
                    cache: 'no-store'
                });
                const data = await res.json().catch(() => null);
                if (!res.ok || !data || data.success === false) {
                    throw new Error((data && data.message) || 'Failed to load categories');
                }

                const list = Array.isArray(data.items) ? data.items : [];
                const choices = list
                    .map((item) => (item && item.name ? String(item.name).trim() : ''))
                    .filter(Boolean)
                    .sort((a, b) => a.localeCompare(b));

                window.__coreCategoryChoicesAll = choices.slice();
                window.__coreCategoryChoices = choices.slice();
                return choices;
            } catch (err) {
                try { console.error('[Resources] fetchCoreCategoryChoices failed', err); } catch (_) {}
                return [];
            }
        };
    </script>
    
    <style>
        /* Prevent accidental horizontal scrolling */
        html, body, .main-content { overflow-x: hidden; }
        .row { --bs-gutter-x: 1.25rem; }
        /* Green theme for table headers and active categories */
        .category-item:hover {
            background-color: var(--bs-success-bg-subtle);
            border-color: var(--bs-success-border-subtle);
        }

        /* Compact Resources Toolbar */
        #resourcesToolbar {
            gap: 0.75rem !important;
            margin-bottom: 1.5rem !important;
        }
        
        #resourceControlsWrap .d-flex {
            gap: 1rem !important;
        }
        
        #resourceControlsWrap .input-group,
        #resourceControlsWrap .form-select,
        #resourceControlsWrap .btn-group {
            font-size: 0.95rem;
        }
        
        #resourceControlsWrap .form-label {
            margin-bottom: 0.25rem !important;
            font-size: 0.8rem !important;
        }
        
        #resourceControlsWrap small {
            font-size: 0.7rem !important;
        }
        
        #practiceToolbarControls {
            gap: 0.75rem !important;
        }
        
        #practiceToolbarTitle {
            margin-bottom: 1rem !important;
        }

        /* Modern Practice Interface Styles */
        .practice-header h4 {
            color: var(--bs-dark);
            font-weight: 600;
        }

        .search-box {
            position: relative;
        }

        .search-box .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--bs-secondary);
            z-index: 10;
        }

        .search-box .form-control {
            padding-left: 40px;
            border-radius: 12px;
            border: 2px solid var(--bs-border-color);
            transition: all 0.2s ease;
        }

        .search-box .form-control:focus {
            border-color: var(--bs-primary);
            box-shadow: 0 0 0 0.2rem rgba(var(--bs-primary-rgb), 0.25);
        }

        .practice-card {
            border: 1px solid var(--bs-border-color);
            border-radius: 12px;
            border-top-width: 4px;
            border-top-style: solid;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
            transition: all 0.2s ease;
            overflow: hidden;
            min-height: 280px;
            position: relative;
        }

        /* Accent color variations */
        .practice-card.accent-primary {
            border-top-color: var(--bs-primary);
            background: linear-gradient(180deg, rgba(13,110,253,0.06), transparent 60%);
        }

        .practice-card.accent-success {
            border-top-color: var(--bs-success);
            background: linear-gradient(180deg, rgba(25,135,84,0.08), transparent 60%);
        }

        .practice-card.accent-info {
            border-top-color: var(--bs-info);
            background: linear-gradient(180deg, rgba(13,202,240,0.08), transparent 60%);
        }

        .practice-card.accent-warning {
            border-top-color: var(--bs-warning);
            background: linear-gradient(180deg, rgba(255,193,7,0.08), transparent 60%);
        }

        .practice-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.08);
        }

        .practice-card-header {
            background: transparent;
            color: var(--bs-body-color);
            padding: 1.25rem 1.25rem 0.75rem 1.25rem;
            border: none;
        }

        .practice-card-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 0;
            line-height: 1.3;
            color: var(--bs-dark);
        }

        .practice-card-subtitle {
            color: var(--bs-secondary);
            font-size: 0.875rem;
            margin: 0.25rem 0 0 0;
            font-weight: 500;
        }

        .practice-card-body {
            padding: 0.75rem 1.25rem 1.25rem 1.25rem;
            display: flex;
            flex-direction: column;
            height: calc(100% - 5rem);
        }

        .practice-stats {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 1rem;
            padding: 0.75rem;
            background: rgba(255,255,255,0.5);
            border-radius: 8px;
            border: 1px solid rgba(var(--bs-primary-rgb), 0.1);
        }

        .practice-stat {
            text-align: center;
            flex: 1;
            padding: 0.5rem;
        }

        .practice-stat-number {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--bs-primary);
            display: block;
            line-height: 1.2;
        }

        .practice-stat-label {
            font-size: 0.7rem;
            color: var(--bs-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-top: 0.25rem;
        }

        .practice-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.6rem;
            background: var(--bs-success-bg-subtle);
            color: var(--bs-success);
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            border: 1px solid var(--bs-success-border-subtle);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .practice-meta {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            margin-bottom: 1rem;
            font-size: 0.8rem;
            color: var(--bs-secondary);
        }

        .practice-meta > div {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .practice-meta i {
            width: 14px;
            text-align: center;
            color: var(--bs-primary);
            opacity: 0.7;
        }

        .empty-state .empty-icon {
            opacity: 0.5;
        }

        .practice-controls .form-select,
        .practice-controls .btn {
            border-radius: 8px;
        }

        .btn-group .btn-outline-secondary.active {
            background-color: var(--bs-primary);
            border-color: var(--bs-primary);
            color: white;
        }

        /* List view styles */
        .practice-list-item {
            border: 1px solid var(--bs-border-color);
            border-radius: 12px;
            margin-bottom: 0.75rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
            transition: all 0.2s ease;
            background: var(--bs-body-bg);
        }

        .practice-list-item:hover {
            transform: translateY(-1px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.08);
        }

        .practice-list-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.25rem;
            gap: 1rem;
        }

        .practice-list-info {
            flex: 1;
            min-width: 0;
        }

        .practice-list-info h6 {
            margin: 0 0 0.5rem 0;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .practice-list-meta {
            font-size: 0.85rem;
            color: var(--bs-secondary);
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .practice-list-stats {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }

        .practice-list-stat {
            text-align: center;
        }

        .practice-list-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-shrink: 0;
        }

        .practice-list-actions .btn-group {
            display: flex;
            gap: 0.25rem;
        }

        .practice-list-actions .btn {
            border-radius: 6px;
            padding: 0.375rem 0.75rem;
        }

        /* SweetAlert custom styles */
        .swal-wide {
            width: 600px !important;
        }

        /* Quiz Options Grid */
        .quiz-options-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .btn-outline-purple {
            --bs-btn-color: #8b5cf6;
            --bs-btn-border-color: #8b5cf6;
            --bs-btn-hover-color: #fff;
            --bs-btn-hover-bg: #8b5cf6;
            --bs-btn-hover-border-color: #8b5cf6;
            --bs-btn-focus-shadow-rgb: 139, 92, 246;
            --bs-btn-active-color: #fff;
            --bs-btn-active-bg: #8b5cf6;
            --bs-btn-active-border-color: #8b5cf6;
        }

        .option-item {
            display: flex;
        }

        .quiz-option-btn {
            width: 100%;
            height: 60px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            border-radius: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
            border-width: 2px;
        }

        .quiz-option-btn i {
            font-size: 1.1rem;
        }

        .quiz-option-btn span {
            font-size: 0.85rem;
            line-height: 1.2;
        }

        .quiz-option-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        /* Active states for different colors */
        .btn-check:checked + .btn-outline-success {
            background-color: var(--bs-success);
            border-color: var(--bs-success);
            color: white;
        }

        .btn-check:checked + .btn-outline-primary {
            background-color: var(--bs-primary);
            border-color: var(--bs-primary);
            color: white;
        }

        .btn-check:checked + .btn-outline-warning {
            background-color: var(--bs-warning);
            border-color: var(--bs-warning);
            color: var(--bs-dark);
        }

        .btn-check:checked + .btn-outline-info {
            background-color: var(--bs-info);
            border-color: var(--bs-info);
            color: white;
        }

        .btn-check:checked + .btn-outline-secondary {
            background-color: var(--bs-secondary);
            border-color: var(--bs-secondary);
            color: white;
        }

        .btn-check:checked + .btn-outline-danger {
            background-color: var(--bs-danger);
            border-color: var(--bs-danger);
            color: white;
        }

        /* Time limit controls */
        .btn-group .btn-outline-secondary.active,
        .btn-group .btn-outline-secondary:checked {
            background-color: var(--bs-primary);
            border-color: var(--bs-primary);
            color: white;
        }

        /* Validation warnings */
        .validation-warning {
            font-size: 0.8rem;
            border-left: 4px solid var(--bs-warning);
            background-color: rgba(255, 193, 7, 0.1);
            border-radius: 4px;
            padding: 0.5rem;
        }

        .validation-warning i {
            color: var(--bs-warning);
        }

        /* Practice card button spacing */
        .practice-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.75rem; /* space from the PRIVATE capsule above */
        }

        .practice-actions .btn-group {
            margin-left: 0.5rem;
        }

        .practice-actions .btn-group .btn {
            margin-right: 0.25rem;
        }

        .practice-actions .btn-group .btn:last-child {
            margin-right: 0;
        }

        /* Add some space below the PRIVATE capsule badge */
        .practice-badge {
            margin-bottom: 0.25rem;
        }

        /* Categories right-side actions (count + delete) */
        .category-actions {
            display: inline-flex;
            align-items: center;
            gap: 1rem; /* ensure clear space between count and delete icon */
        }
        /* Keep badges compact and aligned */
        #categoriesList .badge.rounded-pill {
            min-width: 24px;
            text-align: center;
        }
        /* Make the delete button compact and remove incidental margins */
        #categoriesList .category-actions .btn {
            margin: 0; /* override any bootstrap spacing */
            padding: 0.2rem 0.35rem; /* compact icon button */
            line-height: 1;
        }
        #categoriesList .category-actions .btn i {
            width: 14px;
            text-align: center;
        }


        /* Practice summary card in header: vertically center */
        #practiceCategoryResultsMain > .card { margin-top: 0 !important; }

        /* Compact Practice Cards in main grid - same height as PDF/Video */
        .practice-card-compact {
          min-height: auto !important;
          height: 100% !important;
          display: flex !important;
          flex-direction: column !important;
          border-top: 0 !important; /* remove accent seam when header is full color */
        }

        .practice-card-header-compact {
          display: flex;
          justify-content: space-between;
          align-items: center; /* align title with stats baseline */
          padding: 0.55rem 0.9rem; /* match header vertical rhythm */
          gap: 0.6rem;
          min-height: 56px; /* ensure same apparent header height as PDF/Video */
        }

        .practice-header-left {
          flex: 1;
          min-width: 0;
        }

        .practice-card-title-compact {
          font-size: 1.12rem; /* keep visual parity with other titles */
          font-weight: 600;
          margin: 0;
          line-height: 1.05; /* baseline align with compact stats */
          color: var(--bs-dark);
          overflow: hidden;
          text-overflow: ellipsis;
          white-space: nowrap;
          transform: translateY(1px); /* micro-baseline adjustment */
        }

        .practice-stats-compact {
          display: flex;
          gap: 0.5rem;
          flex-shrink: 0;
        }

        .practice-stat-compact {
          text-align: center;
          min-width: 32px;
        }

        .practice-stat-number-compact {
          font-size: 0.875rem;
          font-weight: 700;
          color: var(--bs-primary);
          display: block;
          line-height: 1;
        }

        .practice-stat-label-compact {
          font-size: 0.625rem;
          color: var(--bs-secondary);
          text-transform: uppercase;
          letter-spacing: 0.3px;
          font-weight: 600;
          margin-top: 0.125rem;
          display: block;
        }

        .practice-card-body-compact {
          padding: 0.5rem 1rem 1rem 1rem;
          display: flex;
          flex-direction: column;
          flex: 1;
          gap: 0.5rem;
        }

        .practice-meta-compact {
          display: flex;
          flex-wrap: wrap;
          gap: 0.75rem;
          font-size: 0.8rem;
          color: var(--bs-secondary);
          line-height: 1.3;
          margin-top: 0; /* no layout shift */
          margin-bottom: 0.3rem; /* keep compact spacing */
          position: relative;
          transform: translateY(42.5px); /* visually move down without affecting height */
          align-items: center; /* vertically center icons/text like resource meta */
        }

        .practice-meta-compact span {
          display: flex;
          align-items: center;
          gap: 0.25rem;
        }

        .practice-meta-compact i {
          width: 12px;
          text-align: center;
          color: var(--bs-primary);
          opacity: 0.7;
          font-size: 0.7rem;
        }

        .practice-badge-compact {
          display: flex;
          align-items: center;
          justify-content: center;
          gap: 0.35rem;
          width: 100%;
          align-self: stretch; /* occupy full row in flex column */
          min-height: 36px; /* match rc-meta-bar visual height on resource cards */
          padding: 0 0.75rem;
          background: var(--bs-success-bg-subtle);
          color: var(--bs-success);
          border-radius: 12px;
          font-size: 0.75rem;
          font-weight: 700;
          border: 1px solid var(--bs-success-border-subtle);
          text-transform: uppercase;
          letter-spacing: 0.3px;
          margin: 2.5rem 0 1rem 0; /* align vertically with date row on pdf/video */
        }
        .practice-badge-compact i { font-size: 0.85em; }

        .practice-actions-compact {
          display: flex;
          align-items: center;
          justify-content: space-between;
          gap: 0.5rem;
          margin-top: auto;
        }

        .practice-actions-compact .btn-group {
          display: flex;
          gap: 0.25rem;
        }

        .practice-actions-compact .btn-group .btn {
          margin: 0 !important;
          border-radius: 6px !important;
        }

        /* Resource header color-coding */
        .exam-card__header.rc-header--video {
          background: var(--bs-danger);
          color: #fff;
          border-top-left-radius: 12px;
          border-top-right-radius: 12px;
          border-top: 0;
        }
        .exam-card__header.rc-header--pdf {
          background: var(--bs-primary);
          color: #fff;
          border-top-left-radius: 12px;
          border-top-right-radius: 12px;
          border-top: 0;
        }
        .exam-card__header.rc-header--video .resource-title,
        .exam-card__header.rc-header--pdf .resource-title { 
            color: #fff;
            transform: translateY(2.5px);
        }
        .exam-card__header.rc-header--video .badge,
        .exam-card__header.rc-header--pdf .badge {
          background: rgba(255,255,255,0.15) !important;
          border-color: rgba(255,255,255,0.35) !important;
          color: #fff !important;
        }

        /* Practice card full-color header (orange) */
        .practice-card-header-compact.rc-header--practice {
          background: var(--bs-warning);
          color: #2b2b2b; /* readable on orange */
          border-top-left-radius: 12px;
          border-top-right-radius: 12px;
          padding: 0.429rem 0.9rem; /* align with practice header base */
          border-top: 0;
          min-height: 56px; /* same band height as others */
        }
        .practice-card-header-compact.rc-header--practice .practice-card-title-compact { 
          transform: translateY(-2px);
          color: #2b2b2b; 
        }
        .practice-card-header-compact.rc-header--practice .resource-icon {
          background: rgba(255,255,255,0.35) !important;
          color: #6c4a00 !important;
          width: 36px !important; height: 36px !important; /* compact icon for baseline alignment */
          transform: translateY(8px); /* lower icon visually without affecting layout */
        }
        .practice-stats-compact { align-items: baseline; }
        .practice-stat-number-compact { line-height: 1; }
        .practice-stat-label-compact { line-height: 1; }

        /* Modal and Term Card Styles */
        .terms-container {
            max-height: 400px;
            overflow-y: auto;
            padding-right: 8px;
        }

        .term-card {
            border: 2px solid var(--bs-border-color);
            border-radius: 12px;
            margin-bottom: 1rem;
            transition: all 0.2s ease;
            background: white;
        }

        .term-card:hover {
            border-color: var(--bs-primary);
            box-shadow: 0 2px 8px rgba(var(--bs-primary-rgb), 0.15);
        }

        .term-card.dragging {
            opacity: 0.5;
            transform: rotate(5deg);
        }

        .term-card-header {
            background: var(--bs-light);
            border-bottom: 1px solid var(--bs-border-color);
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-radius: 10px 10px 0 0;
        }

        .term-number {
            background: var(--bs-primary);
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .term-actions {
            display: flex;
            gap: 0.25rem;
        }

        .term-actions .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            border-radius: 4px;
        }

        .term-card-body {
            padding: 1rem;
        }

        .term-input-group {
            margin-bottom: 1rem;
        }

        .term-input-group:last-child {
            margin-bottom: 0;
        }

        .term-input-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--bs-dark);
        }

        .term-input-group .form-control {
            border-radius: 8px;
            border: 1px solid var(--bs-border-color);
            transition: all 0.2s ease;
        }

        .term-input-group .form-control:focus {
            border-color: var(--bs-primary);
            box-shadow: 0 0 0 0.2rem rgba(var(--bs-primary-rgb), 0.25);
        }

        .term-textarea {
            resize: vertical;
            min-height: 80px;
        }

        .drag-handle {
            cursor: grab;
            color: var(--bs-secondary);
            padding: 0.25rem;
        }

        .drag-handle:hover {
            color: var(--bs-primary);
        }

        .drag-handle:active {
            cursor: grabbing;
        }

        /* Study Mode Cards */
        .study-mode-card {
            cursor: pointer;
            transition: all 0.2s ease;
            border: 2px solid var(--bs-border-color);
        }

        .study-mode-card:hover {
            border-color: var(--bs-primary);
            box-shadow: 0 2px 8px rgba(var(--bs-primary-rgb), 0.15);
        }

        .study-mode-card.selected {
            border-color: var(--bs-primary);
            background-color: var(--bs-primary-bg-subtle);
        }

        .study-mode-card .card-body {
            padding: 1.5rem 1rem;
        }

        /* Import Preview */
        .import-preview-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            background: white;
            border: 1px solid var(--bs-border-color);
            border-radius: 6px;
        }

        .import-preview-term {
            font-weight: 600;
            color: var(--bs-primary);
        }

        .import-preview-definition {
            color: var(--bs-secondary);
            font-size: 0.875rem;
        }

        /* Sortable placeholder */
        .sortable-placeholder {
            border: 2px dashed var(--bs-primary);
            background: var(--bs-primary-bg-subtle);
            border-radius: 12px;
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--bs-primary);
            font-weight: 500;
        }

        /* Custom scrollbar for terms container */
        .terms-container::-webkit-scrollbar {
            width: 6px;
        }

        .terms-container::-webkit-scrollbar-track {
            background: var(--bs-light);
            border-radius: 3px;
        }

        .terms-container::-webkit-scrollbar-thumb {
            background: var(--bs-secondary);
            border-radius: 3px;
        }

        .terms-container::-webkit-scrollbar-thumb:hover {
            background: var(--bs-primary);
        }

        /* Green theme for table headers and active categories */
        .table thead th {
            background-color: var(--bs-success-bg-subtle);
            color: var(--bs-success);
            font-weight: 600;
            border-bottom: 2px solid var(--bs-success-border-subtle);
        }
        
        .nav-pills .nav-link.active,
        .nav-pills .show > .nav-link {
            background-color: var(--bs-success);
            color: white;
        }
        
        .nav-pills .nav-link:not(.active) {
            color: var(--bs-success);
        }
        
        .nav-pills .nav-link:not(.active):hover {
            background-color: var(--bs-success-bg-subtle);
        }
        
        /* Match exams card visuals */
        .resource-card { cursor: pointer; height: 100%; border-radius: var(--exam-card-radius); }
        /* Keep hover subtle, consistent with exams */
        .resource-card:hover { filter: brightness(0.995); }
        
        .resource-icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            margin-bottom: 1rem;
        }
        
        .resource-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .resource-info {
            font-size: 0.9rem;
            color: var(--bs-gray-600);
        }
        
        .category-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 600;
            border-radius: 4px;
            margin-right: 0.5rem;
        }

        .resource-section-badge {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: none;
            background-color: var(--bs-light);
        }
        
        .recent-resource {
            border-left: 4px solid var(--bs-success);
            padding-left: 1rem;
            margin-bottom: 1rem;
        }
        
        .recent-resource:last-child {
            margin-bottom: 0;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box .form-control {
            padding-left: 2.5rem;
            padding-right: 2.5rem; /* space for clear button */
        }
        
        .search-box .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--bs-gray-500);
        }
        
        .search-box .clear-btn {
            position: absolute;
            right: .75rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--bs-gray-500);
            line-height: 1;
        }
        
        .resource-stats {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .resource-stat {
            flex: 1;
            text-align: center;
            padding: 1rem;
            background-color: var(--bs-body-bg);
            border-radius: 8px;
            border: 1px solid var(--bs-border-color);
        }
        
        .resource-stat-value {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .resource-stat-label {
            font-size: 0.875rem;
            color: var(--bs-gray-600);
        }

        /* Toolbar */
        .toolbar { gap: .75rem; }
        .toolbar .input-group { max-width: 520px; }
        .view-toggle .btn { width: 40px; }
        .filter-chips {
            display: grid;
            gap: .6rem;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        }
        .filter-chip { border-radius: 20px; padding: .45rem .8rem; font-size: .9rem; text-align: center; }
        .filter-chip.active { outline: 2px solid var(--bs-primary); outline-offset: 2px; }
        .filter-chip:focus-visible { outline: 2px dashed var(--bs-secondary); outline-offset: 2px; }

        /* List view styles */
        .list-view .resource-card, .list-view .exam-card { display: flex; }
        .list-view .resource-card .resource-icon, .list-view .exam-card .resource-icon { margin-bottom: 0; margin-right: 1rem; }
        .list-view .col-md-4 { flex: 0 0 100%; max-width: 100%; }
        /* In list view, keep header as left column and let body fill remaining width */
        .list-view .resource-card .exam-card__header { flex: 0 0 auto; min-width: 260px; }
        .list-view .resource-card .exam-card__body { flex: 1 1 auto; width: 100%; }
        .list-view #availableCards .resource-item { width: 100%; }

        /* Original responsive width restored */
        .list-view .resource-card .exam-card__body > .d-flex { width: 100%; }
        .list-view .resource-card .exam-card__body .ms-auto { margin-left: auto !important; }

        /* Empty state */
        .empty-state { text-align: center; padding: 3rem 1rem; color: var(--bs-gray-600); }
        .empty-state i { font-size: 2rem; color: var(--bs-gray-500); }
        .empty-state .lead { margin-top: .75rem; }

        /* Thumbnail visuals (when item.thumbnail_path is present) */
        .resource-thumb {
            width: 100%;
            aspect-ratio: 16 / 9;
            border-radius: 8px;
            overflow: hidden;
            background: var(--bs-tertiary-bg, #f0f2f5);
            margin-bottom: 1rem;
        }
        .resource-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            background: #000;
        }

        /* List view adjustments for thumbnails */
        .list-view .resource-card .resource-thumb {
            margin-bottom: 0;
            margin-right: 1rem;
            width: 240px;
            max-width: 40%;
            flex: 0 0 auto;
        }

        /* Plyr fullscreen fixes within Bootstrap modal */
        .modal-dialog.modal-fullscreen { margin: 0; max-width: 100%; }
        .modal-dialog.modal-fullscreen .modal-content { background: #000; border: 0; border-radius: 0; }
        .modal-dialog.modal-fullscreen .modal-body { padding: 0; }
        .plyr--is-fullscreen, .plyr--is-fullscreen .plyr__video-wrapper {
            width: 100vw !important;
            height: 100vh !important;
            max-width: 100vw !important;
            max-height: 100vh !important;
        }
        .plyr--is-fullscreen.plyr, .plyr--fullscreen-fallback.plyr { z-index: 1060 !important; }
        .plyr--is-fullscreen video {
            width: 100vw !important;
            height: 100vh !important;
            max-height: 100vh !important;
            object-fit: contain;
            background: #000;
        }
        .plyr--is-fullscreen .plyr__controls { z-index: 10010; }
        
        /* Green-themed scope tabs (All / From Your Teachers / Saved) */
        #scopeTabs.scope-tabs {
            position: relative;
            gap: .75rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        }
        #scopeTabs.scope-tabs .nav-link {
            border-radius: 999px;
            font-weight: 600;
            color: var(--bs-success);
            background: rgba(25, 135, 84, 0.10);
            border: 1px solid var(--bs-success);
            border-color: color-mix(in srgb, var(--bs-success) 30%, transparent);
            transition: background-color .2s ease, color .2s ease, box-shadow .2s ease, transform .12s ease;
            padding: .45rem .9rem;
            width: 100%;
            text-align: center;
        }
        #scopeTabs.scope-tabs .nav-link:hover {
            background: rgba(25, 135, 84, 0.18);
            box-shadow: 0 2px 6px rgba(25, 135, 84, 0.15);
            transform: translateY(-1px);
        }
        #scopeTabs.scope-tabs .nav-link.active {
            color: #fff;
            background: var(--bs-success);
            border-color: var(--bs-success);
            box-shadow: 0 4px 12px rgba(25, 135, 84, 0.25);
        }
        /* Focus ring for accessibility */
        #scopeTabs.scope-tabs .nav-link:focus-visible {
            outline: 3px solid rgba(25,135,84,.35);
            outline-offset: 2px;
        }
        /* Hide ink bar (no underline) */
        #scopeTabs.scope-tabs .scope-inkbar { display: none !important; }
        @media (prefers-color-scheme: dark) {
            #scopeTabs.scope-tabs .nav-link { background: rgba(25, 135, 84, 0.20); border-color: color-mix(in srgb, var(--bs-success) 35%, black); }
            #scopeTabs.scope-tabs .nav-link:hover { background: rgba(25, 135, 84, 0.28); }
        }

        /* Search input-group icon theme-aware */
        .toolbar .input-group-text { background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color); }
        [data-bs-theme='dark'] .toolbar .input-group-text { background: #0b1220; border-color: #1f2937; color: #9ca3af; }

        /* Compact progress ring for video watch progress */
        .progress-ring { --p: 0; --size: 36px; --bg: #e5e7eb; --fg: #198754; position: relative; width: var(--size); height: var(--size); border-radius: 50%; background:
            conic-gradient(var(--fg) calc(var(--p) * 1%), var(--bg) 0);
            display: inline-grid; place-items: center; font-size: .7rem; font-weight: 700; color: #111827;
        }
        .progress-ring::after { content: attr(data-label); position: absolute; width: calc(var(--size) - 10px); height: calc(var(--size) - 10px); background: var(--bs-body-bg); border-radius: 50%; display: grid; place-items: center; font-size: .65rem; font-weight: 700; color: var(--bs-body-color); }
        html[data-bs-theme='dark'] .progress-ring { --bg: #1f2937; --fg: #22c55e; color: #e5e7eb; }
        html[data-bs-theme='dark'] .progress-ring::after { background: #0b1220; color: #cbd5e1; }

        /* Thumbnail progress overlay */
        .resource-thumb { position: relative; }
        .thumb-progress {
            position: absolute; left: 0; right: 0; bottom: 0; height: 6px;
            background: rgba(0,0,0,0.15); border-bottom-left-radius: 8px; border-bottom-right-radius: 8px;
            overflow: hidden;
        }
        .thumb-progress > span { display: block; height: 100%; width: 0%; background: #22c55e; }
        html[data-bs-theme='dark'] .thumb-progress { background: rgba(255,255,255,0.12); }
        html[data-bs-theme='dark'] .thumb-progress > span { background: #22c55e; }

        /* Header save toggle button */
        .save-toggle.btn { border-radius: 999px; }
        .save-toggle.btn.btn-light { border: 1px solid #e5e7eb; }
        html[data-bs-theme='dark'] .save-toggle.btn.btn-light { background:#0b1220; border-color:#1f2937; color:#e2e8f0; }

        /* Fixed card layout so content positions match across items */
        .exam-card.resource-card { display: flex; flex-direction: column; height: 100%; }
        .exam-card.resource-card .exam-card__header { min-height: 48px; display:flex; align-items:center; flex-wrap: nowrap; gap: .35rem; }
        .exam-card.resource-card .exam-card__header > .d-flex { flex: 1 1 auto; min-width: 0; }
        .exam-card.resource-card .exam-card__header > :last-child { flex: 0 0 auto; }
        /* Make header one-liner: shrink icon, title, and badges to fit */
        .exam-card.resource-card .exam-card__header .resource-icon { width: 28px; height: 28px; border-radius: 8px; margin-bottom: 0; }
        .exam-card.resource-card .exam-card__header .resource-title { font-size: .95rem; line-height: 1.1; max-width: 14ch; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .exam-card.resource-card .exam-card__header .badge { font-size: .65rem; padding: .25em .55em; border-radius: .5rem; }
        .exam-card.resource-card .exam-card__body.rc-body { display: flex; flex-direction: column; flex: 1 1 auto; }
        .exam-card.resource-card .rc-footer { margin-top: auto; }
        .exam-card.resource-card .rc-meta-bar { min-height: 34px; }
        .exam-card.resource-card .resource-title { max-width: 14ch; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        /* Categories: active item styling */
        #categoriesList .list-group-item.active {
            background: var(--bs-success);
            border-color: var(--bs-success);
            color: white;
        }

        /* Categories Sidebar */
        .categories-sidebar {
            position: relative;
        }

        /* Enhanced categories styling */
        .categories-sidebar .card-body {
            padding: 1.25rem;
        }

        .categories-sidebar .card-title {
            font-weight: 600;
            color: #1e293b;
        }

        #categoriesList .list-group-item {
            border: none;
            border-radius: 8px;
            margin-bottom: 0.25rem;
            transition: all 0.2s ease;
            font-weight: 500;
        }

        #categoriesList .list-group-item:hover {
            background: #f1f5f9;
            transform: translateX(4px);
        }

        #categoriesList .list-group-item.active {
            background: linear-gradient(135deg, #10b981, #059669) !important;
            border-color: transparent !important;
            color: white !important;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }


        #categoriesList .list-group-item.active .badge { background: rgba(255,255,255,0.15) !important; }
        html[data-bs-theme='dark'] #categoriesList .list-group-item.active {
            background: color-mix(in srgb, var(--bs-success) 85%, black);
            border-color: var(--bs-success);
            color: white;
        }


        /* Modern Pagination - Full Width Design */
        .pagination-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            padding: 1.25rem 1.5rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            width: 100%;
        }

        .pagination-info {
            font-weight: 600;
            color: #374151;
            font-size: 0.875rem;
        }

        .pagination-controls {
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .pagination-btn {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            background: white;
            color: #6b7280;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .pagination-btn:hover:not(:disabled) {
            background: #f9fafb;
            border-color: #d1d5db;
        }

        .pagination-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .pagination-pages {
            display: flex;
            gap: 0.375rem;
        }

        .page-number {
            min-width: 36px;
            height: 36px;
            padding: 0 0.625rem;
            border-radius: 6px;
            border: 1px solid transparent;
            background: transparent;
            color: #6b7280;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .page-number:hover:not(.active) {
            background: #f9fafb;
        }

        .page-number.active {
            background: #10b981;
            color: white;
            border-color: #10b981;
        }

        .pagination-size {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            font-weight: 600;
            font-size: 0.875rem;
            color: #374151;
        }

        .pagination-size label {
            white-space: nowrap;
        }

        .pagination-size select {
            padding: 0.5rem 2rem 0.5rem 0.75rem;
            border-radius: 6px;
            border: 2px solid #e5e7eb;
            background: white;
            font-weight: 600;
            font-size: 0.875rem;
            color: #111827;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 80px;
            height: 38px;
            line-height: normal;
        }

        .pagination-size select:hover {
            border-color: #10b981;
        }

        .pagination-size select:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .pagination-size select option {
            padding: 0.5rem;
            background: white;
            color: #111827;
        }

        .pagination-size select option:checked {
            background: #10b981;
            color: white;
        }

        /* Dark Mode Support */
        html[data-bs-theme='dark'] .pagination-wrapper {
            background: #1f2937;
            border-color: #374151;
        }

        html[data-bs-theme='dark'] .pagination-btn {
            background: #111827;
            border-color: #374151;
            color: #9ca3af;
        }

        html[data-bs-theme='dark'] .pagination-btn:hover:not(:disabled) {
            background: #1f2937;
            border-color: #4b5563;
        }

        html[data-bs-theme='dark'] .page-number {
            color: #9ca3af;
        }

        html[data-bs-theme='dark'] .page-number:hover:not(.active) {
            background: #1f2937;
        }

        html[data-bs-theme='dark'] .page-number.active {
            background: #10b981;
            color: white;
        }

        html[data-bs-theme='dark'] .pagination-info,
        html[data-bs-theme='dark'] .pagination-size {
            color: #e5e7eb;
        }

        html[data-bs-theme='dark'] .pagination-size select {
            background: #111827;
            border-color: #374151;
            color: #e5e7eb;
        }

        html[data-bs-theme='dark'] .pagination-size select:hover {
            border-color: #4b5563;
        }
        /* Custom pager bar chevrons in dark mode */
        html[data-bs-theme='dark'] #resourcesPagerBar .btn.btn-light {
            background: #0b1220;
            border-color: #1f2937;
            color: #e2e8f0;
        }

        /* Video modal: floating Lock button mid-left */
        #videoPlayerModal .video-wrapper,
        #videoPlayerModal .plyr { position: relative; }
        /* Force green for comment action link-buttons when text-success is present */
        .comments-panel .btn-link.text-success,
        .comments-panel .btn-link.text-success i { color: var(--bs-success) !important; }
        #videoPlayerModal .video-wrapper [data-lock-fab],
        #videoPlayerModal .plyr [data-lock-fab] {
            position: absolute;
            top: 50%;
            left: 12px;
            transform: translateY(-50%);
            z-index: 10110;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px; height: 38px;
            border-radius: 50%;
            background: rgba(0,0,0,.55);
            color: #fff;
            border: 1px solid rgba(255,255,255,.2);
        }
        #videoPlayerModal .video-wrapper [data-lock-fab]:hover,
        #videoPlayerModal .plyr [data-lock-fab]:hover { filter: brightness(1.05); }
        html[data-bs-theme='dark'] #videoPlayerModal .video-wrapper [data-lock-fab],
        html[data-bs-theme='dark'] #videoPlayerModal .plyr [data-lock-fab] {
            background: rgba(11,18,32,.75);
            border-color: #1f2937;
            color: #e2e8f0;
        }
        /* Hide control-bar lock toggle to avoid duplication */
        #videoPlayerModal [data-lock-toggle] { display: none !important; }

        /* When locked: hide Plyr controls, keep FAB visible */
        #videoPlayerModal .is-locked .plyr__controls { opacity: 0 !important; pointer-events: none !important; }
        #videoPlayerModal .is-locked [data-lock-fab] { opacity: 1 !important; pointer-events: auto !important; }

        /* Global fallback FAB (fixed inside modal) */
        #videoPlayerModal [data-lock-fab-global] {
            position: fixed;
            top: 50%;
            left: 24px;
            transform: translateY(-50%);
            z-index: 10120;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px; height: 40px;
            border-radius: 50%;
            background: rgba(0,0,0,.6);
            color: #fff;
            border: 1px solid rgba(255,255,255,.22);
        }
        html[data-bs-theme='dark'] #videoPlayerModal [data-lock-fab-global] {
            background: rgba(11,18,32,.85);
            border-color: #1f2937;
            color: #e2e8f0;
        }
    </style>
 </head>

 <body class="student-dashboard" data-sidebar-default="collapsed">
    <!-- Navbar -->
    <?php include $basePath . '/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include $basePath . '/sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content">
        <!-- Green Hero Section (shared design) -->
        <div class="violation-hero dashboard-hero">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="hero-text">
                    <h1>Learning Resources</h1>
                    <p class="lead">Search, organize, and study your course materials</p>
                </div>
                <div class="hero-actions">
                    <a class="btn btn-outline-primary" href="#resourcesGrid">
                        <i class="fas fa-folder-open me-2"></i>Browse Library
                    </a>
                    <a class="btn btn-success" id="heroPracticeBtn" href="#practiceContainer">
                        <i class="fas fa-lightbulb me-2"></i>Practice
                    </a>
                </div>
            </div>
        </div>

        
        <div class="content-body">
            <!-- Scope tabs/pills -->
            <div class="mb-3">
                <ul class="nav nav-pills scope-tabs" id="scopeTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="scopeAll" data-scope="all" type="button" role="tab" aria-selected="true">
                            <i class="fas fa-layer-group me-1"></i> All
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="scopeTeachers" data-scope="teachers" type="button" role="tab" aria-selected="false">
                            <i class="fas fa-chalkboard-teacher me-1"></i> From Your Teachers
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="scopeSaved" data-scope="saved" type="button" role="tab" aria-selected="false">
                            <i class="fas fa-bookmark me-1"></i> Saved
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Resource Categories -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <!-- Mobile toggle for categories -->
                    <div class="d-md-none mb-2">
                        <button class="btn btn-outline-secondary w-100" type="button" data-bs-toggle="collapse" data-bs-target="#categoriesCard" aria-expanded="false" aria-controls="categoriesCard">
                            Categories
                        </button>
                    </div>
                    <div class="card collapse d-md-block categories-sidebar" id="categoriesCard">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="card-title mb-0">Categories</h5>
                                <button type="button" class="btn btn-sm btn-success d-none" id="btnAddCategoryTop">
                                    <i class="fas fa-plus me-1"></i> Add Category
                                </button>
                            </div>
                            <div class="list-group list-group-flush" id="categoriesList" style="--bs-list-group-active-bg: var(--bs-success); --bs-list-group-active-border-color: var(--bs-success);">
                                <!-- Filled dynamically by resources.js -->
                                <!-- Practice: Add Category tab (shown only in Practice view) -->
                                <a href="#" class="list-group-item list-group-item-action d-none" id="practiceAddCategoryTab">
                                    <i class="fas fa-plus me-2"></i> Add Category
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-9">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0" id="categoryTitle">All Resources</h5>
                            <button class="btn btn-primary d-none" id="createNewSetBtn">
                                <i class="fas fa-plus me-2"></i>Create New Set
                            </button>
                            <div id="savedOrderHelp" class="small text-muted d-none">
                                <i class="fas fa-arrows-alt-v me-1"></i>
                                Reorder your saved items using the ↑/↓ buttons
                            </div>
                        </div>
                        <div class="card-body" id="resourcesContainer">
                        <div class="resource-section-header mb-4" id="resourcesSectionHeader">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h4 class="mb-1" id="resourcesSectionTitle">Resources</h4>
                                            <p class="text-muted mb-0" id="resourcesSectionSubtitle"></p>
                                        </div>
                                    </div>
                                </div>
                            <div id="resourcesToolbar" class="row align-items-center g-2 mb-3 toolbar exams-toolbar">
                                <div class="col-12" id="resourceControlsWrap">
                                    <div class="d-flex flex-column flex-lg-row gap-3 align-items-stretch">
                                        <div class="input-group flex-grow-1">
                                            <span class="input-group-text"><i class="fas fa-search search-icon"></i></span>
                                            <input id="searchInput" type="text" class="form-control" placeholder="Search resources by title..." aria-label="Search resources">
                                        </div>
                                        <div class="d-flex flex-column flex-md-row gap-3 align-items-stretch">
                                            <div class="d-flex flex-column" style="min-width: 220px;">
                                                <label for="sectionFilter" class="form-label mb-1 text-muted fw-semibold" style="font-size: 0.85rem;">Section</label>
                                                <select id="sectionFilter" class="form-select" aria-label="Filter by section" disabled>
                                                    <option>Loading sections...</option>
                                                </select>
                                                <small class="text-muted" id="sectionFilterHelp" style="font-size: 0.75rem;">Only your enrolled sections will appear here.</small>
                                            </div>
                                            <select id="sortSelect" class="form-select" aria-label="Sort resources" style="min-width: 180px;">
                                                <option value="newest" selected>Newest</option>
                                                <option value="oldest">Oldest</option>
                                                <option value="title">Title A-Z</option>
                                                <option value="size">File Size</option>
                                            </select>
                                            <div class="btn-group" role="group" aria-label="View mode toggle">
                                                <button type="button" class="btn btn-outline-secondary active" id="gridViewBtn" aria-pressed="true">
                                                    <i class="fas fa-th-large"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary" id="listViewBtn" aria-pressed="false">
                                                    <i class="fas fa-list"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <div class="col-12 d-none" id="practiceToolbarControls">
                                    <div class="mb-3" id="practiceToolbarTitle"></div>
                                    <div class="d-flex flex-wrap gap-2 align-items-stretch">
                                        <div class="input-group flex-grow-1 flex-md-grow-0" style="max-width: 965px;">
                                            <span class="input-group-text"><i class="fas fa-search search-icon"></i></span>
                                            <input type="text" class="form-control" id="practiceToolbarSearch" placeholder="Search practice sets..." aria-label="Search practice sets">
                                        </div>
                                        <select id="practiceSortSelect" class="form-select" aria-label="Sort practice sets" style="max-width: 220px;">
                                            <option value="recent">Recently Modified</option>
                                            <option value="created">Recently Created</option>
                                            <option value="name">Alphabetical</option>
                                            <option value="terms">Most Terms</option>
                                        </select>
                                        <div class="btn-group" role="group" aria-label="Practice view mode">
                                            <button id="practiceGridBtn" type="button" class="btn btn-light" title="Grid view" aria-pressed="false"><i class="fas fa-th-large"></i></button>
                                            <button id="practiceListBtn" type="button" class="btn btn-light" title="List view" aria-pressed="false"><i class="fas fa-list"></i></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="filter-chips mb-4" role="group" aria-label="Type filter">
                                <span class="badge bg-success-subtle text-success filter-chip active" role="button" tabindex="0" aria-pressed="true" data-type="all">All</span>
                                <span class="badge bg-success-subtle text-success filter-chip" role="button" tabindex="0" aria-pressed="false" data-type="pdf">PDF</span>
                                <span class="badge bg-success-subtle text-success filter-chip" role="button" tabindex="0" aria-pressed="false" data-type="video">Video</span>
                                <span class="badge bg-success-subtle text-success filter-chip" role="button" tabindex="0" aria-pressed="false" data-type="practice">Practice</span>
                            </div>
                            <div class="row g-4" id="resourcesGrid">
                               
                            </div>
                            <div id="emptyState" class="empty-state d-none">
                                <i class="fas fa-folder-open mb-2"></i>
                                <div class="lead">No resources found</div>
                                <p>Try adjusting your search or filters.</p>
                            </div>
                            <!-- Modern Pagination -->
                            <div class="pagination-wrapper" id="resourcesPagerBar">
                                <div class="pagination-info">
                                    <span id="resourcesRangeLabel">Showing 1-12 of 12 resources</span>
                                </div>
                                <div class="pagination-controls">
                                    <button class="pagination-btn" id="resourcesFirstBtn" disabled>
                                        <i class="fas fa-angle-double-left"></i>
                                    </button>
                                    <button class="pagination-btn" id="resourcesPrevBtn" disabled>
                                        <i class="fas fa-angle-left"></i>
                                    </button>
                                    <div class="pagination-pages" id="resourcesPaginationPages">
                                        <button class="page-number active">1</button>
                                        <button class="page-number">2</button>
                                        <button class="page-number">3</button>
                                    </div>
                                    <button class="pagination-btn" id="resourcesNextBtn">
                                        <i class="fas fa-angle-right"></i>
                                    </button>
                                    <button class="pagination-btn" id="resourcesLastBtn">
                                        <i class="fas fa-angle-double-right"></i>
                                    </button>
                                </div>
                                <div class="pagination-size">
                                    <label>Items per page:</label>
                                    <select id="perPageSelect">
                                        <option value="9">9</option>
                                        <option value="12" selected>12</option>
                                        <option value="18">18</option>
                                        <option value="24">24</option>
                                    </select>
                                </div>
                            </div>
                            <!-- Practice container (shown when Practice tab is active) -->
                            <div id="practiceContainer" class="d-none">
                                <!-- Practice Header -->
                                

                                <!-- Practice Sets Grid -->
                                <div class="practice-sets-container">
                                    <div class="row g-4" id="practiceCards">
                                        <!-- Sets will be rendered here -->
                                    </div>
                                    
                                    <!-- Modern Pagination -->
                                    <div class="pagination-wrapper" id="practicePagerBar">
                                        <div class="pagination-info">
                                            <span id="practicePageInfo">Showing 1-12 of 12 practice sets</span>
                                        </div>
                                        <div class="pagination-controls">
                                            <button class="pagination-btn" id="practiceFirstBtn" disabled>
                                                <i class="fas fa-angle-double-left"></i>
                                            </button>
                                            <button class="pagination-btn" id="practicePrevBtn" disabled>
                                                <i class="fas fa-angle-left"></i>
                                            </button>
                                            <div class="pagination-pages" id="practicePaginationPages">
                                                <button class="page-number active">1</button>
                                                <button class="page-number">2</button>
                                                <button class="page-number">3</button>
                                            </div>
                                            <button class="pagination-btn" id="practiceNextBtn">
                                                <i class="fas fa-angle-right"></i>
                                            </button>
                                            <button class="pagination-btn" id="practiceLastBtn">
                                                <i class="fas fa-angle-double-right"></i>
                                            </button>
                                        </div>
                                        <div class="pagination-size">
                                            <label>Items per page:</label>
                                            <select id="practicePerPageSelect">
                                                <option value="9">9</option>
                                                <option value="12" selected>12</option>
                                                <option value="18">18</option>
                                                <option value="24">24</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>    
                                    <!-- Empty State -->
                                    <div class="empty-state text-center py-5 d-none" id="practiceEmptyState">
                                        <div class="empty-icon mb-3">
                                            <i class="fas fa-clone fa-3x text-muted"></i>
                                        </div>
                                        <h5 class="text-muted mb-2">No practice sets yet</h5>
                                        <p class="text-muted">Create your first set to start studying with flashcards</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php include $basePath . '/footer.php'; ?>

    <!-- Viewer Modals (placeholders) -->
    <div class="modal fade" id="pdfViewerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">PDF Viewer</h5>
                    <div class="d-flex align-items-center gap-2" data-modal-submenu></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="min-height:60vh">
                    <!-- TODO: Embed PDF here via <iframe> or <embed>; fallback: show a Download link -->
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
                    <!-- TODO: Insert <video> element with controls; hook up resume progress via API -->
                    <div class="text-center text-muted">Video player will appear here.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <?php
        $resourcesJsPath = realpath(__DIR__ . '/../js/resources.js');
        $resourcesJsVer = ($resourcesJsPath && file_exists($resourcesJsPath)) ? @filemtime($resourcesJsPath) : false;
        if (!$resourcesJsVer) { $resourcesJsVer = time(); }
    ?>
    <script src="/NewFolder/node_modules/jquery/dist/jquery.min.js"></script>
    <script src="/NewFolder/node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/NewFolder/node_modules/chart.js/dist/chart.umd.js"></script>
    <script src="/NewFolder/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <!-- Plyr modern video player -->
    <script src="/NewFolder/node_modules/plyr/dist/plyr.polyfilled.min.js"></script>
    <!-- Common scripts (sidebar + notifications) should load before page script -->
    <script src="/NewFolder/student/frontend/js/sidebar-common.js"></script>
    <script>
        window.chatbotContext = { page: 'resources', pageName: 'Resources' };
    </script>
    <script src="/NewFolder/student/frontend/js/help_chatbot.js"></script>
    <!-- Note: navbar-notifications.js is already loaded in navbar.php -->
    <!-- Student Resources page script (toolbar, interactions) with cache-busting -->
    <script src="/NewFolder/student/frontend/js/resources.js?v=<?= htmlspecialchars((string)$resourcesJsVer, ENT_QUOTES) ?>"></script>
    <!-- Practice module JS (sets/terms/test runner + PDF upload integration) -->
    <?php
        $practiceSaveJsPath = realpath($_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/js/practice_save_api.js');
        $practiceSaveJsVer = ($practiceSaveJsPath && file_exists($practiceSaveJsPath)) ? @filemtime($practiceSaveJsPath) : false;
        if (!$practiceSaveJsVer) { $practiceSaveJsVer = time(); }

        $practiceJsPath = realpath($_SERVER['DOCUMENT_ROOT'] . '/NewFolder/student/frontend/js/practice.js');
        $practiceJsVer = ($practiceJsPath && file_exists($practiceJsPath)) ? @filemtime($practiceJsPath) : false;
        if (!$practiceJsVer) { $practiceJsVer = time(); }
    ?>
    <script src="/NewFolder/student/frontend/js/practice_save_api.js?v=<?= htmlspecialchars((string)$practiceSaveJsVer, ENT_QUOTES) ?>"></script>
    <script src="/NewFolder/student/frontend/js/practice_modal_v2.js?v=<?= time() ?>"></script>
    <script src="/NewFolder/student/frontend/js/practice.js?v=<?= htmlspecialchars((string)$practiceJsVer, ENT_QUOTES) ?>"></script>
    <script>
        // Chart is initialized in /student/frontend/js/resources.js
        // Activate Practice tab from URL param (?tab=practice) and toggle containers
        (function(){
          function getParam(name) {
            const m = new RegExp('(?:[?&])' + name + '=([^&]+)').exec(location.search);
            return m ? decodeURIComponent(m[1].replace(/\+/g, ' ')) : '';
          }
          function setActiveChip(type) {
            const chips = document.querySelectorAll('.filter-chip');
            const removeTypeClasses = (el) => {
              el.classList.remove(
                'bg-success-subtle','text-success','bg-primary-subtle','text-primary',
                'bg-danger-subtle','text-danger','bg-warning-subtle','text-dark'
              );
            };
            const applyTypeClasses = (el, t) => {
              if (t === 'pdf') { el.classList.add('bg-primary-subtle','text-primary'); }
              else if (t === 'video') { el.classList.add('bg-danger-subtle','text-danger'); }
              else if (t === 'practice') { el.classList.add('bg-warning-subtle','text-dark'); }
              else { el.classList.add('bg-success-subtle','text-success'); }
            };
            chips.forEach(ch => {
              ch.classList.remove('active');
              ch.setAttribute('aria-pressed', 'false');
              removeTypeClasses(ch);
              applyTypeClasses(ch, ch.getAttribute('data-type')||'all');
            });
            const target = document.querySelector(`.filter-chip[data-type="${type}"]`);
            if (target) { target.classList.add('active'); target.setAttribute('aria-pressed', 'true'); }
          }
          function enforceSingleActive() {
            const chips = Array.from(document.querySelectorAll('.filter-chip'));
            const actives = chips.filter(ch => ch.classList.contains('active'));
            if (actives.length <= 1) return;
            // Prefer persisted type, else Practice if practice container visible, else All
            const pref = (localStorage.getItem('resources.type') || getParam('tab') || '').toLowerCase();
            const pick = pref === 'practice' || pref === 'pdf' || pref === 'video' || pref === 'all' ? pref : 'all';
            setActiveChip(pick || 'all');
          }
          function togglePractice(on) {
            const grid = document.getElementById('resourcesGrid');
            const pager = document.getElementById('resourcesPagerBar');
            const empty = document.getElementById('emptyState');
            const practice = document.getElementById('practiceContainer');
            const title = document.getElementById('categoryTitle');
            const addCatTab = document.getElementById('practiceAddCategoryTab');
            const addCatTop = document.getElementById('btnAddCategoryTop');
            if (!grid || !pager || !practice || !title) return;
            grid.classList.toggle('d-none', on);
            pager.classList.toggle('d-none', on);
            if (empty) empty.classList.toggle('d-none', true);
            practice.classList.toggle('d-none', !on);
            title.textContent = on ? 'Practice' : 'All Resources';
            // Add Category controls visible on all tabs
            if (addCatTab) addCatTab.classList.toggle('d-none', false);
            if (addCatTop) addCatTop.classList.toggle('d-none', false);
            if (on) {
              placeAddCategoryTab();
              renderUserCategories();
              // Initialize practice category functionality
              setTimeout(() => {
                if (window.initializePracticeCategories) {
                  window.initializePracticeCategories();
                }
              }, 100);
            }
          }
          // Persist selected type chip (including Practice) across refreshes
          const savedTypeRaw = localStorage.getItem('resources.type') || '';
          const paramType = (getParam('tab') || '').toLowerCase();
          let initialType = 'all';
          if (paramType === 'practice') initialType = 'practice';
          else if (paramType === 'pdf' || paramType === 'video') initialType = paramType;
          else if (savedTypeRaw === 'practice' || savedTypeRaw === 'pdf' || savedTypeRaw === 'video') initialType = savedTypeRaw;
          setActiveChip(initialType);
          togglePractice(initialType === 'practice');
          try {
            history.replaceState(null, '', initialType === 'practice' ? `${location.pathname}?tab=practice` : location.pathname);
          } catch(_) {}
          try { localStorage.setItem('resources.type', initialType === 'all' ? '' : initialType); } catch(_) {}
          try { window.ResourcesTabs?.refresh(initialType, { forcePracticeReload: true }); } catch(_) {}
          // Click handling for the Practice chip
          document.addEventListener('click', function(e){
            const chip = e.target.closest('.filter-chip[data-type]');
            if (!chip) return;
            const type = chip.getAttribute('data-type');
            const normalizedType = type || 'all';
            setActiveChip(normalizedType);
            const isPractice = normalizedType === 'practice';
            togglePractice(isPractice);
            try {
              history.replaceState(null, '', isPractice ? `${location.pathname}?tab=practice` : location.pathname);
            } catch(_) {}
            if (normalizedType === 'all') setTimeout(restoreSelectedCategoryUI, 0);
            try { localStorage.setItem('resources.type', normalizedType === 'all' ? '' : normalizedType); } catch(_) {}
            try { window.ResourcesTabs?.refresh(normalizedType, { forcePracticeReload: normalizedType === 'all' }); } catch(_) {}
          });

          // Practice categories: simple localStorage store (Add Category tab only)
          const storeKey = 'practice.categories.v1';
          const coreHideKey = 'practice.hidden_categories.v1';
          const resourceCatKey = 'resource.category.map.v1'; // { [resourceId]: categoryName }
          const selectedCatKey = 'resources.selectedCategory.v1';
          function loadCats(){ try { const raw = localStorage.getItem(storeKey); return raw ? JSON.parse(raw) : []; } catch(_) { return []; } }
          function saveCats(arr){ try { localStorage.setItem(storeKey, JSON.stringify(arr)); } catch(_) {} }
          function loadHidden(){
            try { localStorage.removeItem(coreHideKey); } catch(_) {}
            return [];
          }
          function saveHidden(){
            try { localStorage.removeItem(coreHideKey); } catch(_) {}
          }
          function loadResMap(){ try { const raw = localStorage.getItem(resourceCatKey); return raw ? JSON.parse(raw) : {}; } catch(_) { return {}; } }
          function saveResMap(obj){ try { localStorage.setItem(resourceCatKey, JSON.stringify(obj)); } catch(_) {} }
          // Expose for other scripts (practice.js) to use
          window.loadResMap = loadResMap;
          window.saveResMap = saveResMap;
          function addCat(name){
            name = String(name || '').trim(); if (!name) return false;
            // Prevent duplicates against existing core categories
            try {
              const list = document.getElementById('categoriesList');
              const coreNames = new Set(Array.from(list?.querySelectorAll('a.list-group-item:not([data-practice-cat="1"])') || [])
                .map(el => (el.getAttribute('data-name') || el.textContent || '').trim().toLowerCase()));
              if (coreNames.has(name.toLowerCase())) return true;
            } catch(_) {}
            let cats = loadCats(); if (cats.includes(name)) return true;
            cats.push(name); saveCats(cats); renderUserCategories(); 
            
            // Update practice functionality if we're in practice mode
            if (window.populateCategoryDropdown) {
              window.populateCategoryDropdown();
            }
            if (window.updateCategoryCounts) {
              window.updateCategoryCounts();
            }
            if (window.schedulePracticeCategoryRefresh) {
              window.schedulePracticeCategoryRefresh();
            }
            
            return true;
          }
          function getSelectedCategory(){ try { return localStorage.getItem(selectedCatKey) || ''; } catch(_) { return ''; } }
          function setSelectedCategory(name){ try { localStorage.setItem(selectedCatKey, name || 'All'); } catch(_) {} }
          document.getElementById('practiceAddCategoryTab')?.addEventListener('click', async (e) => {
            e.preventDefault();
            if (window.Swal && Swal.fire) {
              const ret = await Swal.fire({ title: 'Add Category', input: 'text', inputLabel: 'Category name', inputAttributes: { maxlength: 60 }, showCancelButton: true, confirmButtonText: 'Add' });
              if (ret.isConfirmed) addCat(ret.value);
            } else {
              const name = prompt('Category name:');
              if (name != null) addCat(name);
            }
          });

          // Delete (hide) handler for core categories (non-user-added)
          // Disable hiding of core categories - ensure local storage data is cleared
          document.getElementById('categoriesList')?.addEventListener('click', (e) => {
            if (e.target.closest('button[data-del-core-cat]')) {
              e.preventDefault();
            }
          });

          // Inject delete buttons for core categories and hide any that the user removed previously
          function applyDeleteToCoreCategories(){
            const list = document.getElementById('categoriesList'); if (!list) return;
            const coreItems = Array.from(list.querySelectorAll('.list-group-item.list-group-item-action'))
              .filter(el => !el.matches('#practiceAddCategoryTab'))
              .filter(el => el.getAttribute('data-practice-cat') !== '1');
            coreItems.forEach((el) => {
              el.classList.remove('d-none');
              const actionWrap = el.querySelector('.category-actions');
              if (actionWrap) {
                actionWrap.querySelectorAll('button[data-del-core-cat]').forEach((btn) => btn.remove());
              }
              const badge = el.querySelector('.badge');
              if (badge) badge.setAttribute('data-base-count', badge.textContent.trim());
            });
          }

          // Update badges for user-added categories (practice + resource totals)
          // No badge updates needed; maintain compatibility for existing calls
          function updateUserCategoryBadges(){
            // Intentionally blank: counts removed per design request
          }
          window.updateUserCategoryBadges = updateUserCategoryBadges;
          
          // Restore selection/highlight and apply filters for non-Practice tabs
          function restoreSelectedCategoryUI(){
            // Do not apply in Practice tab
            const practiceContainer = document.getElementById('practiceContainer');
            if (practiceContainer && !practiceContainer.classList.contains('d-none')) return;
            const sel = getSelectedCategory() || 'All';
            const list = document.getElementById('categoriesList'); if (!list) return;
            const items = Array.from(list.querySelectorAll('.list-group-item.list-group-item-action'))
              .filter(el => el.id !== 'practiceAddCategoryTab');
            let matched = null;
            items.forEach(el => {
              const labelEl = el.querySelector('span');
              const rawText = (labelEl ? labelEl.textContent : el.textContent) || '';
              const name = rawText.replace(/\s+\d+\s*$/, '').trim();
              if (sel && name.toLowerCase() === sel.toLowerCase()) matched = el;
              el.classList.remove('active');
            });
            if (matched) {
              matched.classList.add('active');
              if (window.filterResourcesByCategory) window.filterResourcesByCategory(sel);
              if (window.renderPracticeSetsForCategory) window.renderPracticeSetsForCategory(sel, 'practiceCategoryResultsMain');
            } else {
              // Default to All
              const allItem = items.find(el => ((el.textContent||'').trim().toLowerCase().startsWith('all')));
              if (allItem) allItem.classList.add('active');
              if (window.filterResourcesByCategory) window.filterResourcesByCategory('All');
              if (window.renderPracticeSetsForCategory) window.renderPracticeSetsForCategory('All', 'practiceCategoryResultsMain');
            }
          }
          
          // Make function globally available
          window.applyDeleteToCoreCategories = applyDeleteToCoreCategories;
          // Delete handler for user-added categories
          document.getElementById('categoriesList')?.addEventListener('click', async (e) => {
            const btn = e.target.closest('button[data-del-practice-cat]');
            if (!btn) return;
            e.preventDefault();
            const idx = parseInt(btn.getAttribute('data-del-practice-cat')||'-1',10);
            let cats = loadCats(); if (!(idx>=0 && idx<cats.length)) return;
            const name = cats[idx];
            let ok = true;
            if (window.Swal && Swal.fire) {
              const ret = await Swal.fire({ icon: 'warning', title: 'Delete category?', text: name, showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#dc3545' });
              ok = ret.isConfirmed;
            } else { ok = confirm(`Delete category: ${name}?`); }
            if (!ok) return;
            cats.splice(idx,1); saveCats(cats); renderUserCategories(); placeAddCategoryTab();
            
            // Update practice functionality if we're in practice mode
            if (window.populateCategoryDropdown) {
              window.populateCategoryDropdown();
            }
            if (window.updateCategoryCounts) {
              window.updateCategoryCounts();
            }
            if (window.schedulePracticeCategoryRefresh) {
              window.schedulePracticeCategoryRefresh();
            }
            // Clear any active category filter if the deleted category was selected
            if (window.practiceState && window.practiceState.selectedCategory === name) {
              window.practiceState.selectedCategory = '';
              if (window.renderPracticeSets) {
                window.renderPracticeSets();
              }
            }
          });
          // After DOM is painted, place Add Category under Testing, render user categories, and enforce chip state
          document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
              // Re-enforce chip state in case other scripts toggled defaults
              const t = (localStorage.getItem('resources.type') || getParam('tab') || 'all').toLowerCase();
              if (t === 'practice') { setActiveChip('practice'); togglePractice(true); try { history.replaceState(null, '', location.pathname + '?tab=practice'); } catch(_) {} }
              else if (t === 'pdf' || t === 'video') { setActiveChip(t); togglePractice(false); }
              else { setActiveChip('all'); togglePractice(false); }
              placeAddCategoryTab();
              renderUserCategories(); // Always render categories, regardless of active tab
              enforceSingleActive();
              // Observe chip container for unexpected changes and re-enforce
              const chipContainer = document.querySelector('.filter-chips');
              if (chipContainer && window.MutationObserver) {
                const obs = new MutationObserver(() => enforceSingleActive());
                obs.observe(chipContainer, { attributes: true, childList: true, subtree: true });
              }

              // Persistently ensure user-added practice categories are injected
              // even if another script (e.g., resources loader) repaints the list later.
              const categoriesList = document.getElementById('categoriesList');
              let catRenderInProgress = false;
              function safeRenderCats(){
                if (catRenderInProgress) return;
                catRenderInProgress = true;
                try {
                  placeAddCategoryTab();
                  renderUserCategories();
                } finally {
                  // Allow subsequent updates after current microtask
                  setTimeout(() => { catRenderInProgress = false; }, 0);
                }
              }
              if (categoriesList && window.MutationObserver) {
                const catObs = new MutationObserver((muts) => {
                  // If the list items changed, re-inject our practice categories
                  const hasChildChange = muts.some(m => m.type === 'childList');
                  if (hasChildChange) { safeRenderCats(); applyDeleteToCoreCategories(); }
                });
                catObs.observe(categoriesList, { childList: true, subtree: false });
                // Initial safeguard render (in case external paint happens slightly later)
                setTimeout(() => { safeRenderCats(); applyDeleteToCoreCategories(); }, 150);
              }

              // Enhance PDF/Video resource cards with "Add to Category" button
              function enhanceResourceCardsForCategories(){
                const grid = document.getElementById('resourcesGrid'); if (!grid) return;
                const items = Array.from(grid.querySelectorAll('.resource-item[data-type="pdf"], .resource-item[data-type="video"]'));
                items.forEach(item => {
                  const id = item.getAttribute('data-id');
                  if (!id) return;
                  // Avoid duplicate button
                  if (item.querySelector('[data-add-to-category]')) return;
                  // Find the left-aligned controls container (where download button is)
                  const footer = item.querySelector('.rc-footer');
                  if (!footer) return;
                  const groups = footer.querySelectorAll('.d-flex.align-items-center');
                  const left = groups.length ? groups[0] : null;
                  if (!left) return;
                  const btn = document.createElement('button');
                  btn.type = 'button';
                  btn.className = 'btn btn-sm btn-outline-secondary';
                  btn.setAttribute('title', 'Add to category');
                  btn.setAttribute('data-add-to-category', id);
                  btn.innerHTML = '<i class="fas fa-folder-plus"></i>';
                  left.appendChild(btn);
                });
              }
              // Event delegation for Add to Category
              document.getElementById('resourcesContainer')?.addEventListener('click', async (e) => {
                const btn = e.target.closest('button[data-add-to-category]');
                if (!btn) return;
                e.preventDefault();
                const resId = btn.getAttribute('data-add-to-category');
                // Load category choices strictly from user-managed list (Add Category)
                const cats = (typeof loadCats === 'function') ? loadCats() : [];
                const choices = Array.isArray(cats)
                  ? cats.map((c) => (typeof c === 'string' ? c.trim() : String(c || ''))).filter(Boolean)
                  : [];

                if (!choices.length) {
                  const msg = 'Please add categories first using the "Add Category" button.';
                  if (window.Swal) {
                    await Swal.fire({ icon: 'info', title: 'No categories available', text: msg });
                  } else {
                    alert(msg);
                  }
                  return;
                }

                choices.sort((a, b) => a.localeCompare(b));
                const options = choices.map(c => `<option value="${c.replace(/"/g,'&quot;')}">${c.replace(/</g,'&lt;').replace(/>/g,'&gt;')}</option>`).join('');
                let chosen = '';
                if (window.Swal && Swal.fire) {
                  const { value: formValues } = await Swal.fire({
                    title: 'Add to Category',
                    html: `
                      <div class="text-start">
                        <label class="form-label">Choose existing</label>
                        <select id="swCatSel" class="form-select mb-2">
                          <option value="">-- Select --</option>
                          ${options}
                        </select>
                      </div>`,
                    focusConfirm: false,
                    showCancelButton: true,
                    preConfirm: () => {
                      return document.getElementById('swCatSel').value.trim();
                    }
                  });
                  chosen = formValues || '';
                } else {
                  chosen = prompt('Select category name:', coreChoices[0] || '');
                }
                chosen = String(chosen||'').trim();
                if (!chosen) return;
                // Persist mapping to backend (per-user override)
                try {
                  const saveRes = await fetch('/NewFolder/student/backend/api/resources.php?map=resource_categories', {
                    method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ resource_id: Number(resId), category: String(chosen) })
                  });
                  const saveData = await saveRes.json().catch(()=>null);
                  if (!saveRes.ok || !saveData || saveData.success === false) {
                    throw new Error((saveData && saveData.message) || 'Failed to save category');
                  }
                  const mapKey = String(resId);
                  window.__resourceCategoryMap = window.__resourceCategoryMap || {};
                  window.__resourceCategoryMap[mapKey] = chosen;
                  if (typeof window.saveResMap === 'function') {
                    try { window.saveResMap(window.__resourceCategoryMap); } catch (_) {}
                  } else {
                    try { localStorage.setItem('resource.category.map.v1', JSON.stringify(window.__resourceCategoryMap)); } catch (_) {}
                  }
                } catch (err) {
                  if (window.Swal) Swal.fire({ icon: 'error', title: 'Save failed', text: String(err && err.message || err) });
                }

                // Refresh UI: categories and grid
                try { if (typeof fetchAndRenderCategories === 'function') await fetchAndRenderCategories(); } catch(_) {}
                try { if (window.ResourcesPage && typeof window.ResourcesPage.loadResources === 'function') await window.ResourcesPage.loadResources(); } catch(_) {}

                // Refresh practice helpers if present
                if (window.populateCategoryDropdown) window.populateCategoryDropdown();
                if (window.updateCategoryCounts) window.updateCategoryCounts();
                applyDeleteToCoreCategories();
                updateUserCategoryBadges();
              });

              // Observe grid repaints to reinject the button
              const resourcesGrid = document.getElementById('resourcesGrid');
              if (resourcesGrid && window.MutationObserver) {
                const resObs = new MutationObserver((muts) => {
                  if (muts.some(m => m.type === 'childList')) {
                    enhanceResourceCardsForCategories();
                    applyDeleteToCoreCategories(); // Refresh counts
                    // Re-apply the current or saved filter after grid repaint
                    const sel = getSelectedCategory() || 'All';
                    if (window.filterResourcesByCategory) window.filterResourcesByCategory(sel);
                    if (window.renderPracticeSetsForCategory) window.renderPracticeSetsForCategory(sel, 'practiceCategoryResultsMain');
                  }
                });
                resObs.observe(resourcesGrid, { childList: true, subtree: true });
                // Initial enhance
                setTimeout(() => {
                  enhanceResourceCardsForCategories();
                  const sel = getSelectedCategory() || 'All';
                  if (window.filterResourcesByCategory) window.filterResourcesByCategory(sel);
                  if (window.renderPracticeSetsForCategory) window.renderPracticeSetsForCategory(sel, 'practiceCategoryResultsMain');
                }, 0);
              }

              // Add category filtering for PDF/Video resources
              let currentResourceFilter = '';
              window.filterResourcesByCategory = function(categoryName) {
                currentResourceFilter = categoryName;
                const grid = document.getElementById('resourcesGrid');
                if (!grid) return;
                
                const resourceMap = loadResMap();
                const items = Array.from(grid.querySelectorAll('.resource-item'));
                
                items.forEach(item => {
                  const resId = item.getAttribute('data-id');
                  const itemType = item.getAttribute('data-type');
                  let assignedCategory = '';
                  
                  if (itemType === 'practice') {
                    // For practice sets, get category from practice state
                    if (window.practiceState && window.practiceState.sets) {
                      const practiceSetId = resId.replace('practice_', '');
                      const practiceSet = window.practiceState.sets.find(s => s.id === practiceSetId);
                      assignedCategory = practiceSet ? (practiceSet.category || 'Uncategorized') : '';
                    }
                  } else {
                    // For PDF/Video resources, use the resource map
                    assignedCategory = resourceMap[resId] || '';
                  }
                  
                  if (!categoryName || categoryName.toLowerCase() === 'all') {
                    // Show all resources
                    item.style.display = '';
                  } else {
                    // Show only resources in the selected category
                    if (assignedCategory.toLowerCase() === categoryName.toLowerCase()) {
                      item.style.display = '';
                    } else {
                      item.style.display = 'none';
                    }
                  }
                });
              };

              // Add click handlers for category filtering (non-practice tabs)
              document.getElementById('categoriesList')?.addEventListener('click', (e) => {
                const item = e.target.closest('.list-group-item.list-group-item-action');
                if (!item) return;
                if (item.id === 'practiceAddCategoryTab') return;
                if (e.target.closest('button')) return; // Don't trigger on delete button
                
                // Only filter if we're not in practice mode
                const practiceContainer = document.getElementById('practiceContainer');
                if (practiceContainer && !practiceContainer.classList.contains('d-none')) return;
                
                e.preventDefault();
                
                // Get category name
                const labelEl = item.querySelector('span');
                const rawText = (labelEl ? labelEl.textContent : item.textContent) || '';
                const categoryName = rawText.replace(/\s+\d+\s*$/,'').trim();
                
                // Update active state
                const allCategoryItems = document.querySelectorAll('#categoriesList .list-group-item.list-group-item-action');
                allCategoryItems.forEach(ci => ci.classList.remove('active'));
                item.classList.add('active');
                
                // Apply filter
                window.filterResourcesByCategory(categoryName);
                // Also render practice sets summary for this category in All tab
                if (window.renderPracticeSetsForCategory) {
                  window.renderPracticeSetsForCategory(categoryName, 'practiceCategoryResultsMain');
                }
                // Persist selection (store 'All' explicitly too)
                setSelectedCategory(categoryName || 'All');
              });
            }, 0);
          });
          // Extra safety after full load
          window.addEventListener('load', () => setTimeout(enforceSingleActive, 0));
        })();
        
    </script>

    <script>
        // Time limit toggle functionality
        document.addEventListener('change', function(e) {
            if (e.target.name === 'timeLimitType') {
                const timeLimitValues = document.getElementById('timeLimitValues');
                const totalTimeInput = document.getElementById('totalTimeValue');
                const perQuestionInput = document.getElementById('perQuestionValue');
                
                if (e.target.value === 'none') {
                    timeLimitValues.style.display = 'none';
                } else {
                    timeLimitValues.style.display = 'block';
                    
                    // Show/hide appropriate inputs based on selection
                    if (e.target.value === 'per_question') {
                        totalTimeInput.parentElement.style.display = 'none';
                        perQuestionInput.parentElement.style.display = 'block';
                    } else if (e.target.value === 'total') {
                        totalTimeInput.parentElement.style.display = 'block';
                        perQuestionInput.parentElement.style.display = 'none';
                    }
                }
            }
        });
    </script>

    <!-- Include Enhanced Practice Set Modal V2 -->
    <?php include $basePath . '/practice_set_modal_v2.php'; ?>
    
    <!-- Legacy Practice Set Modal (Hidden - Kept for Compatibility) -->
    <div class="modal fade d-none" id="practiceSetModal" tabindex="-1" aria-labelledby="practiceSetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <div class="w-100">
                        <h5 class="modal-title mb-2" id="practiceSetModalLabel">Create New Practice Set</h5>
                        <p class="text-muted mb-0">Build your own flashcard set to study and practice</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="practiceSetForm">
                        <!-- Set Basic Info -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="setTitle" class="form-label fw-semibold">Set Title</label>
                                <input type="text" class="form-control" id="setTitle" placeholder="Enter a title for your set..." required>
                            </div>
                            <div class="col-md-6">
                                <label for="setDescription" class="form-label fw-semibold">Description <span class="text-muted">(optional)</span></label>
                                <input type="text" class="form-control" id="setDescription" placeholder="Brief description...">
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="setCategory" class="form-label fw-semibold">Category <span class="text-muted">(optional)</span></label>
                                <select class="form-select" id="setCategory">
                                    <option value="">Select a category...</option>
                                </select>
                            </div>
                        </div>

                        <!-- Quiz Settings -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label for="quizMode" class="form-label fw-semibold">Quiz Mode</label>
                                <select class="form-select" id="quizMode">
                                    <option value="flashcards">Flashcards</option>
                                    <option value="multiple_choice">Multiple Choice</option>
                                    <option value="true_false">True/False</option>
                                    <option value="mixed">Mixed</option>
                                </select>
                            </div>
                            
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Time Limit Type</label>
                                <div class="btn-group w-100" role="group" aria-label="Time limit type">
                                    <input type="radio" class="btn-check" name="timeLimitType" id="noTimeLimitCreate" value="none" checked>
                                    <label class="btn btn-outline-secondary" for="noTimeLimitCreate">No Limit</label>
                                    
                                    <input type="radio" class="btn-check" name="timeLimitType" id="perQuestionLimitCreate" value="per_question">
                                    <label class="btn btn-outline-secondary" for="perQuestionLimitCreate">Per Question</label>
                                    
                                    <input type="radio" class="btn-check" name="timeLimitType" id="totalTimeLimitCreate" value="total">
                                    <label class="btn btn-outline-secondary" for="totalTimeLimitCreate">Total Time</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-4" id="timeLimitValueCreate" style="display: none;">
                            <div class="col-md-6">
                                <label for="timeValueCreate" class="form-label fw-semibold">Time Value</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="timeValueCreate" min="1" max="3600" value="60">
                                    <select class="form-select" id="timeUnitCreate" style="max-width: 120px;">
                                        <option value="seconds">Seconds</option>
                                        <option value="minutes" selected>Minutes</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="showTimerCreate">
                                    <label class="form-check-label" for="showTimerCreate">
                                        Show timer during practice
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Options -->
                        <div class="mb-4">
                            <h6 class="fw-semibold mb-3">Options</h6>
                            <div class="quiz-options-grid">
                                <!-- Row 1 -->
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="shuffleQuestionsCreate" checked>
                                    <label class="btn btn-outline-success quiz-option-btn" for="shuffleQuestionsCreate" 
                                           data-bs-toggle="tooltip" data-bs-title="Randomize the order of questions each time you practice">
                                        <i class="fas fa-random"></i>
                                        <span>Shuffle questions</span>
                                    </label>
                                </div>
                                
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="shuffleChoicesCreate" checked>
                                    <label class="btn btn-outline-success quiz-option-btn" for="shuffleChoicesCreate"
                                           data-bs-toggle="tooltip" data-bs-title="Randomize answer choices for multiple choice questions">
                                        <i class="fas fa-shuffle"></i>
                                        <span>Shuffle choices</span>
                                    </label>
                                </div>
                                
                                <!-- Row 2 -->
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="enableBacktrackingCreate">
                                    <label class="btn btn-outline-primary quiz-option-btn" for="enableBacktrackingCreate"
                                           data-bs-toggle="tooltip" data-bs-title="Allow going back to previous questions during the quiz">
                                        <i class="fas fa-arrow-left"></i>
                                        <span>Backtracking</span>
                                    </label>
                                </div>
                                
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="instantCheckCreate" checked>
                                    <label class="btn btn-outline-warning quiz-option-btn" for="instantCheckCreate"
                                           data-bs-toggle="tooltip" data-bs-title="Show correct answer immediately after answering each question">
                                        <i class="fas fa-bolt"></i>
                                        <span>Instant check</span>
                                    </label>
                                </div>
                                
                                <!-- Row 3 -->
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="focusModeCreate">
                                    <label class="btn btn-outline-info quiz-option-btn" for="focusModeCreate"
                                           data-bs-toggle="tooltip" data-bs-title="Hide distracting elements for better concentration">
                                        <i class="fas fa-eye"></i>
                                        <span>Focus mode</span>
                                    </label>
                                </div>
                                
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="showHintsCreate">
                                    <label class="btn btn-outline-secondary quiz-option-btn" for="showHintsCreate"
                                           data-bs-toggle="tooltip" data-bs-title="Display helpful hints when you're stuck on a question">
                                        <i class="fas fa-lightbulb"></i>
                                        <span>Show hints</span>
                                    </label>
                                </div>
                                
                                <!-- Row 4 -->
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="caseSensitiveCreate">
                                    <label class="btn btn-outline-danger quiz-option-btn" for="caseSensitiveCreate"
                                           data-bs-toggle="tooltip" data-bs-title="Require exact capitalization for text answers">
                                        <i class="fas fa-font"></i>
                                        <span>Case sensitive</span>
                                    </label>
                                </div>
                                
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="autoAdvanceCreate">
                                    <label class="btn btn-outline-success quiz-option-btn" for="autoAdvanceCreate"
                                           data-bs-toggle="tooltip" data-bs-title="Automatically move to the next question after answering correctly">
                                        <i class="fas fa-forward"></i>
                                        <span>Auto advance</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Terms Section -->
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0 fw-semibold">Terms and Definitions</h6>
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="addTermBtn">
                                    <i class="fas fa-plus me-1"></i>Add Term
                                </button>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="fas fa-file-import me-1"></i>Import
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" id="importTextBtn"><i class="fas fa-keyboard me-2"></i>Paste Text</a></li>
                                        <li><a class="dropdown-item" href="#" id="importFileBtn"><i class="fas fa-file-alt me-2"></i>Upload File</a></li>
                                    </ul>
                                </div>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="clearAllTermsBtn">
                                    <i class="fas fa-trash me-1"></i>Clear All
                                </button>
                            </div>
                        </div>

                        <!-- Terms Container -->
                        <div id="termsContainer" class="terms-container">
                            <!-- Terms will be added here dynamically -->
                        </div>

                        <!-- Add First Term Button (shown when empty) -->
                        <div id="emptyTermsState" class="text-center py-5 border rounded-3 bg-light">
                            <i class="fas fa-plus-circle fa-2x text-muted mb-3"></i>
                            <h6 class="text-muted mb-2">No terms yet</h6>
                            <p class="text-muted mb-3">Add your first term and definition to get started</p>
                            <button type="button" class="btn btn-primary" onclick="addNewTerm()">
                                <i class="fas fa-plus me-2"></i>Add Your First Term
                            </button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <div class="w-100 d-flex justify-content-between align-items-center">
                        <div class="text-muted">
                            <small><span id="termCount">0</span> terms added</small>
                        </div>
                        <div>
                            <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" id="saveSetBtn">
                                <i class="fas fa-save me-2"></i>Save Set
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Import Terms Modal -->
    <div class="modal fade" id="importTermsModal" tabindex="-1" aria-labelledby="importTermsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importTermsModalLabel">Import Terms</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Import Method</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="importMethod" id="importText" value="text" checked>
                            <label class="btn btn-outline-primary" for="importText">
                                <i class="fas fa-keyboard me-2"></i>Paste Text
                            </label>
                            <input type="radio" class="btn-check" name="importMethod" id="importFile" value="file">
                            <label class="btn btn-outline-primary" for="importFile">
                                <i class="fas fa-file-upload me-2"></i>Upload File
                            </label>
                        </div>
                    </div>

                    <!-- Text Import -->
                    <div id="textImportSection">
                        <div class="mb-3">
                            <label for="importTextarea" class="form-label fw-semibold">Paste your terms here</label>
                            <textarea class="form-control" id="importTextarea" rows="8" placeholder="Enter terms in one of these formats:&#10;&#10;Format 1 (Tab separated):&#10;Term 1	Definition 1&#10;Term 2	Definition 2&#10;&#10;Format 2 (Line by line):&#10;Term 1&#10;Definition 1&#10;Term 2&#10;Definition 2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Separator</label>
                            <select class="form-select" id="importSeparator">
                                <option value="tab">Tab separated</option>
                                <option value="comma">Comma separated</option>
                                <option value="semicolon">Semicolon separated</option>
                                <option value="line">Line by line (alternating)</option>
                            </select>
                        </div>
                    </div>

                    <!-- File Import -->
                    <div id="fileImportSection" class="d-none">
                        <div class="mb-3">
                            <label for="importFile" class="form-label fw-semibold">Choose file</label>
                            <input type="file" class="form-control" id="importFileInput" accept=".txt,.csv,.tsv">
                            <div class="form-text">Supported formats: TXT, CSV, TSV</div>
                        </div>
                    </div>

                    <!-- Preview -->
                    <div id="importPreview" class="d-none">
                        <h6 class="fw-semibold mb-2">Preview</h6>
                        <div class="border rounded p-3 bg-light" style="max-height: 200px; overflow-y: auto;">
                            <div id="importPreviewContent"></div>
                        </div>
                        <div class="mt-2">
                            <small class="text-muted">Found <span id="previewCount">0</span> terms</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-outline-primary" id="previewImportBtn">Preview</button>
                    <button type="button" class="btn btn-primary d-none" id="confirmImportBtn">Import Terms</button>
                </div>
            </div>
        </div>
    </div>

    <!-- File Import Modal -->
    <div class="modal fade" id="fileImportModal" tabindex="-1" aria-labelledby="fileImportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="fileImportModalLabel">Import from File</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="fileInput" class="form-label fw-semibold">Choose file</label>
                        <input type="file" class="form-control" id="fileInput" accept=".txt,.csv,.tsv,.pdf,.doc,.docx,.rtf,.md">
                        <div class="form-text">
                            <strong>Supported formats:</strong> TXT, CSV, TSV, PDF, DOC, DOCX, RTF, MD<br>
                            <small class="text-muted">Video and audio files are not supported</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Processing Method</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="processingMethod" id="autoProcess" value="auto" checked>
                            <label class="form-check-label" for="autoProcess">
                                <strong>Auto-detect</strong> - Automatically find terms and definitions
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="processingMethod" id="structuredProcess" value="structured">
                            <label class="form-check-label" for="structuredProcess">
                                <strong>Structured format</strong> - Parse CSV/TSV with separators
                            </label>
                        </div>
                    </div>

                    <div id="separatorOptions" class="mb-3 d-none">
                        <label class="form-label fw-semibold">Separator</label>
                        <select class="form-select" id="fileSeparator">
                            <option value="tab">Tab separated</option>
                            <option value="comma">Comma separated</option>
                            <option value="semicolon">Semicolon separated</option>
                            <option value="pipe">Pipe separated (|)</option>
                        </select>
                    </div>

                    <!-- Upload Progress -->
                    <div id="fileUploadProgress" class="d-none">
                        <div class="d-flex align-items-center mb-2">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                            <span>Processing file...</span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                        </div>
                    </div>

                    <!-- File Preview -->
                    <div id="filePreview" class="d-none">
                        <h6 class="fw-semibold mb-2">Extracted Terms</h6>
                        <div class="border rounded p-3 bg-light" style="max-height: 300px; overflow-y: auto;">
                            <div id="filePreviewContent"></div>
                        </div>
                        <div class="mt-2">
                            <small class="text-muted">Found <span id="filePreviewCount">0</span> terms</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-outline-primary" id="processFileBtn">Process File</button>
                    <button type="button" class="btn btn-primary d-none" id="confirmFileImportBtn">Import Terms</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Practice Set Settings Modal -->
    <div class="modal fade" id="practiceSettingsModal" tabindex="-1" aria-labelledby="practiceSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="practiceSettingsModalLabel">Practice Settings</h5>
                        <p class="text-muted mb-0">Customize how you want to study this set</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <!-- Study Mode -->
                        <div class="col-12">
                            <h6 class="fw-semibold mb-3">Study Mode</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="card study-mode-card" data-mode="flashcards">
                                        <div class="card-body text-center">
                                            <i class="fas fa-clone fa-2x text-primary mb-2"></i>
                                            <h6 class="mb-1">Flashcards</h6>
                                            <small class="text-muted">Flip through cards</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card study-mode-card" data-mode="learn">
                                        <div class="card-body text-center">
                                            <i class="fas fa-brain fa-2x text-success mb-2"></i>
                                            <h6 class="mb-1">Learn</h6>
                                            <small class="text-muted">Adaptive practice</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card study-mode-card" data-mode="test">
                                        <div class="card-body text-center">
                                            <i class="fas fa-clipboard-check fa-2x text-warning mb-2"></i>
                                            <h6 class="mb-1">Test</h6>
                                            <small class="text-muted">Quiz yourself</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Settings -->
                        <div class="col-md-6">
                            <h6 class="fw-semibold mb-3">Question Settings</h6>
                            <div class="mb-3">
                                <label for="questionCount" class="form-label">Number of Questions</label>
                                <select class="form-select" id="questionCount">
                                    <option value="all">All terms</option>
                                    <option value="5">5 questions</option>
                                    <option value="10">10 questions</option>
                                    <option value="15">15 questions</option>
                                    <option value="20">20 questions</option>
                                    <option value="25">25 questions</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="questionOrder" class="form-label">Question Order</label>
                                <select class="form-select" id="questionOrder">
                                    <option value="random">Random</option>
                                    <option value="original">Original order</option>
                                    <option value="alphabetical">Alphabetical</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h6 class="fw-semibold mb-3">Time Settings</h6>
                            <div class="mb-3">
                                <label class="form-label">Time Limit Type</label>
                                <div class="btn-group w-100" role="group" aria-label="Time limit type">
                                    <input type="radio" class="btn-check" name="timeLimitType" id="noTimeLimit" value="none" checked>
                                    <label class="btn btn-outline-secondary" for="noTimeLimit">No Limit</label>
                                    
                                    <input type="radio" class="btn-check" name="timeLimitType" id="perQuestionLimit" value="per_question">
                                    <label class="btn btn-outline-secondary" for="perQuestionLimit">Per Question</label>
                                    
                                    <input type="radio" class="btn-check" name="timeLimitType" id="totalTimeLimit" value="total">
                                    <label class="btn btn-outline-secondary" for="totalTimeLimit">Total Time</label>
                                </div>
                            </div>
                            
                            <div class="mb-3" id="timeLimitValues" style="display: none;">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label for="totalTimeValue" class="form-label small">Total Time (min)</label>
                                        <input type="number" class="form-control" id="totalTimeValue" min="1" max="7200" value="30" placeholder="30">
                                    </div>
                                    <div class="col-6">
                                        <label for="perQuestionValue" class="form-label small">Per Question (sec)</label>
                                        <input type="number" class="form-control" id="perQuestionValue" min="5" max="600" value="60" placeholder="60">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="showTimer" checked>
                                <label class="form-check-label" for="showTimer">
                                    Show timer during practice
                                </label>
                            </div>
                        </div>

                        <!-- Options -->
                        <div class="col-12">
                            <h6 class="fw-semibold mb-3">Options</h6>
                            <div class="quiz-options-grid">
                                <!-- Row 1 -->
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="shuffleQuestions" checked>
                                    <label class="btn btn-outline-success quiz-option-btn" for="shuffleQuestions"
                                           data-bs-toggle="tooltip" data-bs-title="Randomize the order of questions each time you practice">
                                        <i class="fas fa-random"></i>
                                        <span>Shuffle questions</span>
                                    </label>
                                </div>
                                
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="shuffleChoices" checked>
                                    <label class="btn btn-outline-success quiz-option-btn" for="shuffleChoices"
                                           data-bs-toggle="tooltip" data-bs-title="Randomize answer choices for multiple choice questions">
                                        <i class="fas fa-shuffle"></i>
                                        <span>Shuffle choices</span>
                                    </label>
                                </div>
                                
                                <!-- Row 2 -->
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="enableBacktracking">
                                    <label class="btn btn-outline-primary quiz-option-btn" for="enableBacktracking"
                                           data-bs-toggle="tooltip" data-bs-title="Allow going back to previous questions during the quiz">
                                        <i class="fas fa-arrow-left"></i>
                                        <span>Backtracking</span>
                                    </label>
                                </div>
                                
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="instantCheck" checked>
                                    <label class="btn btn-outline-warning quiz-option-btn" for="instantCheck"
                                           data-bs-toggle="tooltip" data-bs-title="Show correct answer immediately after answering each question">
                                        <i class="fas fa-bolt"></i>
                                        <span>Instant check</span>
                                    </label>
                                </div>
                                
                                <!-- Row 3 -->
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="focusMode">
                                    <label class="btn btn-outline-info quiz-option-btn" for="focusMode"
                                           data-bs-toggle="tooltip" data-bs-title="Hide distracting elements for better concentration">
                                        <i class="fas fa-eye"></i>
                                        <span>Focus mode</span>
                                    </label>
                                </div>
                                
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="showHints">
                                    <label class="btn btn-outline-secondary quiz-option-btn" for="showHints"
                                           data-bs-toggle="tooltip" data-bs-title="Display helpful hints when you're stuck on a question">
                                        <i class="fas fa-lightbulb"></i>
                                        <span>Show hints</span>
                                    </label>
                                </div>
                                
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="reverseCards">
                                    <label class="btn btn-outline-purple quiz-option-btn" for="reverseCards"
                                           data-bs-toggle="tooltip" data-bs-title="Show definition first, then term (Definition → Term format)">
                                        <i class="fas fa-exchange-alt"></i>
                                        <span>Reverse cards</span>
                                    </label>
                                </div>
                                
                                <!-- Row 4 -->
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="caseSensitive">
                                    <label class="btn btn-outline-danger quiz-option-btn" for="caseSensitive"
                                           data-bs-toggle="tooltip" data-bs-title="Require exact capitalization for text answers">
                                        <i class="fas fa-font"></i>
                                        <span>Case sensitive</span>
                                    </label>
                                </div>
                                
                                <div class="option-item">
                                    <input type="checkbox" class="btn-check" id="autoAdvance">
                                    <label class="btn btn-outline-success quiz-option-btn" for="autoAdvance"
                                           data-bs-toggle="tooltip" data-bs-title="Automatically move to the next question after answering correctly">
                                        <i class="fas fa-forward"></i>
                                        <span>Auto advance</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="startPracticeBtn">
                        <i class="fas fa-play me-2"></i>Start Practice
                    </button>
                </div>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('heroPracticeBtn');
  if (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      try { if (window.setActiveChip) window.setActiveChip('practice'); } catch (_) {}
      try { if (window.togglePractice) window.togglePractice(true); } catch (_) {}
      var el = document.getElementById('practiceContainer');
      if (el && el.classList.contains('d-none')) {
        // in case UI hasn't toggled yet, wait a tick then scroll
        setTimeout(function(){ el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
      } else if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  }

  // Ensure All tab shows Practice Sets below the grid
  function showPracticeInAllTab(categoryName, activeType) {
    try {
      var containerId = 'practiceCategoryResultsMain';
      var mount = document.getElementById(containerId);
      if (!mount) return;
      var typeFromArgs = (typeof activeType === 'string' ? activeType : null);
      var storedType = (localStorage.getItem('resources.type') || '').toLowerCase();
      var queryType = (new URLSearchParams(location.search).get('tab') || '').toLowerCase();
      var effectiveType = (typeFromArgs && typeFromArgs.length ? typeFromArgs : (queryType || storedType));
      var isAllTab = (effectiveType === '' || effectiveType === 'all');

      if (!isAllTab) {
        mount.classList.add('d-none');
        mount.classList.remove('pt-2');
        mount.innerHTML = '';
        return;
      }

      var cat = (categoryName || window.getSelectedCategory?.() || 'All');
      if (typeof window.renderPracticeSetsForCategory === 'function') {
        window.renderPracticeSetsForCategory(cat || 'All', containerId);
      }
      mount.classList.remove('d-none');
      mount.classList.add('pt-2');
    } catch(_) {}
  }

  // Initial render for All tab (respects current active type)
  showPracticeInAllTab('All', (localStorage.getItem('resources.type') || (new URLSearchParams(location.search).get('tab')||'')).toLowerCase());

  // Re-render after category/filter/grid updates
  document.addEventListener('resources:categoryChanged', function(e){
    var currentType = (localStorage.getItem('resources.type') || (new URLSearchParams(location.search).get('tab')||'')).toLowerCase();
    showPracticeInAllTab(e.detail?.category || 'All', currentType);
  });
  // Practice sets reloaded asynchronously after miniRefresh; update All section once data arrives
  document.addEventListener('practice:setsUpdated', function(e){
    var currentType = (localStorage.getItem('resources.type') || (new URLSearchParams(location.search).get('tab')||'')).toLowerCase();
    showPracticeInAllTab(e.detail?.category || 'All', currentType);
  });
  // Fallback: observe grid changes and re-render
  var resGrid = document.getElementById('resourcesGrid');
  if (resGrid && window.MutationObserver) {
    var obs = new MutationObserver(function(m){
      if (m.some(function(x){ return x.type==='childList'; })) {
        var currentType = (localStorage.getItem('resources.type') || (new URLSearchParams(location.search).get('tab')||'')).toLowerCase();
        showPracticeInAllTab(window.getSelectedCategory?.()||'All', currentType);
      }
    });
    obs.observe(resGrid, { childList: true, subtree: true });
  }

  // Practice tab should list sets when activated (e.g., via chips)
  document.addEventListener('resources:practiceActivated', function(){
    try { if (window.renderPracticeSets) window.renderPracticeSets(); } catch(_) {}
  });

  // Universal tab refresh: on every tab change, trigger a mini refresh
  document.addEventListener('resources:typeChanged', function(e){
    var newType = (e && e.detail && e.detail.type) ? String(e.detail.type).toLowerCase() : 'all';
    var refreshPromise;
    try {
      if (typeof window.miniRefresh === 'function') {
        refreshPromise = window.miniRefresh(newType);
      }
    } catch(_) {}

    var finalize = function(){
      try { showPracticeInAllTab(window.getSelectedCategory?.() || 'All', newType); } catch(_) {}
    };

    if (refreshPromise && typeof refreshPromise.then === 'function') {
      refreshPromise.then(finalize).catch(finalize);
    } else {
      setTimeout(finalize, 100);
    }
  });

  // Enhanced modal opener for create new set (V2)
  var createBtn = document.getElementById('createNewSetBtn');
  if (createBtn && window.PracticeModalV2) {
    createBtn.addEventListener('click', function(){
      window.PracticeModalV2.open('create');
    });
  }
  
  // Global function to open edit modal
  window.openEditPracticeSetModal = function(setData) {
    if (window.PracticeModalV2) {
      window.PracticeModalV2.open('edit', setData);
    }
  };
});
</script>

<script>
(() => {
  /* ----------  Styling helpers  ---------- */
  const badge = (txt, bg = '#2d8cf0') =>
    `%c ${txt} %c`;
  const badgeCss = (bg) => `background:${bg};color:#fff;border-radius:4px;padding:2px 6px;`;
  const ok =    badgeCss('#28a745');
  const warn =  badgeCss('#ffc107');
  const err =   badgeCss('#dc3545');
  const info =  badgeCss('#17a2b8');

  /* ----------  fetch() interceptor  ---------- */
  const origFetch = window.fetch;
  window.fetch = async function(...args){
    const [input, init={}] = args;
    const url   = (typeof input === 'string') ? input : input.url;
    const meth  = (init.method || 'GET').toUpperCase();
    const start = performance.now();
    try{
      const res  = await origFetch.apply(this, args);
      const dur  = (performance.now() - start).toFixed(0);
      const okBadge   = res.status < 300 ? ok : (res.status < 400 ? warn : err);
      console.log(
        badge(meth, '#6c757d') + badge(res.status, okBadge) + badge(`${dur} ms`, info),
        badgeCss('#6c757d'), '', okBadge, '', info, '',
        url
      );
      // Clone only first 500 chars to avoid spamming
      const clone = res.clone();
      let preview = '';
      try{
        const text = await clone.text();
        preview = text.slice(0, 500);
      }catch{}
      if (preview) console.debug(`↳ preview:`, preview);
      // expose globally
      window.dbg = window.dbg || {};
      window.dbg.lastFetch = {url, res, preview};
      return res;
    }catch(e){
      console.error(badge(meth,'#6c757d')+badge('FETCH ERROR',err), badgeCss('#6c757d'),'',
                   err,'', url, e);
      throw e;
    }
  };

  /* ----------  XMLHttpRequest interceptor  ---------- */
  const OXHR = window.XMLHttpRequest;
  function XHR(){
    const xhr = new OXHR();
    const open = xhr.open;
    xhr.open = function(method, url, ...rest){
      this.__dbg = {method, url, start: performance.now()};
      return open.apply(this, [method, url, ...rest]);
    };
    xhr.addEventListener('loadend', function(){
      const d = this.__dbg;
      if(!d) return;
      const dur = (performance.now() - d.start).toFixed(0);
      const okBadge   = this.status < 300 ? ok : (this.status < 400 ? warn : err);
      console.log(
        badge(d.method,'#6c757d')+badge(this.status, okBadge)+badge(`${dur} ms`, info),
        badgeCss('#6c757d'), '', okBadge, '', info, '',
        d.url
      );
      window.dbg = window.dbg || {};
      window.dbg.lastXHR = this;
    });
    return xhr;
  }
  window.XMLHttpRequest = XHR;

  /* ----------  Global error / promise rejection  ---------- */
  window.addEventListener('error',  (e)=>console.error('🛑 Uncaught Error:', e.message, e.error));
  window.addEventListener('unhandledrejection', (e)=>console.error('🛑 Unhandled Promise:', e.reason));

  console.info('%c[Debug] network & error interceptor active', 'color:#17a2b8');
})();
</script>

<!-- Global AI Chatbot -->
<?php include $basePath . '/chatbot.php'; ?>
</body>
</html>
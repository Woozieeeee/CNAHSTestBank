<?php
/**
 * Hero Header Component
 * 
 * A reusable hero header component for admin pages
 * 
 * Usage:
 * $heroConfig = [
 *     'icon' => 'fa-tachometer-alt',
 *     'title' => 'Dashboard',
 *     'subtitle' => 'Welcome back! Here\'s what\'s happening in your portal.',
 *     'buttons' => [
 *         [
 *             'type' => 'outline-primary',
 *             'icon' => 'fa-sync-alt',
 *             'text' => 'Refresh',
 *             'onclick' => 'location.reload()'
 *         ],
 *         [
 *             'type' => 'primary',
 *             'icon' => 'fa-plus',
 *             'text' => 'Create New',
 *             'onclick' => 'openCreateModal()'
 *         ]
 *     ]
 * ];
 * include 'hero-header.php';
 */

// Default configuration
$defaultConfig = [
    'icon' => 'fa-home',
    'title' => 'Page Title',
    'subtitle' => 'Page description',
    'buttons' => []
];

// Merge with provided config
$config = array_merge($defaultConfig, $heroConfig ?? []);
?>

<!-- Hero Header -->
<div class="hero-header">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div class="flex-grow-1">
            <div class="d-flex align-items-center gap-3 mb-2">
                <div class="hero-icon">
                    <i class="fas <?php echo htmlspecialchars($config['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                </div>
                <div>
                    <h1 class="hero-title mb-0"><?php echo htmlspecialchars($config['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="hero-subtitle mb-0"><?php echo htmlspecialchars($config['subtitle'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
        </div>
        <?php if (!empty($config['buttons'])): ?>
        <div class="d-flex gap-2 flex-wrap">
            <?php foreach ($config['buttons'] as $button): ?>
                <button 
                    class="btn btn-<?php echo htmlspecialchars($button['type'] ?? 'primary', ENT_QUOTES, 'UTF-8'); ?>"
                    <?php if (!empty($button['onclick'])): ?>
                        onclick="<?php echo htmlspecialchars($button['onclick'], ENT_QUOTES, 'UTF-8'); ?>"
                    <?php endif; ?>
                    <?php if (!empty($button['data-bs-toggle'])): ?>
                        data-bs-toggle="<?php echo htmlspecialchars($button['data-bs-toggle'], ENT_QUOTES, 'UTF-8'); ?>"
                    <?php endif; ?>
                    <?php if (!empty($button['data-bs-target'])): ?>
                        data-bs-target="<?php echo htmlspecialchars($button['data-bs-target'], ENT_QUOTES, 'UTF-8'); ?>"
                    <?php endif; ?>
                    <?php if (!empty($button['id'])): ?>
                        id="<?php echo htmlspecialchars($button['id'], ENT_QUOTES, 'UTF-8'); ?>"
                    <?php endif; ?>
                >
                    <?php if (!empty($button['icon'])): ?>
                        <i class="fas <?php echo htmlspecialchars($button['icon'], ENT_QUOTES, 'UTF-8'); ?> me-2"></i>
                    <?php endif; ?>
                    <?php echo htmlspecialchars($button['text'] ?? 'Button', ENT_QUOTES, 'UTF-8'); ?>
                </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

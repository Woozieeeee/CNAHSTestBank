<!-- Difficulty Badge Component -->
<style>
.difficulty-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
}

.difficulty-badge i {
    font-size: 0.9rem;
}

/* Easy - Green */
.difficulty-badge.difficulty-easy {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
}

.difficulty-badge.difficulty-easy:hover {
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
    transform: translateY(-1px);
}

/* Medium - Blue */
.difficulty-badge.difficulty-medium {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    color: white;
    box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
}

.difficulty-badge.difficulty-medium:hover {
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
    transform: translateY(-1px);
}

/* Hard - Orange */
.difficulty-badge.difficulty-hard {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: white;
    box-shadow: 0 2px 8px rgba(245, 158, 11, 0.3);
}

.difficulty-badge.difficulty-hard:hover {
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4);
    transform: translateY(-1px);
}

/* Expert - Red/Purple */
.difficulty-badge.difficulty-expert {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
    box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
}

.difficulty-badge.difficulty-expert:hover {
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
    transform: translateY(-1px);
}

/* Locked state */
.difficulty-badge.locked {
    background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
    color: white;
    opacity: 0.7;
    box-shadow: 0 2px 8px rgba(107, 114, 128, 0.3);
}

/* Small variant */
.difficulty-badge.badge-sm {
    padding: 4px 10px;
    font-size: 0.75rem;
}

/* Large variant */
.difficulty-badge.badge-lg {
    padding: 8px 16px;
    font-size: 1rem;
}
</style>

<?php
/**
 * Render difficulty badge
 * @param string $difficulty - easy|medium|hard|expert
 * @param bool $locked - whether the level is locked
 * @param string $size - sm|md|lg
 */
function renderDifficultyBadge($difficulty, $locked = false, $size = 'md') {
    $icons = [
        'easy' => 'fa-smile',
        'medium' => 'fa-meh',
        'hard' => 'fa-frown',
        'expert' => 'fa-fire'
    ];
    
    $labels = [
        'easy' => 'Easy',
        'medium' => 'Medium',
        'hard' => 'Hard',
        'expert' => 'Expert'
    ];
    
    $icon = $icons[$difficulty] ?? 'fa-question';
    $label = $labels[$difficulty] ?? 'Unknown';
    $sizeClass = $size !== 'md' ? "badge-{$size}" : '';
    $lockedClass = $locked ? 'locked' : '';
    $lockIcon = $locked ? '<i class="fas fa-lock me-1"></i>' : '';
    
    echo "<span class='difficulty-badge difficulty-{$difficulty} {$sizeClass} {$lockedClass}'>";
    echo $lockIcon;
    echo "<i class='fas {$icon}'></i>";
    echo "<span>{$label}</span>";
    echo "</span>";
}
?>

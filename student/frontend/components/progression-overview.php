<!-- Progression Overview Widget -->
<style>
.progression-overview {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 20px;
    color: white;
    margin-bottom: 20px;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

.progression-overview h5 {
    color: white;
    margin-bottom: 15px;
    font-weight: 600;
}

.progression-levels {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.progression-level {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border-radius: 8px;
    padding: 15px;
    border: 2px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.progression-level:hover {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.4);
    transform: translateY(-2px);
}

.progression-level.locked {
    opacity: 0.6;
    cursor: not-allowed;
}

.progression-level.locked:hover {
    transform: none;
}

.progression-level-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.progression-level-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    font-size: 0.95rem;
}

.progression-level-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.2);
}

.progression-level-status {
    font-size: 1.2rem;
}

.progression-level-progress {
    margin-top: 10px;
}

.progression-level-progress .progress {
    height: 8px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 4px;
    overflow: hidden;
}

.progression-level-progress .progress-bar {
    background: linear-gradient(90deg, #10b981 0%, #059669 100%);
    transition: width 0.3s ease;
}

.progression-level-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 8px;
    font-size: 0.85rem;
}

.progression-level-message {
    font-size: 0.8rem;
    margin-top: 8px;
    opacity: 0.9;
}
</style>

<div class="progression-overview" id="progression-overview" style="display: none;">
    <h5><i class="fas fa-chart-line me-2"></i>Your Progression Journey</h5>
    <div class="progression-levels" id="progression-levels-container">
        <!-- Levels will be populated by JavaScript -->
    </div>
</div>

<script>
// Render progression overview
function renderProgressionOverview(overview) {
    if (!overview) return;
    
    const container = document.getElementById('progression-levels-container');
    const widget = document.getElementById('progression-overview');
    
    if (!container || !widget) return;
    
    const levels = ['easy', 'medium', 'hard', 'expert'];
    const icons = {
        'easy': 'fa-smile',
        'medium': 'fa-meh',
        'hard': 'fa-frown',
        'expert': 'fa-fire'
    };
    
    const colors = {
        'easy': '#10b981',
        'medium': '#3b82f6',
        'hard': '#f59e0b',
        'expert': '#ef4444'
    };
    
    let html = '';
    
    levels.forEach(level => {
        const data = overview[level];
        if (!data) return;
        
        const isLocked = !data.unlocked;
        const isCompleted = data.status === 'completed';
        const progress = data.current_pass_rate || 0;
        const required = data.required_pass_rate || 0;
        const statusIcon = isLocked ? 'fa-lock' : (isCompleted ? 'fa-check-circle' : 'fa-hourglass-half');
        const statusColor = isLocked ? '#6b7280' : (isCompleted ? '#10b981' : '#f59e0b');
        
        html += `
            <div class="progression-level ${isLocked ? 'locked' : ''}">
                <div class="progression-level-header">
                    <div class="progression-level-title">
                        <div class="progression-level-icon">
                            <i class="fas ${icons[level]}"></i>
                        </div>
                        <span>${level.charAt(0).toUpperCase() + level.slice(1)}</span>
                    </div>
                    <div class="progression-level-status">
                        <i class="fas ${statusIcon}" style="color: ${statusColor}"></i>
                    </div>
                </div>
                <div class="progression-level-progress">
                    <div class="progress">
                        <div class="progress-bar" role="progressbar" 
                             style="width: ${progress}%; background: linear-gradient(90deg, ${colors[level]}, ${colors[level]}dd);"
                             aria-valuenow="${progress}" aria-valuemin="0" aria-valuemax="100">
                        </div>
                    </div>
                    <div class="progression-level-info">
                        <span>${progress.toFixed(1)}%</span>
                        <span>Required: ${required}%</span>
                    </div>
                </div>
                <div class="progression-level-message">
                    ${data.message || ''}
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    widget.style.display = 'block';
}

// Update progression overview when data loads
if (typeof loadProgressionData !== 'undefined') {
    const originalLoadProgressionData = loadProgressionData;
    loadProgressionData = async function() {
        await originalLoadProgressionData();
        if (state.progressionOverview) {
            renderProgressionOverview(state.progressionOverview);
        }
    };
}
</script>

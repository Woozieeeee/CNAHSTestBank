<!-- Enhanced Multi-Step Exam Creation Modal -->
<style>
.exam-steps-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.exam-step {
    position: relative;
    cursor: pointer;
    transition: all 0.3s;
}

#modal-create-exam .daterangepicker .calendar-time select {
    color: #111;
    background-color: #fff;
    border: 1px solid #ced4da;
    border-radius: 6px;
}

#modal-create-exam .daterangepicker .calendar-time select option {
    color: #111;
}

#modal-create-exam .daterangepicker .applyBtn {
    background-color: #198754;
    border-color: #157347;
    color: #fff;
}

#modal-create-exam .daterangepicker .applyBtn:hover {
    background-color: #157347;
}

#modal-create-exam .daterangepicker .cancelBtn {
    color: #198754;
}

.selected-question-editing {
    border-left: 4px solid #198754;
    background-color: #e8f5e9;
}

/* Disabled button styling */
#btn-prev-step.disabled,
#btn-prev-step:disabled {
    opacity: 0.5;
    cursor: not-allowed !important;
}

.exam-step .step-icon {
    width: 50px;
    height: 50px;
    margin: 0 auto 10px;
    border-radius: 50%;
    background: #dee2e6;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: #6c757d;
    transition: all 0.3s;
}

.exam-step.active .step-icon {
    background: linear-gradient(135deg, #198754, #20c997);
    color: white;
    transform: scale(1.1);
}

.exam-step.completed .step-icon {
    background: #198754;
    color: white;
}

.exam-step .step-label {
    font-size: 13px;
    font-weight: 500;
    color: #6c757d;
}

.exam-step.active .step-label {
    color: #198754;
    font-weight: 600;
}

.exam-step.completed .step-label {
    color: #198754;
}

.form-label.required::after {
    content: " *";
    color: #dc3545;
}

.exam-step-content {
    min-height: 400px;
}

.feature-badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    margin: 0.25rem;
    border-radius: 20px;
    font-size: 0.875rem;
    background: #e7f3ff;
    color: #0066cc;
}

.security-badge {
    background: #fff3cd;
    color: #856404;
}

/* Extend Create/Edit Exam modal width by ~500px on large screens */
@media (min-width: 1200px) {
    #modal-create-exam .modal-dialog {
        max-width: 1680px;
    }
}
</style>

<!-- Enhanced Create/Edit Exam Modal -->
<div class="modal fade" id="modal-create-exam" tabindex="-1" aria-labelledby="modal-create-exam-label" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
         <div class="modal-header" style="background: linear-gradient(135deg, #198754, #20c997); color: white;">
                <div class="d-flex align-items-center gap-3">
                    <h5 class="modal-title mb-1" id="modal-create-exam-label">
                        <i class="fas fa-plus-circle me-2" id="modal-title-icon"></i><span id="modal-title-text">Create New Exam</span>
                    </h5>
                    <small class="opacity-75" id="modal-subtitle">Fill in the details below to create your exam</small>
                </div>
                <div class="d-flex align-items-center gap-2"></div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-0">
                <!-- Progress Steps -->
                <div class="exam-steps-header border-bottom">
                    <div class="container-fluid py-3">
                        <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-5 g-3">
                            <div class="col text-center exam-step active" data-step="1">
                                <div class="step-icon"><i class="fas fa-question-circle"></i></div>
                                <div class="step-label">Questions</div>
                            </div>
                            <div class="col text-center exam-step" data-step="2">
                                <div class="step-icon"><i class="fas fa-cog"></i></div>
                                <div class="step-label">Settings</div>
                            </div>
                            <div class="col text-center exam-step" data-step="3">
                                <div class="step-icon"><i class="fas fa-shield-alt"></i></div>
                                <div class="step-label">Security</div>
                            </div>
                            <div class="col text-center exam-step" data-step="4">
                                <div class="step-icon"><i class="fas fa-info-circle"></i></div>
                                <div class="step-label">Basic Info</div>
                            </div>
                            <div class="col text-center exam-step" data-step="5">
                                <div class="step-icon"><i class="fas fa-check-circle"></i></div>
                                <div class="step-label">Review</div>
                            </div>
                        </div>
                    </div>
                </div>

                <form id="create-exam-form" class="p-4">
                    <!-- Step 4: Basic Information -->
                    <div class="exam-step-content d-none" data-step="4">
                        <h6 class="text-primary mb-3"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="exam-title" class="form-label required">Exam Title</label>
                                <input type="text" class="form-control form-control-lg" id="exam-title" 
                                       placeholder="e.g., Midterm Exam - Biology 101" 
                                       maxlength="255" required>
                                <div class="form-text">
                                    <span id="title-counter">0</span>/255 characters
                                </div>
                                <div class="invalid-feedback">Please enter an exam title (3-255 characters)</div>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="exam-code" class="form-label">Exam Code</label>
                                <input type="text" class="form-control" id="exam-code" 
                                       placeholder="AUTO" readonly>
                                <div class="form-text">Auto-generated</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="exam-section" class="form-label required">Section</label>
                                <select class="form-select" id="exam-section" required disabled>
                                    <option value="">Select Section</option>
                                </select>
                                <div class="form-text">Your assigned section (locked)</div>
                                <div class="invalid-feedback">Please select a section</div>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="exam-difficulty" class="form-label required">Difficulty</label>
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary w-100 text-start difficulty-btn" type="button" id="exam-difficulty-btn" data-bs-toggle="dropdown" aria-expanded="false">
                                        <span id="difficulty-display" style="font-weight: 500;">Select Difficulty</span>
                                        <i class="fas fa-chevron-down float-end"></i>
                                    </button>
                                    <ul class="dropdown-menu w-100" aria-labelledby="exam-difficulty-btn">
                                        <li><a class="dropdown-item difficulty-option" href="#" data-value="easy" onclick="setDifficulty(event, 'easy', 'Easy')"><i class="fas fa-smile me-2" style="color: #28a745;"></i><strong>Easy</strong></a></li>
                                        <li><a class="dropdown-item difficulty-option" href="#" data-value="medium" onclick="setDifficulty(event, 'medium', 'Medium')"><i class="fas fa-meh me-2" style="color: #0d6efd;"></i><strong>Medium</strong></a></li>
                                        <li><a class="dropdown-item difficulty-option" href="#" data-value="hard" onclick="setDifficulty(event, 'hard', 'Hard')"><i class="fas fa-fire me-2" style="color: #d97706;"></i><strong>Hard</strong></a></li>
                                        <li><a class="dropdown-item difficulty-option" href="#" data-value="expert" onclick="setDifficulty(event, 'expert', 'Expert')"><i class="fas fa-bolt me-2" style="color: #dc3545;"></i><strong>Expert</strong></a></li>
                                    </ul>
                                </div>
                                <input type="hidden" id="exam-difficulty" data-difficulty-value="">
                                <div class="invalid-feedback" id="difficulty-error" style="display: none;">Please select a difficulty level</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="required-pass-rate" class="form-label required">Required Pass Rate (%)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="required-pass-rate" 
                                           placeholder="70" min="0" max="100" value="70" required>
                                    <span class="input-group-text">%</span>
                                </div>
                                <div class="form-text">Class-wide pass rate needed to unlock next level</div>
                                <div class="invalid-feedback">Pass rate must be 0-100%</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="exam-description" class="form-label">Description</label>
                            <textarea class="form-control" id="exam-description" rows="3" 
                                      placeholder="Brief description of exam content" maxlength="1000"></textarea>
                            <div class="form-text">
                                <span id="description-counter">0</span>/1000 characters
                            </div>
                        </div>

                        <style>
                            .difficulty-btn {
                                transition: all 0.3s ease;
                                border-width: 2px;
                            }
                            .difficulty-btn:hover {
                                border-color: #198754;
                                background-color: #f8f9fa;
                            }
                            .difficulty-btn.is-valid {
                                border-color: #28a745;
                                background-color: #f0f9f0;
                                color: #155724;
                            }
                            .difficulty-btn.is-invalid {
                                border-color: #dc3545;
                                background-color: #f9f0f0;
                                color: #721c24;
                            }
                            .dropdown-menu {
                                max-height: 300px;
                                overflow-y: auto;
                                box-shadow: 0 2px 8px rgba(0,0,0,0.15);
                            }
                            .dropdown-menu .dropdown-item {
                                padding: 0.75rem 1rem;
                                cursor: pointer;
                                transition: all 0.2s ease;
                                border-left: 3px solid transparent;
                            }
                            .dropdown-menu .dropdown-item:hover {
                                background-color: #f8f9fa;
                                border-left-color: #198754;
                                padding-left: calc(1rem + 2px);
                            }
                            .dropdown-menu .dropdown-item:active {
                                background-color: #e9ecef;
                            }
                            .datetime-sticky-wrapper {
                                position: relative;
                                z-index: 1;
                            }
                            .datetime-card {
                                border-radius: 1rem;
                                border: 1px solid #e0e5f2;
                                box-shadow: 0 10px 30px rgba(25, 135, 84, 0.08);
                                background: #fff;
                                padding: 1.25rem;
                                position: sticky;
                                top: 0.75rem;
                            }
                            @media (max-width: 767.98px) {
                                .datetime-card {
                                    position: static;
                                    margin-bottom: 1rem;
                                }
                            }
                            .datetime-card h6 {
                                font-weight: 600;
                                color: #0f5132;
                            }
                            .time-preset-badges {
                                display: flex;
                                flex-wrap: wrap;
                                gap: 0.5rem;
                            }
                            .time-preset-badge {
                                border-radius: 999px;
                                padding: 0.35rem 0.85rem;
                                font-size: 0.875rem;
                                font-weight: 600;
                                border: 1px solid #e0e5f2;
                                color: #157347;
                                background: #e8f5e9;
                                cursor: pointer;
                                transition: all 0.15s ease;
                            }
                            .time-preset-badge:hover {
                                border-color: #198754;
                                color: #fff;
                                background: #198754;
                            }
                            .period-toggle {
                                border-width: 2px;
                                font-weight: 600;
                                min-width: 70px;
                            }
                            .datetime-input {
                                border-width: 2px;
                                border-color: #dfe3f3;
                                padding: 0.75rem 0.9rem;
                                font-weight: 600;
                            }
                            .datetime-meta {
                                font-size: 0.85rem;
                                color: #6f6c99;
                            }
                            .inline-calendar {
                                margin-top: 1rem;
                                border: 1px solid #eceffd;
                                border-radius: 1rem;
                                padding: 0.85rem;
                                background: #fdfdff;
                            }
                            .inline-calendar-header {
                                display: flex;
                                justify-content: space-between;
                                align-items: center;
                                margin-bottom: 0.5rem;
                            }
                            .inline-calendar-nav {
                                background: none;
                                border: 1px solid #dfe3f3;
                                border-radius: 999px;
                                width: 32px;
                                height: 32px;
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                color: #198754;
                                transition: all 0.2s ease;
                            }
                            .inline-calendar-nav:hover {
                                background: #198754;
                                color: #fff;
                            }
                            .inline-calendar-month {
                                font-weight: 600;
                                color: #0f5132;
                            }
                            .inline-calendar-weekdays,
                            .inline-calendar-grid {
                                display: grid;
                                grid-template-columns: repeat(7, 1fr);
                                gap: 0.35rem;
                                text-align: center;
                            }
                            .inline-calendar-weekdays span {
                                font-size: 0.75rem;
                                font-weight: 600;
                                color: #6c757d;
                                text-transform: uppercase;
                            }
                            .inline-calendar-day {
                                border: none;
                                background: #fff;
                                border-radius: 0.75rem;
                                padding: 0.35rem 0;
                                font-weight: 600;
                                color: #157347;
                                box-shadow: 0 2px 6px rgba(25, 135, 84, 0.08);
                                transition: all 0.15s ease;
                                position: relative;
                            }
                            .inline-calendar-day:hover:not(.disabled) {
                                background: #d1e7dd;
                                color: #0f5132;
                            }
                            .inline-calendar-day.is-today::after {
                                content: '';
                                position: absolute;
                                bottom: 6px;
                                left: 50%;
                                width: 6px;
                                height: 6px;
                                border-radius: 50%;
                                background: #ff9f43;
                                transform: translateX(-50%);
                            }
                            .inline-calendar-day.is-selected {
                                background: linear-gradient(135deg, #20c997, #198754);
                                color: #fff;
                                box-shadow: 0 8px 20px rgba(25, 135, 84, 0.35);
                            }
                            .inline-calendar-day.is-muted {
                                color: #b4b0cf;
                                box-shadow: none;
                            }
                            .inline-calendar-day.disabled {
                                opacity: 0.4;
                                cursor: not-allowed;
                                box-shadow: none;
                                background: #f5f5f9;
                            }
                        </style>
                        
                        <script>
                            // Initialize difficulty dropdown event listeners
                            document.addEventListener('DOMContentLoaded', function() {
                                const difficultyItems = document.querySelectorAll('.difficulty-option');
                                difficultyItems.forEach(item => {
                                    item.addEventListener('click', function(e) {
                                        e.preventDefault();
                                        e.stopPropagation();
                                        const value = this.getAttribute('data-value');
                                        const text = this.textContent.trim().split('\n')[0].trim();
                                        console.log('[DIFFICULTY INIT] Item clicked:', { value, text });
                                        if (window.setDifficulty) {
                                            window.setDifficulty(e, value, text);
                                        }
                                    });
                                });
                            });
                        </script>

                        <div class="row g-3 datetime-sticky-wrapper">
                            <div class="col-md-6">
                                <div class="datetime-card h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Start Date</h6>
                                        <span class="badge bg-light text-dark">Required</span>
                                    </div>
                                    <p class="text-muted small mb-3">Pick the day your exam opens. This card stays put while you review other details.</p>
                                    <input type="date" class="form-control datetime-input mb-2" id="exam-date-picker" aria-describedby="exam-date-help" style="position: relative; z-index: 3;">
                                    <div class="datetime-meta" id="exam-date-help">
                                        <i class="fas fa-info-circle me-1"></i>Minimum: today, automatically synced with the time picker.
                                    </div>
                                    <input type="hidden" id="exam-date" required>
                                    <div class="invalid-feedback">Please select a start date</div>
                                    <div class="inline-calendar" id="exam-inline-calendar">
                                        <div class="inline-calendar-header">
                                            <button type="button" class="inline-calendar-nav" id="exam-inline-calendar-prev" aria-label="Previous month">
                                                <i class="fas fa-chevron-left"></i>
                                            </button>
                                            <div class="inline-calendar-month" id="exam-inline-calendar-label" aria-live="polite">Loading…</div>
                                            <button type="button" class="inline-calendar-nav" id="exam-inline-calendar-next" aria-label="Next month">
                                                <i class="fas fa-chevron-right"></i>
                                            </button>
                                        </div>
                                        <div class="inline-calendar-weekdays">
                                            <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                                        </div>
                                        <div class="inline-calendar-grid" id="exam-inline-calendar-grid"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="datetime-card h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0"><i class="fas fa-clock me-2"></i>Start Time</h6>
                                    </div>
                                    <div class="input-group mb-3">
                                        <input type="time" class="form-control datetime-input" id="exam-time-picker" step="300" 
                                               placeholder="12:00 PM">
                                        <button type="button" class="btn btn-outline-secondary period-toggle" id="exam-time-period" data-period="AM">AM</button>
                                    </div>
                                    <style>
                                        #exam-time-picker {
                                            font-size: 1.1rem;
                                            font-weight: 500;
                                            border-color: #198754;
                                            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
                                        }
                                        #exam-time-picker:disabled,
                                        #exam-time-picker[readonly],
                                        #exam-time-picker[disabled] {
                                            background-color: #e9ecef !important;
                                            color: #6c757d !important;
                                            cursor: not-allowed !important;
                                            border-color: #ced4da !important;
                                            box-shadow: none !important;
                                            opacity: 1 !important; /* Ensure opacity is full for background color visibility */
                                        }
                                        #exam-time-picker:focus {
                                            border-color: #198754;
                                            box-shadow: 0 0 0 0.3rem rgba(25, 135, 84, 0.4);
                                        }
                                        #exam-time-picker.is-valid {
                                            border-color: #28a745;
                                            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' width='8' height='8' viewBox='0 0 8 8'%3e%3cpath fill='%2328a745' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
                                            background-repeat: no-repeat;
                                            background-position: right calc(0.375em + 0.1875rem) center;
                                            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
                                        }
                                        #exam-time-picker.is-invalid {
                                            border-color: #dc3545;
                                            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='none' stroke='%23dc3545' viewBox='0 0 12 12'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
                                            background-repeat: no-repeat;
                                            background-position: right calc(0.375em + 0.1875rem) center;
                                            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
                                        }
                                    </style>
                                    <style>
                                        #exam-time-period {
                                            transition: all 0.2s ease;
                                            font-weight: 600;
                                            min-width: 50px;
                                        }
                                        #exam-time-period:hover {
                                            background-color: #198754;
                                            color: white;
                                            border-color: #198754;
                                        }
                                        #exam-time-period:active {
                                            transform: scale(0.95);
                                        }
                                        .time-preset-badge {
                                            transition: all 0.2s ease;
                                        }
                                        .time-preset-badge:hover {
                                            transform: translateY(-1px);
                                            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                                        }
                                    </style>
                                    <div class="time-preset-badges">
                                        <button type="button" class="time-preset-badge" data-time-preset="08:00">08:00 AM</button>
                                        <button type="button" class="time-preset-badge" data-time-preset="13:00">01:00 PM</button>
                                        <button type="button" class="time-preset-badge" data-time-preset="15:00">03:00 PM</button>
                                        <button type="button" class="time-preset-badge" data-time-preset="19:00">07:00 PM</button>
                                    </div>
                                    <div class="mt-4">
                                        <label for="exam-duration" class="form-label required mb-1"><i class="fas fa-hourglass-half me-2"></i>Duration</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="exam-duration" placeholder="60" min="5" max="480" value="60" required>
                                            <span class="input-group-text">minutes</span>
                                        </div>
                                        <div class="form-text">5-480 minutes (8 hours max)</div>
                                        <div class="invalid-feedback">Duration must be 5-480 minutes</div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <label for="question-timer" class="form-label mb-1"><i class="fas fa-stopwatch me-2"></i>Timer per Question</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="question-timer" placeholder="0" min="0" max="3600" value="0">
                                            <span class="input-group-text">seconds</span>
                                        </div>
                                        <div class="form-text">0-3600 seconds per question (0 = no timer)</div>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="auto-advance-questions">
                                            <label class="form-check-label" for="auto-advance-questions">
                                                Auto-advance to next question when timer expires
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="exam-instructions" class="form-label">Instructions</label>
                            <textarea class="form-control" id="exam-instructions" rows="4" 
                                      placeholder="Enter detailed instructions for students"
                                      maxlength="5000"></textarea>
                            <div class="form-text">
                                <span id="instructions-counter">0</span>/5000 characters
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Settings -->
                    <div class="exam-step-content d-none" data-step="2">
                        <h6 class="text-primary mb-3"><i class="fas fa-cog me-2"></i>Exam Settings</h6>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <strong><i class="fas fa-random me-2"></i>Question Behavior</strong>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="shuffle-questions">
                                            <label class="form-check-label" for="shuffle-questions">
                                                <strong>Shuffle Questions</strong>
                                                <div class="form-text">Randomize question order</div>
                                            </label>
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="shuffle-options">
                                            <label class="form-check-label" for="shuffle-options">
                                                <strong>Shuffle Answer Options</strong>
                                                <div class="form-text">Randomize MC options</div>
                                            </label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="prevent-backtracking">
                                            <label class="form-check-label" for="prevent-backtracking">
                                                <strong>Prevent Backtracking</strong>
                                                <div class="form-text">No return to previous questions</div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <strong><i class="fas fa-chart-line me-2"></i>Results & Feedback</strong>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="show-results-after" checked>
                                            <label class="form-check-label" for="show-results-after">
                                                <strong>Show Results After</strong>
                                                <div class="form-text">Display score immediately</div>
                                            </label>
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="show-correct-answers">
                                            <label class="form-check-label" for="show-correct-answers">
                                                <strong>Show Correct Answers</strong>
                                                <div class="form-text">Reveal answers after submit</div>
                                            </label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="allow-review">
                                            <label class="form-check-label" for="allow-review">
                                                <strong>Allow Review</strong>
                                                <div class="form-text">Students can review answers</div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Security -->
                    <div class="exam-step-content d-none" data-step="3">
                        <h6 class="text-primary mb-3"><i class="fas fa-shield-alt me-2"></i>Security</h6>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <strong><i class="fas fa-exclamation-triangle me-2"></i>Anti-Cheating</strong>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="disable-copy-paste" checked>
                                            <label class="form-check-label" for="disable-copy-paste">
                                                <strong>Disable Copy/Paste</strong>
                                            </label>
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="fullscreen-mode" checked>
                                            <label class="form-check-label" for="fullscreen-mode">
                                                <strong>Fullscreen Mode</strong>
                                            </label>
                                        </div>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="detect-tab-switch" checked>
                                            <label class="form-check-label" for="detect-tab-switch">
                                                <strong>Detect Tab Switching</strong>
                                            </label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="require-webcam">
                                            <label class="form-check-label" for="require-webcam">
                                                <strong>Require Webcam</strong>
                                                <div class="form-text">Capture student photos during exam</div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 1: Questions - Enhanced with Question Bank Functionality -->
                    <div class="exam-step-content" data-step="1">
                        <div class="mb-3">
                            <h6 class="text-primary mb-0"><i class="fas fa-question-circle me-2"></i>Questions &amp; Answers</h6>
                            <small class="text-muted">Select questions from your bank, generate new ones, or create custom questions. All questions will be automatically set to your faculty subject.</small>
                        </div>

                        <!-- Faculty Subject Auto-Detection -->
                        <div class="alert alert-info mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Auto-Subject Detection:</strong> Questions will be automatically assigned to your faculty subject. 
                            <span id="faculty-subject-display" class="fw-bold text-primary">Loading subject...</span>
                        </div>

                        <div class="row g-4">
                            <!-- Selected Questions Column (Swapped to Left, Expanded) -->
                            <div class="col-lg-7">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><i class="fas fa-list-ol me-2"></i>Selected Questions</strong>
                                            <div class="small text-muted">Drag order or use arrows</div>
                                        </div>
                                        <span class="badge bg-primary" id="selected-question-count">0</span>
                                    </div>
                                    <div class="card-body p-2 bg-light">
                                        <div id="selected-questions-list" class="list-group min-vh-50" style="max-height: 600px; overflow-y: auto;">
                                            <div class="text-center text-muted p-4" id="selected-empty-state">
                                                <i class="fas fa-layer-group fa-2x mb-2"></i>
                                                <div>No questions selected yet.</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer p-2">
                                        <div class="pagination-toolbar d-flex justify-content-between align-items-center" id="selected-pagination-container" style="display: none;">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="d-flex align-items-center gap-2 border-end pe-3">
                                                    <span class="text-muted small">Points:</span>
                                                    <strong id="selected-total-points">0</strong>
                                                </div>
                                                <div class="pagination-toolbar__info text-muted small" id="selected-page-info">0 - 0 of 0</div>
                                            </div>
                                            
                                            <div class="pagination-toolbar__nav" id="selected-pagination-nav">
                                                <button type="button" class="pagination-button btn-sm" id="selected-prev-page">
                                                    <i class="fas fa-angle-left"></i>
                                                </button>
                                                <div class="pagination-pages mx-2" id="selected-pagination-pages"></div>
                                                <button type="button" class="pagination-button btn-sm" id="selected-next-page">
                                                    <i class="fas fa-angle-right"></i>
                                                </button>
                                            </div>
                                            
                                            <div class="pagination-toolbar__page-size">
                                                <select class="form-select form-select-sm" id="selected-items-per-page">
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

                            <!-- Question Source Column (Swapped to Right, Compacted) -->
                            <div class="col-lg-5">
                                <ul class="nav nav-pills" id="question-tab-nav" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="tab-question-bank" data-bs-toggle="pill" data-bs-target="#question-bank-panel" type="button" role="tab">
                                            <i class="fas fa-database me-1"></i> Bank
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="tab-custom-question" data-bs-toggle="pill" data-bs-target="#custom-question-panel" type="button" role="tab">
                                            <i class="fas fa-edit me-1"></i> Custom
                                        </button>
                                     </li>
                                </ul>

                                <div class="tab-content border rounded-bottom shadow-sm p-3 bg-white" id="question-tab-content">
                                    <!-- Question Bank Panel -->
                                    <div class="tab-pane fade show active" id="question-bank-panel" role="tabpanel">
                                        <!-- Top Toolbar: Search, Auto-Gen Toggle, Refresh -->
                                        <div class="d-flex flex-nowrap align-items-center gap-2 mb-2">
                                            <div class="flex-grow-1">
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                    <input type="text" class="form-control" id="question-bank-search" placeholder="Search...">
                                                </div>
                                            </div>
                                            <button class="btn btn-success btn-sm text-nowrap" id="inline-auto-generate-toggle">
                                                <i class="fas fa-magic me-1"></i>Auto-Generate
                                            </button>
                                            <button class="btn btn-outline-secondary btn-sm" id="question-bank-refresh">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                        </div>

                                        <!-- Sliding Auto-Generate Panel (Initially Hidden) -->
                                        <div class="collapse" id="inline-auto-generate-panel">
                                            <div class="card card-body bg-light border p-2 mb-3">
                                                <div class="d-flex flex-wrap align-items-center gap-2 justify-content-end">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <select class="form-select form-select-sm" id="inline-auto-difficulty" style="width: 140px;">
                                                            <option value="">Diff: Any</option>
                                                            <option value="easy">Diff: Easy</option>
                                                            <option value="medium">Diff: Medium</option>
                                                            <option value="hard">Diff: Hard</option>
                                                            <option value="expert">Diff: Expert</option>
                                                        </select>
                                                        <div class="input-group input-group-sm" style="width: 110px;">
                                                            <span class="input-group-text">Count</span>
                                                            <input type="number" class="form-control px-1 text-center" id="inline-auto-count" min="1" max="50" value="5">
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn btn-success btn-sm text-nowrap" id="inline-auto-generate-btn">
                                                        <i class="fas fa-plus me-1"></i>Add Questions
                                                    </button>
                                                </div>
                                                <!-- Loading/Error inside the panel -->
                                                <div id="generator-loading-inline" class="d-none mt-2 small text-muted text-center">
                                                    <i class="fas fa-spinner fa-spin me-2"></i>Generating questions...
                                                </div>
                                                <div id="generator-error-inline" class="alert alert-danger py-1 px-2 d-none mt-2 small mb-0 text-center"></div>
                                            </div>
                                        </div>


                                        <style>
                                            .qb-scroll-container {
                                                height: 600px;
                                                overflow-y: auto;
                                            }
                                            .qb-scroll-container thead th {
                                                position: sticky;
                                                top: 0;
                                                z-index: 10;
                                                background-color: #f8f9fa; /* Matches table-light */
                                                box-shadow: 0 1px 2px rgba(0,0,0,0.1);
                                            }
                                        </style>
                                        <div class="table-responsive border rounded position-relative qb-scroll-container">
                                            <div class="loading-overlay d-none" id="question-bank-loading">
                                                <div class="spinner-border text-primary" role="status"></div>
                                                <span class="mt-2 fw-semibold">Loading...</span>
                                            </div>
                                            <table class="table align-middle mb-0 table-sm small">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th style="width: 5%"></th>
                                                        <th>Question</th>
                                                        <th style="width: 10%">Difficulty</th>
                                                        <th style="width: 50px;">Pts</th>
                                                        <th style="width: 120px; min-width: 120px;">Act</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="question-bank-table-body">
                                                    <tr>
                                                        <td colspan="5" class="text-center text-muted py-4">
                                                            <i class="fas fa-database fa-2x mb-2"></i>
                                                            <div>Search to load.</div>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="card-footer p-2">
                                            <div class="pagination-toolbar d-flex justify-content-between align-items-center" id="qbPaginationModal">
                                                <div class="pagination-toolbar__info text-muted small" id="modal-pagination-info">0 - 0 of 0</div>
                                                <div class="pagination-toolbar__nav" id="modal-pagination-nav" role="navigation" aria-label="Questions pagination">
                                                    <button type="button" class="pagination-button btn-sm" data-action="prev">
                                                        <i class="fas fa-angle-left"></i>
                                                    </button>
                                                    <div class="pagination-pages mx-2" id="modal-pagination-pages"></div>
                                                    <button type="button" class="pagination-button btn-sm" data-action="next">
                                                        <i class="fas fa-angle-right"></i>
                                                    </button>
                                                </div>
                                                <div class="pagination-toolbar__page-size">
                                                    <select class="form-select form-select-sm" id="modal-items-per-page" aria-label="Items per page">
                                                        <option value="10">10 / page</option>
                                                        <option value="20">20 / page</option>
                                                        <option value="30">30 / page</option>
                                                        <option value="50">50 / page</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Custom Question Panel -->
                                    <div class="tab-pane fade" id="custom-question-panel" role="tabpanel">
                                        <form id="custom-question-form">
                                            <div class="mb-3">
                                                <label class="form-label">Question Stem <span class="text-danger">*</span></label>
                                                <textarea class="form-control" id="custom-question-text" rows="3" placeholder="Enter question" required></textarea>
                                            </div>
                                            <div class="row g-2 mb-3">
                                                <div class="col-md-12">
                                                    <label class="form-label">Points</label>
                                                    <input type="number" class="form-control" id="custom-question-points" min="0.5" max="100" step="0.5" value="1">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Explanation <small class="text-muted">(optional)</small></label>
                                                <textarea class="form-control" id="custom-question-explanation" rows="2" placeholder="Rationale (optional)"></textarea>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label">Choices <span class="text-danger">*</span></label>
                                                <small class="text-muted d-block">Min 2 choices.</small>
                                            </div>
                                            <div id="custom-option-list" class="vstack gap-2">
                                                <!-- Option rows injected via JS -->
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center justify-content-between mt-3 gap-2">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="add-option-row">
                                                    <i class="fas fa-plus me-1"></i>Add
                                                </button>
                                                <div class="d-flex align-items-center gap-2">
                                                    <button type="button" class="btn btn-link text-muted d-none btn-sm" id="cancel-custom-edit">
                                                        Cancel
                                                    </button>
                                                    <button type="button" class="btn btn-primary btn-sm" id="add-custom-question-btn">
                                                        <i class="fas fa-check me-1"></i>Add
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 5: Review -->
                    <div class="exam-step-content d-none" data-step="5">
                        <h6 class="text-primary mb-3"><i class="fas fa-check-circle me-2"></i>Review &amp; Confirm</h6>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Please review all details before creating the exam.
                        </div>

                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <strong>Basic Information</strong>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Title:</strong> <span id="review-title">-</span></p>
                                        <p><strong>Questions:</strong> <span id="review-question-total">0</span></p>
                                        <p><strong>Section:</strong> <span id="review-section">-</span></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Start:</strong> <span id="review-date">-</span></p>
                                        <p><strong>Duration:</strong> <span id="review-duration">-</span></p>
                                        <p><strong>Question Timer:</strong> <span id="review-question-timer">-</span></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header bg-light">
                                <strong>Enabled Features</strong>
                            </div>
                            <div class="card-body">
                                <div id="review-features"></div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" id="btn-prev-step">
                    <i class="fas fa-arrow-left me-2"></i>Previous
                </button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btn-next-step">
                    Next<i class="fas fa-arrow-right ms-2"></i>
                </button>
                
                <button type="button" class="btn btn-primary" id="save-publish-btn">
                    <i class="fas fa-check-circle me-2"></i>Create Exam
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Question Limit Modal -->
<div class="modal fade" id="modal-question-limit" tabindex="-1" aria-labelledby="modal-question-limit-label" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-question-limit-label">
                    <i class="fas fa-sliders-h me-2"></i>Select Question Limit
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-4">How many questions would you like to add to this exam?</p>
                <div class="d-grid gap-2">
                    <div class="btn-group" role="group" aria-label="Question Limit Selection">
                        <input type="radio" class="btn-check" name="question-limit" id="limit-20" value="20" autocomplete="off">
                        <label class="btn btn-outline-primary" for="limit-20">20</label>

                        <input type="radio" class="btn-check" name="question-limit" id="limit-30" value="30" autocomplete="off" checked>
                        <label class="btn btn-outline-primary" for="limit-30">30</label>

                        <input type="radio" class="btn-check" name="question-limit" id="limit-40" value="40" autocomplete="off">
                        <label class="btn btn-outline-primary" for="limit-40">40</label>

                        <input type="radio" class="btn-check" name="question-limit" id="limit-50" value="50" autocomplete="off">
                        <label class="btn btn-outline-primary" for="limit-50">50</label>
                    </div>
                    
                    <div class="mt-3">
                        <label class="form-label">Custom Limit</label>
                        <div class="input-group">
                            <div class="input-group-text">
                                <input class="form-check-input mt-0" type="radio" name="question-limit" id="limit-custom" value="custom" aria-label="Radio button for following text input">
                            </div>
                            <input type="number" class="form-control" id="custom-limit-input" min="1" max="100" placeholder="Enter number" disabled>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btn-confirm-limit">
                    Continue <i class="fas fa-arrow-right ms-2"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Restore Draft Prompt -->
<div class="modal fade" id="restoreDraftPromptModal" tabindex="-1" aria-labelledby="restoreDraftPromptLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="restoreDraftPromptLabel"><i class="fas fa-history me-2"></i>Unsaved Exam Found</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-2" id="restoreDraftSummary">We found an unfinished exam. Restore it?</div>
                <div class="border rounded p-2 bg-light" id="restoreDraftPreview"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" id="restorePromptDiscardBtn"><i class="fas fa-trash me-1"></i>Discard</button>
                <button type="button" class="btn btn-primary" id="restorePromptRestoreBtn"><i class="fas fa-undo me-1"></i>Restore</button>
            </div>
        </div>
    </div>
</div>

<!-- Restore Draft Prompt -->
 

<!-- Modal JavaScript loaded separately in exam-modal.js -->

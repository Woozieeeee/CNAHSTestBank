$(document).ready(function () {
    // View mode state
    window.currentViewMode = 'list';
    window.currentExamStudents = [];

    // Initialize Chart.js for the live monitoring chart
    initLiveExamChart();

    // Load all exam data
    loadExamData();

    // Initialize refresh interval (every 30 seconds)
    const refreshInterval = setInterval(loadExamData, 30000);

    // Setup event listeners
    $('#refresh-live-data').click(function () {
        loadExamData();
    });

    // View Mode Toggles
    $('#view-mode-list').click(function () {
        window.currentViewMode = 'list';
        $(this).addClass('active');
        $('#view-mode-grid').removeClass('active');
        $('#view-container-list').removeClass('d-none');
        $('#view-container-grid').addClass('d-none');
        renderStudentMonitoring(window.currentExamStudents);
    });

    $('#view-mode-grid').click(function () {
        window.currentViewMode = 'grid';
        $(this).addClass('active');
        $('#view-mode-list').removeClass('active');
        $('#view-container-grid').removeClass('d-none');
        $('#view-container-list').addClass('d-none');
        renderStudentMonitoring(window.currentExamStudents);
    });

    $('#start-new-exam').click(function () {
        showStartExamModal();
    });

    $('#confirm-start-exam').click(function () {
        startExam();
    });

    $('#confirm-extend-time').click(function () {
        extendExamTime();
    });

    // Radio button change for extend time modal
    $('input[name="extend-option"]').change(function () {
        if ($(this).val() === 'selected') {
            $('#student-selection').show();
        } else {
            $('#student-selection').hide();
        }
    });

    // Initialize select2 for student selection
    $('#extend-students').select2({
        theme: 'bootstrap4',
        placeholder: 'Select students'
    });
});

// Initialize the live exam chart
function initLiveExamChart() {
    const ctx = document.getElementById('liveExamChart').getContext('2d');
    window.liveExamChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: generateTimeLabels(),
            datasets: [
                {
                    label: 'Active Students',
                    data: [0],
                    borderColor: 'rgba(60, 141, 188, 1)',
                    backgroundColor: 'rgba(60, 141, 188, 0.2)',
                    pointRadius: 3,
                    pointBackgroundColor: 'rgba(60, 141, 188, 1)',
                    pointBorderColor: 'rgba(60, 141, 188, 1)',
                    pointHoverRadius: 5,
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: 'rgba(60, 141, 188, 1)',
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            tooltips: {
                mode: 'index',
                intersect: false
            },
            hover: {
                mode: 'nearest',
                intersect: true
            },
            scales: {
                xAxes: [
                    {
                        display: true,
                        scaleLabel: {
                            display: true,
                            labelString: 'Time'
                        }
                    }
                ],
                yAxes: [
                    {
                        display: true,
                        scaleLabel: {
                            display: true,
                            labelString: 'Number of Students'
                        },
                        ticks: {
                            beginAtZero: true,
                            stepSize: 1
                        }
                    }
                ]
            }
        }
    });
}

// Generate time labels for the chart (last 30 minutes)
function generateTimeLabels() {
    const labels = [];
    const now = new Date();

    for (let i = 30; i >= 0; i--) {
        const time = new Date(now - i * 60000);
        labels.push(time.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));
    }

    return labels;
}

// Update chart with new data
function updateExamChart(data) {
    // Add the new data point
    const now = new Date();
    const timeLabel = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

    // Remove first data point if we have more than 30 points
    if (window.liveExamChart.data.labels.length > 30) {
        window.liveExamChart.data.labels.shift();
        window.liveExamChart.data.datasets[0].data.shift();
    }

    // Add new data point
    window.liveExamChart.data.labels.push(timeLabel);
    window.liveExamChart.data.datasets[0].data.push(data.active_students || 0);

    // Update chart
    window.liveExamChart.update();
}

// Load all exam data
function loadExamData() {
    // Load active exams
    $.ajax({
        url: '../../backend/api/get_live_exams.php',
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                updateDashboardCounters(response.data.stats);
                updateExamChart(response.data.stats);
                renderActiveExams(response.data.active_exams);
                renderUpcomingExams(response.data.upcoming_exams);
                renderActivityTimeline(response.data.recent_activities);
            } else {
                toastr.error('Failed to load exam data');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading exam data: ' + error);
        }
    });
}

// Update the dashboard counters
function updateDashboardCounters(stats) {
    $('#active-exams-count').text(stats.active_exams || 0);
    $('#upcoming-exams-count').text(stats.upcoming_exams || 0);
    $('#active-students-count').text(stats.active_students || 0);
}

// Render active exams table
function renderActiveExams(exams) {
    const tableBody = $('#active-exams-table');
    tableBody.empty();

    if (!exams || exams.length === 0) {
        tableBody.append('<tr><td colspan="9" class="text-center">No active exams</td></tr>');
        return;
    }

    exams.forEach(function (exam) {
        // Calculate progress percentage based on start and end time
        const startTime = new Date(exam.start_time).getTime();
        const endTime = new Date(exam.end_time).getTime();
        const currentTime = new Date().getTime();
        let progressPercent = Math.round(((currentTime - startTime) / (endTime - startTime)) * 100);

        // Ensure progress is between 0-100
        progressPercent = Math.max(0, Math.min(100, progressPercent));

        const row = `
            <tr>
                <td>${exam.id}</td>
                <td>${exam.title}</td>
                <td>${exam.subject}</td>
                <td>${formatDateTime(exam.start_time)}</td>
                <td>${formatDateTime(exam.end_time)}</td>
                <td>${exam.duration} min</td>
                <td>${exam.students_count} / ${exam.total_students}</td>
                <td>
                    <div class="progress progress-sm">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: ${progressPercent}%"></div>
                    </div>
                    <small>${progressPercent}% complete</small>
                </td>
                <td>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-info view-progress" data-id="${exam.id}" title="View Progress">
                            <i class="fas fa-users"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-warning extend-time" data-id="${exam.id}" title="Extend Time">
                            <i class="fas fa-clock"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-danger end-exam" data-id="${exam.id}" title="End Exam">
                            <i class="fas fa-stop-circle"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;

        tableBody.append(row);
    });

    // Add event listeners for action buttons
    $('.view-progress').click(function () {
        viewStudentProgress($(this).data('id'));
    });

    $('.extend-time').click(function () {
        showExtendTimeModal($(this).data('id'));
    });

    $('.end-exam').click(function () {
        confirmEndExam($(this).data('id'));
    });
}

// Render upcoming exams table
function renderUpcomingExams(exams) {
    const tableBody = $('#upcoming-exams-table');
    tableBody.empty();

    if (!exams || exams.length === 0) {
        tableBody.append('<tr><td colspan="7" class="text-center">No upcoming exams</td></tr>');
        return;
    }

    exams.forEach(function (exam) {
        const row = `
            <tr>
                <td>${exam.id}</td>
                <td>${exam.title}</td>
                <td>${exam.subject}</td>
                <td>${formatDateTime(exam.scheduled_start)}</td>
                <td>${exam.duration} min</td>
                <td>${exam.total_students}</td>
                <td>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-success start-now" data-id="${exam.id}" title="Start Now">
                            <i class="fas fa-play"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-primary edit-exam" data-id="${exam.id}" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-danger delete-exam" data-id="${exam.id}" title="Cancel">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;

        tableBody.append(row);
    });

    // Add event listeners for action buttons
    $('.start-now').click(function () {
        startExamNow($(this).data('id'));
    });

    $('.edit-exam').click(function () {
        window.location.href = 'exam_details.php?id=' + $(this).data('id');
    });

    $('.delete-exam').click(function () {
        confirmCancelExam($(this).data('id'));
    });
}

// Render activity timeline
function renderActivityTimeline(activities) {
    const timeline = $('#live-activity-timeline');
    timeline.empty();

    if (!activities || activities.length === 0) {
        timeline.append(
            '<div class="time-label"><span class="bg-secondary">No recent activities</span></div>'
        );
        return;
    }

    let currentDate = '';

    activities.forEach(function (activity, index) {
        const activityDate = new Date(activity.timestamp).toLocaleDateString();

        // Add date label if this is a new date
        if (currentDate !== activityDate) {
            currentDate = activityDate;
            timeline.append(`
                <div class="time-label">
                    <span class="bg-primary">${currentDate}</span>
                </div>
            `);
        }

        // Choose icon based on activity type
        let iconClass = 'fas fa-info bg-info';
        switch (activity.type) {
            case 'exam_started':
                iconClass = 'fas fa-play bg-success';
                break;
            case 'exam_ended':
                iconClass = 'fas fa-stop bg-danger';
                break;
            case 'time_extended':
                iconClass = 'fas fa-clock bg-warning';
                break;
            case 'student_joined':
                iconClass = 'fas fa-user-plus bg-primary';
                break;
            case 'student_submitted':
                iconClass = 'fas fa-check bg-success';
                break;
            case 'violation':
                iconClass = 'fas fa-exclamation-triangle bg-danger';
                break;
        }

        timeline.append(`
            <div>
                <i class="${iconClass}"></i>
                <div class="timeline-item">
                    <span class="time"><i class="fas fa-clock"></i> ${new Date(activity.timestamp).toLocaleTimeString()}</span>
                    <h3 class="timeline-header${activity.details ? '' : ' no-border'}">${activity.title}</h3>
                    ${activity.details ? `<div class="timeline-body">${activity.details}</div>` : ''}
                </div>
            </div>
        `);

        // Add end marker if this is the last activity
        if (index === activities.length - 1) {
            timeline.append('<div><i class="fas fa-clock bg-gray"></i></div>');
        }
    });
}

// Show the start exam modal
function showStartExamModal() {
    // Load available exams for starting
    $.ajax({
        url: '../../backend/api/get_available_exams.php',
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                const selectExam = $('#select-exam');
                selectExam.empty();
                selectExam.append('<option value="">Select an exam to start...</option>');

                response.data.forEach(function (exam) {
                    selectExam.append(
                        `<option value="${exam.id}">${exam.title} (${exam.subject})</option>`
                    );
                });

                $('#modal-start-exam').modal('show');
            } else {
                toastr.error('Failed to load available exams');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading available exams: ' + error);
        }
    });
}

// Start an exam
function startExam() {
    const examId = $('#select-exam').val();

    if (!examId) {
        toastr.error('Please select an exam to start');
        return;
    }

    const examData = {
        exam_id: examId,
        additional_time: $('#additional-time').val(),
        notify_students: $('#notify-students').prop('checked'),
        randomize_questions: $('#randomize-questions').prop('checked'),
        enable_proctoring: $('#enable-proctoring').prop('checked')
    };

    // Call API to start the exam
    $.ajax({
        url: '../../backend/api/start_exam.php',
        method: 'POST',
        dataType: 'json',
        data: examData,
        success: function (response) {
            if (response.status === 'success') {
                toastr.success('Exam started successfully');
                $('#modal-start-exam').modal('hide');

                // Reset form
                $('#start-exam-form')[0].reset();

                // Reload exam data
                loadExamData();
            } else {
                toastr.error(response.message || 'Failed to start exam');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error starting exam: ' + error);
        }
    });
}

// Start an exam immediately from the upcoming exams list
function startExamNow(examId) {
    if (confirm('Are you sure you want to start this exam now?')) {
        const examData = {
            exam_id: examId,
            additional_time: 0,
            notify_students: true,
            randomize_questions: false
        };

        // Call API to start the exam
        $.ajax({
            url: '../../backend/api/start_exam.php',
            method: 'POST',
            dataType: 'json',
            data: examData,
            success: function (response) {
                if (response.status === 'success') {
                    toastr.success('Exam started successfully');

                    // Reload exam data
                    loadExamData();
                } else {
                    toastr.error(response.message || 'Failed to start exam');
                }
            },
            error: function (xhr, status, error) {
                toastr.error('Error starting exam: ' + error);
            }
        });
    }
}

// View student progress
function viewStudentProgress(examId) {
    // Clear any existing interval
    if (window.studentPollingInterval) {
        clearInterval(window.studentPollingInterval);
    }

    // Function to fetch data
    const fetchProgress = () => {
        $.ajax({
            url: '../../backend/api/get_student_progress.php',
            method: 'GET',
            dataType: 'json',
            data: { exam_id: examId },
            success: function (response) {
                if (response.status === 'success') {
                    renderStudentMonitoring(response.data);
                    // Only show modal if not already open (to avoid flickering/resetting backdrop)
                    if (!$('#modal-monitor-exam').hasClass('show')) {
                        $('#modal-monitor-exam').modal('show');
                    }
                } else {
                    toastr.error('Failed to load student progress');
                    clearInterval(window.studentPollingInterval);
                }
            },
            error: function (xhr, status, error) {
                // Don't toast on every poll error to avoid spam
                console.error('Error loading student progress: ' + error);
            }
        });
    };

    // Initial fetch
    fetchProgress();

    // Start polling (every 5 seconds)
    window.studentPollingInterval = setInterval(fetchProgress, 5000);

    // Clean up on modal close
    $('#modal-monitor-exam')
        .off('hidden.bs.modal')
        .on('hidden.bs.modal', function () {
            if (window.studentPollingInterval) {
                clearInterval(window.studentPollingInterval);
                window.studentPollingInterval = null;
            }
        });
}

// Render student monitoring (delegates to list or grid)
function renderStudentMonitoring(students) {
    window.currentExamStudents = students || [];

    if (window.currentViewMode === 'grid') {
        renderStudentProgressGrid(students);
    } else {
        renderStudentProgressTable(students);
    }
}

// Render student progress grid (cards)
function renderStudentProgressGrid(students) {
    const gridContainer = $('#student-progress-grid');
    gridContainer.empty();

    if (!students || students.length === 0) {
        gridContainer.append(
            '<div class="col-12 text-center"><p class="text-muted">No students found</p></div>'
        );
        return;
    }

    students.forEach(function (student) {
        // Format the status badge and card border
        let statusClass = 'secondary';
        let statusText = student.status;
        let borderClass = 'border-secondary';

        switch (student.status) {
            case 'active':
                statusClass = 'success';
                statusText = 'Active';
                borderClass = 'border-success';
                break;
            case 'completed':
                statusClass = 'primary';
                statusText = 'Completed';
                borderClass = 'border-primary';
                break;
            case 'idle':
                statusClass = 'warning';
                statusText = 'Idle';
                borderClass = 'border-warning';
                break;
            case 'disconnected':
                statusClass = 'danger';
                statusText = 'Disconnected';
                borderClass = 'border-danger';
                break;
        }

        const card = `
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 ${borderClass} shadow-sm position-relative">
                    ${
                        student.latest_screenshot
                            ? `<div class="position-absolute top-0 end-0 m-2">
                            <span class="badge bg-danger animate__animated animate__pulse animate__infinite">
                                <i class="fas fa-camera"></i> Evidence
                            </span>
                         </div>`
                            : ''
                    }
                    
                    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 text-truncate" title="${student.name}">${student.name}</h6>
                        <span class="badge bg-${statusClass}">${statusText}</span>
                    </div>
                    
                    ${
                        student.latest_screenshot
                            ? `<div class="card-img-top position-relative bg-light text-center border-bottom" style="height: 150px; overflow: hidden;">
                            <img src="${student.latest_screenshot}" class="img-fluid h-100 w-100 object-fit-cover" alt="Latest Violation Evidence" style="object-fit: cover;">
                            <div class="position-absolute bottom-0 start-0 w-100 bg-dark bg-opacity-75 text-white p-1 small text-truncate">
                                <i class="fas fa-exclamation-triangle text-warning me-1"></i> ${student.latest_violation_type || 'Suspicious Activity'}
                            </div>
                         </div>`
                            : `<div class="card-body pb-0 text-center">
                            <div class="avatar-placeholder rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                                <i class="fas fa-user-graduate fa-2x text-muted"></i>
                            </div>
                         </div>`
                    }

                    <div class="card-body pt-2">
                        <div class="mb-2">
                            <small class="text-muted">Progress</small>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-${statusClass}" role="progressbar" style="width: ${student.progress}%" aria-valuenow="${student.progress}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <small>${student.progress}%</small>
                                <small>${student.answers_submitted} / ${student.total_questions}</small>
                            </div>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted"><i class="fas fa-clock me-1"></i> Time Spent: ${formatDuration(student.time_spent)}</small>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent">
                        <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                            <button type="button" class="btn btn-sm btn-outline-info view-student-exam flex-grow-1" data-student="${student.id}" title="View Answers">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-warning flag-student flex-grow-1" data-student="${student.id}" title="Flag">
                                <i class="fas fa-flag"></i> Flag
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger terminate-student flex-grow-1" data-student="${student.id}" title="Terminate">
                                <i class="fas fa-ban"></i> Stop
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        gridContainer.append(card);
    });

    // Re-attach event listeners (same as table)
    attachStudentActionListeners();
}

// Helper to attach listeners (to avoid duplication)
function attachStudentActionListeners() {
    $('.view-student-exam')
        .off('click')
        .click(function () {
            viewStudentExam($(this).data('student'));
        });

    $('.flag-student')
        .off('click')
        .click(function () {
            flagStudent($(this).data('student'));
        });

    $('.terminate-student')
        .off('click')
        .click(function () {
            terminateStudentSession($(this).data('student'));
        });
}

// Render student progress table
function renderStudentProgressTable(students) {
    const tableBody = $('#student-progress-table');
    tableBody.empty();

    if (!students || students.length === 0) {
        tableBody.append('<tr><td colspan="6" class="text-center">No students found</td></tr>');
        return;
    }

    students.forEach(function (student) {
        // Format the status badge
        let statusBadge = '';
        switch (student.status) {
            case 'active':
                statusBadge = '<span class="badge badge-success">Active</span>';
                break;
            case 'completed':
                statusBadge = '<span class="badge badge-primary">Completed</span>';
                break;
            case 'idle':
                statusBadge = '<span class="badge badge-warning">Idle</span>';
                break;
            case 'disconnected':
                statusBadge = '<span class="badge badge-danger">Disconnected</span>';
                break;
            default:
                statusBadge = `<span class="badge badge-secondary">${student.status}</span>`;
        }

        tableBody.append(`
            <tr>
                <td>${student.name}</td>
                <td>
                    <div class="progress progress-sm">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: ${student.progress}%"></div>
                    </div>
                    <small>${student.progress}%</small>
                </td>
                <td>${formatDuration(student.time_spent)}</td>
                <td>${student.answers_submitted} / ${student.total_questions}</td>
                <td>${statusBadge}</td>
                <td>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-info view-student-exam" data-student="${student.id}" title="View Answers">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-warning flag-student" data-student="${student.id}" title="Flag for Review">
                            <i class="fas fa-flag"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-danger terminate-student" data-student="${student.id}" title="Terminate Session">
                            <i class="fas fa-ban"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `);
    });

    attachStudentActionListeners();
}

// Show extend time modal
function showExtendTimeModal(examId) {
    $('#extend-exam-id').val(examId);

    // Load students for this exam for the dropdown
    $.ajax({
        url: '../../backend/api/get_exam_students.php',
        method: 'GET',
        dataType: 'json',
        data: { exam_id: examId },
        success: function (response) {
            if (response.status === 'success') {
                const studentSelect = $('#extend-students');
                studentSelect.empty();

                response.data.forEach(function (student) {
                    studentSelect.append(`<option value="${student.id}">${student.name}</option>`);
                });

                $('#modal-extend-time').modal('show');
            } else {
                toastr.error('Failed to load students');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error loading students: ' + error);
        }
    });
}

// Extend exam time
function extendExamTime() {
    const examId = $('#extend-exam-id').val();
    const additionalTime = $('#extend-time').val();
    const extendOption = $('input[name="extend-option"]:checked').val();
    let students = [];

    if (extendOption === 'selected') {
        students = $('#extend-students').val();
        if (!students || students.length === 0) {
            toastr.error('Please select at least one student');
            return;
        }
    }

    // Call API to extend exam time
    $.ajax({
        url: '../../backend/api/extend_exam_time.php',
        method: 'POST',
        dataType: 'json',
        data: {
            exam_id: examId,
            additional_time: additionalTime,
            extend_option: extendOption,
            students: students
        },
        success: function (response) {
            if (response.status === 'success') {
                toastr.success('Exam time extended successfully');
                $('#modal-extend-time').modal('hide');

                // Reset form
                $('#extend-time-form')[0].reset();
                $('#student-selection').hide();

                // Reload exam data
                loadExamData();
            } else {
                toastr.error(response.message || 'Failed to extend exam time');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error extending exam time: ' + error);
        }
    });
}

// Confirm end exam
function confirmEndExam(examId) {
    if (
        confirm(
            'Are you sure you want to end this exam? Students will no longer be able to submit answers.'
        )
    ) {
        // Call API to end the exam
        $.ajax({
            url: '../../backend/api/end_exam.php',
            method: 'POST',
            dataType: 'json',
            data: { exam_id: examId },
            success: function (response) {
                if (response.status === 'success') {
                    toastr.success('Exam ended successfully');

                    // Reload exam data
                    loadExamData();
                } else {
                    toastr.error(response.message || 'Failed to end exam');
                }
            },
            error: function (xhr, status, error) {
                toastr.error('Error ending exam: ' + error);
            }
        });
    }
}

// Confirm cancel exam
function confirmCancelExam(examId) {
    if (confirm('Are you sure you want to cancel this exam? This action cannot be undone.')) {
        // Call API to cancel the exam
        $.ajax({
            url: '../../backend/api/cancel_exam.php',
            method: 'POST',
            dataType: 'json',
            data: { exam_id: examId },
            success: function (response) {
                if (response.status === 'success') {
                    toastr.success('Exam cancelled successfully');

                    // Reload exam data
                    loadExamData();
                } else {
                    toastr.error(response.message || 'Failed to cancel exam');
                }
            },
            error: function (xhr, status, error) {
                toastr.error('Error cancelling exam: ' + error);
            }
        });
    }
}

// View student exam
function viewStudentExam(studentId) {
    window.open('student_exam_view.php?student_id=' + studentId, '_blank');
}

// Flag student for review
function flagStudent(studentId) {
    $.ajax({
        url: '../../backend/api/flag_student.php',
        method: 'POST',
        dataType: 'json',
        data: { student_id: studentId },
        success: function (response) {
            if (response.status === 'success') {
                toastr.success('Student flagged for review');
            } else {
                toastr.error(response.message || 'Failed to flag student');
            }
        },
        error: function (xhr, status, error) {
            toastr.error('Error flagging student: ' + error);
        }
    });
}

// Terminate student session
function terminateStudentSession(studentId) {
    if (
        confirm(
            "Are you sure you want to terminate this student's session? They will be logged out and their answers will be submitted automatically."
        )
    ) {
        $.ajax({
            url: '../../backend/api/terminate_student_session.php',
            method: 'POST',
            dataType: 'json',
            data: { student_id: studentId },
            success: function (response) {
                if (response.status === 'success') {
                    toastr.success('Student session terminated');

                    // Reload student progress
                    viewStudentProgress($('#extend-exam-id').val());
                } else {
                    toastr.error(response.message || 'Failed to terminate student session');
                }
            },
            error: function (xhr, status, error) {
                toastr.error('Error terminating student session: ' + error);
            }
        });
    }
}

// Format date and time
function formatDateTime(dateTimeString) {
    const date = new Date(dateTimeString);
    return (
        date.toLocaleDateString() +
        ' ' +
        date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
    );
}

// Format duration in minutes to hours and minutes
function formatDuration(minutes) {
    if (minutes < 60) {
        return minutes + ' min';
    }

    const hours = Math.floor(minutes / 60);
    const remainingMinutes = minutes % 60;

    return hours + ' hr ' + (remainingMinutes > 0 ? remainingMinutes + ' min' : '');
}

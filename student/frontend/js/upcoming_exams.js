document.addEventListener('DOMContentLoaded', () => {
    // Exam Table Elements
    const courseFilter = document.getElementById('courseFilter');
    const dateFilter = document.getElementById('dateFilter');
    const examSearch = document.getElementById('examSearch');
    const examsTableBody = document.querySelector('#examsTable tbody');
    const loadingRow = document.getElementById('loadingRow');
    const emptyRow = document.getElementById('emptyRow');

    // Study Resources Elements
    const studyResourcesList = document.getElementById('studyResourcesList');
    const resourcesLoading = document.getElementById('resourcesLoading');
    const resourcesEmpty = document.getElementById('resourcesEmpty');

    // Exam Tips Elements
    const examTipsContainer = document.getElementById('examTipsContainer');
    const syncCalendarBtn = document.getElementById('syncCalendarBtn');

    let allExams = [];

    const examTips = [
        {
            icon: 'fas fa-lightbulb',
            color: 'primary',
            title: 'Review Past Material',
            text: 'Focus on understanding concepts rather than memorizing facts.'
        },
        {
            icon: 'fas fa-clock',
            color: 'success',
            title: 'Time Management',
            text: 'Practice with timed mock exams to improve your speed and accuracy.'
        },
        {
            icon: 'fas fa-bed',
            color: 'info',
            title: 'Rest Well',
            text: 'Get a good night\'s sleep before your exam day.'
        },
        {
            icon: 'fas fa-laptop',
            color: 'warning',
            title: 'Technical Preparation',
            text: 'Ensure your device meets system requirements and test your internet connection.'
        }
    ];

    const fetchExams = async () => {
        try {
            const response = await fetch('/NewFolder/student/backend/api/exams.php?type=upcoming');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();
            if (data.success && data.items) {
                allExams = data.items;
                populateCourseFilter(allExams);
                applyFilters();
            } else {
                showError('Failed to load exam data.');
            }
        } catch (error) {
            console.error('Fetch error:', error);
            showError('Could not connect to the server to get exam data.');
        }
    };

    const populateCourseFilter = (exams) => {
        const courses = [...new Set(exams.map(exam => exam.course))];
        // Clear existing options except 'All Courses'
        courseFilter.innerHTML = '<option value="">All Courses</option>';
        courses.forEach(course => {
            const option = document.createElement('option');
            option.value = course;
            option.textContent = course;
            courseFilter.appendChild(option);
        });
    };

    const applyFilters = () => {
        const selectedCourse = courseFilter.value;
        const selectedDateRange = dateFilter.value;
        const searchQuery = examSearch.value.toLowerCase();

        let filteredExams = allExams.filter(exam => {
            // Course filter
            const courseMatch = !selectedCourse || exam.course === selectedCourse;

            // Date range filter
            const examDate = new Date(exam.available_from);
            const now = new Date();
            let dateMatch = false;
            if (selectedDateRange === 'upcoming') { // Next 7 days
                const nextWeek = new Date(now.getTime() + 7 * 24 * 60 * 60 * 1000);
                dateMatch = examDate >= now && examDate <= nextWeek;
            } else if (selectedDateRange === 'month') { // This month
                dateMatch = examDate.getMonth() === now.getMonth() && examDate.getFullYear() === now.getFullYear();
            } else { // 'all'
                dateMatch = true;
            }

            // Search query filter
            const searchMatch = exam.name.toLowerCase().includes(searchQuery) || exam.course.toLowerCase().includes(searchQuery);

            return courseMatch && dateMatch && searchMatch;
        });

        renderExams(filteredExams);
    };

    const renderExams = (exams) => {
        examsTableBody.innerHTML = ''; // Clear existing rows

        if (exams.length === 0) {
            loadingRow.classList.add('d-none');
            emptyRow.classList.remove('d-none');
            return;
        }

        loadingRow.classList.add('d-none');
        emptyRow.classList.add('d-none');

        exams.forEach(exam => {
            const examDate = new Date(exam.available_from);
            const formattedDate = examDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            const formattedTime = examDate.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });

            const now = new Date();
            const diffTime = examDate - now;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

            let statusBadge;
            if (diffDays <= 0) {
                statusBadge = `<span class="badge bg-danger">Today</span>`;
            } else if (diffDays === 1) {
                statusBadge = `<span class="badge bg-danger">Tomorrow</span>`;
            } else if (diffDays <= 7) {
                statusBadge = `<span class="badge bg-warning">In ${diffDays} days</span>`;
            } else {
                statusBadge = `<span class="badge bg-secondary">In ${Math.floor(diffDays / 7)} weeks</span>`;
            }

            const row = `
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="exam-icon bg-primary-subtle text-primary rounded p-2 me-3">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div>
                                <h6 class="mb-0">${exam.name}</h6>
                                <small class="text-muted">${exam.questions_count || 'N/A'} questions</small>
                            </div>
                        </div>
                    </td>
                    <td>${exam.course}</td>
                    <td>${formattedDate}<br><small class="text-muted">${formattedTime}</small></td>
                    <td>${exam.duration_minutes} minutes</td>
                    <td>${statusBadge}</td>
                    <td>
                        <button class="btn btn-sm btn-primary btn-details" data-exam-id="${exam.exam_id}">
                            <i class="fas fa-eye me-1"></i> Details
                        </button>
                    </td>
                </tr>
            `;
            examsTableBody.insertAdjacentHTML('beforeend', row);
        });
    };

    const showError = (message) => {
        examsTableBody.innerHTML = '';
        loadingRow.classList.add('d-none');
        emptyRow.querySelector('td').textContent = message;
        emptyRow.classList.remove('d-none');
    };

    window.previewExam = (examId) => {
        const exam = allExams.find(e => e.exam_id === examId);
        const examDetails = exam || { exam_id: examId, name: 'Unknown Exam' };

        Swal.fire({
            title: 'Exam Details',
            html: `
                <div class="text-start">
                    <p><strong>Exam:</strong> ${examDetails.name}</p>
                    <p><strong>Course:</strong> ${examDetails.course || 'N/A'}</p>
                    <p><strong>Instructions:</strong> This exam will test your knowledge of key concepts covered in the course. Read each question carefully before answering.</p>
                    <p><strong>Requirements:</strong></p>
                    <ul>
                        <li>Stable internet connection</li>
                        <li>Webcam and microphone access</li>
                        <li>Quiet environment</li>
                        <li>Photo ID for verification</li>
                    </ul>
                    <p><strong>Note:</strong> Proctoring will be enabled for this exam. Any suspicious activity will be flagged for review.</p>
                </div>
            `,
            icon: 'info',
            confirmButtonText: 'Got it',
            width: '600px'
        });
    };

    // Event Listeners
    courseFilter.addEventListener('change', applyFilters);
    dateFilter.addEventListener('change', applyFilters);
    examSearch.addEventListener('input', applyFilters);
    document.querySelector('#examSearch + .btn').addEventListener('click', applyFilters);

    examsTableBody.addEventListener('click', (e) => {
        const detailsButton = e.target.closest('.btn-details');
        if (detailsButton) {
            const examId = detailsButton.dataset.examId;
            previewExam(examId);
        }
    });

    const fetchStudyResources = async () => {
        try {
            // Fetch the 3 most recent resources
            const response = await fetch('/NewFolder/student/backend/api/resources.php?sort=newest&per_page=3');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();
            if (data.success && data.items) {
                renderStudyResources(data.items);
            } else {
                showResourcesError('Failed to load resources.');
            }
        } catch (error) {
            console.error('Fetch resources error:', error);
            showResourcesError('Could not connect to the server.');
        }
    };

    const renderStudyResources = (resources) => {
        resourcesLoading.classList.add('d-none');
        studyResourcesList.innerHTML = ''; // Clear placeholders

        if (resources.length === 0) {
            resourcesEmpty.classList.remove('d-none');
            return;
        }

        resources.forEach(resource => {
            let iconClass = 'fas fa-file-alt'; // Default icon
            let iconColor = 'text-secondary';
            let actionIcon = 'fas fa-download';

            if (resource.type === 'pdf') {
                iconClass = 'fas fa-file-pdf';
                iconColor = 'text-danger';
            } else if (resource.type === 'video') {
                iconClass = 'fas fa-video';
                iconColor = 'text-success';
                actionIcon = 'fas fa-play';
            }

            const resourceItem = `
                <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                    <div class="d-flex align-items-center">
                        <i class="${iconClass} ${iconColor} me-3"></i>
                        <div>
                            <h6 class="mb-0">${resource.title}</h6>
                            <small class="text-muted">${new Date(resource.created_at).toLocaleDateString()}</small>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-outline-primary">
                        <i class="${actionIcon}"></i>
                    </button>
                </li>
            `;
            studyResourcesList.insertAdjacentHTML('beforeend', resourceItem);
        });
    };

    const showResourcesError = (message) => {
        resourcesLoading.classList.add('d-none');
        resourcesEmpty.textContent = message;
        resourcesEmpty.classList.remove('d-none');
    };

    const renderExamTips = () => {
        examTipsContainer.innerHTML = '';
        examTips.forEach(tip => {
            const tipHtml = `
                <div class="d-flex mb-3">
                    <div class="tip-icon bg-${tip.color}-subtle text-${tip.color} rounded p-2 me-3">
                        <i class="${tip.icon}"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">${tip.title}</h6>
                        <p class="mb-0 text-muted">${tip.text}</p>
                    </div>
                </div>
            `;
            examTipsContainer.insertAdjacentHTML('beforeend', tipHtml);
        });
    };

    const toICSFormat = (date) => {
        return date.toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z';
    };

    const generateICS = (exams) => {
        let icsContent = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//CNAHS//Upcoming Exams//EN',
        ];

        exams.forEach(exam => {
            const startDate = new Date(exam.available_from);
            const endDate = new Date(startDate.getTime() + exam.duration_minutes * 60000);
            const now = new Date();

            icsContent.push(
                'BEGIN:VEVENT',
                `UID:${exam.exam_id}@cnahs.com`,
                `DTSTAMP:${toICSFormat(now)}`,
                `DTSTART:${toICSFormat(startDate)}`,
                `DTEND:${toICSFormat(endDate)}`,
                `SUMMARY:${exam.name} (${exam.course})`,
                `DESCRIPTION:Exam: ${exam.name}\nCourse: ${exam.course}\nDuration: ${exam.duration_minutes} minutes`,
                'END:VEVENT'
            );
        });

        icsContent.push('END:VCALENDAR');
        return icsContent.join('\r\n');
    };

    const downloadICS = (filename, content) => {
        const element = document.createElement('a');
        element.setAttribute('href', 'data:text/calendar;charset=utf-8,' + encodeURIComponent(content));
        element.setAttribute('download', filename);
        element.style.display = 'none';
        document.body.appendChild(element);
        element.click();
        document.body.removeChild(element);
    };

    // Add event listener for the sync button
    if (syncCalendarBtn) {
        syncCalendarBtn.addEventListener('click', () => {
            if (allExams.length > 0) {
                const icsData = generateICS(allExams);
                downloadICS('upcoming-exams.ics', icsData);
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'No Exams to Sync',
                    text: 'There are no upcoming exams to add to your calendar.'
                });
            }
        });
    }

    // Initial Fetches & Renders
    fetchExams();
    fetchStudyResources();
    renderExamTips();
});

document.addEventListener('DOMContentLoaded', function() {
    // DOM Elements
    const historyTableBody = document.getElementById('historyTableBody');
    const loadingRow = document.getElementById('loadingRow');
    const emptyRow = document.getElementById('emptyRow');
    const courseFilter = document.getElementById('courseFilter');

    // Summary Stat Elements
    const totalExamsStat = document.getElementById('totalExamsStat');
    const averageScoreStat = document.getElementById('averageScoreStat');
    const highestScoreStat = document.getElementById('highestScoreStat');
    const completionRateStat = document.getElementById('completionRateStat');

    const fetchExamHistory = async () => {
        try {
            const response = await fetch('/NewFolder/student/backend/api/exams.php?type=completed');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();

            if (data.success) {
                renderHistory(data.items || []);
                if (data.summary) {
                    renderSummary(data.summary);
                }
                if (data.courses) {
                    renderCourseFilter(data.courses);
                }
            } else {
                renderHistory([]);
            }
        } catch (error) {
            console.error('Error fetching exam history:', error);
            renderHistory([]);
            loadingRow.classList.add('d-none');
            emptyRow.classList.remove('d-none');
            emptyRow.querySelector('p').textContent = 'Failed to load exam history.';
        }
    };

    const renderSummary = (summary) => {
        totalExamsStat.textContent = summary.totalExams || '0';
        averageScoreStat.textContent = `${summary.averageScore || '0'}%`;
        highestScoreStat.textContent = `${summary.highestScore || '0'}%`;
        completionRateStat.textContent = `${summary.completionRate || '0'}%`;
    };

    const renderCourseFilter = (courses) => {
        courseFilter.innerHTML = '<option value="">All Courses</option>'; // Reset
        courses.forEach(course => {
            const option = document.createElement('option');
            option.value = course.toLowerCase().replace(/\s+/g, '-');
            option.textContent = course;
            courseFilter.appendChild(option);
        });
    };

    const renderHistory = (exams) => {
        loadingRow.classList.add('d-none');
        historyTableBody.innerHTML = '';

        if (exams.length === 0) {
            emptyRow.classList.remove('d-none');
            historyTableBody.appendChild(emptyRow);
            return;
        }

        emptyRow.classList.add('d-none');
        exams.forEach(exam => {
            const dateTaken = new Date(exam.date_taken).toLocaleString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });

            const row = `
                <tr>
                    <td>
                        <strong>${exam.name}</strong>
                        <div class="text-muted small">${exam.course}</div>
                    </td>
                    <td>${dateTaken}</td>
                    <td><span class="fw-bold text-success">${exam.score_percent}%</span></td>
                    <td>${exam.class_average}%</td>
                    <td>${exam.percentile}th</td>
                    <td>
                        <button class="btn btn-outline-primary btn-sm" onclick="viewResults('${exam.exam_id}')">
                            <i class="fas fa-chart-line me-1"></i> View Results
                        </button>
                    </td>
                </tr>
            `;
            historyTableBody.insertAdjacentHTML('beforeend', row);
        });
    };

    window.viewResults = (examId) => {
        Swal.fire(
            'View Results',
            `This would show detailed results for exam ${examId}. This feature is coming soon!`,
            'info'
        );
    };

    fetchExamHistory();
});

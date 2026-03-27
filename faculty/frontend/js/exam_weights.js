/**
 * Faculty Exam Weight Management
 * Handles weight setting, updating, and viewing
 * 
 * @version 1.0.0
 * @date 2025-10-12
 */

let currentCourse = '';
let courseWeights = {};
let allCourses = [];
let availableExams = {};

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadCourses();
    setupEventListeners();
});

/**
 * Setup event listeners
 */
function setupEventListeners() {
    // Course filter change
    document.getElementById('courseFilter').addEventListener('change', function() {
        currentCourse = this.value;
        if (currentCourse) {
            loadCourseWeights(currentCourse);
        } else {
            clearWeightsTable();
        }
    });
    
    // Weight course change in modal
    document.getElementById('weightCourse').addEventListener('change', function() {
        const course = this.value;
        if (course) {
            loadExamsForCourse(course);
            updateWeightInfo(course);
        } else {
            document.getElementById('weightExam').innerHTML = '<option value="">Select Course First</option>';
        }
    });
    
    // Weight value change
    document.getElementById('weightValue').addEventListener('input', function() {
        const course = document.getElementById('weightCourse').value;
        if (course) {
            updateWeightInfo(course);
        }
    });
}

/**
 * Load all courses
 */
async function loadCourses() {
    try {
        const response = await fetch('../../backend/api/exam_weights.php?summary=1');
        const data = await response.json();
        
        if (data.success) {
            allCourses = data.data;
            populateCourseFilters();
            loadWeightSummary();
        } else {
            showError('Failed to load courses: ' + data.message);
        }
    } catch (error) {
        console.error('Error loading courses:', error);
        showError('Failed to load courses');
    }
}

/**
 * Populate course filter dropdowns
 */
function populateCourseFilters() {
    const courseFilter = document.getElementById('courseFilter');
    const weightCourse = document.getElementById('weightCourse');
    
    // Get unique courses from summary
    const courses = [...new Set(allCourses.map(c => c.course))];
    
    // Populate filter
    courseFilter.innerHTML = '<option value="">All Courses</option>';
    courses.forEach(course => {
        const option = document.createElement('option');
        option.value = course;
        option.textContent = course;
        courseFilter.appendChild(option);
    });
    
    // Populate modal
    weightCourse.innerHTML = '<option value="">Select Course</option>';
    courses.forEach(course => {
        const option = document.createElement('option');
        option.value = course;
        option.textContent = course;
        weightCourse.appendChild(option);
    });
}

/**
 * Load weight summary
 */
function loadWeightSummary() {
    const container = document.getElementById('summaryCards');
    
    if (allCourses.length === 0) {
        container.innerHTML = `
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No exam weights configured yet. Click "Set Exam Weight" to get started.
                </div>
            </div>
        `;
        return;
    }
    
    let html = '';
    
    allCourses.forEach(course => {
        const totalWeight = parseFloat(course.total_weight);
        const isComplete = totalWeight === 100;
        const isOver = totalWeight > 100;
        
        let statusClass = 'weight-incomplete';
        let statusIcon = 'fa-exclamation-triangle';
        let statusText = 'Incomplete';
        let progressClass = 'bg-warning';
        
        if (isComplete) {
            statusClass = 'weight-complete';
            statusIcon = 'fa-check-circle';
            statusText = 'Complete';
            progressClass = 'bg-success';
        } else if (isOver) {
            statusClass = 'weight-over';
            statusIcon = 'fa-times-circle';
            statusText = 'Over 100%';
            progressClass = 'bg-danger';
        }
        
        html += `
            <div class="col-md-6 col-lg-4 mb-3">
                <div class="card weight-card ${statusClass} h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="card-title mb-1">${course.course}</h5>
                                <small class="text-muted">${course.total_exams} exam(s)</small>
                            </div>
                            <span class="badge ${progressClass} weight-badge">
                                ${totalWeight.toFixed(1)}%
                            </span>
                        </div>
                        
                        <div class="progress progress-weight mb-3">
                            <div class="progress-bar ${progressClass}" 
                                 role="progressbar" 
                                 style="width: ${Math.min(totalWeight, 100)}%"
                                 aria-valuenow="${totalWeight}" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                                ${totalWeight.toFixed(1)}%
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">
                                <i class="fas ${statusIcon} me-1"></i>
                                ${statusText}
                            </span>
                            <button class="btn btn-sm btn-outline-primary" 
                                    onclick="viewCourseWeights('${course.course}')">
                                <i class="fas fa-eye me-1"></i>View
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

/**
 * View course weights
 */
function viewCourseWeights(course) {
    document.getElementById('courseFilter').value = course;
    currentCourse = course;
    loadCourseWeights(course);
    
    // Scroll to table
    document.getElementById('weightsTableContainer').scrollIntoView({ behavior: 'smooth' });
}

/**
 * Load weights for a specific course
 */
async function loadCourseWeights(course) {
    try {
        const response = await fetch(`../../backend/api/exam_weights.php?course=${encodeURIComponent(course)}`);
        const data = await response.json();
        
        if (data.success) {
            courseWeights[course] = data.data;
            displayCourseWeights(data.data);
        } else {
            showError('Failed to load weights: ' + data.message);
        }
    } catch (error) {
        console.error('Error loading course weights:', error);
        showError('Failed to load course weights');
    }
}

/**
 * Display course weights in table
 */
function displayCourseWeights(data) {
    const container = document.getElementById('weightsTableContainer');
    document.getElementById('selectedCourseName').textContent = `- ${data.course}`;
    
    if (data.weights.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <p class="text-muted">No weights configured for this course yet</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWeightModal">
                    <i class="fas fa-plus me-2"></i>Add First Weight
                </button>
            </div>
        `;
        return;
    }
    
    const totalWeight = parseFloat(data.total_weight);
    const isComplete = totalWeight === 100;
    const remaining = data.remaining;
    
    let statusHtml = '';
    if (isComplete) {
        statusHtml = `
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                Weight distribution is complete (100%)
            </div>
        `;
    } else if (totalWeight > 100) {
        statusHtml = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Weight exceeds 100% by ${(totalWeight - 100).toFixed(2)}%
            </div>
        `;
    } else {
        statusHtml = `
            <div class="alert alert-warning">
                <i class="fas fa-info-circle me-2"></i>
                ${remaining.toFixed(2)}% remaining to reach 100%
            </div>
        `;
    }
    
    let tableHtml = `
        ${statusHtml}
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Exam</th>
                        <th>Category</th>
                        <th>Weight</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    data.weights.forEach(weight => {
        const categoryColors = {
            'quiz': 'info',
            'midterm': 'warning',
            'final': 'danger',
            'project': 'success',
            'assignment': 'secondary'
        };
        
        const categoryColor = categoryColors[weight.category] || 'secondary';
        
        tableHtml += `
            <tr class="exam-item">
                <td>
                    <strong>${weight.exam_title}</strong><br>
                    <small class="text-muted">ID: ${weight.exam_id}</small>
                </td>
                <td>
                    <span class="badge bg-${categoryColor} category-badge">
                        ${weight.category.charAt(0).toUpperCase() + weight.category.slice(1)}
                    </span>
                </td>
                <td>
                    <strong class="text-primary">${parseFloat(weight.weight).toFixed(2)}%</strong>
                </td>
                <td>
                    <span class="badge bg-${weight.exam_status === 'active' ? 'success' : 'secondary'}">
                        ${weight.exam_status}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" 
                            onclick="editWeight('${data.course}', ${weight.exam_id})"
                            title="Edit Weight">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" 
                            onclick="deleteWeight('${data.course}', ${weight.exam_id}, '${weight.exam_title}')"
                            title="Delete Weight">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    });
    
    tableHtml += `
                </tbody>
                <tfoot>
                    <tr class="table-active">
                        <td colspan="2"><strong>Total</strong></td>
                        <td><strong class="text-primary">${totalWeight.toFixed(2)}%</strong></td>
                        <td colspan="2">
                            ${isComplete ? 
                                '<span class="badge bg-success">Complete</span>' : 
                                '<span class="badge bg-warning">Incomplete</span>'}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    `;
    
    container.innerHTML = tableHtml;
}

/**
 * Load exams for a course
 */
async function loadExamsForCourse(course) {
    try {
        // Get all exams for this course
        const response = await fetch(`../../backend/api/exams.php?course=${encodeURIComponent(course)}`);
        const data = await response.json();
        
        if (data.success) {
            const examSelect = document.getElementById('weightExam');
            examSelect.innerHTML = '<option value="">Select Exam</option>';
            
            data.data.forEach(exam => {
                const option = document.createElement('option');
                option.value = exam.id;
                option.textContent = `${exam.title} (${exam.status})`;
                examSelect.appendChild(option);
            });
            
            availableExams[course] = data.data;
        }
    } catch (error) {
        console.error('Error loading exams:', error);
    }
}

/**
 * Update weight info in modal
 */
function updateWeightInfo(course) {
    const weightValue = parseFloat(document.getElementById('weightValue').value) || 0;
    const isEdit = document.getElementById('isEdit').value === '1';
    const examId = document.getElementById('weightExam').value;
    
    const courseData = allCourses.find(c => c.course === course);
    if (!courseData) return;
    
    let currentTotal = parseFloat(courseData.total_weight);
    
    // If editing, subtract the old weight
    if (isEdit && examId && courseWeights[course]) {
        const oldWeight = courseWeights[course].weights.find(w => w.exam_id == examId);
        if (oldWeight) {
            currentTotal -= parseFloat(oldWeight.weight);
        }
    }
    
    const newTotal = currentTotal + weightValue;
    const remaining = 100 - newTotal;
    
    const infoDiv = document.getElementById('weightInfo');
    const infoText = document.getElementById('weightInfoText');
    
    if (weightValue > 0) {
        infoDiv.style.display = 'block';
        
        if (newTotal > 100) {
            infoDiv.className = 'alert alert-danger';
            infoText.textContent = `Total would be ${newTotal.toFixed(2)}% (exceeds 100% by ${(newTotal - 100).toFixed(2)}%)`;
        } else if (newTotal === 100) {
            infoDiv.className = 'alert alert-success';
            infoText.textContent = `Total would be 100% (complete!)`;
        } else {
            infoDiv.className = 'alert alert-info';
            infoText.textContent = `Total would be ${newTotal.toFixed(2)}% (${remaining.toFixed(2)}% remaining)`;
        }
    } else {
        infoDiv.style.display = 'none';
    }
}

/**
 * Save weight (create or update)
 */
async function saveWeight() {
    const form = document.getElementById('weightForm');
    const isEdit = document.getElementById('isEdit').value === '1';
    
    const formData = {
        exam_id: parseInt(document.getElementById('weightExam').value),
        course: document.getElementById('weightCourse').value,
        weight: parseFloat(document.getElementById('weightValue').value),
        category: document.getElementById('weightCategory').value
    };
    
    // Validate
    if (!formData.exam_id || !formData.course || !formData.weight || !formData.category) {
        showError('Please fill in all required fields');
        return;
    }
    
    try {
        const method = isEdit ? 'PUT' : 'POST';
        const response = await fetch('../../backend/api/exam_weights.php', {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showSuccess(data.message);
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('addWeightModal'));
            modal.hide();
            
            // Reset form
            form.reset();
            document.getElementById('isEdit').value = '0';
            
            // Reload data
            await loadCourses();
            if (currentCourse === formData.course) {
                await loadCourseWeights(formData.course);
            }
        } else {
            showError(data.message);
        }
    } catch (error) {
        console.error('Error saving weight:', error);
        showError('Failed to save weight');
    }
}

/**
 * Edit weight
 */
async function editWeight(course, examId) {
    try {
        const response = await fetch(`../../backend/api/exam_weights.php?exam_id=${examId}&course=${encodeURIComponent(course)}`);
        const data = await response.json();
        
        if (data.success) {
            const weight = data.data;
            
            // Populate form
            document.getElementById('weightCourse').value = weight.course;
            document.getElementById('weightExam').value = weight.exam_id;
            document.getElementById('weightCategory').value = weight.category;
            document.getElementById('weightValue').value = parseFloat(weight.weight);
            document.getElementById('isEdit').value = '1';
            document.getElementById('modalTitle').textContent = 'Edit Exam Weight';
            
            // Load exams for course
            await loadExamsForCourse(weight.course);
            document.getElementById('weightExam').value = weight.exam_id;
            
            // Update info
            updateWeightInfo(weight.course);
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('addWeightModal'));
            modal.show();
        }
    } catch (error) {
        console.error('Error loading weight:', error);
        showError('Failed to load weight details');
    }
}

/**
 * Delete weight
 */
async function deleteWeight(course, examId, examTitle) {
    if (!confirm(`Are you sure you want to remove the weight for "${examTitle}"?\n\nThis will trigger grade recomputation for all students in this course.`)) {
        return;
    }
    
    try {
        const response = await fetch(`../../backend/api/exam_weights.php?exam_id=${examId}&course=${encodeURIComponent(course)}`, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showSuccess(data.message);
            
            // Reload data
            await loadCourses();
            if (currentCourse === course) {
                await loadCourseWeights(course);
            }
        } else {
            showError(data.message);
        }
    } catch (error) {
        console.error('Error deleting weight:', error);
        showError('Failed to delete weight');
    }
}

/**
 * Clear weights table
 */
function clearWeightsTable() {
    document.getElementById('weightsTableContainer').innerHTML = `
        <div class="text-center py-5">
            <i class="fas fa-book fa-3x text-muted mb-3"></i>
            <p class="text-muted">Select a course to view exam weights</p>
        </div>
    `;
    document.getElementById('selectedCourseName').textContent = '';
}

/**
 * Show success message
 */
function showSuccess(message) {
    // You can implement a toast notification here
    alert(message);
}

/**
 * Show error message
 */
function showError(message) {
    // You can implement a toast notification here
    alert('Error: ' + message);
}

// Reset modal when closed
document.getElementById('addWeightModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('weightForm').reset();
    document.getElementById('isEdit').value = '0';
    document.getElementById('modalTitle').textContent = 'Set Exam Weight';
    document.getElementById('weightInfo').style.display = 'none';
});

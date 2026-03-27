/**
 * Resources Hub V2.0 - Enhanced JavaScript
 * Features: Real-time search, Advanced filters, Drag-drop, Modals
 */

class ResourcesHub {
    constructor() {
        this.resources = [];
        this.categories = [];
        this.currentFilter = 'all';
        this.currentCategory = 'all';
        this.currentView = 'grid';
        this.searchTerm = '';
        
        this.init();
    }

    init() {
        this.loadCategories();
        this.loadResources();
        this.setupEventListeners();
        this.setupDragDrop();
    }

    setupEventListeners() {
        // Search
        $('#searchInput').on('input', (e) => {
            this.searchTerm = e.target.value.toLowerCase();
            this.filterResources();
        });

        // Type filters
        $('.filter-btn').on('click', (e) => {
            $('.filter-btn').removeClass('active');
            $(e.currentTarget).addClass('active');
            this.currentFilter = $(e.currentTarget).data('type');
            this.filterResources();
        });

        // View toggle
        $('.view-toggle button').on('click', (e) => {
            $('.view-toggle button').removeClass('active');
            $(e.currentTarget).addClass('active');
            this.currentView = $(e.currentTarget).data('view');
            this.renderResources();
        });

        // Category filter
        $(document).on('click', '.category-item', (e) => {
            $('.category-item').removeClass('active');
            $(e.currentTarget).addClass('active');
            this.currentCategory = $(e.currentTarget).data('category');
            this.filterResources();
        });
    }

    setupDragDrop() {
        const dropZone = document.body;
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
            });
        });

        dropZone.addEventListener('dragenter', () => {
            this.showDropZone();
        });

        dropZone.addEventListener('drop', (e) => {
            this.hideDropZone();
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                this.handleFileUpload(files[0]);
            }
        });
    }

    showDropZone() {
        if (!$('#dropZoneOverlay').length) {
            const overlay = `
                <div id="dropZoneOverlay" style="
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(102, 126, 234, 0.95);
                    backdrop-filter: blur(10px);
                    z-index: 10000;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    animation: fadeIn 0.3s;
                ">
                    <div style="text-align: center; color: white;">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 5rem; margin-bottom: 1rem;"></i>
                        <h2 style="font-weight: 700; margin-bottom: 0.5rem;">Drop your file here</h2>
                        <p style="opacity: 0.9;">PDF or Video files supported</p>
                    </div>
                </div>
            `;
            $('body').append(overlay);
            
            $('#dropZoneOverlay').on('dragleave', (e) => {
                if (e.target.id === 'dropZoneOverlay') {
                    this.hideDropZone();
                }
            });
        }
    }

    hideDropZone() {
        $('#dropZoneOverlay').fadeOut(200, function() {
            $(this).remove();
        });
    }

    async loadCategories() {
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/resources/get_categories.php');
            const data = await response.json();
            
            if (data.success) {
                this.categories = data.categories;
                this.renderCategories();
            }
        } catch (error) {
            console.error('Error loading categories:', error);
        }
    }

    async loadResources() {
        this.showLoading();
        
        try {
            const response = await fetch('/NewFolder/faculty/backend/api/resources/get_resources.php');
            const data = await response.json();
            
            if (data.success) {
                this.resources = data.resources;
                this.updateStatistics(data.statistics);
                this.renderResources();
            }
        } catch (error) {
            console.error('Error loading resources:', error);
            this.showToast('Error loading resources', 'error');
        } finally {
            this.hideLoading();
        }
    }

    renderCategories() {
        const container = $('#categoriesList');
        let html = `
            <div class="category-item active" data-category="all">
                <div class="category-name">
                    <span class="category-color" style="background: #667eea;"></span>
                    All Resources
                </div>
                <span class="category-count">${this.resources.length}</span>
            </div>
        `;

        this.categories.forEach(cat => {
            const count = this.resources.filter(r => r.category_id == cat.id).length;
            html += `
                <div class="category-item" data-category="${cat.id}">
                    <div class="category-name">
                        <span class="category-color" style="background: ${cat.color};"></span>
                        ${this.escapeHtml(cat.name)}
                    </div>
                    <span class="category-count">${count}</span>
                </div>
            `;
        });

        container.html(html);
    }

    filterResources() {
        let filtered = this.resources;

        // Filter by type
        if (this.currentFilter !== 'all') {
            filtered = filtered.filter(r => r.type === this.currentFilter);
        }

        // Filter by category
        if (this.currentCategory !== 'all') {
            filtered = filtered.filter(r => r.category_id == this.currentCategory);
        }

        // Filter by search
        if (this.searchTerm) {
            filtered = filtered.filter(r => 
                r.title.toLowerCase().includes(this.searchTerm) ||
                r.description.toLowerCase().includes(this.searchTerm)
            );
        }

        this.renderResources(filtered);
    }

    renderResources(resources = this.resources) {
        const container = $('#resourcesGrid');
        const emptyState = $('#emptyState');

        if (resources.length === 0) {
            container.hide();
            emptyState.show();
            return;
        }

        emptyState.hide();
        container.show();

        let html = '';
        resources.forEach(resource => {
            html += this.createResourceCard(resource);
        });

        container.html(html);
    }

    createResourceCard(resource) {
        const typeClass = resource.type === 'pdf' ? 'pdf' : 'video';
        const icon = resource.type === 'pdf' ? 'fa-file-pdf' : 'fa-play-circle';
        const actionText = resource.type === 'pdf' ? 'Read PDF' : 'Watch Video';
        const date = new Date(resource.created_at).toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
        
        return `
            <div class="resource-card" data-id="${resource.id}">
                <div class="resource-card-header">
                    <div class="resource-icon-wrap ${typeClass}">
                        <i class="fas ${icon}"></i>
                    </div>
                    <button class="resource-menu-btn" onclick="event.stopPropagation(); showResourceMenu(${resource.id})">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                </div>
                <div class="resource-body">
                    <h3 class="resource-title">${this.escapeHtml(resource.title)}</h3>
                    <p class="resource-description">${this.escapeHtml(resource.description || '')}</p>
                    
                    <div class="resource-meta">
                        <span class="resource-type-badge ${typeClass}">${resource.type.toUpperCase()}</span>
                        <div class="meta-item">
                            <i class="far fa-clock"></i>
                            <span>${date}</span>
                        </div>
                    </div>
                </div>
                <div class="resource-card-footer">
                    <button class="resource-action-btn ${typeClass}" onclick="event.stopPropagation(); resourcesHub.previewResource(${resource.id})">
                        <i class="fas ${resource.type === 'pdf' ? 'fa-book-open' : 'fa-play'}"></i>
                        ${actionText}
                    </button>
                </div>
            </div>
        `;
    }

    updateStatistics(stats) {
        $('#totalResources').text(stats.total || 0);
        $('#totalPDFs').text(stats.pdf_count || 0);
        $('#totalVideos').text(stats.video_count || 0);
        $('#totalViews').text(stats.total_views || 0);
    }

    async handleFileUpload(file) {
        // Detect file type
        const isPDF = file.type === 'application/pdf';
        const isVideo = file.type.startsWith('video/');

        if (!isPDF && !isVideo) {
            this.showToast('Please upload a PDF or video file', 'error');
            return;
        }

        const type = isPDF ? 'pdf' : 'video';
        showUploadModal(type, file);
    }

    async previewResource(id) {
        const resource = this.resources.find(r => r.id === id);
        if (!resource) return;

        if (resource.type === 'pdf') {
            window.open(resource.file_path, '_blank');
        } else {
            showVideoPreviewModal(resource);
        }
    }

    async editResource(id) {
        const resource = this.resources.find(r => r.id === id);
        if (!resource) return;

        showEditModal(resource);
    }

    async deleteResource(id) {
        const result = await Swal.fire({
            title: 'Delete Resource?',
            text: 'This action cannot be undone',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel'
        });

        if (!result.isConfirmed) return;

        this.showLoading();

        try {
            const response = await fetch('/NewFolder/faculty/backend/api/resources/delete.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });

            const data = await response.json();

            if (data.success) {
                this.showToast('Resource deleted successfully', 'success');
                this.loadResources();
            } else {
                this.showToast(data.message || 'Failed to delete resource', 'error');
            }
        } catch (error) {
            console.error('Error deleting resource:', error);
            this.showToast('Error deleting resource', 'error');
        } finally {
            this.hideLoading();
        }
    }

    showLoading() {
        $('#loadingOverlay').fadeIn(200);
    }

    hideLoading() {
        $('#loadingOverlay').fadeOut(200);
    }

    showToast(message, type = 'success') {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });

        Toast.fire({
            icon: type,
            title: message
        });
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Resource Menu Dropdown
function showResourceMenu(resourceId) {
    const resource = resourcesHub.resources.find(r => r.id === resourceId);
    if (!resource) return;

    // Create dropdown menu
    const menuHtml = `
        <div class="resource-dropdown-menu" id="resourceMenu-${resourceId}" style="
            position: fixed;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            padding: 0.5rem;
            min-width: 160px;
            z-index: 1000;
            border: 1px solid #f0f0f0;
        ">
            <button class="dropdown-item" onclick="resourcesHub.editResource(${resourceId}); closeResourceMenu();" style="
                width: 100%;
                padding: 0.625rem 0.875rem;
                border: none;
                background: transparent;
                border-radius: 8px;
                text-align: left;
                cursor: pointer;
                display: flex;
                align-items: center;
                gap: 0.625rem;
                font-size: 0.875rem;
                color: #374151;
                transition: all 0.15s ease;
            " onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='transparent'">
                <i class="fas fa-edit" style="color: #3b82f6;"></i> Edit
            </button>
            <button class="dropdown-item" onclick="resourcesHub.deleteResource(${resourceId}); closeResourceMenu();" style="
                width: 100%;
                padding: 0.625rem 0.875rem;
                border: none;
                background: transparent;
                border-radius: 8px;
                text-align: left;
                cursor: pointer;
                display: flex;
                align-items: center;
                gap: 0.625rem;
                font-size: 0.875rem;
                color: #ef4444;
                transition: all 0.15s ease;
            " onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background='transparent'">
                <i class="fas fa-trash-alt"></i> Delete
            </button>
        </div>
    `;

    // Remove any existing menus
    $('.resource-dropdown-menu').remove();

    // Add menu to body
    $('body').append(menuHtml);

    // Position menu near the clicked button
    const btn = event.target.closest('.resource-menu-btn');
    const rect = btn.getBoundingClientRect();
    const menu = $(`#resourceMenu-${resourceId}`);
    
    menu.css({
        top: rect.bottom + 8 + 'px',
        left: rect.right - 160 + 'px'
    });

    // Close menu when clicking outside
    setTimeout(() => {
        $(document).one('click', function(e) {
            if (!$(e.target).closest('.resource-dropdown-menu').length) {
                closeResourceMenu();
            }
        });
    }, 0);
}

function closeResourceMenu() {
    $('.resource-dropdown-menu').fadeOut(150, function() {
        $(this).remove();
    });
}
function showUploadModal(type = null, file = null) {
    Swal.fire({
        title: type ? `Upload ${type.toUpperCase()}` : 'Upload Resource',
        html: `
            <div style="text-align: left;">
                ${!type ? `
                <div class="mb-3">
                    <label class="form-label">Resource Type</label>
                    <select id="uploadType" class="form-select">
                        <option value="pdf">PDF Document</option>
                        <option value="video">Video Lecture</option>
                    </select>
                </div>
                ` : ''}
                <div class="mb-3">
                    <label class="form-label">Title *</label>
                    <input type="text" id="uploadTitle" class="form-control" placeholder="Enter resource title">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea id="uploadDescription" class="form-control" rows="3" placeholder="Enter description"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select id="uploadCategory" class="form-select">
                        <option value="">No Category</option>
                    </select>
                </div>
                ${!file ? `
                <div class="mb-3">
                    <label class="form-label">File *</label>
                    <input type="file" id="uploadFile" class="form-control" accept="${type === 'pdf' ? '.pdf' : 'video/*'}">
                </div>
                ` : `<input type="hidden" id="uploadFile" />`}
            </div>
        `,
        width: 600,
        showCancelButton: true,
        confirmButtonText: 'Upload',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#11998e',
        didOpen: () => {
            // Populate categories
            resourcesHub.categories.forEach(cat => {
                $('#uploadCategory').append(`<option value="${cat.id}">${cat.name}</option>`);
            });

            if (file) {
                // Store file reference
                $('#uploadFile')[0].file = file;
            }
        },
        preConfirm: () => {
            const title = $('#uploadTitle').val();
            const description = $('#uploadDescription').val();
            const category = $('#uploadCategory').val();
            const fileInput = file || $('#uploadFile')[0].files[0];
            const resourceType = type || $('#uploadType').val();

            if (!title) {
                Swal.showValidationMessage('Please enter a title');
                return false;
            }

            if (!fileInput) {
                Swal.showValidationMessage('Please select a file');
                return false;
            }

            return { title, description, category, file: fileInput, type: resourceType };
        }
    }).then(async (result) => {
        if (result.isConfirmed) {
            await uploadResource(result.value);
        }
    });
}

// Upload function
async function uploadResource(data) {
    resourcesHub.showLoading();

    const formData = new FormData();
    formData.append('type', data.type);
    formData.append('title', data.title);
    formData.append('description', data.description);
    formData.append('category_id', data.category);
    formData.append('file', data.file);

    try {
        const response = await fetch('/NewFolder/faculty/backend/api/resources/upload.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            resourcesHub.showToast('Resource uploaded successfully!', 'success');
            resourcesHub.loadResources();
        } else {
            resourcesHub.showToast(result.message || 'Upload failed', 'error');
        }
    } catch (error) {
        console.error('Upload error:', error);
        resourcesHub.showToast('Error uploading resource', 'error');
    } finally {
        resourcesHub.hideLoading();
    }
}

// Edit Modal
function showEditModal(resource) {
    Swal.fire({
        title: 'Edit Resource',
        html: `
            <div style="text-align: left;">
                <div class="mb-3">
                    <label class="form-label">Title *</label>
                    <input type="text" id="editTitle" class="form-control" value="${resourcesHub.escapeHtml(resource.title)}">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea id="editDescription" class="form-control" rows="3">${resourcesHub.escapeHtml(resource.description || '')}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select id="editCategory" class="form-select">
                        <option value="">No Category</option>
                    </select>
                </div>
            </div>
        `,
        width: 600,
        showCancelButton: true,
        confirmButtonText: 'Save Changes',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#3b82f6',
        didOpen: () => {
            resourcesHub.categories.forEach(cat => {
                const selected = cat.id == resource.category_id ? 'selected' : '';
                $('#editCategory').append(`<option value="${cat.id}" ${selected}>${cat.name}</option>`);
            });
        },
        preConfirm: () => {
            const title = $('#editTitle').val();
            if (!title) {
                Swal.showValidationMessage('Please enter a title');
                return false;
            }
            return {
                id: resource.id,
                title,
                description: $('#editDescription').val(),
                category_id: $('#editCategory').val()
            };
        }
    }).then(async (result) => {
        if (result.isConfirmed) {
            await updateResource(result.value);
        }
    });
}

// Update function
async function updateResource(data) {
    resourcesHub.showLoading();

    try {
        const response = await fetch('/NewFolder/faculty/backend/api/resources/update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            resourcesHub.showToast('Resource updated successfully!', 'success');
            resourcesHub.loadResources();
        } else {
            resourcesHub.showToast(result.message || 'Update failed', 'error');
        }
    } catch (error) {
        console.error('Update error:', error);
        resourcesHub.showToast('Error updating resource', 'error');
    } finally {
        resourcesHub.hideLoading();
    }
}

// Video Preview Modal
function showVideoPreviewModal(resource) {
    Swal.fire({
        title: resource.title,
        html: `
            <video controls style="width: 100%; max-height: 400px; border-radius: 12px;">
                <source src="${resource.file_path}" type="${resource.mime_type}">
                Your browser does not support the video tag.
            </video>
        `,
        width: 800,
        showCloseButton: true,
        showConfirmButton: false
    });
}

// Add Category Modal
function showAddCategoryModal() {
    Swal.fire({
        title: 'Add Category',
        html: `
            <div style="text-align: left;">
                <div class="mb-3">
                    <label class="form-label">Category Name *</label>
                    <input type="text" id="categoryName" class="form-control" placeholder="e.g., Mathematics">
                </div>
                <div class="mb-3">
                    <label class="form-label">Color</label>
                    <input type="color" id="categoryColor" class="form-control" value="#667eea">
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Add Category',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#11998e',
        preConfirm: () => {
            const name = $('#categoryName').val();
            if (!name) {
                Swal.showValidationMessage('Please enter a category name');
                return false;
            }
            return {
                name,
                color: $('#categoryColor').val()
            };
        }
    }).then(async (result) => {
        if (result.isConfirmed) {
            await addCategory(result.value);
        }
    });
}

// Add category function
async function addCategory(data) {
    resourcesHub.showLoading();

    try {
        const response = await fetch('/NewFolder/faculty/backend/api/resources/add_category.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            resourcesHub.showToast('Category added successfully!', 'success');
            resourcesHub.loadCategories();
        } else {
            resourcesHub.showToast(result.message || 'Failed to add category', 'error');
        }
    } catch (error) {
        console.error('Error adding category:', error);
        resourcesHub.showToast('Error adding category', 'error');
    } finally {
        resourcesHub.hideLoading();
    }
}

// Initialize
let resourcesHub;
$(document).ready(() => {
    resourcesHub = new ResourcesHub();
});

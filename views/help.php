<?php include('includes/header.php'); ?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Help & Documentation</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Help</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Search Bar -->
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="input-group">
                        <input type="text" id="help-search" class="form-control" placeholder="Search for help topics...">
                        <div class="input-group-append">
                            <button id="search-btn" class="btn btn-primary">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Help Categories Menu -->
                <div class="col-md-3 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Help Categories</h3>
                        </div>
                        <div class="card-body p-0">
                            <ul class="nav nav-pills flex-column">
                                <li class="nav-item">
                                    <a href="#getting-started" class="nav-link active" data-toggle="tab">
                                        <i class="fas fa-play-circle mr-2"></i> Getting Started
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#exams-help" class="nav-link" data-toggle="tab">
                                        <i class="fas fa-file-alt mr-2"></i> Exam Management
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#questions-help" class="nav-link" data-toggle="tab">
                                        <i class="fas fa-question-circle mr-2"></i> Question Bank
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#live-exams-help" class="nav-link" data-toggle="tab">
                                        <i class="fas fa-clock mr-2"></i> Live Exams
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#grading-help" class="nav-link" data-toggle="tab">
                                        <i class="fas fa-check-square mr-2"></i> Grading
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#reports-help" class="nav-link" data-toggle="tab">
                                        <i class="fas fa-chart-bar mr-2"></i> Reports
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#analytics-help" class="nav-link" data-toggle="tab">
                                        <i class="fas fa-chart-line mr-2"></i> Analytics
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#violations-help" class="nav-link" data-toggle="tab">
                                        <i class="fas fa-exclamation-triangle mr-2"></i> Violations
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#faq" class="nav-link" data-toggle="tab">
                                        <i class="fas fa-question mr-2"></i> FAQ
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#contact-support" class="nav-link" data-toggle="tab">
                                        <i class="fas fa-headset mr-2"></i> Contact Support
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h3 class="card-title">Quick Links</h3>
                        </div>
                        <div class="card-body">
                            <div class="list-group">
                                <a href="/NewFolder/docs/Manual.md" target="_blank" rel="noopener" class="list-group-item list-group-item-action">
                                    <i class="fas fa-book mr-2 text-success"></i> User Manual
                                </a>
                                <a href="#" class="list-group-item list-group-item-action">
                                    <i class="fas fa-video mr-2 text-primary"></i> Video Tutorials
                                </a>
                                <a href="#" class="list-group-item list-group-item-action">
                                    <i class="fas fa-book mr-2 text-success"></i> Knowledge Base
                                </a>
                                <a href="#" class="list-group-item list-group-item-action">
                                    <i class="fas fa-ticket-alt mr-2 text-warning"></i> Submit a Ticket
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Help Content -->
                <div class="col-md-9">
                    <div class="tab-content">
                        <!-- Getting Started -->
                        <div class="tab-pane active" id="getting-started">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Getting Started with Faculty Examination System</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-4">
                                        <div class="col-md-12">
                                            <div class="callout callout-info">
                                                <h5>Welcome to the Faculty Examination System!</h5>
                                                <p>This guide will help you get started with using our comprehensive examination platform effectively.</p>
                                            </div>
                                            
                                            <h5 class="mt-4"><i class="fas fa-user-circle mr-2"></i> Setting Up Your Account</h5>
                                            <p>Before you begin using the system, ensure your profile is complete with the correct department, courses, and contact information.</p>
                                            <ol>
                                                <li>Click on your profile icon in the top right corner</li>
                                                <li>Select "Profile Settings" from the dropdown menu</li>
                                                <li>Fill in all required fields and click "Save Changes"</li>
                                            </ol>
                                            
                                            <h5 class="mt-4"><i class="fas fa-laptop mr-2"></i> System Overview</h5>
                                            <p>The Faculty Examination System consists of the following main components:</p>
                                            <ul>
                                                <li><strong>Dashboard:</strong> Overview of all system components and quick statistics</li>
                                                <li><strong>Exams:</strong> Create, manage, and schedule examinations</li>
                                                <li><strong>Question Bank:</strong> Store and organize exam questions by categories</li>
                                                <li><strong>Live Exams:</strong> Monitor ongoing examinations in real-time</li>
                                                <li><strong>Grading:</strong> Review and grade student submissions</li>
                                                <li><strong>Reports & Analytics:</strong> Generate insights from examination data</li>
                                                <li><strong>Violations:</strong> Manage academic integrity violations</li>
                                            </ul>
                                            
                                            <div class="text-center my-4">
                                                <img src="img/help/system_overview.png" alt="System Overview" class="img-fluid rounded border">
                                                <p class="text-muted mt-2"><small>System Overview Diagram</small></p>
                                            </div>
                                            
                                            <h5 class="mt-4"><i class="fas fa-graduation-cap mr-2"></i> Quick Start: Creating Your First Exam</h5>
                                            <p>Follow these steps to create your first examination:</p>
                                            <ol>
                                                <li>Navigate to the "Exams" section</li>
                                                <li>Click the "Create New Exam" button</li>
                                                <li>Fill in the exam details (title, course, date, etc.)</li>
                                                <li>Add questions from the question bank or create new ones</li>
                                                <li>Set the exam parameters (duration, scoring method, etc.)</li>
                                                <li>Preview the exam to ensure everything is correct</li>
                                                <li>Click "Save & Publish" to make it available to students</li>
                                            </ol>
                                            
                                            <div class="alert alert-warning mt-4">
                                                <i class="fas fa-exclamation-circle mr-2"></i>
                                                <strong>Important:</strong> Once an exam is published, you can only make limited changes. Review thoroughly before publishing.
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-12 text-center">
                                            <div class="btn-group">
                                                <a href="#exams-help" data-toggle="tab" class="btn btn-primary">Next: Exam Management <i class="fas fa-arrow-right ml-2"></i></a>
                                                <a href="#" class="btn btn-info"><i class="fas fa-video mr-2"></i> Watch Tutorial</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Exam Management Help -->
                        <div class="tab-pane" id="exams-help">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Exam Management</h3>
                                </div>
                                <div class="card-body">
                                    <h5>Creating and Managing Exams</h5>
                                    <p>This section covers how to create, edit, schedule, and publish exams within the system.</p>
                                    <!-- Exam management content would go here -->
                                </div>
                            </div>
                        </div>

                        <!-- Other Help Tabs Content -->
                        <div class="tab-pane" id="questions-help">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Question Bank</h3>
                                </div>
                                <div class="card-body">
                                    <h5>Managing Your Question Bank</h5>
                                    <p>Learn how to create, categorize, and manage questions in the question bank.</p>
                                    <!-- Question bank content would go here -->
                                </div>
                            </div>
                        </div>

                        <!-- Additional help tabs would be implemented similarly -->
                        <div class="tab-pane" id="contact-support">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Contact Support</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card bg-light">
                                                <div class="card-body">
                                                    <h5><i class="fas fa-headset mr-2"></i> Technical Support</h5>
                                                    <p>For technical issues and system malfunctions:</p>
                                                    <p><i class="fas fa-envelope mr-2"></i> Email: <a href="mailto:tech.support@examfaculty.edu">tech.support@examfaculty.edu</a></p>
                                                    <p><i class="fas fa-phone mr-2"></i> Phone: +1 (555) 123-4567</p>
                                                    <p><i class="fas fa-clock mr-2"></i> Hours: Mon-Fri, 8am-6pm EST</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card bg-light">
                                                <div class="card-body">
                                                    <h5><i class="fas fa-question-circle mr-2"></i> General Inquiries</h5>
                                                    <p>For questions about features and usage:</p>
                                                    <p><i class="fas fa-envelope mr-2"></i> Email: <a href="mailto:help@examfaculty.edu">help@examfaculty.edu</a></p>
                                                    <p><i class="fas fa-comment mr-2"></i> Live Chat: Available on dashboard</p>
                                                    <p><i class="fas fa-clock mr-2"></i> Response Time: Within 24 hours</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mt-4">
                                        <div class="col-md-12">
                                            <div class="card">
                                                <div class="card-header bg-primary text-white">
                                                    <h5 class="mb-0">Submit a Support Ticket</h5>
                                                </div>
                                                <div class="card-body">
                                                    <form id="support-form">
                                                        <div class="form-group">
                                                            <label for="issue-category">Issue Category</label>
                                                            <select class="form-control" id="issue-category">
                                                                <option value="">Select a category</option>
                                                                <option value="technical">Technical Problem</option>
                                                                <option value="account">Account Issues</option>
                                                                <option value="exam">Exam Creation/Management</option>
                                                                <option value="grading">Grading Issues</option>
                                                                <option value="report">Reports & Analytics</option>
                                                                <option value="other">Other</option>
                                                            </select>
                                                        </div>
                                                        <div class="form-group">
                                                            <label for="issue-subject">Subject</label>
                                                            <input type="text" class="form-control" id="issue-subject" placeholder="Brief description of your issue">
                                                        </div>
                                                        <div class="form-group">
                                                            <label for="issue-description">Detailed Description</label>
                                                            <textarea class="form-control" id="issue-description" rows="5" placeholder="Please provide as much detail as possible"></textarea>
                                                        </div>
                                                        <div class="form-group">
                                                            <label for="issue-attachment">Attachments (Screenshots, etc.)</label>
                                                            <div class="input-group">
                                                                <div class="custom-file">
                                                                    <input type="file" class="custom-file-input" id="issue-attachment">
                                                                    <label class="custom-file-label" for="issue-attachment">Choose file</label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="form-group">
                                                            <label for="contact-preference">Preferred Contact Method</label>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="radio" name="contact-preference" id="contact-email" value="email" checked>
                                                                <label class="form-check-label" for="contact-email">
                                                                    Email
                                                                </label>
                                                            </div>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="radio" name="contact-preference" id="contact-phone" value="phone">
                                                                <label class="form-check-label" for="contact-phone">
                                                                    Phone
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <button type="submit" class="btn btn-primary">Submit Ticket</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include('includes/footer.php'); ?>

<script src="js/help.js"></script> 
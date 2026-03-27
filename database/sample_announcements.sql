-- Insert sample announcements for testing
INSERT INTO announcements (title, content, category, priority, author_name) VALUES
('🎓 Final Exam Schedule Released', 
 '<p>The final examination schedule for the current semester has been released. Please review your exam dates and times carefully.</p>
  <h6>Key Information:</h6>
  <ul>
    <li>Exams will be held from <strong>December 5 to December 15, 2024</strong></li>
    <li>All students must present their university ID to enter the examination room</li>
    <li>Students with approved accommodations should contact the Office of Disability Services at least two weeks before their exam date</li>
    <li>The full exam schedule is available on the university website and in your student portal</li>
  </ul>
  <div class="alert alert-info mt-3">
    <strong>Note:</strong> If you have three or more exams scheduled on the same day, you may be eligible for an exam rescheduling. Please contact the Registrar\'s Office immediately.
  </div>', 
 'important', 4, 'Registrar\'s Office'),

('🔧 System Maintenance Notice', 
 '<p>The student portal will be unavailable due to scheduled maintenance on <strong>Sunday, December 3, from 2:00 AM to 6:00 AM EST</strong>. Please plan accordingly and complete any time-sensitive tasks before this maintenance window.</p>
  <h6>Affected Systems:</h6>
  <ul>
    <li>Student Portal</li>
    <li>Learning Management System</li>
    <li>Email Services</li>
    <li>Library Database Access</li>
  </ul>
  <p>This maintenance is necessary to implement critical security updates and performance improvements. We apologize for any inconvenience this may cause.</p>
  <p>For urgent matters during maintenance, please contact the IT Help Desk at <a href="mailto:helpdesk@university.edu">helpdesk@university.edu</a> or call (555) 123-4567.</p>', 
 'important', 3, 'IT Department'),

('📚 Library Hours Extended for Finals', 
 '<p>The university library will extend its hours during the final exam period to better support your studies.</p>
  <h6>Extended Hours:</h6>
  <ul>
    <li><strong>Starting December 1:</strong> Library will be open 24/7</li>
    <li><strong>Duration:</strong> Until the end of the exam period on December 15</li>
    <li><strong>Study Rooms:</strong> Available for reservation online</li>
    <li><strong>Quiet Zones:</strong> Designated areas for silent study</li>
  </ul>
  <p>Additional resources including laptops, chargers, and study materials will be available at the circulation desk.</p>', 
 'general', 2, 'University Library'),

('🏥 Nursing Career Fair 2024', 
 '<p>Join us for the annual Nursing Career Fair featuring over 30 healthcare organizations from across the region!</p>
  <h6>Event Details:</h6>
  <ul>
    <li><strong>Date:</strong> November 15, 2024</li>
    <li><strong>Time:</strong> 10:00 AM - 3:00 PM</li>
    <li><strong>Location:</strong> Student Union Building, Main Hall</li>
    <li><strong>Dress Code:</strong> Professional attire recommended</li>
  </ul>
  <h6>Participating Organizations:</h6>
  <p>Major hospitals, clinics, home health agencies, and specialty care facilities will be present to discuss:</p>
  <ul>
    <li>Full-time and part-time opportunities</li>
    <li>Internship and residency programs</li>
    <li>Continuing education support</li>
    <li>Benefits and compensation packages</li>
  </ul>
  <p>Bring multiple copies of your resume and be prepared for on-the-spot interviews!</p>', 
 'event', 2, 'Career Services'),

('📋 Nursing 301: Assignment Update', 
 '<p>Important update regarding the Case Study Analysis assignment for Nursing 301.</p>
  <h6>Changes:</h6>
  <ul>
    <li><strong>New Deadline:</strong> November 25, 2024 (extended from November 20)</li>
    <li><strong>Updated Rubric:</strong> Available on the course page</li>
    <li><strong>Additional Resources:</strong> Sample case studies added to course materials</li>
  </ul>
  <h6>Requirements Reminder:</h6>
  <ul>
    <li>Minimum 1,500 words</li>
    <li>APA format required</li>
    <li>At least 5 peer-reviewed sources</li>
    <li>Include nursing diagnosis and care plan</li>
  </ul>
  <p>Office hours are available Monday and Wednesday 2-4 PM for questions. Please email to schedule an appointment if these times don\'t work for you.</p>', 
 'course', 2, 'Dr. Sarah Johnson'),

('🎉 Student Success Workshop Series', 
 '<p>Join our comprehensive workshop series designed to enhance your academic and professional success!</p>
  <h6>Upcoming Workshops:</h6>
  <ul>
    <li><strong>Time Management Mastery</strong> - November 10, 2:00 PM</li>
    <li><strong>Effective Study Strategies</strong> - November 17, 2:00 PM</li>
    <li><strong>Resume Writing Workshop</strong> - November 24, 2:00 PM</li>
    <li><strong>Interview Skills Training</strong> - December 1, 2:00 PM</li>
  </ul>
  <p>All workshops are held in the Academic Success Center, Room 205. Light refreshments will be provided.</p>
  <p><strong>Registration:</strong> Sign up at the Student Services desk or email <a href="mailto:success@university.edu">success@university.edu</a></p>', 
 'event', 1, 'Academic Success Center'),

('💻 New Online Learning Platform', 
 '<p>We\'re excited to announce the launch of our new online learning platform with enhanced features for a better educational experience.</p>
  <h6>New Features:</h6>
  <ul>
    <li>Interactive video lectures with timestamps</li>
    <li>Real-time collaboration tools</li>
    <li>Advanced progress tracking</li>
    <li>Mobile-responsive design</li>
    <li>Offline content access</li>
  </ul>
  <h6>Migration Timeline:</h6>
  <ul>
    <li><strong>Phase 1:</strong> Core courses (Starting November 15)</li>
    <li><strong>Phase 2:</strong> Elective courses (Starting December 1)</li>
    <li><strong>Phase 3:</strong> Complete migration (January 15, 2025)</li>
  </ul>
  <p>Training sessions will be available throughout the transition period. Check your email for your personalized training schedule.</p>', 
 'general', 2, 'Educational Technology Team');

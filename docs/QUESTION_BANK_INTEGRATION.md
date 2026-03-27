# Question Bank Integration Guide

## Overview
The Question Bank has been fully integrated with the `exam_system` database, removing all hardcoded data and placeholder APIs.

## Database Structure

### Tables Used
1. **`exam_questions`** - Stores all questions
   - `id` - Question ID
   - `exam_id` - Foreign key to exams table
   - `question_text` - The question content
   - `question_type` - enum('multiple_choice', 'true_false', 'essay')
   - `points` - Points for the question
   - `time_limit_seconds` - Time limit
   - `difficulty` - enum('easy', 'medium', 'hard', 'expert')
   - `created_at`, `updated_at` - Timestamps

2. **`question_options`** - Stores options for multiple choice questions
   - `id` - Option ID
   - `question_id` - Foreign key to exam_questions
   - `option_text` - The option text
   - `is_correct` - Boolean flag

3. **`exams`** - Questions belong to exams
   - `id` - Exam ID
   - `faculty_id` - Owner of the exam
   - `title` - Exam title
   - `course_name` - Course name
   - `section` - Section

4. **`exam_session_states`** - Tracks student performance
   - `question_id` - Foreign key to exam_questions
   - `is_correct` - Whether answer was correct
   - Used for calculating average scores

## API Endpoints

### Base URL
`/NewFolder/faculty/backend/api/`

### 1. List Questions
**Endpoint:** `GET questions.php?action=list`

**Parameters:**
- `exam_id` (optional) - Filter by exam
- `type` (optional) - Filter by question type
- `difficulty` (optional) - Filter by difficulty
- `search` (optional) - Search in question text
- `page` (optional, default: 1) - Page number
- `limit` (optional, default: 20) - Items per page

**Response:**
```json
{
  "success": true,
  "message": "Success",
  "data": {
    "questions": [
      {
        "id": 1,
        "exam_id": 5,
        "question_text": "What is 2 + 2?",
        "question_type": "multiple_choice",
        "points": "1.00",
        "difficulty": "easy",
        "exam_title": "Math Quiz",
        "course_name": "Mathematics",
        "section": "A",
        "attempt_count": 25,
        "avg_score": "85.5",
        "correct_count": 20
      }
    ],
    "pagination": {
      "page": 1,
      "limit": 20,
      "total": 100,
      "pages": 5
    }
  }
}
```

### 2. Get Question Details
**Endpoint:** `GET questions.php?action=details&question_id=X`

**Response:**
```json
{
  "success": true,
  "data": {
    "question": {
      "id": 1,
      "exam_id": 5,
      "question_text": "What is 2 + 2?",
      "question_type": "multiple_choice",
      "points": "1.00",
      "difficulty": "easy",
      "exam_title": "Math Quiz",
      "course_name": "Mathematics",
      "options": [
        {
          "id": 1,
          "option_text": "3",
          "is_correct": 0
        },
        {
          "id": 2,
          "option_text": "4",
          "is_correct": 1
        }
      ],
      "performance": {
        "total_attempts": 25,
        "correct_count": 20,
        "avg_score": "80.0"
      }
    }
  }
}
```

### 3. Get Statistics
**Endpoint:** `GET questions.php?action=statistics`

**Response:**
```json
{
  "success": true,
  "data": {
    "statistics": {
      "total_questions": 248,
      "mc_count": 156,
      "tf_count": 54,
      "essay_count": 38,
      "easy_count": 100,
      "medium_count": 80,
      "hard_count": 50,
      "expert_count": 18,
      "added_this_week": 12
    }
  }
}
```

### 4. Create Question
**Endpoint:** `POST questions.php`

**Request Body:**
```json
{
  "exam_id": 5,
  "question_text": "What is the capital of France?",
  "question_type": "multiple_choice",
  "points": 1.0,
  "time_limit_seconds": 60,
  "difficulty": "easy",
  "options": [
    {"text": "London", "is_correct": 0},
    {"text": "Paris", "is_correct": 1},
    {"text": "Berlin", "is_correct": 0},
    {"text": "Madrid", "is_correct": 0}
  ]
}
```

**Response:**
```json
{
  "success": true,
  "message": "Question created successfully",
  "data": {
    "question_id": 101
  }
}
```

### 5. Update Question
**Endpoint:** `PUT questions.php`

**Request Body:**
```json
{
  "id": 101,
  "question_text": "Updated question text",
  "question_type": "multiple_choice",
  "points": 2.0,
  "time_limit_seconds": 90,
  "difficulty": "medium",
  "options": [...]
}
```

### 6. Delete Question
**Endpoint:** `DELETE questions.php?id=X`

**Response:**
```json
{
  "success": true,
  "message": "Question deleted successfully"
}
```

### 7. Get Exams List
**Endpoint:** `GET exams_list.php`

**Response:**
```json
{
  "success": true,
  "data": {
    "exams": [
      {
        "id": 5,
        "title": "Math Quiz",
        "course_name": "Mathematics",
        "section": "A",
        "exam_type": "quiz",
        "question_count": 20
      }
    ]
  }
}
```

## Frontend Integration

### Files Modified
1. **`/faculty/frontend/views/question_bank.php`**
   - Updated filters to use Exam dropdown (not Subject/Topic)
   - Updated table columns to show Exam, Course, Attempts, Avg Score
   - Changed `$currentPage` to `'questions'` for sidebar highlighting

2. **`/faculty/frontend/js/question_bank.js`**
   - `loadExams()` - Loads exams for filter dropdown
   - `loadStatistics()` - Loads real statistics from database
   - `loadQuestionsEnhanced()` - Uses correct API endpoint
   - `renderQuestionsTableEnhanced()` - Displays actual database fields
   - `viewQuestionDetails()` - Shows question details modal
   - `deleteQuestion()` - Deletes question with confirmation

### Key Changes
- **Removed:** Hardcoded subject/topic filters
- **Added:** Exam filter (shows faculty's exams only)
- **Updated:** Statistics cards show real counts
- **Fixed:** All API calls use correct endpoints
- **Added:** View and delete functionality

## Security

### Access Control
- Faculty can only see questions from their own exams
- All operations verify `faculty_id` ownership
- Session-based authentication required
- Role-based access control (faculty, admin, super_admin)

### Data Protection
- SQL injection prevention via prepared statements
- Input validation on all endpoints
- XSS protection via HTML escaping
- CSRF protection via session validation

## Testing

### Test Connection
Visit: `/NewFolder/faculty/backend/api/test_connection.php`

This will show:
- Database connection status
- Total question count
- Session data
- Timezone settings

### Manual Testing Steps
1. Login as faculty user
2. Navigate to Question Bank
3. Verify statistics cards show real data
4. Select an exam from filter dropdown
5. Verify questions table loads
6. Click "View" button on a question
7. Verify question details modal shows
8. Try deleting a question (with confirmation)

## Troubleshooting

### Common Issues

**1. Empty table / No questions showing**
- Check if faculty has created any exams
- Verify session is active (check browser console)
- Check database connection in test endpoint

**2. API returns 401 Unauthorized**
- Session expired - login again
- Check `$_SESSION['user_id']` is set
- Verify role is 'faculty', 'admin', or 'super_admin'

**3. API returns 403 Forbidden**
- Faculty doesn't own the exam
- Verify `faculty_id` in exams table matches session user_id

**4. Statistics showing 0**
- Faculty hasn't created any questions yet
- Questions are tied to exams - create exam first

## Database Queries

### Get Questions with Performance
```sql
SELECT 
    eq.id,
    eq.question_text,
    eq.question_type,
    eq.difficulty,
    e.title as exam_title,
    e.course_name,
    (SELECT COUNT(*) FROM exam_session_states WHERE question_id = eq.id) as attempt_count,
    (SELECT AVG(CASE WHEN is_correct = 1 THEN 100 ELSE 0 END) 
     FROM exam_session_states 
     WHERE question_id = eq.id) as avg_score
FROM exam_questions eq
JOIN exams e ON eq.exam_id = e.id
WHERE e.faculty_id = ?
ORDER BY eq.created_at DESC;
```

### Get Question Statistics
```sql
SELECT 
    COUNT(*) as total_questions,
    SUM(CASE WHEN question_type = 'multiple_choice' THEN 1 ELSE 0 END) as mc_count,
    SUM(CASE WHEN question_type = 'true_false' THEN 1 ELSE 0 END) as tf_count,
    SUM(CASE WHEN question_type = 'essay' THEN 1 ELSE 0 END) as essay_count
FROM exam_questions eq
JOIN exams e ON eq.exam_id = e.id
WHERE e.faculty_id = ?;
```

## Next Steps

1. **Add Question Creation UI** - Currently API supports it, but UI form needs implementation
2. **Add Question Editing** - Update modal for editing questions
3. **Add Bulk Import** - CSV/Excel import functionality
4. **Add Question Preview** - Preview how question appears to students
5. **Add Question Analytics** - Detailed performance charts and graphs

## Support

For issues or questions:
1. Check browser console for JavaScript errors
2. Check PHP error logs for backend errors
3. Use test_connection.php to verify setup
4. Review this documentation for API usage

---

**Last Updated:** October 13, 2025  
**Version:** 1.0.0  
**Status:** ✅ Production Ready

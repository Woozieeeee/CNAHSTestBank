## 1. Architecture Design

```mermaid
graph TD
  A[User Browser] --> B[React Frontend Application]
  B --> C[Supabase SDK]
  C --> D[Supabase Authentication]
  C --> E[Supabase Database]
  C --> F[Supabase Storage]

  subgraph "Frontend Layer"
      B
  end

  subgraph "Service Layer (Provided by Supabase)"
      D
      E
      F
  end
```

## 2. Technology Description
- Frontend: React@18 + tailwindcss@3 + vite
- Initialization Tool: vite-init
- Backend: Supabase (PostgreSQL)
- State Management: React Context API + useReducer
- Animation Library: Framer Motion for smooth card transitions

## 3. Route Definitions
| Route | Purpose |
|-------|---------|
| /exams | Main exam dashboard displaying all subject-teacher cards |
| /exams/:id | Detailed exam view (modal or separate page) |
| /settings | User preferences for sorting and display options |
| /login | Authentication page for students and teachers |
| /profile | User profile management |

## 4. API Definitions

### 4.1 Core API Endpoints

**Get All Exams**
```
GET /api/exams
```

Request Parameters:
| Param Name | Param Type | isRequired | Description |
|------------|------------|------------|-------------|
| sort_by | string | false | Sort criteria: 'subject', 'teacher', 'date' |
| order | string | false | Sort order: 'asc' or 'desc' |
| search | string | false | Filter by subject or teacher name |

Response:
| Param Name | Param Type | Description |
|------------|------------|-------------|
| exams | array | Array of exam objects |
| total_count | number | Total number of exams |

Example Response:
```json
{
  "exams": [
    {
      "id": "uuid-123",
      "subject_name": "Mathematics",
      "teacher_name": "Dr. Sarah Johnson",
      "exam_date": "2024-01-15",
      "exam_time": "09:00",
      "duration": 120,
      "room": "A101",
      "exam_type": "Final",
      "materials_needed": ["Calculator", "Ruler", "Pens"]
    }
  ],
  "total_count": 25
}
```

**Update Exam (Teacher Only)**
```
PUT /api/exams/:id
```

Request Body:
| Param Name | Param Type | isRequired | Description |
|------------|------------|------------|-------------|
| exam_date | string | false | New exam date (YYYY-MM-DD) |
| exam_time | string | false | New exam time (HH:MM) |
| room | string | false | New room assignment |

## 5. Server Architecture Diagram

```mermaid
graph TD
  A[Client / Frontend] --> B[Controller Layer]
  B --> C[Service Layer]
  C --> D[Repository Layer]
  D --> E[(Supabase Database)]

  subgraph Server
      B
      C
      D
  end
```

## 6. Data Model

### 6.1 Data Model Definition
```mermaid
erDiagram
  TEACHER ||--o{ EXAM : creates
  SUBJECT ||--o{ EXAM : contains
  STUDENT ||--o{ EXAM_REGISTRATION : registers
  EXAM ||--o{ EXAM_REGISTRATION : has

  TEACHER {
    uuid id PK
    string name
    string email
    string department
    string phone
    boolean is_active
  }

  SUBJECT {
    uuid id PK
    string name
    string code
    string description
    integer credits
    string department
  }

  EXAM {
    uuid id PK
    uuid subject_id FK
    uuid teacher_id FK
    date exam_date
    time exam_time
    integer duration_minutes
    string room
    string exam_type
    text materials_needed
    text additional_notes
    integer max_students
    timestamp created_at
    timestamp updated_at
  }

  STUDENT {
    uuid id PK
    string student_id
    string name
    string email
    string program
    integer semester
    boolean is_active
  }

  EXAM_REGISTRATION {
    uuid id PK
    uuid student_id FK
    uuid exam_id FK
    timestamp registration_date
    string status
    integer seat_number
  }
```

### 6.2 Data Definition Language

**Teachers Table**
```sql
-- create table
CREATE TABLE teachers (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    department VARCHAR(100),
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- create index
CREATE INDEX idx_teachers_department ON teachers(department);
CREATE INDEX idx_teachers_active ON teachers(is_active);
```

**Subjects Table**
```sql
-- create table
CREATE TABLE subjects (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    credits INTEGER DEFAULT 3,
    department VARCHAR(100),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- create index
CREATE INDEX idx_subjects_department ON subjects(department);
CREATE INDEX idx_subjects_name ON subjects(name);
```

**Exams Table**
```sql
-- create table
CREATE TABLE exams (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    subject_id UUID REFERENCES subjects(id) ON DELETE CASCADE,
    teacher_id UUID REFERENCES teachers(id) ON DELETE CASCADE,
    exam_date DATE NOT NULL,
    exam_time TIME NOT NULL,
    duration_minutes INTEGER DEFAULT 120,
    room VARCHAR(50),
    exam_type VARCHAR(50) DEFAULT 'Regular',
    materials_needed TEXT,
    additional_notes TEXT,
    max_students INTEGER DEFAULT 30,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- create index
CREATE INDEX idx_exams_date ON exams(exam_date);
CREATE INDEX idx_exams_subject ON exams(subject_id);
CREATE INDEX idx_exams_teacher ON exams(teacher_id);
```

**Supabase Row Level Security (RLS) Policies**
```sql
-- Enable RLS
ALTER TABLE exams ENABLE ROW LEVEL SECURITY;

-- Allow all users to read exams
CREATE POLICY "Allow read access to all exams" ON exams
    FOR SELECT USING (true);

-- Allow teachers to update their own exams
CREATE POLICY "Allow teachers to update own exams" ON exams
    FOR UPDATE USING (
        teacher_id = auth.uid() OR 
        EXISTS (
            SELECT 1 FROM teachers 
            WHERE teachers.id = exams.teacher_id 
            AND teachers.email = auth.email()
        )
    );

-- Grant permissions
GRANT SELECT ON exams TO anon;
GRANT SELECT, UPDATE ON exams TO authenticated;
```

### 6.3 Frontend Component Structure

**ExamCard Component Props**
```typescript
interface ExamCardProps {
  exam: {
    id: string;
    subject_name: string;
    teacher_name: string;
    exam_date: string;
    exam_time: string;
    duration: number;
    room: string;
    exam_type: string;
    materials_needed: string[];
  };
  onClick: (examId: string) => void;
  isHovered: boolean;
  onHover: (examId: string | null) => void;
}
```

**Sorting Logic**
```typescript
type SortOption = 'subject' | 'teacher' | 'date';
type SortOrder = 'asc' | 'desc';

interface SortConfig {
  option: SortOption;
  order: SortOrder;
}

const sortExams = (exams: Exam[], config: SortConfig): Exam[] => {
  return [...exams].sort((a, b) => {
    let comparison = 0;
    
    switch (config.option) {
      case 'subject':
        comparison = a.subject_name.localeCompare(b.subject_name);
        break;
      case 'teacher':
        comparison = a.teacher_name.localeCompare(b.teacher_name);
        break;
      case 'date':
        comparison = new Date(a.exam_date).getTime() - new Date(b.exam_date).getTime();
        break;
    }
    
    return config.order === 'asc' ? comparison : -comparison;
  });
};
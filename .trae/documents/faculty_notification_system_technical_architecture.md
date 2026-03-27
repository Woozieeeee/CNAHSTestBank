## 1. Architecture Design

```mermaid
graph TD
    A[User Browser] --> B[React Frontend Application]
    B --> C[WebSocket Connection]
    C --> D[Notification Service]
    D --> E[Supabase Database]
    D --> F[Redis Cache]
    D --> G[Violation Detection Service]
    
    subgraph "Frontend Layer"
        B
        C
    end
    
    subgraph "Backend Services"
        D
        G
    end
    
    subgraph "Data Layer"
        E
        F
    end
    
    subgraph "External Services"
        H[Monitoring System]
        I[Email Service]
    end
    
    D --> H
    D --> I
```

## 2. Technology Description

- **Frontend**: React@18 + TypeScript + TailwindCSS@3 + Vite
- **Initialization Tool**: vite-init
- **Backend**: Node.js@18 + Express@4 + WebSocket.io
- **Database**: Supabase (PostgreSQL)
- **Cache**: Redis@7
- **Real-time Communication**: Socket.io@4
- **Testing**: Jest@29 + React Testing Library + Supertest

## 3. Route Definitions

| Route | Purpose |
|-------|---------|
| / | Home page with notification dashboard |
| /notifications | Main notification dashboard with real-time feed |
| /monitoring | Exam monitoring console for faculty |
| /history | Notification history and archive |
| /settings | System configuration and preferences |
| /api/notifications | REST API for notification operations |
| /api/violations | REST API for violation management |
| /ws/notifications | WebSocket endpoint for real-time notifications |

## 4. API Definitions

### 4.1 Core API

#### Notification Management
```
GET /api/notifications
```

Request Parameters:
| Param Name | Param Type | isRequired | Description |
|------------|------------|------------|-------------|
| user_id | string | true | User identifier |
| role | string | true | User role (student/faculty/admin) |
| limit | number | false | Maximum results (default: 50) |
| offset | number | false | Pagination offset |
| type | string | false | Notification type filter |
| read_status | boolean | false | Filter by read status |

Response:
```json
{
  "notifications": [
    {
      "id": "uuid",
      "type": "violation",
      "title": "Exam Violation Detected",
      "message": "Student lost focus during exam",
      "metadata": {
        "student_id": "student123",
        "exam_id": "exam456",
        "violation_type": "focus_loss",
        "timestamp": "2024-01-01T12:00:00Z"
      },
      "priority": "high",
      "read": false,
      "created_at": "2024-01-01T12:00:00Z"
    }
  ],
  "total": 100,
  "unread_count": 15
}
```

#### Violation Reporting
```
POST /api/violations
```

Request Body:
| Param Name | Param Type | isRequired | Description |
|------------|------------|------------|-------------|
| student_id | string | true | Student identifier |
| exam_id | string | true | Exam identifier |
| violation_type | string | true | Type of violation |
| details | object | true | Detailed violation information |

Request:
```json
{
  "student_id": "student123",
  "exam_id": "exam456",
  "violation_type": "focus_loss",
  "details": {
    "timestamp": "2024-01-01T12:00:00Z",
    "duration": 5000,
    "window_title": "Facebook.com",
    "tab_switches": 3
  }
}
```

#### Mark as Read
```
PUT /api/notifications/:id/read
```

#### Bulk Operations
```
PUT /api/notifications/bulk-read
```

Request:
```json
{
  "notification_ids": ["uuid1", "uuid2", "uuid3"]
}
```

## 5. Server Architecture Diagram

```mermaid
graph TD
    A[Client Request] --> B[API Gateway]
    B --> C[Authentication Middleware]
    C --> D[Notification Controller]
    C --> E[Violation Controller]
    
    D --> F[Notification Service]
    E --> G[Violation Detection Service]
    
    F --> H[Supabase Repository]
    F --> I[Redis Cache]
    G --> H
    
    F --> J[WebSocket Manager]
    J --> K[Connected Clients]
    
    subgraph "Controller Layer"
        D
        E
    end
    
    subgraph "Service Layer"
        F
        G
    end
    
    subgraph "Data Access Layer"
        H
        I
    end
```

## 6. Data Model

### 6.1 Data Model Definition

```mermaid
erDiagram
    USER ||--o{ NOTIFICATION : receives
    USER ||--o{ VIOLATION : commits
    EXAM ||--o{ VIOLATION : has
    USER {
        string id PK
        string email UK
        string role
        string name
        timestamp created_at
        timestamp updated_at
    }
    NOTIFICATION {
        string id PK
        string user_id FK
        string type
        string title
        string message
        json metadata
        string priority
        boolean read
        timestamp created_at
        timestamp read_at
    }
    VIOLATION {
        string id PK
        string student_id FK
        string exam_id FK
        string type
        json details
        timestamp created_at
        boolean processed
    }
    EXAM {
        string id PK
        string title
        timestamp start_time
        timestamp end_time
        json settings
        boolean active
    }
```

### 6.2 Data Definition Language

#### Users Table
```sql
-- Create users table
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('student', 'faculty', 'admin')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Create indexes
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);

-- Grant permissions
GRANT SELECT ON users TO anon;
GRANT ALL PRIVILEGES ON users TO authenticated;
```

#### Notifications Table
```sql
-- Create notifications table
CREATE TABLE notifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type VARCHAR(50) NOT NULL CHECK (type IN ('violation', 'system', 'exam', 'reminder')),
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    metadata JSONB DEFAULT '{}',
    priority VARCHAR(20) NOT NULL CHECK (priority IN ('low', 'medium', 'high', 'critical')),
    read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    read_at TIMESTAMP WITH TIME ZONE,
    
    CONSTRAINT notifications_user_id_created_at_idx UNIQUE (user_id, created_at)
);

-- Create indexes
CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_notifications_created_at ON notifications(created_at DESC);
CREATE INDEX idx_notifications_read ON notifications(read);
CREATE INDEX idx_notifications_type ON notifications(type);
CREATE INDEX idx_notifications_priority ON notifications(priority);

-- Grant permissions
GRANT SELECT ON notifications TO anon;
GRANT ALL PRIVILEGES ON notifications TO authenticated;
```

#### Violations Table
```sql
-- Create violations table
CREATE TABLE violations (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    exam_id UUID NOT NULL,
    type VARCHAR(50) NOT NULL CHECK (type IN ('focus_loss', 'tab_switch', 'window_blur', 'system_activity')),
    details JSONB NOT NULL DEFAULT '{}',
    processed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    
    CONSTRAINT violations_student_exam_unique UNIQUE (student_id, exam_id, created_at)
);

-- Create indexes
CREATE INDEX idx_violations_student_id ON violations(student_id);
CREATE INDEX idx_violations_exam_id ON violations(exam_id);
CREATE INDEX idx_violations_created_at ON violations(created_at DESC);
CREATE INDEX idx_violations_type ON violations(type);
CREATE INDEX idx_violations_processed ON violations(processed);

-- Grant permissions
GRANT SELECT ON violations TO anon;
GRANT ALL PRIVILEGES ON violations TO authenticated;
```

#### Exams Table
```sql
-- Create exams table
CREATE TABLE exams (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    title VARCHAR(200) NOT NULL,
    start_time TIMESTAMP WITH TIME ZONE NOT NULL,
    end_time TIMESTAMP WITH TIME ZONE NOT NULL,
    settings JSONB DEFAULT '{}',
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Create indexes
CREATE INDEX idx_exams_start_time ON exams(start_time);
CREATE INDEX idx_exams_end_time ON exams(end_time);
CREATE INDEX idx_exams_active ON exams(active);

-- Grant permissions
GRANT SELECT ON exams TO anon;
GRANT ALL PRIVILEGES ON exams TO authenticated;
```

### 6.3 Row Level Security (RLS) Policies

```sql
-- Notifications RLS Policies
ALTER TABLE notifications ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Users can view their own notifications" ON notifications
    FOR SELECT USING (auth.uid() = user_id);

CREATE POLICY "Users can update their own notifications" ON notifications
    FOR UPDATE USING (auth.uid() = user_id);

CREATE POLICY "Admins can view all notifications" ON notifications
    FOR SELECT USING (EXISTS (
        SELECT 1 FROM users WHERE id = auth.uid() AND role = 'admin'
    ));

-- Violations RLS Policies
ALTER TABLE violations ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Faculty and admins can view violations" ON violations
    FOR SELECT USING (EXISTS (
        SELECT 1 FROM users WHERE id = auth.uid() AND role IN ('faculty', 'admin')
    ));

CREATE POLICY "Students can view their own violations" ON violations
    FOR SELECT USING (auth.uid() = student_id);

CREATE POLICY "Admins can manage all violations" ON violations
    FOR ALL USING (EXISTS (
        SELECT 1 FROM users WHERE id = auth.uid() AND role = 'admin'
    ));
```

## 7. WebSocket Implementation

### 7.1 Connection Management
```javascript
// WebSocket connection configuration
const io = new Server(server, {
  cors: {
    origin: process.env.FRONTEND_URL,
    credentials: true
  },
  transports: ['websocket', 'polling']
});

// Authentication middleware for WebSocket
io.use(async (socket, next) => {
  const token = socket.handshake.auth.token;
  try {
    const user = await verifyToken(token);
    socket.userId = user.id;
    socket.userRole = user.role;
    next();
  } catch (error) {
    next(new Error('Authentication failed'));
  }
});
```

### 7.2 Real-time Events
- `notification:new` - New notification created
- `notification:read` - Notification marked as read
- `violation:detected` - New violation detected
- `user:online` - User connection status
- `system:status` - System health updates

## 8. Testing Strategy

### 8.1 Unit Tests
- Notification service logic
- Violation detection algorithms
- WebSocket connection handling
- Database operations
- Authentication middleware

### 8.2 Integration Tests
- End-to-end notification flow
- WebSocket real-time communication
- Database transaction integrity
- API endpoint functionality
- Cross-service communication

### 8.3 Performance Tests
- Concurrent user handling (1000+ users)
- Notification delivery latency (< 1 second)
- System load under peak conditions
- Memory usage optimization
- Database query performance

## 9. Monitoring and Alerting

### 9.1 Metrics Collection
- Notification delivery rate
- System response time
- WebSocket connection count
- Error rates and types
- Database performance metrics

### 9.2 Alerting Rules
- Notification delivery failure rate > 1%
- System response time > 2 seconds
- WebSocket disconnection rate > 5%
- Database connection failures
- Memory usage > 80%

### 9.3 Health Checks
- API endpoint availability
- Database connectivity
- WebSocket server status
- Redis connection health
- External service dependencies
## 1. Architecture design

```mermaid
graph TD
    A[User Browser] --> B[React Frontend Application]
    B --> C[WebSocket Service]
    B --> D[Supabase Client SDK]
    D --> E[Supabase Auth Service]
    D --> F[Supabase Database]
    D --> G[Supabase Storage]
    C --> H[Notification Service]
    H --> I[Bootstrap UI Components]
    
    subgraph "Frontend Layer"
        B
        I
    end
    
    subgraph "Real-time Layer"
        C
        H
    end
    
    subgraph "Backend Layer (Supabase)"
        E
        F
        G
    end
    
    subgraph "Security & Monitoring"
        J[Role-based Routing]
        K[Security Policies]
        L[Monitoring Dashboard]
    end
    
    B --> J
    E --> K
    F --> L
```

## 2. Technology Description

- Frontend: React@18 + Bootstrap@5 + WebSocket Client
- Backend: Supabase (PostgreSQL, Auth, Storage, Real-time)
- Initialization Tool: vite-init
- Database: PostgreSQL with normalized schema
- Real-time: Supabase Real-time + Custom WebSocket Service
- UI Framework: Bootstrap with custom notification components

## 3. Route definitions

| Route | Purpose | Access Control |
|-------|---------|----------------|
| / | Landing page with hero section | Public |
| /login | User authentication | Public |
| /register | User registration | Public |
| /dashboard | Main dashboard | Authenticated |
| /admin | Admin dashboard | Admin role only |
| /profile | User profile management | Authenticated |
| /notifications | Real-time notifications | Authenticated |

## 4. API definitions

### 4.1 Authentication APIs

```
POST /api/auth/login
```

Request:
| Param Name | Param Type | isRequired | Description |
|------------|------------|------------|-------------|
| email | string | true | User email address |
| password | string | true | User password |

Response:
| Param Name | Param Type | Description |
|------------|------------|-------------|
| access_token | string | JWT access token |
| refresh_token | string | JWT refresh token |
| user | object | User profile data |

### 4.2 Database APIs (via Supabase)

```
GET /api/users
POST /api/users
PUT /api/users/:id
DELETE /api/users/:id
```

### 4.3 WebSocket APIs

```
ws://localhost:3000/notifications
ws://localhost:3000/chat
ws://localhost:3000/updates
```

## 5. Server architecture diagram

```mermaid
graph TD
    A[Client / Frontend] --> B[API Gateway]
    B --> C[Auth Service]
    B --> D[Database Service]
    B --> E[WebSocket Service]
    C --> F[Supabase Auth]
    D --> G[Supabase DB]
    E --> H[Redis Cache]
    
    subgraph "Application Layer"
        B
    end
    
    subgraph "Service Layer"
        C
        D
        E
    end
    
    subgraph "Data Layer"
        F
        G
        H
    end
```

## 6. Data model

### 6.1 Normalized Database Schema

```mermaid
erDiagram
    USERS ||--o{ POSTS : creates
    USERS ||--o{ COMMENTS : writes
    USERS ||--o{ NOTIFICATIONS : receives
    POSTS ||--o{ COMMENTS : has
    POSTS ||--o{ LIKES : receives
    USERS ||--o{ LIKES : gives
    ROLES ||--o{ USER_ROLES : assigned_to
    USERS ||--o{ USER_ROLES : has
    
    USERS {
        uuid id PK
        string email UK
        string password_hash
        string full_name
        string avatar_url
        boolean is_active
        timestamp created_at
        timestamp updated_at
        timestamp last_login
    }
    
    ROLES {
        uuid id PK
        string name UK
        string description
        json permissions
        timestamp created_at
    }
    
    USER_ROLES {
        uuid id PK
        uuid user_id FK
        uuid role_id FK
        timestamp assigned_at
    }
    
    POSTS {
        uuid id PK
        uuid author_id FK
        string title
        text content
        json metadata
        boolean is_published
        timestamp created_at
        timestamp updated_at
    }
    
    COMMENTS {
        uuid id PK
        uuid post_id FK
        uuid author_id FK
        text content
        timestamp created_at
        timestamp updated_at
    }
    
    LIKES {
        uuid id PK
        uuid user_id FK
        uuid post_id FK
        timestamp created_at
    }
    
    NOTIFICATIONS {
        uuid id PK
        uuid user_id FK
        string type
        json data
        boolean is_read
        timestamp created_at
        timestamp read_at
    }
    
    AUDIT_LOGS {
        uuid id PK
        uuid user_id FK
        string action
        json metadata
        string ip_address
        timestamp created_at
    }
```

### 6.2 Data Definition Language

```sql
-- Users table
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    avatar_url TEXT,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    last_login TIMESTAMP WITH TIME ZONE
);

-- Roles table
CREATE TABLE roles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    permissions JSONB DEFAULT '{}',
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- User roles junction table
CREATE TABLE user_roles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    role_id UUID REFERENCES roles(id) ON DELETE CASCADE,
    assigned_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    UNIQUE(user_id, role_id)
);

-- Posts table
CREATE TABLE posts (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    author_id UUID REFERENCES users(id) ON DELETE CASCADE,
    title VARCHAR(255) NOT NULL,
    content TEXT,
    metadata JSONB DEFAULT '{}',
    is_published BOOLEAN DEFAULT false,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Comments table
CREATE TABLE comments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    post_id UUID REFERENCES posts(id) ON DELETE CASCADE,
    author_id UUID REFERENCES users(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Likes table
CREATE TABLE likes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    post_id UUID REFERENCES posts(id) ON DELETE CASCADE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    UNIQUE(user_id, post_id)
);

-- Notifications table
CREATE TABLE notifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    type VARCHAR(50) NOT NULL,
    data JSONB DEFAULT '{}',
    is_read BOOLEAN DEFAULT false,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    read_at TIMESTAMP WITH TIME ZONE
);

-- Audit logs table
CREATE TABLE audit_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    action VARCHAR(100) NOT NULL,
    metadata JSONB DEFAULT '{}',
    ip_address INET,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Create indexes
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_created_at ON users(created_at DESC);
CREATE INDEX idx_user_roles_user_id ON user_roles(user_id);
CREATE INDEX idx_user_roles_role_id ON user_roles(role_id);
CREATE INDEX idx_posts_author_id ON posts(author_id);
CREATE INDEX idx_posts_created_at ON posts(created_at DESC);
CREATE INDEX idx_comments_post_id ON comments(post_id);
CREATE INDEX idx_comments_author_id ON comments(author_id);
CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_notifications_created_at ON notifications(created_at DESC);
CREATE INDEX idx_audit_logs_user_id ON audit_logs(user_id);
CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at DESC);

-- Insert default roles
INSERT INTO roles (name, description, permissions) VALUES
('admin', 'System Administrator', '{"users": ["read", "write", "delete"], "posts": ["read", "write", "delete"], "admin": ["access"]}'),
('editor', 'Content Editor', '{"posts": ["read", "write"], "comments": ["read", "write"]}'),
('user', 'Regular User', '{"posts": ["read"], "comments": ["read", "write"], "profile": ["read", "write"]}');

-- Supabase Row Level Security (RLS) Policies
ALTER TABLE users ENABLE ROW LEVEL SECURITY;
ALTER TABLE roles ENABLE ROW LEVEL SECURITY;
ALTER TABLE user_roles ENABLE ROW LEVEL SECURITY;
ALTER TABLE posts ENABLE ROW LEVEL SECURITY;
ALTER TABLE comments ENABLE ROW LEVEL SECURITY;
ALTER TABLE likes ENABLE ROW LEVEL SECURITY;
ALTER TABLE notifications ENABLE ROW LEVEL SECURITY;
ALTER TABLE audit_logs ENABLE ROW LEVEL SECURITY;

-- Grant permissions
GRANT SELECT ON users TO anon;
GRANT ALL ON users TO authenticated;
GRANT SELECT ON roles TO anon;
GRANT ALL ON roles TO authenticated;
GRANT ALL ON user_roles TO authenticated;
GRANT SELECT ON posts TO anon;
GRANT ALL ON posts TO authenticated;
GRANT SELECT ON comments TO anon;
GRANT ALL ON comments TO authenticated;
GRANT SELECT ON likes TO anon;
GRANT ALL ON likes TO authenticated;
GRANT SELECT ON notifications TO authenticated;
GRANT ALL ON notifications TO authenticated;
GRANT SELECT ON audit_logs TO authenticated;

-- RLS Policies for role-based access
CREATE POLICY "Users can view their own profile" ON users FOR SELECT USING (auth.uid() = id);
CREATE POLICY "Users can update their own profile" ON users FOR UPDATE USING (auth.uid() = id);
CREATE POLICY "Admins can manage all users" ON users FOR ALL USING (
    EXISTS (
        SELECT 1 FROM user_roles ur 
        JOIN roles r ON ur.role_id = r.id 
        WHERE ur.user_id = auth.uid() AND r.name = 'admin'
    )
);
```

## 7. DB Adapter Strategy

### 7.1 Adapter Pattern Implementation

```typescript
// Base adapter interface
interface DatabaseAdapter {
    connect(): Promise<void>
    disconnect(): Promise<void>
    query(sql: string, params?: any[]): Promise<any>
    transaction<T>(callback: (client: any) => Promise<T>): Promise<T>
}

// Supabase adapter
class SupabaseAdapter implements DatabaseAdapter {
    private client: SupabaseClient
    
    async connect(): Promise<void> {
        this.client = createClient(supabaseUrl, supabaseKey)
    }
    
    async query(sql: string, params?: any[]): Promise<any> {
        return this.client.rpc('exec_sql', { sql, params })
    }
    
    async transaction<T>(callback: (client: any) => Promise<T>): Promise<T> {
        return this.client.rpc('transaction', callback)
    }
}

// Migration adapter
class MigrationAdapter {
    constructor(private adapter: DatabaseAdapter) {}
    
    async migrate(migrations: Migration[]): Promise<void> {
        await this.adapter.transaction(async (client) => {
            for (const migration of migrations) {
                await client.query(migration.sql)
                await client.query(
                    'INSERT INTO migrations (version, name) VALUES ($1, $2)',
                    [migration.version, migration.name]
                )
            }
        })
    }
}
```

## 8. Bootstrap-based Notification UI

### 8.1 Notification Component

```tsx
import { Alert, Toast, ToastContainer } from 'react-bootstrap'

interface NotificationProps {
    id: string
    type: 'success' | 'error' | 'warning' | 'info'
    title: string
    message: string
    duration?: number
    position?: 'top-start' | 'top-center' | 'top-end' | 'bottom-start' | 'bottom-center' | 'bottom-end'
}

const NotificationSystem: React.FC = () => {
    const [notifications, setNotifications] = useState<NotificationProps[]>([])
    
    const addNotification = (notification: NotificationProps) => {
        setNotifications(prev => [...prev, notification])
        
        if (notification.duration) {
            setTimeout(() => {
                removeNotification(notification.id)
            }, notification.duration)
        }
    }
    
    const removeNotification = (id: string) => {
        setNotifications(prev => prev.filter(n => n.id !== id))
    }
    
    return (
        <ToastContainer position={position || 'top-end'} className="p-3">
            {notifications.map(notification => (
                <Toast key={notification.id} onClose={() => removeNotification(notification.id)}>
                    <Toast.Header>
                        <strong className="me-auto">{notification.title}</strong>
                        <small>now</small>
                    </Toast.Header>
                    <Toast.Body>
                        <Alert variant={notification.type}>{notification.message}</Alert>
                    </Toast.Body>
                </Toast>
            ))}
        </ToastContainer>
    )
}
```

## 9. WebSocket Service Architecture

### 9.1 Service Structure

```mermaid
graph TD
    A[WebSocket Gateway] --> B[Connection Manager]
    B --> C[Room Manager]
    B --> D[Event Handler]
    D --> E[Notification Service]
    D --> F[Real-time Updates]
    D --> G[Chat Service]
    
    subgraph "WebSocket Layer"
        A
        B
        C
        D
    end
    
    subgraph "Business Logic"
        E
        F
        G
    end
```

### 9.2 WebSocket Implementation

```typescript
// WebSocket service
class WebSocketService {
    private connections: Map<string, WebSocket> = new Map()
    private rooms: Map<string, Set<string>> = new Map()
    
    handleConnection(userId: string, ws: WebSocket) {
        this.connections.set(userId, ws)
        this.joinRoom('global', userId)
        
        ws.on('message', (data) => {
            this.handleMessage(userId, JSON.parse(data.toString()))
        })
        
        ws.on('close', () => {
            this.handleDisconnection(userId)
        })
    }
    
    joinRoom(roomName: string, userId: string) {
        if (!this.rooms.has(roomName)) {
            this.rooms.set(roomName, new Set())
        }
        this.rooms.get(roomName)?.add(userId)
    }
    
    broadcastToRoom(roomName: string, event: string, data: any) {
        const room = this.rooms.get(roomName)
        if (room) {
            room.forEach(userId => {
                const ws = this.connections.get(userId)
                if (ws && ws.readyState === WebSocket.OPEN) {
                    ws.send(JSON.stringify({ event, data }))
                }
            })
        }
    }
}
```

## 10. Role-based Routing

### 10.1 Route Guard Implementation

```typescript
// Role-based route guard
interface RouteGuardProps {
    children: React.ReactNode
    allowedRoles: string[]
    fallback?: React.ReactNode
}

const RouteGuard: React.FC<RouteGuardProps> = ({ 
    children, 
    allowedRoles, 
    fallback = <Navigate to="/login" replace />
}) => {
    const { user, roles } = useAuth()
    const hasPermission = roles.some(role => allowedRoles.includes(role))
    
    if (!user || !hasPermission) {
        return fallback
    }
    
    return children
}

// Usage in routing
<Route path="/admin" element={
    <RouteGuard allowedRoles={['admin']}>
        <AdminDashboard />
    </RouteGuard>
} />

<Route path="/editor" element={
    <RouteGuard allowedRoles={['admin', 'editor']}>
        <EditorDashboard />
    </RouteGuard>
} />
```

## 11. Security & Monitoring

### 11.1 Security Architecture

```mermaid
graph TD
    A[Frontend] --> B[HTTPS/TLS]
    B --> C[Rate Limiting]
    C --> D[Authentication]
    D --> E[Authorization]
    E --> F[Input Validation]
    F --> G[Database Security]
    
    subgraph "Security Layers"
        B
        C
        D
        E
        F
        G
    end
    
    G --> H[Audit Logging]
    H --> I[Monitoring Dashboard]
    I --> J[Alert System]
```

### 11.2 Security Policies

```typescript
// Security configuration
const securityConfig = {
    // Rate limiting
    rateLimit: {
        windowMs: 15 * 60 * 1000, // 15 minutes
        max: 100 // limit each IP to 100 requests per windowMs
    },
    
    // CORS configuration
    cors: {
        origin: process.env.FRONTEND_URL,
        credentials: true,
        optionsSuccessStatus: 200
    },
    
    // JWT configuration
    jwt: {
        secret: process.env.JWT_SECRET,
        expiresIn: '1h',
        refreshExpiresIn: '7d'
    },
    
    // Password policy
    password: {
        minLength: 8,
        requireUppercase: true,
        requireLowercase: true,
        requireNumbers: true,
        requireSpecialChars: true
    }
}
```

### 11.3 Monitoring Dashboard

```typescript
// Monitoring service
class MonitoringService {
    async getSystemMetrics() {
        return {
            activeUsers: await this.getActiveUserCount(),
            databaseConnections: await this.getDatabaseConnectionCount(),
            websocketConnections: await this.getWebSocketConnectionCount(),
            apiRequests: await this.getAPIRequestMetrics(),
            errorRate: await this.getErrorRate(),
            responseTime: await this.getAverageResponseTime()
        }
    }
    
    async getSecurityMetrics() {
        return {
            failedLogins: await this.getFailedLoginAttempts(),
            suspiciousActivities: await this.getSuspiciousActivities(),
            blockedIPs: await this.getBlockedIPs(),
            securityAlerts: await this.getSecurityAlerts()
        }
    }
}
```

## 12. Supabase Migration Plan

### 12.1 Migration Strategy

1. **Development Phase**
   - Set up local Supabase instance
   - Create initial schema
   - Implement basic CRUD operations
   - Test authentication flow

2. **Staging Phase**
   - Deploy to Supabase cloud
   - Run migration scripts
   - Validate data integrity
   - Performance testing

3. **Production Phase**
   - Backup existing data
   - Execute zero-downtime migration
   - Monitor system performance
   - Rollback plan if needed

### 12.2 Migration Script Template

```sql
-- Migration: 001_initial_schema.sql
-- Description: Create initial database schema
-- Created: 2024-01-01

BEGIN;

-- Create extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- Create tables (see DDL section above)

-- Create indexes
CREATE INDEX CONCURRENTLY idx_users_email ON users(email);

-- Create RLS policies
ALTER TABLE users ENABLE ROW LEVEL SECURITY;

-- Grant permissions
GRANT SELECT ON users TO anon;
GRANT ALL ON users TO authenticated;

-- Insert default data
INSERT INTO roles (name, description) VALUES 
('admin', 'System Administrator'),
('user', 'Regular User');

COMMIT;
```

This comprehensive architecture provides a robust foundation for building scalable applications with proper security, monitoring, and real-time capabilities.
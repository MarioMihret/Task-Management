# Database Structure & Role-Based Access Guide

## Database Location
The SQLite database is located at:
```
C:\Users\mf\CascadeProjects\task-management-system\backend\database\database.sqlite
```

You can open this file with **DB Browser for SQLite** to view the data visually.

## Database Tables Structure

### 1. **users** Table
Stores all user accounts with roles.

| Column | Type | Description |
|--------|------|-------------|
| id | INTEGER | Primary key |
| name | VARCHAR | User's full name |
| email | VARCHAR | Unique email address |
| password | VARCHAR | Hashed password |
| role | VARCHAR | 'admin' or 'user' |
| is_active | BOOLEAN | Account active status |
| avatar | VARCHAR | Profile picture URL |
| created_at | TIMESTAMP | Account creation date |

### 2. **tasks** Table
Stores all tasks in the system.

| Column | Type | Description |
|--------|------|-------------|
| id | INTEGER | Primary key |
| title | VARCHAR | Task title |
| description | TEXT | Detailed description |
| status | VARCHAR | 'todo', 'in_progress', 'done' |
| priority | VARCHAR | 'low', 'medium', 'high' |
| due_date | DATE | Task deadline |
| user_id | INTEGER | Creator's user ID |
| assigned_to | INTEGER | Assigned user's ID |
| tags | JSON | Array of tags |
| created_at | TIMESTAMP | Creation date |

### 3. **comments** Table
Stores comments on tasks.

| Column | Type | Description |
|--------|------|-------------|
| id | INTEGER | Primary key |
| task_id | INTEGER | Related task ID |
| user_id | INTEGER | Commenter's user ID |
| content | TEXT | Comment text |
| created_at | TIMESTAMP | Comment date |

### 4. **activity_logs** Table
Tracks all system activities.

| Column | Type | Description |
|--------|------|-------------|
| id | INTEGER | Primary key |
| user_id | INTEGER | User who performed action |
| task_id | INTEGER | Related task (if applicable) |
| action | VARCHAR | Type of action |
| old_values | JSON | Previous values |
| new_values | JSON | New values |
| ip_address | VARCHAR | User's IP |
| user_agent | TEXT | Browser info |
| created_at | TIMESTAMP | Action timestamp |

## Role-Based Access Control (RBAC)

### Admin Role (role = 'admin')
**Full system access:**

#### Dashboard
- ✅ View total users count
- ✅ View all tasks statistics
- ✅ View system-wide activity
- ✅ See all users' tasks

#### Users Management
- ✅ View all users list
- ✅ Create new users
- ✅ Edit any user's profile
- ✅ Activate/deactivate accounts
- ✅ Change user roles
- ✅ Delete users

#### Tasks
- ✅ View all tasks (from all users)
- ✅ Create tasks
- ✅ Edit any task
- ✅ Delete any task
- ✅ Assign tasks to any user
- ✅ Change task status/priority

#### Activity Logs
- ✅ View all system activity logs
- ✅ Filter by user, action, date
- ✅ See detailed change history

#### Comments
- ✅ Comment on any task
- ✅ Delete any comment

### User Role (role = 'user')
**Limited access to own data:**

#### Dashboard
- ✅ View own tasks statistics
- ✅ View tasks assigned to them
- ✅ View own activity
- ❌ Cannot see other users' data

#### Users Management
- ❌ No access to users management
- ✅ Can view and edit own profile only

#### Tasks
- ✅ View own created tasks
- ✅ View tasks assigned to them
- ✅ Create new tasks
- ✅ Edit own tasks
- ✅ Delete own tasks
- ❌ Cannot edit/delete others' tasks
- ✅ Can be assigned tasks by admin

#### Activity Logs
- ✅ View own activity logs only
- ❌ Cannot see other users' activities

#### Comments
- ✅ Comment on accessible tasks
- ✅ Delete own comments only

## Test Users (Seeded Data)

### Admin Account
- **Email:** admin@example.com
- **Password:** password
- **Role:** admin
- **Name:** Admin User

### User Accounts
- **User 1:** user1@example.com / password
- **User 2:** user2@example.com / password
- **User 3:** user3@example.com / password
- **User 4:** user4@example.com / password
- **User 5:** user5@example.com / password

## API Endpoints Access by Role

### Public Endpoints (No Auth Required)
- POST `/api/auth/login` - Login
- POST `/api/auth/register` - Register new account

### Protected Endpoints

#### Admin Only
- GET `/api/users` - List all users
- POST `/api/users` - Create user
- PUT `/api/users/{id}` - Update any user
- DELETE `/api/users/{id}` - Delete user
- GET `/api/activity-logs` - All activity logs

#### Authenticated Users (Admin + User)
- GET `/api/auth/me` - Get current user
- POST `/api/auth/logout` - Logout
- GET `/api/tasks` - Get tasks (filtered by role)
- POST `/api/tasks` - Create task
- PUT `/api/tasks/{id}` - Update task (own tasks only for users)
- DELETE `/api/tasks/{id}` - Delete task (own tasks only for users)
- GET `/api/activity-logs/my` - Own activity logs
- POST `/api/tasks/{id}/comments` - Add comment

## How to Use DB Browser for SQLite

1. **Open DB Browser for SQLite**
2. **Click "Open Database"**
3. **Navigate to:** `C:\Users\mf\CascadeProjects\task-management-system\backend\database\database.sqlite`
4. **Browse Data tab** to view tables
5. **Execute SQL tab** to run custom queries

### Useful SQL Queries

**View all users with their roles:**
```sql
SELECT id, name, email, role, is_active 
FROM users 
ORDER BY role, name;
```

**Count tasks by status:**
```sql
SELECT status, COUNT(*) as count 
FROM tasks 
GROUP BY status;
```

**View tasks with assigned users:**
```sql
SELECT t.id, t.title, t.status, 
       u1.name as creator, 
       u2.name as assigned_to
FROM tasks t
LEFT JOIN users u1 ON t.user_id = u1.id
LEFT JOIN users u2 ON t.assigned_to = u2.id;
```

**Recent activity logs:**
```sql
SELECT a.*, u.name as user_name 
FROM activity_logs a
JOIN users u ON a.user_id = u.id
ORDER BY a.created_at DESC
LIMIT 20;
```

## Testing the System

### Test Admin Functions
1. Login as admin@example.com
2. Go to Users page - should see all users
3. Create a new user
4. View all tasks from all users
5. Edit any task

### Test User Functions
1. Login as user1@example.com
2. Try accessing /users - should redirect (no access)
3. Create a task - should work
4. View dashboard - should see only own tasks
5. Try editing another user's task - should fail

### Test Data Isolation
1. Create task as user1
2. Login as user2
3. Verify user2 cannot see user1's task (unless assigned)
4. Login as admin
5. Verify admin can see both users' tasks

# Complete Role Testing Guide

## 📁 Open Database in DB Browser for SQLite

1. **Open DB Browser for SQLite**
2. **Click "Open Database"** 
3. **Navigate to:**
   ```
   C:\Users\mf\CascadeProjects\task-management-system\backend\database\database.sqlite
   ```
4. **Browse Data tab** - View all tables with data
5. **Execute SQL tab** - Run custom queries

## 🧪 Test API Endpoints

### Database Test Endpoints (No Auth Required)
These endpoints help verify database structure and data:

```bash
# 1. Database Summary
http://localhost:8000/api/test/database

# 2. Admin Access Test
http://localhost:8000/api/test/admin-access

# 3. User Access Test
http://localhost:8000/api/test/user-access

# 4. Sample Data
http://localhost:8000/api/test/sample-data
```

## 👤 Testing Admin Role

### Login as Admin
1. Open browser: http://localhost:3000
2. Login with:
   - **Email:** admin@example.com
   - **Password:** password

### Admin Features to Test:

#### ✅ Dashboard (Admin View)
- Should see **total system statistics**:
  - Total Users count
  - All Tasks (from all users)
  - Recent activity from all users
  - System-wide metrics

#### ✅ Users Management Page
- Navigate to **Users** in sidebar
- **Should see:**
  - List of all users
  - Create User button
  - Edit/Delete buttons for each user
  - User status indicators
- **Test Actions:**
  1. Create a new user
  2. Edit a user's role
  3. Deactivate a user
  4. Delete a test user

#### ✅ Tasks Page (Admin View)
- Navigate to **Tasks**
- **Should see:**
  - All tasks from all users
  - Filter by user option
  - Can edit ANY task
  - Can delete ANY task
- **Test Actions:**
  1. Create a new task
  2. Edit another user's task
  3. Assign task to different users
  4. Delete any task

#### ✅ Activity Page (Admin View)
- Navigate to **Activity**
- **Should see:**
  - All system activities
  - Filter by user
  - Filter by action type
  - Date range filters

## 👥 Testing User Role

### Login as Regular User
1. Logout from admin
2. Login with:
   - **Email:** user1@example.com
   - **Password:** password

### User Features to Test:

#### ✅ Dashboard (User View)
- Should see **personal statistics only**:
  - Your Tasks count
  - Tasks Assigned to You
  - Your Recent Activity
  - Personal metrics only

#### ❌ Users Management Page
- **Users** menu item should NOT appear
- If trying to access /users directly, should redirect

#### ✅ Tasks Page (User View)
- Navigate to **Tasks**
- **Should see:**
  - Only your created tasks
  - Tasks assigned to you
  - Can edit ONLY your own tasks
  - Cannot edit others' tasks
- **Test Actions:**
  1. Create a new task
  2. Edit your own task
  3. Try to edit admin's task (should fail)
  4. View task assigned to you

#### ✅ Activity Page (User View)
- Navigate to **Activity**
- **Should see:**
  - Only your activities
  - No option to filter by user
  - Your actions only

## 📊 SQL Queries for DB Browser

### View User Roles and Permissions
```sql
-- See all users with their roles
SELECT id, name, email, role, is_active,
       CASE role 
         WHEN 'admin' THEN 'Full Access'
         WHEN 'user' THEN 'Limited Access'
       END as access_level
FROM users
ORDER BY role, name;
```

### Check Task Ownership
```sql
-- See who owns which tasks
SELECT 
    t.id,
    t.title,
    t.status,
    u1.name as created_by,
    u1.role as creator_role,
    u2.name as assigned_to,
    u2.role as assigned_role
FROM tasks t
LEFT JOIN users u1 ON t.user_id = u1.id
LEFT JOIN users u2 ON t.assigned_to = u2.id;
```

### Activity Logs by User
```sql
-- See activity distribution
SELECT 
    u.name,
    u.role,
    COUNT(a.id) as total_activities,
    MAX(a.created_at) as last_activity
FROM users u
LEFT JOIN activity_logs a ON u.id = a.user_id
GROUP BY u.id, u.name, u.role
ORDER BY u.role, total_activities DESC;
```

### Tasks Statistics
```sql
-- Task distribution by user and status
SELECT 
    u.name,
    u.role,
    SUM(CASE WHEN t.status = 'todo' THEN 1 ELSE 0 END) as todo,
    SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) as done,
    COUNT(t.id) as total_tasks
FROM users u
LEFT JOIN tasks t ON u.id = t.user_id
GROUP BY u.id, u.name, u.role;
```

## 🔍 Verification Checklist

### Admin Verification ✓
- [ ] Can see all users in Users page
- [ ] Can create new users
- [ ] Can edit any user's profile
- [ ] Can see all tasks from all users
- [ ] Can edit/delete any task
- [ ] Can see all activity logs
- [ ] Dashboard shows system-wide stats

### User Verification ✓
- [ ] Cannot access Users page
- [ ] Can only see own tasks + assigned tasks
- [ ] Cannot edit other users' tasks
- [ ] Can only see own activity logs
- [ ] Dashboard shows personal stats only
- [ ] Cannot delete other users' tasks

### Database Verification ✓
- [ ] Users table has different roles
- [ ] Tasks have proper user_id associations
- [ ] Activity logs track all actions
- [ ] Comments linked to correct users/tasks

## 📈 Expected Behavior Summary

| Feature | Admin | Regular User |
|---------|-------|--------------|
| **Dashboard** | All system stats | Personal stats only |
| **Users Page** | ✅ Full access | ❌ No access |
| **Create Users** | ✅ Yes | ❌ No |
| **View All Tasks** | ✅ Yes | ❌ No (own only) |
| **Edit Any Task** | ✅ Yes | ❌ No (own only) |
| **Delete Any Task** | ✅ Yes | ❌ No (own only) |
| **View All Activities** | ✅ Yes | ❌ No (own only) |
| **Assign Tasks** | ✅ To anyone | ✅ To self only |

## 🚀 Quick Test Commands

Run these in PowerShell to test the database:

```powershell
# Test database structure
Invoke-RestMethod http://localhost:8000/api/test/database | ConvertTo-Json -Depth 3

# Test admin capabilities
Invoke-RestMethod http://localhost:8000/api/test/admin-access | ConvertTo-Json -Depth 3

# Test user limitations
Invoke-RestMethod http://localhost:8000/api/test/user-access | ConvertTo-Json -Depth 3
```

## ✅ Everything Working?

If all tests pass:
1. Database has correct structure ✓
2. Role-based access control working ✓
3. Admin has full system access ✓
4. Users have limited access ✓
5. Data isolation is enforced ✓

Your task management system is fully functional with proper role-based security!

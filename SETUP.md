# Task Management System - Setup Guide

## Quick Start

Follow these steps to get the application running on your local machine.

### Prerequisites

Ensure you have the following installed:
- PHP >= 8.1
- Composer
- Node.js >= 16.x
- npm or yarn
- MySQL or MariaDB
- Git

### Step 1: Clone or Extract the Project

```bash
cd C:\Users\mf\CascadeProjects\task-management-system
```

### Step 2: Backend Setup

#### 2.1 Navigate to Backend Directory
```bash
cd backend
```

#### 2.2 Install PHP Dependencies
```bash
composer install
```

#### 2.3 Environment Configuration
The `.env` file is already created. Update the database credentials:
```
DB_DATABASE=task_management
DB_USERNAME=root
DB_PASSWORD=your_password
```

#### 2.4 Create Database
Create a MySQL database named `task_management`:
```sql
CREATE DATABASE task_management;
```

#### 2.5 Generate Keys (if needed)
```bash
php artisan key:generate
php artisan jwt:secret
```

#### 2.6 Run Migrations
```bash
php artisan migrate
```

#### 2.7 Seed Database (Optional)
To add sample data:
```bash
php artisan db:seed
```

This will create:
- Admin account: `admin@example.com` / `password`
- User accounts: `user1@example.com` / `password` (and user2, user3, etc.)

#### 2.8 Start Laravel Server
```bash
php artisan serve
```
The API will be available at: `http://localhost:8000`

### Step 3: Frontend Setup

Open a new terminal window.

#### 3.1 Navigate to Frontend Directory
```bash
cd frontend
```

#### 3.2 Install Node Dependencies
```bash
npm install
```

#### 3.3 Start Development Server
```bash
npm run dev
```
The application will be available at: `http://localhost:3000`

### Step 4: Access the Application

1. Open your browser and navigate to `http://localhost:3000`
2. Login with:
   - Admin: `admin@example.com` / `password`
   - User: `user1@example.com` / `password`

## Optional: Configure Real-time Updates

To enable real-time updates via Pusher:

### 1. Create a Pusher Account
Visit [pusher.com](https://pusher.com) and create a free account.

### 2. Create a New App
- Choose a name for your app
- Select your preferred cluster
- Note down your credentials

### 3. Update Backend Configuration
Edit `backend/.env`:
```
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_APP_CLUSTER=your_cluster
```

### 4. Update Frontend Configuration
Edit `frontend/.env`:
```
VITE_PUSHER_APP_KEY=your_app_key
VITE_PUSHER_APP_CLUSTER=your_cluster
```

### 5. Restart Both Servers
- Stop and restart both Laravel and Vite servers
- Real-time updates should now be working

## Production Deployment

### Backend Production Build

1. Update `.env`:
```
APP_ENV=production
APP_DEBUG=false
```

2. Optimize Laravel:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

3. Set up a queue worker (if using queues):
```bash
php artisan queue:work
```

### Frontend Production Build

1. Build the frontend:
```bash
npm run build
```

2. The production files will be in the `dist` folder

### Web Server Configuration

#### Apache
Create a `.htaccess` file in the `backend/public` directory:
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

#### Nginx
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/backend/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## Troubleshooting

### Common Issues

#### 1. Database Connection Error
- Ensure MySQL is running
- Check database credentials in `.env`
- Verify database exists

#### 2. 500 Server Error
- Check Laravel logs: `backend/storage/logs/laravel.log`
- Ensure proper permissions on `storage` and `bootstrap/cache` directories:
```bash
chmod -R 775 storage bootstrap/cache
```

#### 3. CORS Issues
- Ensure the backend URL in frontend `.env` is correct
- Check CORS configuration in `backend/app/Http/Middleware/CorsMiddleware.php`

#### 4. JWT Token Issues
- Regenerate JWT secret: `php artisan jwt:secret`
- Clear config cache: `php artisan config:clear`

#### 5. Real-time Updates Not Working
- Verify Pusher credentials are correct
- Check browser console for WebSocket errors
- Ensure firewall allows WebSocket connections

### Support

For additional help:
1. Check the README.md for feature documentation
2. Review Laravel documentation at [laravel.com/docs](https://laravel.com/docs)
3. Review Vue.js documentation at [vuejs.org](https://vuejs.org)

## Testing the Application

### Features to Test

1. **Authentication**
   - Register new account
   - Login/Logout
   - Update profile

2. **Task Management**
   - Create tasks
   - Update task status (drag & drop in board view)
   - Set priorities and due dates
   - Add tags
   - Assign tasks to users

3. **Comments**
   - Add comments to tasks
   - View comment history

4. **Real-time Updates**
   - Open two browser windows
   - Create/update a task in one window
   - See it update in real-time in the other

5. **Admin Features**
   - User management (admin account only)
   - View all users
   - Activate/deactivate users

## System Architecture

```
task-management-system/
├── backend/                 # Laravel API
│   ├── app/
│   │   ├── Http/           # Controllers & Middleware
│   │   ├── Models/         # Eloquent Models
│   │   └── Events/         # Real-time Events
│   └── routes/
│       └── api.php         # API Routes
│
└── frontend/               # Vue.js SPA
    └── src/
        ├── views/          # Page Components
        ├── components/     # Reusable Components
        ├── stores/         # Pinia State Management
        └── services/       # API Services
```

## Performance Tips

1. **Enable Laravel Caching**
   ```bash
   php artisan config:cache
   php artisan route:cache
   ```

2. **Use Redis for Sessions** (optional)
   - Install Redis
   - Update `.env`: `SESSION_DRIVER=redis`

3. **Enable OPCache**
   - Enable PHP OPCache for better performance

4. **Use CDN for Assets**
   - Serve static assets from a CDN in production

Enjoy using the Task Management System!

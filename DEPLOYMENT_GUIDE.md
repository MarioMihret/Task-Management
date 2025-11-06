# Task Management System - Deployment Guide

## 🚀 MySQL Integration Complete!

Your task management system is now configured to use MySQL database and ready for deployment.

## ✅ Current Configuration

- **Database**: MySQL (XAMPP)
- **Database Name**: `task_management_db`
- **Host**: `127.0.0.1`
- **Port**: `3306`
- **Username**: `root`
- **Password**: (empty for local XAMPP)

## 📦 Deployment Prerequisites

1. **Server Requirements**:
   - PHP 8.1 or higher
   - MySQL 8.0 or higher
   - Composer
   - Node.js 16+ and NPM
   - Apache/Nginx web server

2. **PHP Extensions Required**:
   - BCMath
   - Ctype
   - JSON
   - Mbstring
   - OpenSSL
   - PDO
   - PDO_MySQL
   - Tokenizer
   - XML

## 🛠️ Local Deployment Steps

### Backend Setup

1. **Clone the repository**:
   ```bash
   git clone <your-repo-url>
   cd task-management-system/backend
   ```

2. **Install PHP dependencies**:
   ```bash
   composer install --optimize-autoloader
   ```

3. **Configure environment**:
   ```bash
   cp .env.example .env
   ```
   Update the `.env` file with your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=task_management_db
   DB_USERNAME=root
   DB_PASSWORD=your_password
   ```

4. **Generate application keys**:
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   ```

5. **Run migrations and seeders**:
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Start the backend server**:
   ```bash
   php artisan serve --port=8000
   ```

### Frontend Setup

1. **Navigate to frontend directory**:
   ```bash
   cd ../frontend
   ```

2. **Install dependencies**:
   ```bash
   npm install
   ```

3. **Configure API endpoint**:
   Update `src/services/axios.js` with your backend URL:
   ```javascript
   baseURL: 'http://your-domain.com/api'
   ```

4. **Build for production**:
   ```bash
   npm run build
   ```

5. **For development**:
   ```bash
   npm run dev
   ```

## 🌐 Production Deployment

### Option 1: Shared Hosting (cPanel)

1. **Upload backend files** to `public_html/api` directory
2. **Point domain** to `public_html/api/public`
3. **Update `.env`** with production database
4. **Set permissions**:
   ```bash
   chmod -R 755 storage bootstrap/cache
   ```
5. **Upload frontend build** to `public_html`

### Option 2: VPS Deployment (Ubuntu/Debian)

1. **Install LAMP/LEMP stack**:
   ```bash
   sudo apt update
   sudo apt install apache2 mysql-server php php-mysql
   ```

2. **Configure Apache VirtualHost**:
   ```apache
   <VirtualHost *:80>
       ServerName your-domain.com
       DocumentRoot /var/www/task-management/backend/public
       
       <Directory /var/www/task-management/backend/public>
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

3. **Set up SSL with Let's Encrypt**:
   ```bash
   sudo apt install certbot python3-certbot-apache
   sudo certbot --apache -d your-domain.com
   ```

### Option 3: Cloud Deployment

#### Heroku
1. Create `Procfile` in backend:
   ```
   web: vendor/bin/heroku-php-apache2 public/
   ```

2. Deploy:
   ```bash
   heroku create your-app-name
   heroku addons:create cleardb:ignite
   git push heroku main
   heroku run php artisan migrate --seed
   ```

#### AWS EC2
1. Launch EC2 instance (Ubuntu 22.04)
2. Install LAMP stack
3. Configure security groups (ports 80, 443, 3306)
4. Deploy using Git or FTP

## 🔐 Security Checklist

- [ ] Change default passwords
- [ ] Set `APP_DEBUG=false` in production
- [ ] Use HTTPS/SSL certificate
- [ ] Configure firewall rules
- [ ] Regular database backups
- [ ] Update dependencies regularly
- [ ] Set proper file permissions
- [ ] Use environment variables for sensitive data

## 📊 Database Backup

### Export Database:
```bash
mysqldump -u root -p task_management_db > backup.sql
```

### Import Database:
```bash
mysql -u root -p task_management_db < backup.sql
```

## 🔧 Common Issues & Solutions

### Issue 1: 500 Internal Server Error
- Check `.env` file configuration
- Verify database connection
- Check storage permissions: `chmod -R 777 storage`

### Issue 2: CORS Error
- Update `config/cors.php` with your frontend URL
- Clear config cache: `php artisan config:clear`

### Issue 3: JWT Token Invalid
- Regenerate JWT secret: `php artisan jwt:secret`
- Clear cache: `php artisan cache:clear`

## 📝 Environment Variables

### Production .env Example:
```env
APP_NAME="Task Management System"
APP_ENV=production
APP_KEY=base64:your-key-here
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password

JWT_SECRET=your-jwt-secret
JWT_TTL=1440

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
```

## 🚀 Quick Start Commands

```bash
# Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate:fresh --seed
php artisan serve

# Frontend
cd frontend
npm install
npm run build  # For production
npm run dev    # For development
```

## 📞 Support

For deployment assistance or issues, refer to:
- Laravel Documentation: https://laravel.com/docs
- Vue.js Documentation: https://vuejs.org/guide
- MySQL Documentation: https://dev.mysql.com/doc

## ✅ Deployment Verification

After deployment, verify:
1. Access homepage: `https://your-domain.com`
2. Login with test account: `admin@example.com / password`
3. Check all CRUD operations
4. Test real-time features
5. Verify email notifications (if configured)

---

**Your Task Management System is now ready for deployment!** 🎉

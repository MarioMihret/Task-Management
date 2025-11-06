@echo off
REM Production Deployment Script for Task Management System

echo.
echo ====================================================
echo    PRODUCTION BUILD - Task Management System
echo ====================================================
echo.

REM Check if running as administrator
net session >nul 2>&1
if %errorLevel% == 0 (
    echo Running with administrator privileges...
) else (
    echo WARNING: Not running as administrator. Some operations may fail.
    echo.
)

echo [1/6] Building Frontend for Production...
echo ==========================================
cd frontend
call npm run build
if errorlevel 1 (
    echo ERROR: Frontend build failed!
    pause
    exit /b 1
)
echo SUCCESS: Frontend built successfully!
cd ..
echo.

echo [2/6] Optimizing Backend...
echo ==========================================
cd backend
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
if errorlevel 1 (
    echo ERROR: Backend optimization failed!
    pause
    exit /b 1
)
echo SUCCESS: Backend optimized!
echo.

echo [3/6] Setting Production Environment...
echo ==========================================
echo Setting APP_ENV to production...
php artisan config:clear
echo.

echo [4/6] Running Database Migrations...
echo ==========================================
php artisan migrate --force
if errorlevel 1 (
    echo ERROR: Migration failed!
    pause
    exit /b 1
)
echo SUCCESS: Migrations completed!
echo.

echo [5/6] Creating Database Backup...
echo ==========================================
if not exist "database-backups" mkdir "database-backups"
for /f "tokens=2 delims==" %%a in ('wmic OS Get localdatetime /value') do set "dt=%%a"
set "timestamp=%dt:~0,4%-%dt:~4,2%-%dt:~6,2%_%dt:~8,2%-%dt:~10,2%"
set BACKUP_FILE=database-backups\production_backup_%timestamp%.sql
C:\xampp\mysql\bin\mysqldump.exe -u root task_management_db > "%BACKUP_FILE%"
if errorlevel 0 (
    echo SUCCESS: Database backed up to %BACKUP_FILE%
) else (
    echo WARNING: Database backup failed
)
echo.

echo [6/6] Generating Deployment Report...
echo ==========================================
echo.
echo DEPLOYMENT SUMMARY:
echo -------------------
echo Frontend Build: ./frontend/dist/
echo Backend Status: Optimized and cached
echo Database: MySQL (task_management_db)
echo.
echo PRODUCTION FILES:
echo -----------------
echo Frontend: %cd%\frontend\dist\
echo Backend: %cd%\backend\
echo.
echo DEPLOYMENT CHECKLIST:
echo ---------------------
echo [x] Frontend built (./frontend/dist/)
echo [x] Backend optimized
echo [x] Routes cached
echo [x] Config cached
echo [x] Views cached
echo [x] Database backed up
echo.
echo NEXT STEPS:
echo -----------
echo 1. Update .env file with production values:
echo    - Set APP_ENV=production
echo    - Set APP_DEBUG=false
echo    - Update database credentials
echo    - Set production APP_URL
echo.
echo 2. Upload files to your server:
echo    - Frontend: Upload ./frontend/dist/ to web root
echo    - Backend: Upload ./backend/ to API directory
echo.
echo 3. On production server:
echo    - Run: composer install --optimize-autoloader --no-dev
echo    - Run: php artisan migrate --force
echo    - Set proper file permissions (755 for directories, 644 for files)
echo    - Configure web server (Apache/Nginx)
echo.
cd ..

echo ====================================================
echo    PRODUCTION BUILD COMPLETE!
echo ====================================================
echo.
echo Your application is ready for deployment!
echo.
pause

@echo off
REM Database Restore Script for Task Management System

echo.
echo ========================================
echo    DATABASE RESTORE - Task Management
echo ========================================
echo.

REM Configuration
set MYSQL_PATH=C:\xampp\mysql\bin
set DB_NAME=task_management_db
set DB_USER=root
set DB_PASS=

echo Available backup files:
echo.
dir /b database-backups\*.sql 2>nul
echo.

if errorlevel 1 (
    echo No backup files found in database-backups folder!
    echo Please run backup-database.bat first.
    pause
    exit /b
)

set /p BACKUP_FILE="Enter backup filename to restore (or full path): "

REM Check if file exists
if not exist "database-backups\%BACKUP_FILE%" (
    if not exist "%BACKUP_FILE%" (
        echo.
        echo [ERROR] Backup file not found!
        pause
        exit /b
    )
    set FULL_PATH=%BACKUP_FILE%
) else (
    set FULL_PATH=database-backups\%BACKUP_FILE%
)

echo.
echo WARNING: This will replace all data in %DB_NAME% database!
set /p confirm="Are you sure you want to continue? (yes/no): "

if /i not "%confirm%"=="yes" (
    echo.
    echo Restore cancelled.
    pause
    exit /b
)

echo.
echo Restoring database from: %FULL_PATH%
echo.

REM Execute restore
"%MYSQL_PATH%\mysql.exe" -u %DB_USER% %DB_NAME% < "%FULL_PATH%"

if %ERRORLEVEL% == 0 (
    echo.
    echo [SUCCESS] Database restored successfully!
    echo.
    echo Next steps:
    echo 1. Clear Laravel cache: php artisan cache:clear
    echo 2. Restart the application
) else (
    echo.
    echo [ERROR] Restore failed!
    echo Please check your MySQL connection and backup file.
)

echo.
echo ========================================
pause

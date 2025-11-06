@echo off
REM Database Backup Script for Task Management System

echo.
echo ========================================
echo    DATABASE BACKUP - Task Management
echo ========================================
echo.

REM Configuration
set MYSQL_PATH=C:\xampp\mysql\bin
set DB_NAME=task_management_db
set DB_USER=root
set DB_PASS=
set BACKUP_PATH=%cd%\database-backups

REM Create backup directory if it doesn't exist
if not exist "%BACKUP_PATH%" mkdir "%BACKUP_PATH%"

REM Generate timestamp for backup file
for /f "tokens=2 delims==" %%a in ('wmic OS Get localdatetime /value') do set "dt=%%a"
set "YYYY=%dt:~0,4%"
set "MM=%dt:~4,2%"
set "DD=%dt:~6,2%"
set "HH=%dt:~8,2%"
set "MIN=%dt:~10,2%"
set "timestamp=%YYYY%-%MM%-%DD%_%HH%-%MIN%"

REM Backup filename
set BACKUP_FILE=%BACKUP_PATH%\%DB_NAME%_backup_%timestamp%.sql

echo Creating backup: %BACKUP_FILE%
echo.

REM Execute backup
"%MYSQL_PATH%\mysqldump.exe" -u %DB_USER% %DB_NAME% > "%BACKUP_FILE%"

if %ERRORLEVEL% == 0 (
    echo [SUCCESS] Database backup created successfully!
    echo Location: %BACKUP_FILE%
    echo.
    echo File size:
    for %%A in ("%BACKUP_FILE%") do echo %%~zA bytes
) else (
    echo [ERROR] Backup failed!
    echo Please check your MySQL connection and credentials.
)

echo.
echo ========================================
pause

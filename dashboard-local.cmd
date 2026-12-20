@echo off
cd /d "%~dp0" || exit /b 1
".runtime\php.exe" -n dashboard-local.php %1
if errorlevel 1 pause

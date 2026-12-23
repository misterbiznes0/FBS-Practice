@echo off
setlocal
cd /d "%~dp0"
if not defined XAMPP_HOME set "XAMPP_HOME=C:\xampp"
set "PHP=%XAMPP_HOME%\php\php.exe"
if not exist "%PHP%" (
    echo PHP not found. Set XAMPP_HOME to your XAMPP directory.
    pause
    exit /b 1
)
"%PHP%" -r "require 'terminal/core.php'; query('SELECT id FROM markets LIMIT 1'); exit(42);"
if not "%errorlevel%"=="42" (
    echo Start MySQL in XAMPP and import terminal/terminal.sql first.
    pause
    exit /b 1
)
start "" /b cmd /c "timeout /t 2 /nobreak >nul & start http://127.0.0.1:8147/"
"%PHP%" -S 127.0.0.1:8147 -t terminal router.php
if errorlevel 1 pause



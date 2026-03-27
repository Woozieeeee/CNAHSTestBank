@echo off
:: Scheduler Runner for Exam System
:: This script is intended to be run by Windows Task Scheduler daily

:: Try to find PHP
set PHP_BIN=php
if exist "C:\xampp\php\php.exe" set PHP_BIN="C:\xampp\php\php.exe"

:: Path to scheduler script
set SCRIPT_PATH="%~dp0admin\backend\cron\scheduler.php"

echo [%DATE% %TIME%] Running Scheduler... >> "%~dp0scheduler_log.txt"
%PHP_BIN% %SCRIPT_PATH% >> "%~dp0scheduler_log.txt" 2>&1

echo Done.

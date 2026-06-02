@echo off
setlocal
set "PORT=%1"
if "%PORT%"=="" set "PORT=8000"

set "PHP_FALLBACK=C:\Users\vhars\Downloads\php-8.5.6-Win32-vs17-x64\php.exe"
if defined PHP_PATH (
    set "PHP_CMD=%PHP_PATH%"
) else (
    for /f "delims=" %%F in ('where php 2^>nul') do set "PHP_CMD=%%F"
    if not defined PHP_CMD (
        if exist "%PHP_FALLBACK%" (
            set "PHP_CMD=%PHP_FALLBACK%"
        ) else (
            echo PHP executable not found.
            echo Install PHP and add it to PATH, or set the environment variable PHP_PATH to your php.exe path.
            echo Example: setx PHP_PATH "C:\Users\vhars\Downloads\php-8.5.6-Win32-vs17-x64\php.exe"
            pause
            exit /b 1
        )
    )
)

for %%F in ("%PHP_CMD%") do set "PHP_DIR=%%~dpF"
set "PHP_EXT_DIR=%PHP_DIR%ext"

echo Verifying PHP driver support from %PHP_CMD%
"%PHP_CMD%" -c "%~dp0php.ini" -m | findstr /i /c:"pdo_mysql" >nul
if errorlevel 1 (
    echo ERROR: pdo_mysql was not loaded.
    echo Please ensure your selected PHP installation includes the PDO MySQL extension.
    echo Use PHP_PATH if needed or install the correct PHP package.
    pause
    exit /b 1
)

echo Starting PHP built-in server at http://localhost:%PORT%
"%PHP_CMD%" -c "%~dp0php.ini" -d extension_dir="%PHP_EXT_DIR%" -S localhost:%PORT% -t "%~dp0"
endlocal

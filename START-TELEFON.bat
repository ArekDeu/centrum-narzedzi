@echo off
rem Pokaz z telefonem (kamera przez HTTPS w sieci lokalnej, bez internetu).
cd /d "%~dp0"
call start\find-php.bat
if errorlevel 1 goto koniec
python -c "import ssl" >nul 2>&1
if errorlevel 1 (
    echo Tryb z telefonem wymaga Pythona 3: https://www.python.org/downloads/
    goto koniec
)
python start\phone.py "%PHP%"
:koniec
pause

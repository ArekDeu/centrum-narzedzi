@echo off
rem Pokaz na samym laptopie, bez internetu. Dwuklik i gotowe.
cd /d "%~dp0"
call start\find-php.bat
if errorlevel 1 goto koniec
netstat -ano | findstr /r /c:"127\.0\.0\.1:8000 .*LISTENING" /c:"\[::1\]:8000 .*LISTENING" >nul
if not errorlevel 1 (
    echo Port 8000 jest zajety - zamknij poprzednie okno z serwerem i sprobuj ponownie.
    goto koniec
)
echo.
echo   Aplikacja dziala pod adresem  http://localhost:8000/
echo   Dane do pokazu:               http://localhost:8000/demo/
echo   Okna nie zamykaj. Koniec: Ctrl+C.
echo.
start "" http://localhost:8000/
"%PHP%" -d display_errors=0 -d date.timezone=Europe/Warsaw -S localhost:8000 -t centrum-narzedzi start\router.php
:koniec
pause

rem Szuka php.exe i zapisuje sciezke w zmiennej PHP.
set "PHP="
for /f "delims=" %%i in ('where php 2^>nul') do if not defined PHP set "PHP=%%i"
if not defined PHP if exist "C:\php\php.exe" set "PHP=C:\php\php.exe"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP for /d %%d in ("%USERPROFILE%\Downloads\php*") do if exist "%%d\php.exe" set "PHP=%%d\php.exe"
if defined PHP exit /b 0
echo.
echo Nie znaleziono PHP. Pobierz zip ze strony https://windows.php.net/download
echo i rozpakuj do C:\php
exit /b 1

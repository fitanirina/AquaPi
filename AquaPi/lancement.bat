@echo off
setlocal
cd /d "%~dp0"
title AquaPi - lancement local

echo ============================================================
echo  AquaPi - lancement local
echo ============================================================
echo.

where php >nul 2>nul
if errorlevel 1 (
    echo ERREUR : PHP est introuvable dans le PATH.
    echo Ajoutez le dossier PHP de WampServer au PATH ou lancez ce fichier depuis un terminal configure.
    goto :fail
)

if not exist "artisan" (
    echo ERREUR : artisan est introuvable. Placez lancement.bat a la racine du projet Laravel.
    goto :fail
)

if not exist ".env" (
    if not exist ".env.example" (
        echo ERREUR : .env.example est introuvable.
        goto :fail
    )
    copy ".env.example" ".env" >nul
    if errorlevel 1 (
        echo ERREUR : impossible de creer .env a partir de .env.example.
        goto :fail
    )
    echo Fichier .env cree depuis .env.example.
)

if not exist "vendor\autoload.php" (
    where composer >nul 2>nul
    if errorlevel 1 (
        echo ERREUR : les dependances Composer sont absentes et Composer est introuvable.
        echo Installez Composer, puis executez : composer install
        goto :fail
    )
    echo Installation des dependances Composer...
    call composer install
    if errorlevel 1 goto :fail
)

findstr /B /C:"APP_KEY=base64:" .env >nul
if errorlevel 1 (
    echo Generation de la cle d'application...
    php artisan key:generate
    if errorlevel 1 goto :fail
)

echo.
echo Verification de la configuration et des migrations...
php artisan config:clear
if errorlevel 1 goto :fail
php artisan migrate --force
if errorlevel 1 (
    echo.
    echo ERREUR : les migrations ont echoue.
    echo Verifiez que MySQL/MariaDB de WampServer est demarre, que la base aquapi existe,
    echo et que DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME et DB_PASSWORD dans .env sont corrects.
    goto :fail
)

findstr /R /I /C:"^APP_ENV=production$" .env >nul
if not errorlevel 1 (
    echo Donnees de demonstration ignorees en environnement production.
) else (
    echo Preparation des donnees de demonstration...
    php artisan db:seed --force
    if errorlevel 1 goto :fail
)

echo.
echo Demarrage du serveur web et du worker de notifications...
start "AquaPi - serveur web" /D "%~dp0" cmd /k "php artisan serve --host=127.0.0.1 --port=8000"
start "AquaPi - worker" /D "%~dp0" cmd /k "php artisan queue:work"
timeout /t 2 /nobreak >nul
start "" "http://127.0.0.1:8000"
echo.
echo AquaPi est lance : http://127.0.0.1:8000
echo Fermez les fenetres AquaPi - serveur web et AquaPi - worker pour arreter l'application.
echo.
exit /b 0

:fail
echo.
echo Le lancement a ete interrompu. Corrigez le probleme affiche, puis relancez ce fichier.
pause
exit /b 1

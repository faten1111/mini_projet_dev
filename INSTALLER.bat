@echo off
title Installation du Quiz Tunisie
echo ================================================
echo   Installation du Quiz Tunisie dans XAMPP
echo ================================================
echo.

set "SRC=%~dp0"
set "DEST=C:\xampp\htdocs\quiz_tunisie"
set "MYSQL=C:\xampp\mysql\bin\mysql.exe"

rem --- Verifications ---
if not exist "%SRC%index.html" (
    echo [ERREUR] Le zip n'a pas ete extrait.
    echo Faites clic droit sur quiz_tunisie.zip ^> Extraire tout... ^> Extraire,
    echo puis double-cliquez sur INSTALLER.bat dans le dossier extrait.
    goto fin
)
if not exist "C:\xampp\htdocs" (
    echo [ERREUR] XAMPP est introuvable dans C:\xampp
    goto fin
)

rem --- 1. Copie du projet ---
if /I "%SRC%"=="%DEST%\" (
    echo [1/3] Le projet est deja dans %DEST%
) else (
    echo [1/3] Copie du projet dans %DEST% ...
    xcopy "%SRC%*" "%DEST%\" /E /I /Y /Q >nul
    if errorlevel 1 (
        echo [ERREUR] La copie a echoue.
        goto fin
    )
)
echo       OK

rem --- 2. Base de donnees ---
echo [2/3] Creation de la base de donnees quiz_tunisie ...
"%MYSQL%" -u root --default-character-set=utf8mb4 < "%DEST%\sql\quiz_tunisie.sql"
if errorlevel 1 (
    echo [ERREUR] Import impossible. Verifiez que MySQL est demarre
    echo          dans le XAMPP Control Panel ^(bouton Start de MySQL^),
    echo          puis relancez INSTALLER.bat.
    goto fin
)
echo       OK

rem --- 3. Ouverture du quiz ---
echo [3/3] Ouverture du quiz dans le navigateur ...
start "" "http://localhost/quiz_tunisie/index.html"
echo.
echo ================================================
echo   Termine !
echo   Quiz  : http://localhost/quiz_tunisie/index.html
echo   Admin : http://localhost/quiz_tunisie/php/admin/
echo           (mot de passe : admin123)
echo ================================================

:fin
echo.
pause

@echo off
REM Create main files
echo. > database.sql
echo. > setup_db.php
echo. > db.php
echo. > scoring_system.php
echo. > styles.css
echo. > login.php
echo. > logout.php
echo. > index.php
echo. > add_candidate.php
echo. > view_applicants.php
echo. > top_applicants.php
echo. > manage_weights.php
echo. > edit_candidate.php
echo. > my_profile.php

REM Create includes directory
mkdir includes

REM Create files inside includes
echo. > includes\header.php
echo. > includes\footer.php

echo Project structure created successfully!
pause

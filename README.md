Wiki Blog – Install Notes
=========================

1.  Import the schema
    - Open phpMyAdmin
    - Import Data/wikiblog.sql  (this drops + recreates the DB 'wikiblog')

2.  Place the project in XAMPP's htdocs
    htdocs/wikiblog/

3.  Credentials for the seeded administrator
       username : admin
       password : Admin123!

4.  Flow
    - Guests visit /index.php or /viewblog.php (read-only)
    - /Account/createprofile.php  register new users
    - /Account/login.php          login
    - Regular users -> /Customer/landing.php
    - Admin         -> /administration/landingpage.php

5.  Case sensitivity
    All include paths use real folder/file cases (Include/, Data/,
    Images/, Style/).  The site therefore runs on both Windows
    (XAMPP / WAMP) and Linux (Apache / Nginx) without changes.

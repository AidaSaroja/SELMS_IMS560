Sport Equipment Loan Management System (SELMS)
1) Requirements
- Laragon (Apache + MySQL)
- PHP 7+ (recommended PHP 8)
- MySQL

2) How to Run (Laragon)
Step 1: Put folder
- C:\laragon\www\gearexchange\

Step 2: Start services
- Open Laragon → Start All

Step 3: Import database
- Open: http://localhost/phpmyadmin
- Create database: gearexchange
- Import: database/SELMS.sql

Step 4: Configure database connection
- Open: config/database.php
- Set:
  host = localhost
  user = root
  password = (empty default)
  database = gearexchange

Step 5: Run system
- Open: http://localhost/gearexchange/index.php

3) Roles
- Student: add return, view details, delete own return record (no edit)
- Staff: view all returns, update approvedby only
- Condition (equipmentstatus) is chosen by student and displayed to staff.

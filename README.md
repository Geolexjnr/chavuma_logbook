# Chavuma Day Secondary School - Teacher Log Book System

## 📋 System Overview
Digital attendance tracking system for teachers with Ministry of Education branding.

## 🚀 Quick Installation Guide

### 1. Install XAMPP
1. Download from: https://www.apachefriends.org/
2. Install to: `C:\xampp`
3. Start Apache and MySQL from XAMPP Control Panel

### 2. Setup Project
1. Extract all files to: `C:\xampp\htdocs\chavuma_logbook\`
2. Download Bootstrap 5 and extract to: `assets/bootstrap/`
3. Download Bootstrap Icons and place in: `assets/bootstrap/css/`

### 3. Setup Database
1. Open browser: http://localhost/phpmyadmin
2. Click "New" → Database name: `chavuma_logbook`
3. Click "Import" → Select `database_setup.sql`
4. Click "Go"

### 4. Access System
1. Open browser: http://localhost/chavuma_logbook
2. Teacher Login: http://localhost/chavuma_logbook/teacher_login.php
3. Admin Login: http://localhost/chavuma_logbook/admin_login.php

## 🔐 Default Login Credentials

### Administrators:
- Username: `admin`
- Password: `admin123`

### Teachers:
- Username: `teacher1`, `teacher2`, `teacher3`, `teacher4`, `headteacher`
- Password: `chavuma@123` (must change on first login)

## ⏰ School Hours & Rules
- **Start Time**: 7:00 AM
- **Late After**: 7:30 AM
- **Very Late After**: 8:00 AM
- **Classes End**: 1:50 PM
- **Logout Allowed**: After 1:50 PM
- **One Login Per Day**: Teachers can only login once per day

## 📊 Features
- ✅ Teacher login/logout with time tracking
- ✅ Automatic late arrival detection
- ✅ Separate admin and teacher portals
- ✅ Ministry of Education branding
- ✅ PDF report generation
- ✅ Attendance history viewing
- ✅ Password change enforcement
- ✅ Admin management of teachers
- ✅ Black/Grey/White color scheme
- ✅ Fully responsive design
- ✅ Works completely offline

## 🛠️ System Requirements
- Windows 7/8/10/11
- XAMPP (Apache + MySQL + PHP)
- 4GB RAM minimum
- 500MB free disk space

## 🔧 Troubleshooting

### Common Issues:

1. **"Database connection failed"**
   - Check if MySQL is running in XAMPP
   - Verify database name is `chavuma_logbook`

2. **"Page not found"**
   - Ensure project is in `C:\xampp\htdocs\chavuma_logbook\`
   - Check Apache is running

3. **"Styling not working"**
   - Verify Bootstrap files in `assets/bootstrap/`
   - Check file permissions

4. **"Can't logout"**
   - Remember: Logout only allowed after 1:50 PM
   - System time must be correct

## 📞 Support
For technical issues, contact:
- School IT Administrator
- System Developer

## 📄 License
Ministry of Education - Chavuma Day Secondary School
© 2024 All Rights Reserved

## 🔄 Version History
- Version 1.0 (Current): Initial release with all requested features
- Includes Ministry of Education branding
- Class end time: 1:50 PM
- Logout restriction after 1:50 PM
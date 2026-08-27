# HRMS Login Project

This is a small HR Management System (HRMS) I built using PHP and MySQL. It has separate login for Admin and Employee, and covers the basic day-to-day stuff a company would need — attendance, leave requests, employee roles, departments, and profile management.

I started this as a login project but ended up adding more modules to it since it made more sense to build something that actually works end to end instead of just a login form.

## What it does

- Admin and Employee login from the same page (role is selected before login)
- Passwords are hashed using PHP's password_hash, with automatic upgrade for any old plain-text entries
- Admin dashboard to manage users, roles, departments and designations
- Employee dashboard for regular use
- Attendance marking and attendance report
- Leave application and leave management
- Profile management and account settings (with password change)
- A gallery section for uploading images/videos

## Tech used

- PHP (PDO for database connection)
- MySQL
- Bootstrap 5 for the UI
- Bootstrap Icons

## Folder structure

```
login_project/
├── index.php                  -> login page (admin/employee)
├── db.php                     -> database connection
├── admin_dashboard.php
├── user_dashboard.php
├── dashboard.php
├── attendance_mark.php
├── attendance_report.php
├── apply_leave.php
├── leave_management.php
├── department_list.php
├── department_management.php
├── designation_list.php
├── designation_management.php
├── role_list.php
├── role_management.php
├── add_user.php
├── profile_management.php
├── account_settings.php
├── change_password.php
├── gallery.php
├── gallery_edit_video.php
├── header.php / footer.php / sidebar.php
├── logout.php
├── assets/css/theme.css
└── uploads/                    -> stores uploaded profile pics, gallery files etc.
```

## How to run it locally

1. Clone the repo
   ```
   git clone https://github.com/Muskan99113-cell/Login_Project.git
   ```
2. Put the folder inside your local server directory (htdocs for XAMPP, www for WAMP)
3. Create a MySQL database and import the schema (matches the `addressbook_new` database used in db.php, update the name there if you use a different one)
4. Update the DB credentials in `db.php` if needed
5. Start Apache and MySQL from your local server panel
6. Open the project folder in the browser and log in

## Notes

- The login page checks whether the selected role (Admin/Employee) matches the actual role stored in the database, so an employee can't log in through the admin option and vice versa.
- Database errors are not shown directly to the user for security reasons, they're logged on the server instead.

## Things I want to improve later

- Add proper input validation on all forms, not just login
- Move DB credentials to an environment file instead of hardcoding
- Add email notifications for leave approval/rejection
- Clean up the uploads folder handling

## Author

Muskan
[GitHub](https://github.com/Muskan99113-cell)
# Coursework requirements

Every requirement of "PHP Coursework Project (CA23s)" with the files that meet it. "Tested" means that the test is in [TEST_REPORT.md](TEST_REPORT.md).

| Requirement of the PDF | Where | State |
|---|---|---|
| PHP and MySQL project with interface and database | All `.php` files, `database/` | Done, tested |
| All contents of the website are read from the database | `content()` in `includes/functions.php`, tables `website_content` and `rooms` | Done, tested. Form labels and error messages are in the code |
| SELECT, INSERT, UPDATE, DELETE | `admin/rooms.php`, `admin/bookings.php`, `admin/users.php`, `admin/website.php`, `includes/bookings.php` | Done, tested |
| Cookies and sessions for authentication | `includes/session.php`, `includes/auth.php` | Done, tested |
| Validate all forms | `includes/validation.php` (server), HTML rules and `assets/js/app.js` (browser) | Done, tested |
| **1.** Home page `index.php` with header, horizontal navigation, left sidebar, content area, footer | `index.php`, `includes/header.php`, `navigation.php`, `sidebar.php`, `footer.php` | Done, tested |
| **2.** External style sheet | `assets/css/style.css` | Done, tested |
| **3.** Connection page | `config/connection.php` | Done, tested |
| **4.** Registration: auto ID, first name, last name, sex, username, password, phone, email, profile picture, user type, user status, reset, submit | `register.php` | Done, tested. User type and status are shown but fixed (Customer, Active), so that nobody can register as administrator. The administrator changes them in `admin/users.php` |
| **5.** Dashboard that manages all activities, users and pages, with insert, update and delete | `admin/` (five sections) | Done, tested |
| Dashboard uses cookies and sessions to control access | `require_role()` in `includes/auth.php` | Done, tested |
| **6.** Login: username, password, remember me, sign up, forgot password, submit | `login.php` | Done, tested |
| **7.** Proper logout that destroys cookies and sessions | `logout.php`, `destroy_session()` in `includes/session.php` | Done, tested |
| **8.** Automatic session expiry after 5 minutes, shown to the user, who can log in again | `start_session()` in `includes/session.php`, `frontend/src/components/SessionTimer.jsx` | Done, tested |
| Variables, loops, functions, comments, indentation, include files, forms | All PHP files | Done |
| Database file | `database/royyal_birdis_hotel.sql` | Done |
| ReadMe with project description and group names | `README.md` | **Open: the group names must be filled in** |
| Upload to GitHub and share the link in Google Classroom before 30 December 2026 | GitHub repository | **The link must be shared by the group** |

## Interface

The guideline asks for PHP interfaces. PHP prints all pages and handles all forms. React and Tailwind only improve single parts, and the project works without them. The lecturer's opinion about React is not known.

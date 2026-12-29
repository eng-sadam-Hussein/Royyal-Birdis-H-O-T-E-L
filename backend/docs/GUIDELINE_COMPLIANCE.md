# Coursework requirements

Every requirement of "PHP Coursework Project (CA23s)" with the files that meet it. "Tested" means that the test is in [TEST_REPORT.md](TEST_REPORT.md).

| Requirement of the PDF | Where | State |
|---|---|---|
| PHP and MySQL project with interface and database | All `.php` files in `backend/`, `database/` | Done, tested |
| All contents of the website are read from the database | `content()` in `backend/includes/functions.php`, tables `website_content` and `rooms` | Done, tested. Form labels and error messages are in the code |
| SELECT, INSERT, UPDATE, DELETE | `backend/admin/rooms.php`, `backend/admin/bookings.php`, `backend/admin/users.php`, `backend/admin/website.php`, `backend/includes/bookings.php` | Done, tested |
| Cookies and sessions for authentication | `backend/includes/session.php`, `backend/includes/auth.php` | Done, tested |
| Validate all forms | `backend/includes/validation.php` (server), HTML rules and `frontend/assets/js/app.js` (browser) | Done, tested |
| **1.** Home page `backend/index.php` with header, horizontal navigation, left sidebar, content area, footer | `backend/index.php`, `backend/includes/header.php`, `navigation.php`, `sidebar.php`, `footer.php` | Done, tested |
| **2.** External style sheet | `frontend/assets/css/style.css` | Done, tested. No page has inline styles or inline scripts, and the browser blocks them (Content-Security-Policy) |
| **3.** Connection page | `backend/config/connection.php` | Done, tested |
| **4.** Registration: auto ID, first name, last name, sex, username, password, phone, email, profile picture, user type, user status, reset, submit | `backend/register.php` | Done, tested. User type and status are shown but fixed (Customer, Active), so that nobody can register as administrator. Administrators change them, and create staff accounts, in `backend/admin/users.php` |
| **5.** Dashboard that manages all activities, users and pages, with insert, update and delete | `backend/admin/` (five sections) | Done, tested |
| Dashboard uses cookies and sessions to control access | `require_role()` in `backend/includes/auth.php` | Done, tested |
| **6.** Login: username, password, remember me, sign up, forgot password, submit | `backend/login.php` | Done, tested |
| **7.** Proper logout that destroys cookies and sessions | `backend/logout.php`, `destroy_session()` in `backend/includes/session.php` | Done, tested |
| **8.** Automatic session expiry after 5 minutes, shown to the user, who can log in again | `start_session()` in `backend/includes/session.php`, `frontend/src/components/SessionTimer.jsx` | Done, tested |
| Variables, loops, functions, comments, indentation, include files, forms | All PHP files | Done |
| Database file | `database/royyal_birdis_hotel.sql` | Done |
| ReadMe with project description and group names | `README.md` | Done |
| Upload to GitHub and share the link in Google Classroom before 30 December 2026 | GitHub repository | **The link must be shared by the group** |

## Interface

The guideline asks for PHP interfaces. PHP prints all pages and handles all forms. React and Tailwind only improve single parts, and the project works without them. The lecturer's opinion about React is not known.

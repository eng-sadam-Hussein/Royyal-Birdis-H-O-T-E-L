# Royyal Birdis Hotel

**Hotel Booking & Management System (RBH)**: a small hotel website where visitors look at rooms, customers register and book, and an administrator manages everything from a dashboard. Built with PHP and MySQL as university coursework.

| | |
|---|---|
| University | Jamhuriya University of Science & Technology |
| Faculty | Computer Science & IT |
| Course | Web Application Development - PHP & MySQL |
| Class | CA23s |
| Deadline | 30 December 2026 |
| Presentation | 2 January 2027 |

## Group members

<!-- Replace these lines with the real names before you submit the link. -->
1. [Full name - student ID]
2. [Full name - student ID]
3. [Full name - student ID]
4. [Full name - student ID]

## What the system does

**Public website (5 pages):** Home, Rooms and room details, Contact Us, Login, Register. Texts, menu labels, pictures, facilities and rooms are read from MySQL.

**Customers** register, log in, book a free room, see the total price, cancel a pending booking, and change their profile and password.

**The administrator** has five sections: Dashboard, Rooms, Bookings, Users and Website Management. Each one can add, show, change and delete records.

**Booking rules**
- Total nights = check-out date - check-in date. Total price = nights x price per night. PHP calculates both.
- Pending and confirmed bookings block a room. A transaction with a locked row stops two people from booking the same room at the same moment.
- Payment is at the hotel. There is no online payment.

**Sessions and cookies**
- A session ends after 5 minutes without activity. A window warns one minute before.
- "Remember me" logs a returning visitor in for 14 days, but never opens a session that expired.
- Logging out removes the session, the cookies and the saved token.

## Technologies

PHP 8 (native, PDO), MySQL Community Server 8.4, HTML, CSS, JavaScript, React with Tailwind CSS (built with Vite), PHPMailer, Apache (XAMPP).

PHP prints every page and handles every form. React only improves single parts: the room window with the live price, the session warning, the chart and the confirmation window. The website also works when JavaScript is off.

## Screenshots

| Home | Room details |
|---|---|
| ![Home page](docs/home.jpg) | ![Room details](docs/room.jpg) |

| Admin dashboard | Bookings |
|---|---|
| ![Dashboard](docs/dashboard.jpg) | ![Bookings](docs/bookings.jpg) |

## How to run it

The full steps for Windows are in [SETUP.md](SETUP.md). In short:

1. Copy the project to `C:\xampp\htdocs\royyal-birdis-hotel`.
2. Create an empty MySQL database and import `database/royyal_birdis_hotel.sql`.
3. Copy `config/config.example.php` to `config/config.local.php` and fill in the database login.
4. Run `composer install` for PHPMailer.
5. Run `php scripts/create_admin.php`. It shows a temporary password for the user `admin`.
6. Start Apache and open <http://localhost/royyal-birdis-hotel/>.

| Page | Address |
|---|---|
| Website | http://localhost/royyal-birdis-hotel/ |
| Admin dashboard | http://localhost/royyal-birdis-hotel/admin/ |
| Customer dashboard | http://localhost/royyal-birdis-hotel/customer/ |

## Database

```mermaid
erDiagram
  users ||--o{ bookings : makes
  rooms ||--o{ bookings : "is booked in"
  users { int id PK }
  rooms { int id PK }
  bookings { int id PK "" int user_id FK "" int room_id FK }
  messages { int id PK }
  website_content { int id PK }
```

| Table | Content |
|---|---|
| `users` | Customers and administrators, hashed passwords and tokens |
| `rooms` | Rooms with type, price, capacity, facilities and picture |
| `bookings` | Reservations. Each belongs to one user and one room (foreign keys, `ON DELETE RESTRICT`) |
| `messages` | Messages of the contact form and the replies |
| `website_content` | Every editable text and picture of the website |

## Folders

| Folder | Content |
|---|---|
| `admin/`, `customer/` | Dashboards |
| `api/` | Small JSON answers for React |
| `config/` | `connection.php` and the example settings |
| `includes/` | Header, navigation, sidebar, footer, login, sessions, validation, bookings, email |
| `assets/` | Stylesheet, scripts, pictures and the finished React build |
| `frontend/` | React source code |
| `database/` | SQL export, structure, rooms and texts, customers and bookings |
| `tests/` | Automatic tests |

## Email

Bookings, confirmations, replies and password links are sent through Gmail. This needs a Google App Password in `config/config.local.php` (see [SETUP.md](SETUP.md)). Without it the website works, and each booking shows that its email was not sent.

## Tests

`C:\xampp\php\php.exe tests\run.php` checks the project with its own test database. The results are in [TEST_REPORT.md](TEST_REPORT.md). How each coursework requirement was met is in [GUIDELINE_COMPLIANCE.md](GUIDELINE_COMPLIANCE.md).

## Known limits

- The 40 customers, their bookings and messages were written for this project; they are not real people. Their addresses end in example.com, so no email reaches a stranger, and nobody can log in with them until the administrator sets a password.
- It was not possible to ask the lecturer whether React is accepted. For that reason every page and form also works with PHP only.
- One hotel, one currency (US dollar) and one language (English).

## Pictures and font

Room and hotel photos: [Unsplash](https://unsplash.com/license), free to use. Font: [Archivo](assets/fonts/OFL.txt) ExtraLight, SIL Open Font License. Logo and icons: made for this project.

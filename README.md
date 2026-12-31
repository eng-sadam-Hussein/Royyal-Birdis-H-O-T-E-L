# Royyal Birdis Hotel

**Hotel Booking & Management System (RBH)**: a small hotel website where visitors look at rooms, customers register and book, and an administrator manages everything from a dashboard. Built with PHP and MySQL as university coursework.

## Group members

| Name | Student ID | |
|---|---|---|
| Sadam Hussein Mohamed | C1230082 | Group leader |
| Farhan Abdu Shukri Adam | C1230078 | |
| Liiban Abdullahi Ali | C1230076 | |
| Ahmed Ali Abdi | C1230961 | |

## What the system does

**Public website (5 pages):** Home, Rooms and room details (4 photos and a 15-second video for each room), Contact Us, Login, Register. Texts, menu labels, pictures, facilities and rooms are read from MySQL.

**Customers** register, log in, book a free room, see the total price, change the dates of a pending booking, ask for more nights when it is confirmed, write to the hotel and read the answer, and change their profile and password.

**The hotel team** has its own login page (`/admin/login.php`) with two kinds of accounts:

| Section | Admin | Staff |
|---|---|---|
| Dashboard | Yes | Yes, without customer totals and messages |
| Bookings | Create, show, approve, change, delete | Create, show, approve, change |
| Rooms | Add, show, change, delete | Show |
| Users | Add, show, change, delete | No |
| Website Management | Add, show, change, delete | No |

**Roles and logins**

| Role | Username | Password | Login page | What this role can do |
|---|---|---|---|---|
| Admin | `hoteladmin` | `Admin@2026` | `/admin/login.php` | Everything: dashboard, bookings, rooms, users, messages and website texts |
| Staff | `hotelstaff` | `Staff@2026` | `/admin/login.php` | Dashboard and bookings. Sees the rooms, but cannot change them |
| Customer | `hotelcustomer` | `Customer@2026` | `/login.php` | Books rooms, changes own bookings and writes to the hotel |

These three accounts are part of the database file, so they work directly after the import. New customers register themselves, new staff accounts are made in Users.

**Booking rules**
- Total nights = check-out date - check-in date. Total price = nights x price per night. PHP calculates both.
- Pending and confirmed bookings block a room. A transaction with a locked row stops two people from booking the same room at the same moment.
- Every new booking is Pending until the hotel approves it. Pending bookings are on top of the dashboard, with Approve and Reject.
- A guest who wants to stay longer asks for a new check-out date. The confirmed days stay as they are until the hotel approves. Then PHP checks the room again and calculates the new total.
- A confirmed stay becomes Completed by itself after the check-out day. A booking whose dates are over cannot be approved.
- The administrator can delete a room, together with its finished and cancelled bookings. A room with a pending or confirmed booking cannot be deleted, because a guest counts on it.
- Payment is at the hotel. There is no online payment.

**Everything is connected**
- A booking links to its customer and its room. The page of a customer shows all bookings and messages, the page of a room shows who booked it.
- A message of a logged-in customer goes to the hotel. The answer comes by email and is also in the customer dashboard.
- The menu shows how many bookings and messages are waiting. On the dashboard the hotel approves bookings, answers messages and sees who arrives and leaves today.

**Emails (Gmail)**
- New booking: hotel and customer. Confirmed: customer. Cancelled: the other side. Contact message: hotel. Answer and new password: customer. The administrator can also write to a customer from the customer page.
- An administrator sets up Gmail in Website Management, Email. A failed email never stops a booking.

**Colours:** blue is the hotel and all links, orange is "book now" and everything that waits, green is free, approved or done.

**All devices**
- The layout fits phones, tablets, laptops and very large screens. Tables become cards when there is no room for the columns.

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
| ![Home page](backend/docs/home.jpg) | ![Room details](backend/docs/room.jpg) |

| Dashboard of the administrator | Dashboard of the staff |
|---|---|
| ![Dashboard of the administrator](backend/docs/dashboard.jpg) | ![Dashboard of the staff](backend/docs/staff.jpg) |

| Bookings | Login of the hotel team |
|---|---|
| ![Bookings](backend/docs/bookings.jpg) | ![Login of the hotel team](backend/docs/login.jpg) |

![The website on a phone](backend/docs/phone.jpg)

## Database

```mermaid
erDiagram
  users ||--o{ bookings : makes
  rooms ||--o{ bookings : "is booked in"
  users |o--o{ messages : writes
  users { int id PK }
  rooms { int id PK }
  bookings { int id PK "" int user_id FK "" int room_id FK }
  messages { int id PK
    int user_id FK }
  website_content { int id PK }
```

| Table | Content |
|---|---|
| `users` | Administrators, staff and customers, hashed passwords and tokens |
| `rooms` | Rooms with type, price, capacity, facilities, four pictures and a video |
| `bookings` | Reservations. Each belongs to one user and one room (foreign keys, `ON DELETE RESTRICT`) |
| `messages` | Messages of the contact form and the replies |
| `website_content` | Every editable text and picture of the website |

## Folders

The project has three folders. The file `.htaccess` connects them, so visitors only see short addresses such as `/rooms.php`.

**`frontend/`: everything that visitors see**

| Folder | Content |
|---|---|
| `assets/css/style.css` | External stylesheet. The pages have no inline styles and no inline scripts |
| `assets/css/email.css` | Styles of the emails |
| `assets/js/`, `assets/images/`, `assets/videos/`, `assets/fonts/` | Small scripts, pictures, icons, room videos and the font |
| `assets/build/` | Finished React and Tailwind files |
| `src/` | React source code |

**`backend/`: everything that PHP does**

| Folder | Content |
|---|---|
| `index.php`, `rooms.php`, `contact.php`, `login.php`, `register.php`, `logout.php` | Public pages |
| `admin/`, `customer/` | Dashboards of the hotel team and of the customers |
| `api/` | Small JSON answers for React |
| `config/` | `connection.php` and the example settings |
| `includes/` | Header, navigation, sidebar, footer, login, sessions, validation, bookings, email |
| `uploads/` | Pictures and room videos sent by users |
| `scripts/`, `tests/`, `docs/` | Account script, automatic tests, setup guide and reports |

**`database/`: MySQL**

| File | Content |
|---|---|
| `royyal_birdis_hotel.sql` | Complete export: structure, rooms, website texts and the three accounts above |
| `schema.sql`, `seed.sql` | Structure only, and rooms, texts and accounts (used by the tests) |

## Email

Bookings, confirmations, replies and password links are sent through Gmail. This needs a Google App Password in `backend/config/config.local.php` (see [SETUP.md](backend/docs/SETUP.md)). Without it the website works, and each booking shows that its email was not sent.

## Tests

`C:\xampp\php\php.exe backend\tests\run.php` checks the project with its own test database. The results are in [TEST_REPORT.md](backend/docs/TEST_REPORT.md). How each coursework requirement was met is in [GUIDELINE_COMPLIANCE.md](backend/docs/GUIDELINE_COMPLIANCE.md).

## Known limits

- It was not possible to ask the lecturer whether React is accepted. For that reason every page and form also works with PHP only.
- One hotel, one currency (US dollar) and one language (English).

## Pictures and font

Room and hotel photos: [Unsplash](https://unsplash.com/license), free to use. The room videos are made from these photos. Font: [Archivo](frontend/assets/fonts/OFL.txt) ExtraLight, SIL Open Font License. Icons: [Lucide](https://lucide.dev), ISC License. Logo: made for this project.

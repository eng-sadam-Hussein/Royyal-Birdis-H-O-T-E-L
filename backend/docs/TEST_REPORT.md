# Test report

Made by `backend/tests/run.php` on 31 Dec 2026 12:03 (Africa/Mogadishu), PHP 8.0.30, MySQL 8.4.9.

**Automatic tests: 204 PASS, 0 FAIL.**

Emails were written to a folder during these tests, not sent through Gmail.

## Logins of README.md

| Test | Result |
|---|---|
| README has one login for each role | PASS |
| Admin logs in with the username and password of the README | PASS |
| Staff logs in with the username and password of the README | PASS |
| Customer logs in with the username and password of the README | PASS |

## Database

| Test | Result |
|---|---|
| Connection with PDO | PASS |
| Server is Oracle MySQL 8.4 | PASS |
| Exactly five tables | PASS |
| Foreign keys stop a booking without customer and room | PASS |

## Public pages

| Test | Result |
|---|---|
| index.php opens and shows database content | PASS |
| rooms.php opens and shows database content | PASS |
| contact.php opens and shows database content | PASS |
| login.php opens and shows database content | PASS |
| register.php opens and shows database content | PASS |
| Home page has the header | PASS |
| Home page has the horizontal navigation | PASS |
| Home page has the left sidebar | PASS |
| Home page has the content area | PASS |
| Home page has the footer | PASS |
| Home page has the external stylesheet | PASS |
| Room type filter | PASS |
| SQL injection in the search finds nothing | PASS |
| Security headers are sent | PASS |

## Registration

| Test | Result |
|---|---|
| Valid registration is saved | PASS |
| Nobody can register as administrator | PASS |
| Password is saved only as a hash | PASS |
| Profile picture is saved with a random name | PASS |
| Duplicate username is refused | PASS |
| Duplicate email is refused | PASS |
| Every wrong field gets its own message | PASS |
| A PHP file with a picture name is refused | PASS |
| A picture above 2 MB is refused | PASS |
| A form without CSRF secret is refused | PASS |

## Login, sessions and cookies

| Test | Result |
|---|---|
| Correct login opens the customer dashboard | PASS |
| Administrator goes to the admin dashboard | PASS |
| Wrong password is refused | PASS |
| Unknown user gets the same message | PASS |
| Inactive account cannot log in | PASS |
| Login is blocked after five wrong attempts | PASS |
| Session ID changes after login | PASS |
| Session cookie is HttpOnly and SameSite | PASS |
| Remember Me cookie is created, the database has only its hash | PASS |
| Remember Me logs a returning visitor in | PASS |
| Remember Me value is changed after each use | PASS |
| Session ends after 5 minutes, also with Remember Me | PASS |
| The expired login removes cookie and token | PASS |
| After that the visitor must log in again | PASS |
| Logging in again works | PASS |
| Remember Me does not open a session the server already removed | PASS |
| Activity before 5 minutes keeps the session | PASS |
| "Stay logged in" keeps the session | PASS |
| The api also reports an expired session | PASS |
| Logout destroys session, cookies and token | PASS |
| Copied old cookies do not work after logout | PASS |

## Access control

| Test | Result |
|---|---|
| admin/index.php needs a login | PASS |
| admin/rooms.php needs a login | PASS |
| admin/bookings.php needs a login | PASS |
| admin/users.php needs a login | PASS |
| admin/website.php needs a login | PASS |
| customer/index.php needs a login | PASS |
| Customer cannot open admin/index.php | PASS |
| Customer cannot open admin/rooms.php | PASS |
| Customer cannot open admin/bookings.php | PASS |
| Customer cannot open admin/users.php | PASS |
| Customer cannot open admin/website.php | PASS |
| Customer cannot send admin forms | PASS |
| Customer cannot use the admin api | PASS |
| The api never sends hashes or tokens | PASS |
| A deactivated account loses its open session | PASS |
| Administrator logs in on the team page | PASS |
| A customer is refused on the team page | PASS |
| Staff opens the dashboard with a shorter menu | PASS |
| Staff opens admin/bookings.php | PASS |
| Staff opens admin/rooms.php | PASS |
| Staff sees no buttons to change rooms | PASS |
| Staff cannot open admin/users.php | PASS |
| Staff cannot open admin/website.php | PASS |
| Staff cannot open admin/rooms.php?new=1 | PASS |
| Staff cannot open admin/rooms.php?edit=1 | PASS |
| Staff cannot delete a room | PASS |
| Staff cannot send the users form | PASS |
| Staff cannot use the admin api | PASS |
| The team returns to its own login page after logout | PASS |

## Rooms management

| Test | Result |
|---|---|
| Add a room with a picture | PASS |
| View a room | PASS |
| Edit a room | PASS |
| Add picture 2, 3, 4 and a video of 15 seconds | PASS |
| A video of 16 seconds is refused | PASS |
| A PHP file with a video name is refused | PASS |
| The room details have 4 photos and 1 video, for the new room and for every room of the hotel | PASS |
| The details show the gallery without JavaScript | PASS |
| The six videos of the hotel are 15 seconds long | PASS |
| Remove one picture: the file is deleted, the others stay | PASS |
| A second room with the same number is refused | PASS |
| Wrong price and capacity are refused | PASS |
| A room under maintenance is not public | PASS |
| Delete a room, its pictures and its video | PASS |

## Bookings

| Test | Result |
|---|---|
| Create a booking | PASS |
| 3 nights x $40 = $120, a price from the browser is ignored | PASS |
| The hotel gets an email with Reply-To of the customer | PASS |
| The customer gets "we received your booking" | PASS |
| Sending the same booking twice saves it once | PASS |
| Overlapping dates are refused | PASS |
| Check-in in the past is refused | PASS |
| Check-out before check-in is refused | PASS |
| Same day for check-in and check-out is refused | PASS |
| A date that does not exist is refused | PASS |
| More guests than the room allows is refused | PASS |
| A room that does not exist is refused | PASS |
| Arrival on the day another guest leaves is possible | PASS |
| Visitors without login cannot book | PASS |
| The rooms page shows which room is booked | PASS |
| The PHP booking form works without JavaScript | PASS |
| Two bookings in the same moment: only one is saved (5 rounds) | PASS |
| A customer changes the dates of a pending booking, the price is counted again | PASS |
| A day in the past is refused | PASS |
| A customer cannot change the dates of another customer | PASS |
| The dashboard shows the pending booking with Approve | PASS |
| A customer cannot cancel the booking of another customer | PASS |
| A customer does not see the bookings of others | PASS |
| Administrator confirms, the customer gets an email | PASS |
| A confirmed booking cannot be cancelled by the customer | PASS |
| Confirmed dates cannot be changed without the hotel | PASS |
| A customer cannot extend the stay of another customer | PASS |
| More nights must be after the present check-out | PASS |
| More nights are refused when another guest has the room | PASS |
| A customer asks for more nights, the booking stays the same and the hotel gets an email | PASS |
| A customer cannot approve the own request | PASS |
| The hotel declines: the confirmed stay does not change | PASS |
| The hotel approves: new check-out, nights and total, and the customer gets an email | PASS |
| A stay in the future cannot be completed | PASS |
| Edit a booking: nights and price are counted again | PASS |
| Administrator books for a customer | PASS |
| Search and status filter of bookings | PASS |
| Date filter of bookings | PASS |
| Mark a booking completed | PASS |
| A confirmed booking cannot be deleted | PASS |
| Cancel a booking | PASS |
| The customer gets an email when the hotel cancels | PASS |
| A cancelled booking makes the room free again | PASS |
| Staff cannot delete a booking | PASS |
| Staff creates and confirms a booking | PASS |
| Delete a cancelled booking | PASS |
| A customer cancels an own pending booking | PASS |
| The hotel gets an email when a customer cancels | PASS |
| The list of rooms shows that a room is booked today | PASS |
| A room with a pending booking cannot be deleted | PASS |
| A room with a confirmed booking cannot be deleted | PASS |
| A room with only old bookings is deleted together with them | PASS |
| The bookings of the other rooms stay | PASS |
| A confirmed stay is completed by itself after check-out | PASS |
| A booking with past dates cannot be approved | PASS |
| Dashboard numbers come from the database | PASS |

## Email failure

| Test | Result |
|---|---|
| The booking stays when the mail server fails | PASS |
| Administrator can send the email again | PASS |
| The error log has no password | PASS |
| A wrong App Password is refused | PASS |
| The App Password is saved and a test email follows | PASS |
| The page never shows the saved App Password | PASS |
| The App Password can be removed | PASS |
| An App Password that does not work is not kept | PASS |
| Staff cannot open the email settings | PASS |

## Connected pages

| Test | Result |
|---|---|
| Customer page shows the bookings of the customer | PASS |
| Room page shows the bookings of the room | PASS |
| Staff can open the room page, without Edit | PASS |
| Staff cannot open the customer page | PASS |
| "Create booking" fills in customer, room and dates | PASS |
| A message of a customer is connected to the account and emailed to the hotel | PASS |
| The menu shows how many messages are new | PASS |
| The dashboard shows the text of the message with a reply box | PASS |
| The customer reads the answer in the dashboard | PASS |
| Administrator writes an email to a customer, the answer goes to the hotel | PASS |
| Other customers do not see it | PASS |

## Password reset

| Test | Result |
|---|---|
| An unknown email gets no letter and no hint | PASS |
| The link is sent, the database has only its hash | PASS |
| The new password works | PASS |
| The old password does not work | PASS |
| The link works only once | PASS |
| An old link is refused | PASS |
| A new password ends the other open sessions | PASS |

## Users, profile and website management

| Test | Result |
|---|---|
| Add a user | PASS |
| A temporary password must be changed first | PASS |
| No other page opens before that | PASS |
| After the change the dashboard opens | PASS |
| Edit a user, an empty password keeps the old one | PASS |
| Search and filter users, no hashes on the page | PASS |
| Deactivate a user | PASS |
| Delete a user without bookings | PASS |
| A customer with bookings cannot be deleted | PASS |
| The last administrator stays an active administrator | PASS |
| A customer edits the own profile and picture, but not the role | PASS |
| A contact message is saved | PASS |
| A wrong contact form is refused | PASS |
| HTML in a message is shown as text (XSS) | PASS |
| Mark a message as read | PASS |
| Reply to a message by email | PASS |
| Delete a message | PASS |
| A changed text is on the website at once | PASS |
| Add a facility | PASS |
| Edit a facility | PASS |
| Delete a facility | PASS |
| Change the home page picture | PASS |

## Frontend

| Test | Result |
|---|---|
| No page has inline styles or inline scripts | PASS |
| React and Tailwind build is ready | PASS |
| No PHP warnings or errors during the tests | PASS |

## Checked by hand

| Check | Result |
|---|---|
| Pages open through Apache (XAMPP), not only in the test server | PASS |
| `config`, `includes`, `database`, `storage`, `tests`, `vendor` and `.git` cannot be opened in the browser | PASS |
| A PHP file in `uploads` does not run | PASS |
| phpMyAdmin reaches MySQL 8.4 on port 3307 (login page) | PASS |
| Layout measured on 28 pages at 11 screen sizes, from 320 x 568 to 3840 x 2160: nothing is wider than the screen, no cut titles or buttons, no console errors | PASS |
| `npm run build` | PASS |
| Real email through Gmail | BLOCKED: the Google App Password is not set yet |
| Real waiting time in the browser: warning after 4 minutes, "Session expired" after 5 minutes, login page after that | PASS |
| `database/royyal_birdis_hotel.sql` imported into an empty MySQL 8.4 database | PASS |
| Booking and cancelling with the React windows in the browser | PASS |
| Staff account in the browser: short menu, no change buttons for rooms, "Users" refused with a message | PASS |
| New design at 1360 px and 375 px: public pages and dashboards | PASS |
| Private files and folders (`backend`, `database`, `frontend/src`, `.git`) are closed in Apache | PASS |

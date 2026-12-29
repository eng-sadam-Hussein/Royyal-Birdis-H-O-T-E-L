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

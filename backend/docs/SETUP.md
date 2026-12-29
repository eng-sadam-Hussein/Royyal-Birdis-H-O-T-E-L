# Setup on Windows

You need XAMPP (Apache and PHP 8), MySQL Community Server 8.4 and Composer. Node.js is only needed to change the React code.

## 1. MySQL 8.4 next to XAMPP

XAMPP brings MariaDB on port 3306. This project uses the original MySQL on port **3307**, so both can stay installed.

1. Install it: `winget install Oracle.MySQL --version 8.4.9`
2. Configure the server with port 3307 (MySQL Configurator).
3. Create the database and its own user:

```sql
CREATE DATABASE royyal_birdis_hotel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'rbh_app'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON royyal_birdis_hotel_db.* TO 'rbh_app'@'localhost';
```

4. Import `database/royyal_birdis_hotel.sql` into the new database as `root`.

## 2. Project

1. Copy the project to `C:\xampp\htdocs\royyal-birdis-hotel`.
2. Copy `backend\config\config.example.php` to `backend\config\config.local.php` and write the database password in it. Git ignores this file.
3. In the folder `backend` run `composer install`.
4. Create the administrator: `C:\xampp\php\php.exe backend\scripts\create_admin.php`. Add `--staff` to create the staff account "reception". Keep the temporary passwords that it shows; the website asks for new ones after the first login. The team logs in at http://localhost/royyal-birdis-hotel/admin/login.php.
5. Start Apache in the XAMPP Control Panel and open http://localhost/royyal-birdis-hotel/.

## 3. phpMyAdmin (optional)

Add this at the end of `C:\xampp\phpMyAdmin\config.inc.php`, before `?>`. Make a copy of the file first.

```php
$i++;
$cfg['Servers'][$i]['verbose'] = 'Royyal Birdis Hotel (MySQL 8.4)';
$cfg['Servers'][$i]['host'] = '127.0.0.1';
$cfg['Servers'][$i]['port'] = '3307';
$cfg['Servers'][$i]['auth_type'] = 'cookie';
```

Then open http://localhost/phpmyadmin/index.php?server=2 and log in as `rbh_app`.

## 4. Email with Gmail

1. Turn on 2-Step Verification for the hotel's Google account.
2. Create an App Password at https://myaccount.google.com/apppasswords.
3. Log in as administrator, open Website Management, Email, paste the 16 letters and save. A test email follows at once. The password is kept in `backend\config\mail.local.php`, which Git ignores. Never write it anywhere else.

## 5. React (only to change it)

```
cd frontend
npm install
npm run build
```

The build goes to `frontend/assets/build`. Apache serves it, so the Vite server is not needed.

## 6. Tests

Create a second database `royyal_birdis_hotel_test` and a user with all rights on it, copy `backend\config\config.test.example.php` to `backend\config\config.test.php` and run `C:\xampp\php\php.exe backend\tests\run.php`.

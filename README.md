# Kamal Store

Online shop and admin panel for Laxmi Narayan Agro Industries, Sikar. Built with PHP 8 and MySQL.

## Set up on XAMPP

1. Put this folder at `C:\xampp\htdocs\kamal` and start Apache and MySQL.
2. In phpMyAdmin, open Import and choose `database/kamal_store.sql`.
3. Create an admin login: `C:\xampp\php\php.exe database\make-admin.php you@example.com YourPassword`
4. Open `http://localhost/kamal/` for the shop and `http://localhost/kamal/admin/` for the admin panel.

## Live hosting

Copy the array from `inc/config.php` into a new file, `inc/config.local.php`, and enter the hosting database login there. The server must allow `.htaccess` files, which keep the `inc` and `database` folders private.

Prices in the SQL file are samples. Product photos added in the admin panel are stored in `uploads/` and are not part of this repository.

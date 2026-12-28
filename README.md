# Kamal Store

Online shop and admin panel for Laxmi Narayan Agro Industries, Sikar. Built with PHP 8 and MySQL.

## Set up on XAMPP

1. Put this folder at `C:\xampp\htdocs\kamal` and start Apache and MySQL.
2. In phpMyAdmin, open Import and choose `database/kamal_store.sql`.
3. Create an admin login: `C:\xampp\php\php.exe database\make-admin.php you@example.com YourPassword`
4. Open `http://localhost/kamal/` for the shop and `http://localhost/kamal/admin/` for the admin panel.

## Deploy on Render

Render has no built-in PHP or MySQL, so this repository has a `Dockerfile`, and the database lives with another provider such as TiDB Cloud.

1. Create a MySQL or MySQL-compatible database and note its host, port, user and password.
2. Open https://render.com/deploy?repo=https://github.com/technomantraindia-lang/laxminaryan-agro and fill in the values it asks for. `render.yaml` sets everything else.
3. To set up a service by hand instead, choose the **Docker** language (not Node) and add these environment variables:

| Name | Value |
|---|---|
| `DB_HOST` | database host |
| `DB_PORT` | `4000` for TiDB Cloud, usually `3306` elsewhere |
| `DB_NAME` | `kamal_store` |
| `DB_USER` | database user |
| `DB_PASS` | database password |
| `DB_SSL_CA` | `system` for TiDB Cloud. For a provider with its own CA, paste the certificate text |
| `ADMIN_EMAIL` | email for the first admin login |
| `ADMIN_PASSWORD` | password for the first admin login, at least 8 characters |

The first start creates the tables, the products and the admin login. Photos added in the admin panel are also kept in the database, because Render's free plan wipes the disk on every restart.

## Ordinary PHP hosting

Copy the last array in `inc/config.php` into a new file, `inc/config.local.php`, starting with `<?php`, and enter the hosting database login. Import `database/kamal_store.sql` in phpMyAdmin. The server must allow `.htaccess` files, which keep the `inc` and `database` folders private.

Prices in the SQL file are samples. Photos in `uploads/` are not part of this repository.

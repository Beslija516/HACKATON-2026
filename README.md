# CertTrack

## Run it

Needs PHP 8.1+, Composer and MySQL. With XAMPP, start MySQL only, not Apache.

1. `cd backend` and `composer install`
2. Copy `.env.example` to `.env` and fill it in
3. Import `backend/db/schema.sql` (in phpMyAdmin, or `mysql -u root < db/schema.sql`)
4. From the repo root:
   `php -d upload_max_filesize=20M -d post_max_size=25M -S localhost:8000 -t frontend backend/index.php`
5. Open http://localhost:8000

## Adding a feature

- Backend: `routes/x.php` calls `services/XService.php`, which calls `dao/XDao.php`. New files load by themselves.
- Frontend: `views/x.html` and `js/x.js` with a `show(page)` function. The page opens at `#x`.
- `contractors` and `dashboard` are working examples to copy.

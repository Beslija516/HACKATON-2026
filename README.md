# CertTrack

## Run it

Needs PHP 8.1+, Composer and MySQL. With XAMPP, start MySQL.

The AI reader needs Tesseract OCR (free, no API key, runs offline). Windows: install it from https://github.com/UB-Mannheim/tesseract/wiki into the default folder `C:\Program Files\Tesseract-OCR`. Mac: `brew install tesseract`. Linux: `apt install tesseract-ocr`. Check with `tesseract --version`.

1. `cd backend` and `composer install`
2. Copy `.env.example` to `.env` and fill it in
3. From the repo root: `php backend/db/load.php`. It creates the tables and loads the sample pack. Running it again resets all data.
   Then `php backend/read-uploads.php` has the AI read every certificate that isn't read yet (`--all` reads them all again).
4. From the repo root:
   `php -d upload_max_filesize=20M -d post_max_size=25M -S localhost:8000 -t frontend backend/index.php`
5. Open http://localhost:8000

Or use Apache instead of steps 4 and 5: put the project in `C:\xampp\htdocs\certtrack`, start Apache and open http://localhost/certtrack/. `.htaccess` sends every request to the API or to `frontend/`, so don't delete it: without it, anyone can open `backend/.env`.

In frontend code, write addresses without a slash at the start (`api/uploads`, not `/api/uploads`), or they break in a subfolder.

## Adding a feature

- Backend: `routes/x.php` calls `services/XService.php`, which calls `dao/XDao.php`. New files load by themselves.
- Frontend: `views/x.html` and `js/x.js` with a `show(page)` function. The page opens at `#x`.
- `contractors` and `dashboard` are working examples to copy.

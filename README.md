# CertTrack

**Know who's ready before work starts.**

Contractors, vendors and volunteers upload their certificates. CertTrack reads them, checks them against the role and the start date, and tells the company who can start, who needs a look and who is blocked, always with the reason and the document behind it.

Built at the Burch SaaS Hackathon, December 18, 2026 (team card 3).

## What it does

| Page | Who | What |
|---|---|---|
| Discover | Everyone signed in | Find people by name, field, certificate, experience and city, and open their profile |
| My profile | Everyone signed in | Photo, bio, fields of work, certificates and badges. The owner decides which certificates are hidden and whose images are shared |
| Upload | Everyone signed in | Employees add a certificate to their profile. Companies upload one for a contractor |
| Dashboard | Everyone signed in | Companies see one status per contractor, with every reason and its document. Others see their own certificates and applications |
| Review | Companies and CertTrack staff | A person confirms, corrects or rejects what the AI found unclear, and can undo it |

Without signing in, only Welcome, Sign in, Register and the staff sign-in open. It works on phones.

## How the AI works

**The AI only reads the document. Ordinary code decides the status.**

- The reader is Tesseract OCR: free, runs offline, no API key.
- Every value keeps its evidence: the exact text seen on the document.
- Each image is read twice. If the readings differ, or the confidence is low, the field is unclear.
- An unclear field stays empty and goes to a person. Nothing is guessed.
- A blurry, faded or very small scan goes to a person as a whole.

## The rules

| Status | When |
|---|---|
| Ready to start | Every required certificate is there, clear and valid on the start date |
| Needs a look | Something is unclear and a person has to decide |
| Blocked | A required certificate is missing, or not valid on the start date |

- Safety certificates are valid for 12 months from issue and need a second signature ("Verified by").
- Licences and cards are valid until the date printed on them.
- A name that differs by even one letter goes to a person. It is never corrected silently.
- The same certificate uploaded twice counts once.

## Run it

Needs PHP 8.1+, Composer, MySQL or MariaDB (XAMPP works) and Tesseract OCR.

Tesseract on Windows: install it from https://github.com/UB-Mannheim/tesseract/wiki into the default folder `C:\Program Files\Tesseract-OCR`. Mac: `brew install tesseract`. Linux: `apt install tesseract-ocr`. Check with `tesseract --version`.

1. Start MySQL.
2. `cd backend`, run `composer install`, then `cd ..`
3. Copy `backend/.env.example` to `backend/.env` and fill it in.
4. `php backend/db/load.php` creates the tables and loads the sample pack and demo profiles. **First time only: running it again deletes every account.**
5. `php backend/read-uploads.php` has the AI read every certificate that isn't read yet (`--all` reads them all again).
6. `php -d upload_max_filesize=20M -d post_max_size=25M -S localhost:8000 -t frontend backend/index.php`
7. Open http://localhost:8000 and register. Choose Employer to see the contractor checks and Review.

Or use Apache instead of steps 6 and 7: put the project in `C:\xampp\htdocs\certtrack`, start Apache and open http://localhost/certtrack/. `.htaccess` sends every request to the API or to `frontend/`, so don't delete it: without it, anyone can open `backend/.env`.

### Staff sign-in

Staff have no public account. Run `php -r "echo password_hash('the-password', PASSWORD_DEFAULT);"` and put the result in `backend/.env`:

`REVIEW_STAFF_JSON={"staff@example.com":"the result"}`

They sign in through "Staff review" at the bottom of the page.

### Update an older database without losing accounts

Back it up first. Then, in MariaDB (the database in XAMPP):

```sql
ALTER TABLE users ADD COLUMN IF NOT EXISTS demo TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE user_certificates ADD COLUMN IF NOT EXISTS shared TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS review_data JSON NULL;
```

### Show it on a phone

With the app running on port 8000: `cloudflared tunnel --url http://localhost:8000`. It prints a public address that works until the tunnel stops. Don't tunnel XAMPP's port 80, because that can also expose phpMyAdmin.

## How it's built

Plain HTML, CSS and JavaScript, a FlightPHP backend and MySQL.

| Folder | What's inside |
|---|---|
| `frontend/` | `views/` has the pages, `js/` their code, `css/` the styles |
| `backend/routes/` | API addresses and who may use them |
| `backend/services/` | The logic. `AiReaderService.php` reads documents, `StatusService.php` decides the status |
| `backend/dao/` | Database queries |
| `backend/db/` | Tables, sample data and demo profiles |
| `sample-pack/` | The organizers' test data. Don't edit it |
| `business/` | Business plan and finances |
| `docs/log/` | Team log with decisions and reasons |

### Adding a feature

- Backend: `routes/x.php` calls `services/XService.php`, which calls `dao/XDao.php`. New files load by themselves. Protect every route with `AuthMiddleware`.
- Frontend: add `views/x.html` and `js/x.js` with a `show(page)` function, and add `x` to `privateRoutes` in `js/app.js`. The page opens at `#x`.
- Write addresses without a slash at the start (`api/uploads`, not `/api/uploads`), or they break in a subfolder.

### Shared data shape

Each document the AI reads:
- `upload_id`, `contractor_id`, `declared_type`
- `document_type`, `holder_name`, `document_number`, `issue_date`, `expiry_date`, `verified_by`. Each has a `value` (or null) and `evidence` (the exact text seen on the document).
- `unclear`: the fields that couldn't be read with certainty, or are printed but left blank, and why. A field this kind of document doesn't have is null and isn't listed here.

Each contractor's result:
- `contractor_id`
- `status`: `ready`, `needs_look` or `blocked`
- `reasons`: a list, each with `message`, `certificate_type`, `upload_id` (null if the certificate is missing) and `field`

Dates are `YYYY-MM-DD`.

## Not finished

- Job posts and applying work in the API, but have no page.
- Chat, payments and emails are not built.
- "Today" is fixed to 2026-12-18 in `backend/config.php` for the demo.

## Demo data

All demo people, companies and certificates are fictional. Demo profiles are marked "Demo" in the app.

## Team

Miraj, Rania, Merjem and Hana.

# Field dictionary

All files are UTF-8 CSV with a header row. Dates are `YYYY-MM-DD`. Times are local, `YYYY-MM-DD HH:MM`.

## contractors.csv

| Column | Type | Meaning |
|---|---|---|
| `contractor_id` | text | Unique ID, for example `C-101` |
| `full_name` | text | The contractor's name as their office registered it |
| `company` | text | The subcontractor they work for, or `Volunteer` |
| `role` | text | The job they do on site. Matches a row in `roles.csv` |
| `start_date` | date | The first day they work on site |

## roles.csv

| Column | Type | Meaning |
|---|---|---|
| `role` | text | A job on site |
| `required_certificates` | text | Certificate types the role needs, separated by `; ` |

## certificate_types.csv

| Column | Type | Meaning |
|---|---|---|
| `certificate_type` | text | The name of the certificate or licence |
| `category` | text | `safety` or `licence` |
| `valid_for` | text | How long it stays valid |

## uploads.csv

| Column | Type | Meaning |
|---|---|---|
| `upload_id` | text | Unique ID, for example `U-2001` |
| `contractor_id` | text | Who the document was uploaded for |
| `declared_type` | text | The type the uploader picked from a list when uploading |
| `file` | text | Path to the image, relative to this folder |
| `uploaded_at` | datetime | When it was uploaded |

## certificates/*.png

Phone photos and scans of the documents. They come from different issuers. The two most common layouts are:

- **Certificates:** a training provider's certificate with the holder, the course, a certificate number, the date of issue, a valid-until date, and signature lines.
- **Licences and cards:** an ID-card layout with the holder, a licence number, a class, the issue date and the expiry date.

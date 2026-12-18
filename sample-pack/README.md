# CertTrack sample pack

Fake but realistic data for CertTrack. Your product can run on it from the first minute. Every person, company and certificate in it is made up.

## The domain

Meridian Works is a building contractor. It is refitting the Riverside Depot, an old warehouse. It hires subcontractors and volunteers for the job. Nobody may start work on site until their paperwork is in order.

Each contractor uploads photos or scans of their certificates and licences. The compliance manager at Meridian Works checks them before the start date.

### Who uses it

- **Compliance manager:** checks every contractor before they start. Pays for the product through the company.
- **Subcontractor office:** uploads documents for its workers and fixes what is flagged.
- **Contractor:** uploads their own documents from a phone.

### The rules that matter

- A contractor may start only when every certificate their role needs is valid on their start date.
- `roles.csv` lists the certificates each role needs.
- Safety certificates are valid for 24 months from the date of issue.
- Licences and cards are valid until the expiry date printed on them.
- `certificate_types.csv` says which type is which.
- Today's date in this pack is 18 December 2026.

## A typical day

It's Monday morning. Marta runs compliance at Meridian Works. Eleven people start on the depot in January. Their offices have been uploading documents for six weeks.

Marta needs one answer per person: ready to start, needs a look, or blocked. For anyone blocked, she wants the reason and the document behind it. She then emails each subcontractor office with what's missing. Last year a site inspector found a worker with an expired licence. The fine came out of Meridian's margin.

## Files

| File | What it holds |
|---|---|
| `contractors.csv` | One row per contractor: who they are, their role and their start date |
| `roles.csv` | The certificates each role needs |
| `certificate_types.csv` | Each certificate type, its category and how long it stays valid |
| `uploads.csv` | One row per uploaded document, linked to a contractor and an image |
| `certificates/` | The uploaded images, one PNG per row in `uploads.csv` |

Every column is described in `FIELDS.md`.

The images are the only record of what a certificate says. No file repeats their contents as text. Reading them is part of the job.

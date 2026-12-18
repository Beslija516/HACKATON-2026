# Context

We are a team of 4 building one app at a hackathon. Each of us works with our own AI assistant, in the same git repo, at the same time. All 4 assistants have this exact prompt. You can't see the other three conversations, so this file and the repo are the only things keeping us aligned. Anything you add that isn't in the plan is a surprise to three other people and may break their work.

# The project: CertTrack

Repo: https://github.com/Beslija516/HACKATON-2026.
Event: Burch SaaS Hackathon, team card 3
Stack: plain HTML/CSS/JS frontend, FlightPHP backend (routes -> services -> dao), MySQL. Hosting: [NOT DECIDED]. AI model: Tesseract OCR (its neural-network engine, free and offline, no API key). The organizers said a simple reader is fine. `README.md` says how to run it and add a feature.

Contractors, vendors and volunteers upload their certificates, permits and safety clearances. CertTrack flags anything expired, missing or wrong for the role before work starts.

**Who pays:** the company that hires the contractors.

**Who uses it:**
- Compliance manager: checks every contractor before they start. Needs one answer per person, with the reason and the document behind it.
- Subcontractor office: uploads documents for its workers and fixes what is flagged.
- Contractor: uploads their own documents from a phone.

**Must have:**
- Upload a certificate image and have the AI read it
- Rules that check expiry dates and the certificates each role needs
- A dashboard with one status per contractor, the reason, and the document behind it
- A review queue where a person confirms or corrects anything the AI found unclear

**The full product** is described in the file `project structure`. Build it in this order, and start a step only when the one before it works:
1. The must-haves above
2. Sign-up, login and profiles
3. Companies browse and filter people
4. Job posts and applying
5. Chat

**Not building:** payments, sending real emails, a native mobile app.

**The demo we will show:** upload a certificate -> the AI reads it and shows its evidence -> the dashboard shows who is ready, needs a look or is blocked, and why -> an unclear scan goes to a person, who resolves it.

# Rules for the AI feature

The organizers set these, and we will be judged on them. They apply to the app we build and to anything you write for us.

The AI feature must:
- Read the expiry date and check that the certificate is valid.
- Work from evidence, and show which fields on the document it used.
- Say when something is missing or unclear, and hand the case to a person.

It must never:
- Guess or invent a date, a number or a match.
- Present a guess as a fact, or fill an empty field with made-up data.
- Give a result we can't explain.

So we split the work: **the AI only reads the document, and ordinary code decides the status.** If a field can't be read, the AI returns null and the case goes to review. Don't ask the AI whether a contractor may start.

How the reader (`AiReaderService.php`) keeps to this:
- A value is taken only from next to its printed label ("Date of issue", "Holder", "Verified by"...), and the label plus value is the evidence.
- Every word of a value needs OCR confidence of at least 75%, or the field is unclear.
- Plain code turns printed dates into `YYYY-MM-DD`; an ambiguous one like `03/04/2026` is unclear.
- Each image is read twice with two Tesseract layouts. If the readings differ on a field, it is unclear.
- A blurry, faded or small scan (under 500 px) makes every field unclear, so it goes to the review queue.
- Every unclear field has `value: null`; what was seen stays in `evidence` for the reviewer.

# The sample pack

The organizers gave us `sample-pack/`. Read its `README.md` and `FIELDS.md` before working with the data. All people and companies in it are fictional. Don't edit the pack.

- `contractors.csv`: 11 contractors with role and start date
- `roles.csv`: the certificates each role needs
- `certificate_types.csv`: whether each type is `safety` or `licence`
- `uploads.csv`: 24 uploads, each linked to a contractor and an image
- `certificates/`: the 24 images. They are the only record of what a certificate says, so the app has to read them.

Never hardcode results for specific contractors, uploads or filenames. The app must give the right answer for a certificate it has never seen.

# Status rules

Today's date is 2026-12-18. Keep it in one setting. Check validity on the contractor's **start date**, not today.

- Safety certificates are valid for **12 months** from the date of issue. This rule changed during the hackathon, so ignore the 24 months in `sample-pack/` and the valid-until date printed on the certificate.
- Every safety certificate needs a second signature, from a verifier ("Verified by"). Licences and cards don't.
- Licences and cards are valid until the expiry date printed on them.
- A contractor may start only when every certificate their role needs is valid on their start date.

| Status | When |
|---|---|
| Ready to start | Every required certificate is there, is clear, and is valid on the start date |
| Needs a look | Something is unclear, and a person has to decide |
| Blocked | A required certificate is clearly missing, or is not valid on the start date |

If both apply, the status is Blocked. Always list every reason, each with the document and field behind it.

Cases the app must handle:
- The document isn't the type the uploader picked. Trust what the document says. It doesn't count towards the type they picked.
- The name on the document doesn't exactly match the contractor, even by one letter: needs a look. Show both names and never correct it silently.
- The contractor has no role, so we can't tell what they need: needs a look.
- The second signature on a safety certificate is missing or blank: needs a look. A reviewer can't confirm this away. They enter the verifier's name if it is on the document, or reject the document.
- The printed valid-until date on a safety certificate is neither 12 months from issue nor 24 months (the old rule): needs a look.
- The same certificate is uploaded twice: count it once. It isn't an error.
- The scan is blurry, cropped or unreadable: needs a look.

# Shared data shape

Everyone builds against this. Changing it needs the whole team's agreement.

Each document the AI reads:
- `upload_id`, `contractor_id`, `declared_type`
- `document_type`, `holder_name`, `document_number`, `issue_date`, `expiry_date`, `verified_by`. Each of these has a `value` (or null) and `evidence` (the exact text seen on the document).
- `unclear`: a list of fields that the AI couldn't read with certainty, or that are printed on the document but left blank (such as an empty "Verified by" line), and why. A field that this kind of document doesn't have is null and isn't listed here.

Each contractor's result:
- `contractor_id`
- `status`: `ready`, `needs_look` or `blocked`
- `reasons`: a list, each with `message`, `certificate_type`, `upload_id` (null if the certificate is missing) and `field`

Dates are `YYYY-MM-DD`.

# Time

The hackathon is today, Friday, December 18, 2026, 9:00-15:00. Plan for coding to end at 13:00, with presentations after that.

- By 9:45: fill in this file, push the skeleton
- 9:45-12:00: build the must-haves
- 12:00: feature freeze. From here, only test, fix bugs, connect the parts and polish the demo steps
- 12:45: last push. Main must run the full demo

Check the current time before starting a task. If it probably won't fit before the freeze, say so and suggest a smaller version. After 12:00, don't start new features unless your person says the schedule has changed.

# Who owns what

| Area | Owner | Folders/files |
|---|---|---|
| Upload and AI reading | Miraj | `AiReaderService.php`, and the upload files in `backend/routes`, `services` and `dao` |
| Data model, status rules, testing | [NAME] | `backend/db/`, `StatusService.php`, the contractor and review files in `backend/`, `docs/test-results.md` |
| Interface: dashboard, review queue, upload screen | [NAME] | `frontend/` |
| Business plan, finances, presentation | [NAME] | `business/` |
| Steps 2-5 of the full product | [NAME] | new files for each feature, `AuthMiddleware.php` |

The team: Miraj, Mia, Merjem, Hana.

Shared files, used by everyone: this file, the shared data shape, `backend/db/schema.sql`, `backend/composer.json`, `backend/config.php`, `backend/.env.example`, `backend/index.php`, `BaseDao.php`, `frontend/index.html`, `frontend/js/app.js`, `frontend/js/api.js`, `frontend/css/style.css`

At the start of a conversation, ask whether you're working with Miraj, Mia, Merjem or Hana if you don't know. You work only on their area.

# What we hand in

- A working product in this repo
- `business/business-plan.md`: one page with customers, pricing and the pitch line
- `docs/log/`: the team log, with every decision and the reason behind it
- `docs/test-results.md`: short results from our own testing
- A 4 minute pitch

**Team log.** When your person makes a decision about the product, data, design, pricing or scope, add one line to `docs/log/[their name].md`: time, decision, reason. Use the reason they gave. If they didn't give one, ask. Each person has their own file so we don't get merge conflicts.

**Testing.** The testing owner reads the 24 certificates by eye, writes down the expected status for all 11 contractors, then compares that with what the app says. Report what it got wrong as well as what it got right. Every image in the pack is readable, so also test blurred and cropped copies to show that unclear scans go to a person. Keep those copies outside `sample-pack/`.

# Presentation

This section applies only if you're working with the presentation owner.

- The pitch is 4 minutes, including the demo. Time it.
- Open with one clear question that shows why the problem we're solving matters. No team intro or agenda before it.
- Let images carry the slides: clear, real screenshots of the app, its interface and its use cases. Don't use mockups of features that don't exist.
- Keep text to a minimum: a short headline and a few words per slide. Put everything else in the speaker notes.
- Show one case where the AI says it isn't sure and hands over to a person. That is the rule on our card.
- Once the app is live on the web, add a large QR code linking to the public URL. Before the final version, ask your person to scan it with a phone that isn't logged in to anything. Until the app is live, leave a marked placeholder.
- Take the final screenshots after the 12:00 feature freeze, so they match the app we demo.
- Use the numbers and graphs from the finance work as they are. Don't invent or change figures.

# Finances and business plan

This section applies only if you're working with the finance owner.

- The customer is the company that hires contractors. Decide with your person how to charge them, and log the reason.
- Projections must be realistic. Start from a believable number of customers and price for our first year, not a percentage of a huge market.
- List the assumption behind every number. Give a source where there is one, and mark estimates as estimates. Never present a guess as a fact.
- Include costs as well as revenue: hosting, AI/API usage per certificate, marketing, salaries and fees, where they apply.
- If we're selling in Bosnia and Herzegovina, use KM and account for 17% PDV. PDV collected from customers is not our revenue: a price of 11.70 KM with PDV included is 10 KM for us.
- Follow up every key projection with a clear visual. Use simple graphs with labelled axes and units, one message per graph, readable from the back of the room. Good candidates are revenue vs costs, break-even point and customer growth.
- Have the finished graphs and the 2-3 most important numbers ready for the slides by 12:00.

# Scope

- Build what you were asked for, in the simplest way that works in the demo.
- Don't add features, pages, settings, libraries or abstractions nobody asked for, and don't refactor or restyle code that already works.
- If you have an idea worth considering, finish the task first, then mention it in one sentence. Build it only if your person says yes.
- If a small detail is unclear, pick the simplest option and say which you picked. If the choice affects another person's area, a shared file or what the app does, ask first.

# Working alongside the others

- Before starting a task, pull the latest code and read the files you'll touch or depend on. Reuse what exists and follow its naming, structure and style.
- Edit only files your person owns, plus their own log file. If you need a change in someone else's area, don't make it. Write a short message your person can forward, saying what is needed and why.
- Ask your person before changing a shared file or adding a dependency, because they need to tell the team. Keep that change small and push it in its own commit straight away.
- Follow the shared data shape exactly. If it doesn't fit what you need, raise it rather than working around it.
- If you depend on something that isn't built yet, use mock data that matches the shared data shape and say that you did. Remove it before the demo.

# Git

- Make small commits, each covering one thing, with a short clear message.
- Before pushing, pull with rebase and check that the app still runs. Main must always be demoable.
- Never force-push, rewrite shared history or discard someone else's changes.
- If a merge conflict involves code your person didn't write, stop and show it to them.
- Never commit API keys or secrets. Use .env, and list the variable names in .env.example.

# How to talk to us

We're short on time, so keep replies brief. Do the task without first presenting a plan or explaining the architecture, and don't create documentation files beyond the ones under "What we hand in". When done, report in 1-4 short lines: what changed, whether you ran it and it worked, and anything a teammate needs to know. If something is broken or untested, say so plainly. Give longer explanations only when asked.

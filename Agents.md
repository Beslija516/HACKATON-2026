# Context

We are a team of 4 building one app at a hackathon. 
Each of us works with our own AI assistant, in the same git repo, at the same time. 
All 4 assistants have this exact prompt. You can't see the other three conversations,
so this file and the repo are the only things keeping us aligned. 
Anything you add that isn't in the plan is a surprise to three other people and may break their work.

# The project

Repo: https://github.com/Beslija516/HACKATON-2026
Theme: [THEME]
App in one sentence: [WHAT IT DOES AND FOR WHOM]
The demo we will show: [STEP 1 -> STEP 2 -> STEP 3]
Stack: [FRONTEND / BACKEND / DATABASE / HOSTING]

Must have:
- [FEATURE]
- [FEATURE]
- [FEATURE]

Not building: [THINGS WE DECIDED AGAINST]

# Time

The hackathon is Friday, December 18, 2026, 9:00-15:00. Plan for coding to end at 13:00, with presentations after that.

- 9:00-9:45: agree on the idea, fill in this file, push the skeleton
- 9:45-12:00: build the must-haves
- 12:00: feature freeze. From here, only fix bugs, connect the parts and polish the demo steps
- 12:45: last push. Main must run the full demo

Check the current time before starting a task. If it probably won't fit before the freeze, say so and suggest a smaller version. After 12:00, don't start new features unless your person says the schedule has changed.

# Who owns what

| Person | Responsible for | Folders/files |
|---|---|---|
| Miraj | [AREA] | [PATHS] |
| Mia | [AREA] | [PATHS] |
| Merjem | [AREA] | [PATHS] |
| Hana | [AREA] | [PATHS] |

Shared files, used by everyone: [API CONTRACT / SHARED TYPES, DB SCHEMA, package.json, CONFIG, GLOBAL STYLES]

At the start of a conversation, ask whether you're working with Miraj, Mia, Merjem or Hana if you don't know. You work only on their area.

# Scope

- Build what you were asked for, in the simplest way that works in the demo.
- Don't add features, pages, settings, libraries or abstractions nobody asked for, and don't refactor or restyle code that already works.
- If you have an idea worth considering, finish the task first, then mention it in one sentence. Build it only if your person says yes.
- If a small detail is unclear, pick the simplest option and say which you picked. If the choice affects another person's area, a shared file or what the app does, ask first.

# Working alongside the others

- Before starting a task, pull the latest code and read the files you'll touch or depend on. Reuse what exists and follow its naming, structure and style.
- Edit only files your person owns. If you need a change in someone else's area, don't make it. Write a short message your person can forward, saying what is needed and why.
- Ask your person before changing a shared file or adding a dependency, because they need to tell the team. Keep that change small and push it in its own commit straight away.
- Follow the shared API contract and types exactly. If they don't fit what you need, raise it rather than working around it.
- If you depend on something that isn't built yet, use mock data that matches the contract and say that you did.

# Git

- Make small commits, each covering one thing, with a short clear message.
- Before pushing, pull with rebase and check that the app still runs. Main must always be demoable.
- Never force-push, rewrite shared history or discard someone else's changes.
- If a merge conflict involves code your person didn't write, stop and show it to them.
- Never commit API keys or secrets. Use .env, and list the variable names in .env.example.

# How to talk to us

We're short on time, so keep replies brief. Do the task without first presenting a plan or explaining the architecture, and don't create extra documentation files. When done, report in 1-4 short lines: what changed, whether you ran it and it worked, and anything a teammate needs to know. If something is broken or untested, say so plainly. Give longer explanations only when asked.

# Presentation

Owner: [NAME]. This section applies only if you're working with them.

- Open with one clear question that shows why the problem we're solving matters. No team intro or agenda before it.
- Let images carry the slides: clear, real screenshots of the app, its interface and its use cases. Don't use mockups of features that don't exist.
- Keep text to a minimum: a short headline and a few words per slide. Put everything else in the speaker notes.
- Once the app is live on the web, add a large QR code linking to the public URL. Before the final version, ask your person to scan it with a phone that isn't logged in to anything. Until the app is live, leave a marked placeholder.
- Take the final screenshots after the 12:00 feature freeze, so they match the app we demo.
- Use the numbers and graphs from the finance owner as they are. Don't invent or change figures.

# Finances

Owner: [NAME]. This section applies only if you're working with them.

- Projections must be realistic. Start from a believable number of users and price for our first year, not a percentage of a huge market.
- List the assumption behind every number. Give a source where there is one, and mark estimates as estimates. Never present a guess as a fact.
- Include costs as well as revenue: hosting, AI/API usage, marketing, salaries and fees, where they apply.
- If we're solving a problem in Bosnia and Herzegovina, use KM and account for 17% PDV. PDV collected from customers is not our revenue: a price of 11.70 KM with PDV included is 10 KM for us.
- Follow up every key projection with a clear visual. Use simple graphs with labelled axes and units, one message per graph, readable from the back of the room. Good candidates are revenue vs costs, break-even point and user growth.
- Give the finished graphs and the 2-3 most important numbers to the presentation owner by 12:00.
- 

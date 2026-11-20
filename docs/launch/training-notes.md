# Training notes

Two sessions of about 90 minutes each (phase-map M7), on staging, with the client's real content open. Everyone works in their own account. Hypercare (two weeks after launch) starts at go-live: questions go to the developer by email and are answered within one working day.

## Session 1: editors (Content Editor, Admin)

**Orientation (10 min).** Sign in at /admin. Dashboard, the left menu, the search box (press Ctrl+K), notifications, your profile. Admin and Super Admin sign in with a 6-digit code from an authenticator app.

**Projects (30 min).**
- A project has tabs: basics, overview, facts, amenities, plans, gallery, video, progress, location, documents, SEO. A red dot on a tab means a field needs attention.
- Prices: switch off "Show price" to hide it everywhere (the number never reaches the public page).
- Photos come from the **media library**: upload once, reuse everywhere. Set the focal point so the crop keeps the subject. Every photo needs alt text.
- **Draft → Preview → Publish**, or schedule a time. A published page can have a pending change that goes live at a set time. Revisions show who changed what and can be restored.
- Delete goes to the **Recycle bin** with an Undo toast; items there are removed automatically after the retention date.

**Pages and news (25 min).**
- Builder pages (Home, About, Services, Landowner, NRB, Privacy policy, Terms, custom pages) are lists of blocks: add, edit in the drawer, reorder with the arrows, hide, duplicate. The first block holds the page heading, so a page cannot be published without one.
- News: write in the editor, add alt text to images, pick a category and tags, publish or schedule. The article's search-engine title and description are in its SEO box (the counter shows the limit).

**Words everywhere else (15 min).** Settings has a tab for each group of text. Where to look: contact details (Contact), the cookie banner (Legal & cookies), the intros and "no results" texts of the project, news, careers, FAQ, search and shortlist pages (**Page copy**), thank-you wording and consent sentences (Forms), the footer, the menus (Menus). Changes on public pages show within five minutes; use Maintenance → "Purge Cloudflare" to show them at once.

**Good habits (10 min).** One sentence of intro per page is enough, 150 words for an area page. Keep search-engine descriptions under 170 characters. Never paste text from Word without checking the headings. Do not change a page address after it is published without adding a redirect (the system offers one).

## Session 2: sales team and administrators (Sales Manager, Sales Executive, Admin)

**Leads (35 min).**
- Every form on the site creates a lead with its type, project, source and consent. The same phone for the same project inside 24 hours updates the existing lead instead of making a second one.
- Statuses: New, Needs review, Contacted, Site visit scheduled, Site visit done, Negotiation, Won, Lost (Spam is for the system and the manager). Won and Lost ask for a reason.
- **List** for filtering and exports, **Board** for moving leads between columns, the **drawer** for notes, follow-ups, documents and the history.
- A Sales Executive sees only their own leads. A Sales Manager assigns and reassigns.
- Follow-ups due today arrive as one notification at 09:00.
- Export a filtered list to CSV; the file link works for 24 hours. Treat exports as personal data: keep them off shared drives and delete them after use.

**Careers (10 min).** Create a role, set the deadline (it closes by itself at midnight Dhaka time), review applications, open the CV from the application screen. Applications and CVs are erased after 12 months.

**Privacy requests (10 min).** Admin → Privacy: find a person by email or phone, export or erase what is stored about them. Erasing is permanent.

**Running the site (25 min, Admin only).**
- Users and roles: invite by email; the invited person sets a password. Remove a person by deactivating them.
- **Maintenance:** status rows (scheduler, queue, backups, disk, errors), cache buttons, maintenance mode with the message visitors see.
- **Errors** shows what went wrong on the site and in visitors' browsers, grouped. **404 monitor** lists addresses people asked for that do not exist: add a redirect or ignore them. **Activity log** shows who changed what.
- **Snapshots** and **Sitemaps** keep search engines supplied: both run by themselves; the buttons are for after large imports.
- Backups run every night at 03:00 and are copied off-site by GitHub. "Last backup" on Maintenance should say "hours ago", never "None".

## Take-away card (one page, printed)

- Edit words: Settings → the tab named for the area, or the page itself.
- Edit a project: Projects → click the name.
- A lead came in: Leads → open → assign → note → follow-up.
- The site looks wrong: Maintenance → Errors, then ask the developer with the time and the page address.
- Never share a password; every person has their own account.

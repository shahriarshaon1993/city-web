# User acceptance test scripts (QA-UAT-01)

Run on **staging** by the client's own people, each with their own account, before launch. Use the roles as they will work: Content Editor for part A, Sales Manager and Sales Executive for part B, Admin for part C. The developer watches and writes down every point where someone hesitates or asks a question; those are defects of the screen, not of the person.

For each step write **Pass**, **Fail** or **Unclear** and a note. A step passes only when the person finishes it without help. Sign-off needs every step of A1, A2, B1, B2 and C1 to pass and no open "Fail".

## A. Content editors (Content Editor role)

**A1. Create and publish a project** (about 25 minutes)
1. Admin → Projects → New project. Name it "UAT Tower", pick segment, area, status.
2. Fill the overview, add three facts, pick amenities, add one unit type with a price.
3. Add four photos from the media library (upload one new). Set the focal point on the first.
4. Leave a required field empty and press Save: the message must say which field and what is wrong; nothing typed is lost.
5. Save as draft, open **Preview**, check it on a phone-width window.
6. Publish. Open the public page; check the title, the price, the gallery and the enquiry panel.
7. Admin → Projects: change the price, save. Reload the public page after 5 minutes (or 10 seconds with the purge connected): the new price shows.
8. Delete the project, press **Undo** in the toast, then delete it again and restore it from the Recycle bin.

**A2. Edit a page and a news article** (about 20 minutes)
1. Pages → Home. Change the hero headline, reorder two blocks with the buttons, hide one block, publish. Check the live home page.
2. News → New article. Write a title, a short body with one heading and one image (add the alt text), pick a category. Schedule it for 10 minutes ahead.
3. Wait for the time: the article appears on /news without anyone touching it.
4. Settings → Page copy → News: change the page intro, save, open /news.

**A3. Words, menus and redirects** (about 15 minutes)
1. Menus: add a link to the header menu, move it, remove it.
2. Settings → Contact: change the hotline. The header, footer and contact page show the new number.
3. Redirects: add a redirect from /old-page to /about, open /old-page.

## B. Sales team (Sales Manager and Sales Executive roles)

**B1. Handle five leads** (about 30 minutes). The developer submits five enquiries on the public site first: a project enquiry, a site visit, a brochure download, a call-back and a contact message, each with a different name and phone.
1. Sales Manager: Admin → Leads. The five leads are listed, newest first, each with its type and project. A notification arrived for each.
2. Open the first lead. Assign it to a Sales Executive. Add a note. Set a follow-up for tomorrow.
3. Sales Executive: sign in. Only the assigned lead is visible. Move it to "Contacted", then "Site visit scheduled". Add a note.
4. Sales Manager: open the board view. Drag a lead from "New" to "Contacted".
5. Submit the same phone number again for the same project within 24 hours: no second lead appears; the existing lead shows the new request in its timeline (FR-LEAD-004).
6. Mark one lead as "Lost" with a reason. Mark one as "Won".

**B2. Export** (about 10 minutes)
1. Leads → filter to "This month" and one project. Export to CSV.
2. Open the file: the columns match the screen, the phone numbers are intact, hidden or erased people are not in it.
3. Subscribers → export.

## C. Administrators (Admin role)

**C1. Operate the site** (about 20 minutes)
1. Users → invite a colleague. They open the email, set a password and (Admin only) set up two-step sign-in.
2. Settings → Forms: change the consent sentence of one form, submit that form on the site, check the new sentence.
3. Admin → Maintenance: read the status rows; run "Regenerate sitemaps".
4. Admin → Errors: the list is empty or understood. Admin → Activity log: find your own change from A1 or C1.
5. Admin → Privacy: look up a person by email, export their data (do not erase a real person).

## Sign-off

| Part | Result | Names | Date |
| --- | --- | --- | --- |
| A1, A2, A3 |  |  |  |
| B1, B2 |  |  |  |
| C1 |  |  |  |

Signed for the client: ______________________ Date: ____________

Open defects and their owners are listed on the back; launch waits for every "Fail".

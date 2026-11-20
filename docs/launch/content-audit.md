# Content audit (QA-CMS-01)

Rule CMS-000: every visible string, image, link and section on a public page is editable in the admin, except the structural chrome of CMS-000a (field labels and validation messages, filter labels, button labels inside components, ARIA labels, technical error-page text). Sign-off: the client, before launch.

## 1. What was checked by machine (2026-11-20)

| Check | Result |
| --- | --- |
| Every `.vue` file of the public site (pages, site components, blocks, layouts, forms: 181 files) scanned for literal text and literal `aria-label` / `placeholder` / `title` / `label` attributes | 256 literals in 81 files. All are CMS-000a (field labels, button labels, ARIA text, filter labels, pagination, consent buttons) except the three in section 3 |
| Public PHP "copy" classes (`CatalogCopy`, `NewsCopy`, `CareersCopy`, `ShortlistCopy`, `FaqPageCopy`, `SearchCopy`) and the newsletter status page | **Fixed in phase 20.2:** their prose (79 texts) is now Settings → Page copy. Defaults read exactly as before, apart from the FAQ search-engine description, shortened from 183 to 162 characters to fit the 170-character limit. Check: `docs/checks/20.2-page-copy.php` |
| `demo`/placeholder content classes | None left in `app/` (16.4). `public/demo` is not in git and must not be deployed |

## 2. Where each visible element is edited

Walk through every page on the live site and tick each element. "Not found" is a defect.

| Page | Element | Edited in |
| --- | --- | --- |
| PG-01 Home | Hero (headline, image/video/slider, search widget text) and every block below it | Pages → Home (page builder) |
| PG-01 | Featured projects, ongoing projects | Projects → Featured; project status |
| PG-02 Projects | Title, intro, search-engine description, "no results" text | Settings → Page copy → Project list |
| PG-02/04/06 | Closing dark band (heading, text, two buttons) | Settings → Page copy → Closing call-to-action |
| PG-03 Facet pages | Heading, intro, FAQ | Projects → Facet pages |
| PG-04 Project | Name, tagline, overview, facts, amenities, plans, gallery, video, progress, location, documents, FAQ, price | Projects → edit (tabs) |
| PG-04 | Enquiry / site visit / brochure panel titles and promises, "price on request", sales contact name | Settings → Page copy → Project pages |
| PG-04 | Form consent sentences, thank-you wording | Settings → Forms |
| PG-05 Locations | Title, intro, description | Settings → Page copy → Locations and areas |
| PG-06 Area | Area name, intro (150 words to be indexable), image, FAQ | Locations → edit area |
| PG-06 | Page title pattern, "no projects here" text | Settings → Page copy → Locations and areas |
| PG-07, 09, 10, 11, 15 intro, 23, 24, 25 | Every block | Pages → edit (page builder) |
| PG-08 Leadership | People, groups, photos | Team |
| PG-12/13 News | Page title, intro, description, tag texts, "empty" text, sign-up box, RSS title, default author | Settings → Page copy → News |
| PG-12/13/14 | Articles, categories, tags, cover images | News |
| PG-15/16 Careers | Page title, description, no-openings texts, CV and application intro, HR email, side note, "sent" messages | Settings → Page copy → Careers |
| PG-15/16 | The roles themselves | Careers |
| PG-17 Contact | Title, intro, headings, WhatsApp texts | Settings → Contact page |
| PG-17 | Phones, emails, hours, social links | Settings → Contact, Social; Offices |
| PG-18 FAQ | Page title, intro, description, "no match" text, closing band | Settings → Page copy → FAQ page |
| PG-18 | Questions and answers, topics | FAQs |
| PG-19 Search | Description, "no results" text | Settings → Page copy → Site search |
| PG-20/21 Shortlist, compare | Titles, intros, notes, empty states, enquiry text | Settings → Page copy → Shortlist and compare |
| PG-22 Thank-you | Title, message, three steps per form | Settings → Forms |
| Newsletter links in mails | Confirmed / unsubscribed / link-not-valid pages | Settings → Page copy → Newsletter confirmation pages |
| Header | Menu, call-to-action button, phone, shortlist heart | Menus; Settings → Header |
| Footer | About text, columns, newsletter box, copyright, areas, offices | Settings → Footer; Menus |
| Cookie banner | Title, text, categories, policy link | Settings → Legal & cookies |
| PG-26 Errors | Headings and messages (404, 410, 419, 429, 500, 503), popular-projects heading | Settings → Error pages, Maintenance |
| Every page | Title, description, share image, indexing | SEO box of the entity; Settings → SEO (patterns) |
| Mails | Autoresponder, lead notification | Settings → Notifications |

## 3. Accepted exceptions (client to approve at sign-off)

Fixed in code on purpose. They are labels or status text, not content, and can be translated later through `lang/en` (CMS-000a).

| Where | Text | Why accepted |
| --- | --- | --- |
| Brochure form, after download | "Your download has started", "If nothing happened, use the button below. Our sales team may call you with details about {project}", "Download the brochure" | Status message of a form action. The promise ("may call you") matches the brochure thank-you text, which is editable in Settings → Forms |
| Thank-you page | "Request received", "What happens next", "Back to {project}", "Back to home" | Structural headings and navigation labels around the editable message and steps |
| Footer | "Request a call back", "Cookie settings", "A company" | Button and link labels |
| Section headings of fixed page templates | "Overview", "At a glance", "Amenities", "Plans", "Gallery", "Nearby", "Similar projects", "Open roles", "About the role" and the like | Structural chrome: the tab and section names every project, area and job page shares |
| Facts and labels | "Starting from", "Unit type", "RAJUK approval no.", "Hotline", "Opening hours" | Field and column labels |

If the client wants any of these editable, add them to `PageCopyGroups` and read them with `PageCopy::get()`; no other change is needed.

## 4. Sign-off

| Item | Done | By | Date |
| --- | --- | --- | --- |
| Walk-through of section 2 on staging, every row ticked |  |  |  |
| Section 3 accepted |  |  |  |
| Placeholder wording replaced (hotline, emails, social links, HR email, office addresses, legal pages) |  |  |  |

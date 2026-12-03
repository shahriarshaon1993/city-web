# Design direction — premium, 2026 (visual source of truth)

**Authority.** This file is the visual source of truth for the public site. It wins over every other file in `docs/design/` and over the look described in CMP-* entries (DEC-49). Behaviour, data and accessibility still come from `docs/spec/`. It condenses the owner-approved decisions DEC-44…48; if one of those is changed, change this file in the same session.
**Scope.** Public website only. The admin keeps `design/admin.md` (shadcn-vue defaults, compact density).
**Living reference.** `/` (home) and `/styleguide` show every rule below in code. When unsure, match what is already there — never the older wording in `foundations.md` / `components.md`.
**Read it** at the start of every card that renders public UI (CLAUDE.md `start X.Y`, step 2).

## 1. North star

Quiet, editorial, architectural — a developer that builds landmark buildings, not a listings portal. References for the *level* of polish: rancondevelopments.com, shanta holdings, btibd.com; the identity stays ours (teal + coral, hexagon/60° geometry).

- **Photography leads, chrome recedes.** Big, well-cropped photos; UI is white, greige and hairlines.
- **Typography does the work.** Light, large headings; small uppercase overlines for metadata; no bold display type.
- **Restraint.** Few colours, few borders, no shadows on content, one coral invitation per view.
- **Editorial rhythm.** Every section has its own layout; a page must never read as a stack of identical card grids.
- **Generous space.** Section spacing tokens, wide gutters, short line lengths.

## 2. Typography

| Token | Use | Weight |
|---|---|---|
| `text-display` | Hero headline | 300 |
| `text-h1`, `text-h2` | Page H1, block headings | 300 |
| `text-h3`, `text-h4` | Card titles, sub-sections, feature quotes (`font-light` for quotes) | 400 |
| `text-stat` | Big numbers (stats, progress %) | 300 |
| `text-price`, `text-fact` | Prices, facts | 500 |
| `text-overline` | Eyebrows, metadata, locations, footer column headings — always `uppercase`, 12 px, 0.16em | 500 |
| `text-lead`, `text-body-lg`, `text-body`, `text-sm` | Copy (Inter) | 400 / 500 |

- Manrope **300/400/500 only** (600+ is not loaded — never use `font-semibold`/`font-bold` on headings). Inter for body.
- Headings `text-balance`, paragraphs `text-pretty`; copy ≤ `max-w-prose`, statements ≤ 22ch.
- Metadata goes in an overline line with ` · ` separators (e.g. `CONSTRUCTION UPDATES · 18 OCT 2026`), the key part in `text-primary`. Not in chips.
- `text-overline` (12 px) is the only text under 13 px.

## 3. Colour and surfaces

- Surfaces: `--background` white · `--surface-subtle` greige `#f3f1ed` (`background: muted`) · `.theme-dark` teal-950 (`background: dark`/`gradient`). Text `--foreground` stone-900, secondary `--muted-foreground`.
- **Section rhythm:** alternate default and muted; dark is an accent (stats, CTA band, footer) — never two dark blocks next to each other; at most two dark blocks in a page body.
- **Logo palette (owner-approved):** the scales are anchored to the supplied logo — teal-600 `#0b6270` (logo teal) and coral-600 `#cd2627` (logo red; the token keeps the name `coral`). The login pages use the same teal + red on a deep-teal card (no navy/gold).
- **Teal** (`primary`) = links, hover colour, small accents, big numbers. **Coral** (`brand-accent`) = the single highest-value invitation per viewport (DP-04): the hero search button, the solid header's Enquire. Everything else is teal, light, outline or on-media. Coral is never small text.
- On photos: white text over `[data-overlay]` gradients/solid overlay (min 35 %); badges are one neutral white chip whose dot carries the status colour.
- Semantic tokens only; raw scale classes only inside badges/charts.

## 4. Shape, lines, depth

- Radius: images and cards `rounded-xl` (16 px) · buttons and inputs `rounded-md` (8 px; pills were rejected) · circles only for carousel arrows, avatars, the heart.
- **Hairlines, not boxes:** separate with `border-border` lines (block heading rule, list dividers `divide-y`, price row, quote top rule). Content cards have **no surface, no border, no shadow**.
- Shadows only on floating UI (menus, sheets, toasts, the focused marquee button).
- Decorative motif: the 60° triangle cluster (DP-03) — sparing, `aria-hidden`, at an edge.

## 5. Layout and rhythm

- Containers `max-w-content` (80 rem) with `px-4 sm:px-6 lg:px-8 xl:px-10`; 12-column grid; gaps 24/32 px (`gap-6`/`xl:gap-8`), 48 px between rows of cards.
- Vertical spacing only via block `spacing` → `--section-sm|md|lg`; hero and statement sections use `lg`.
- Left-aligned by default. Centre only short things: the CTA band (owner's choice), captions, empty states.
- **Vary adjacent layouts.** Never more than two uniform card rows in a row. Pick from the pattern catalogue:

| Pattern | Used by |
|---|---|
| Split 7 / 5 (statement + image) | intro_statement, media_text (6.1) |
| Carousel with peek (1.15 / 2.2 / 3) | featured_projects |
| Editorial card grid (3 cols) | project_grid, listings |
| Tall tiles with hover expand | segment_tiles |
| Typographic stats on dark, dividers | stats_counters |
| Hairline rows (photo · text · data) | progress_highlight |
| One large feature + counter | testimonials carousel |
| Lead story + compact list | latest_news |
| Edge-to-edge strip with caption | partners_marquee |
| Centred dark band | cta_band |
| Editorial card grid + sticky hairline filter bar | project listing PG-02/03 (4.1) |
| Hairline link rows in 4 columns on greige (overline meta, light name, arrow) | listing location links (4.1) |
| Heading 4 / hairline accordion 8 | facet FAQ (4.1) |
| Mosaic 8 + 2 × 2 with "View all n photos" | project detail gallery hero (4.2) |
| Closed hairline facts band (4 cells, 2 × 2 on phones) | project title block (4.2) |
| Hairline category rows (overline + count left, two icon columns right) | project amenities (4.2) |
| Plan on greige beside a hairline spec list, underline tabs | unit types (4.2) |
| Masonry with underline category filters | project gallery section (4.2) |
| Greige action panel, sticky in columns 9–12 | project enquiry panel (4.3) |
| Poster + glass play button and title over the scrim | project video facade (4.3) |
| Big light % + 4-stage bar, hairline month rows with photo strips | project progress (4.3) |
| Greige triangle-grid map facade, then hairline nearby rows in 2 columns | project location (4.3) |
| Hairline rows (icon · title · overline meta · one action) | project documents, design team credits (4.3) |
| Sticky city heading 4 / area tiles 3-up in 8 (photo, overline count, light name) | locations directory PG-05 (5.1) |
| Photo hero 60svh, white breadcrumb, overline "City · n projects", light H1 | area page PG-06 (5.1) |
| Intro 7 / hairline facts `<dl>` 4 | area intro + facts (5.1) |
| Full-width map on greige-toned tiles, heading row with overline count | area map, listing map view (5.1) |
| Plain header: light H1 in 7, lead in 5 on a bottom hairline; or the photo hero of the area page | page_header (6.1) |
| Hairline columns, thin teal line icon or photo, light title, text link (no cards, no icon circles) | feature_cards (6.1) |
| Sticky heading 4 / steps 8, light teal numbers, hexagon nodes on a scroll-drawn line | process_steps (6.1) |
| Hairline rows: light teal year · milestone · optional 4:3 photo | timeline (6.1) |
| Underline tabs, text beside a crossfading 5:4 photo | tabbed_pillars (6.1) |
| Photo 6 / text 5 with a one-column gap, sides swappable | image_text (6.1) |
| Coral mark, large light quote, person behind a hairline | quote (6.1) |
| Full-bleed photo band 60 / 80svh, white text on a bottom scrim, parallax 10 % | parallax_band (6.1) |
| Borderless 4:5 portraits, light name, overline role; grey → colour on hover with a fine pointer | team_grid (6.2) |
| Heading 4 (sticky) / hairline accordion 8 | faq block (6.2) |
| Uniform 4:3 grid or masonry, PhotoSwipe lightbox | gallery (6.2) |
| Closed hairline grid: mark, light title, overline issuer · year | awards (6.2) |
| Lead tile 5 / 12 beside area tiles three across | locations_grid (6.2) |
| Hairline rows: details 5, map facade 7 | offices (6.2) |
| Heading, intro and side text 5, greige action panel 7 | form block (6.2) |
| Light H1 + overline "Last updated" on a hairline, prose 8 / sticky hairline TOC list 3 (native disclosure below 1280 px) | legal pages (6.3) |
| Hairline `rounded-md` radio cards that fill with foreground when chosen; step bar of 2 thin segments; error summary as a tinted destructive box | lead forms (7.1) |
| Light H1 7 / lead 5 on a hairline, underline category row between hairlines, featured horizontal card, results in tiers 2 large · 3 standard · 4 compact rows | news list and archives (8.1) |
| 768 px column with overline meta, light H1, lead, byline; 16:9 cover in 1040 px (full-bleed on phones); 68ch prose; hairline projects / tags / share / author; related posts on greige, newsletter on white | news article (8.1) |
| Heading row with overline count, facet rows (department · location · type) between hairlines, hairline role rows (overline department, light title, location · type, deadline + countdown, arrow) | careers open roles (8.2) |
| Overline meta, light H1, lead on a hairline; sections 8 beside a sticky greige summary panel 4 (deadline, hairline `<dl>`, teal Apply now); apply form as text 5 / greige panel 7 | job detail (8.2) |
| Light H1 7 / intro + search box 5 on a hairline; topics as a sticky underline list 3 (sideways row on phones) beside category groups 9 (H2 + multi-open hairline accordion); dark CTA band | FAQ page (8.2) |
| Narrow column: light H1, large search box on a hairline, overline result count, groups (horizontal project cards · compact news rows · hairline page rows) each with a "see all" link; popular areas as hairline link rows | site search (8.2) |
| Light H1 with count 7 / device note + teal Enquire about all + outline Compare selected 5 on a hairline; cards 3 / 2 / 1 with a Remove link | shortlist PG-20 (8.3) |
| Light H1 7 / intro 5 on a hairline, legend line, hairline table: pinned attribute column + pinned header row of compact project cards, differing rows tinted `surface-brand`, "Add a project" column under 3 | compare PG-21 (8.3) |

## 6. Component patterns

- **Block heading row** (`BlockHeader`): light H2 on a bottom hairline; right side "View all" in foreground with a sliding arrow, carousel arrows (outline circles) and counters (`01 / 06`). Logo strips use a centred overline caption instead.
- **Buttons:** `primary` teal (default action) · `accent` coral (the one invitation) · `outline` (`foreground/30` border) · `light` (white, on photos/dark) · `on-media` (glass, secondary on photos/dark) · `link`. Sizes `md` 44 px, `lg` 52 px for heroes and bands.
- **Project card** (CMP-CARD-01): 4:5 photo `rounded-xl` → segment overline (teal) above the name `text-h4` → location overline with pin → one dotted facts line (`1,650–2,100 sft · 3–4 beds`) → hairline price row (`min-h-12`) with a plain arrow. Hover = slow image zoom + arrow nudge. `featured` = text over the photo.
- **Every card:** one link (the title, stretched over the card), extra controls (heart, compare) as separate buttons above it, focus ring around the whole card (`has-[a:focus-visible]:outline…`), `media-card`/`project-card` class for the hover zoom.
- **Focus on photos:** a tile or poster that is itself the control (gallery tile, video poster) gets a white `outline-3` ring (`focus-visible:outline-solid`); on white surfaces `outline-2` in `--ring`. Content never hides behind a floating card: it publishes `--bottom-obstruction` for the root's `scroll-padding-bottom`.
- **Image ratios:** project 4:5 · news 16:10 · progress 4:3 · segment 3:4 / 16:9 · intro 4:5 · team 4:5. Always `ResponsiveImage` + a preset.
- **Badges** only for status on photos (lifecycle, booking). Categories, dates, locations are overlines.
- **Stats:** big light numbers (`text-stat` 300, teal) with a small suffix and a muted label below; typographic, never icons in circles.
- **Carousels:** prev/next arrows in the heading row, **no dots, no autoplay** (hero slider excepted), native scroll-snap strip before hydration, mobile peek.
- **Listing filters (4.1, DEC-53):** single-select facets (type, status) are always-visible text rows — overline label, options with a muted count, the active one underlined by a 1 px foreground line (links when the target is indexable, buttons otherwise). The sticky bar under the header is white/95 with blur between hairlines; triggers are `h-11 rounded-md` hairline boxes (foreground border + "Label: value" when set). Panel choices (presets, bedrooms, availability) are hairline `rounded-md` buttons that fill with foreground when pressed; never coral. Active chips are neutral hairline buttons with an ×, plus a teal "Clear all" text link. Counts are plain muted numbers, never pills.
- **Project detail (4.2, DEC-55):** status/booking chips only on the gallery's main photo; the title block uses overline links (segment · area), light H1, lead tagline and a closed facts band (overline label, `text-fact` value). Sections sit in 8 of 12 columns, each a light H2 on a hairline. The sticky section tab bar copies the listing filter bar (white/95, blur, hairlines, 1 px foreground underline on the active link) and fades in the project name + price on the right once stuck (≥ 1024 px). At a glance and unit specs are typographic hairline lists — no icon tiles; amenity icons are thin teal Lucide line icons, never in circles. Lightbox: stone-950 at 96 %, category buttons with an underline, caption + credit centred at the bottom.
- **Project detail II (4.3, DEC-57):** the enquiry panel is the one greige surface in the content (an action panel, not a card): `rounded-xl`, no border or shadow, its Enquire is teal (the header keeps the coral one), the WhatsApp icon is the only green and never colours text. Video, progress, location, documents and team follow the hairline + overline language; the map facade never loads tiles before a click. Similar projects sit on greige; the page ends with the dark CTA band.
- **Locations and maps (5.1, DEC-59):** area tiles and the directory follow the card rules (no surface, `rounded-xl` photo, overline count in teal, "No projects yet" muted). The area page alternates white (intro), greige (projects), white (map), greige (nearby areas), white (FAQ), dark (CTA). Segment links copy the listing facet row. Maps: OSM tiles desaturated towards greige, teal hexagon markers (coral-500 when active), teal count clusters with a soft ring, white 44 px hairline controls top-right (zoom ±, reset), `rounded-xl` popup with a shadow (floating UI) holding the compact horizontal mini card; below 768/1024 px a full-screen sheet with a snap strip of the same cards.
- **Contact, thank-you and consent (7.2, DEC-65):** contact = page header, then a greige action panel (form, 7 of 12) beside a hairline `<dl>` of hotline (large, light, teal), WhatsApp, email, hours and ghost social icons (4 of 12), offices block below; on phones Call / WhatsApp buttons come first. Thank-you = left-aligned: teal check + overline, light H1, lead, teal primary + outline WhatsApp + link, "What happens next" as three hairline numbered steps, then a greige related-projects section (project forms only); no centred card, no success circle. Consent banner = bottom card (`rounded-xl`, hairline border, 560 px, left on desktop; full-width sheet on phones), Accept all and Reject non-essential at equal weight, Preferences as a link; no overlay, no focus steal; the preferences dialog uses switches with essential locked on. The newsletter success replaces the form with a light title + muted line.
- **Shortlist and compare (8.3, DEC-70):** the card's Compare checkbox replaces the price-row arrow (listing, area pages, shortlist). The floating compare bar is floating UI (white/95, blur, hairline, `rounded-xl`, shadow): three 56 px slots (a thumbnail is its remove button, an empty slot a greige square), overline "Compare n / 3", names, Clear, teal "Compare (n)" from 2 projects; it sits above the mobile contact bar. The compare table is a real `<table>` in hairlines: header cells hold a 112 px thumbnail (≥ 640 px), overline segment · area, light name and a ×; values are plain text, ✓ in teal, "–" muted; differing rows use the `surface-brand` tint with a legend line. The PG-04 heart is a hairline circle at the end of the title overline.
- **Preview ribbon (14.1, DEC-85):** a signed preview page shows one floating ribbon (floating UI, so a shadow is allowed): `bg-foreground`, `rounded-md`, white overline "Preview — not published" + a muted line with the version label and the link expiry; centred at the bottom (above the mobile contact bar on phones), `pointer-events-none` so nothing behind it becomes unclickable. No other chrome changes on the page.
- **Taka sign:** `৳` comes from the local `'Taka Sign'` face (DEC-55); never style it by hand.
- **Quotes:** coral quote mark, the quote as large light text, person with 48 px photo or initials behind a hairline.

## 7. Motion feel

Subtle and slow, never bouncy on content. Hover: image `scale(1.05)` over 800 ms, arrow nudge 2 px, colour to teal (`--dur-fast`). No card lift, no hover shadows. Loops (marquee, mesh, pulse) pause off-screen. Scroll reveals (3.1): fade-up 32 px, split-line headings, diagonal image mask, count-up numbers — once, only below the fold; the hero text wipes in on client visits only (DEC-50). Interactive (3.2, DEC-51): hero image parallax ≤ 8 %; hero and CTA-band buttons are magnetic but subtle (6 px, smooth release, no bounce, mouse only); no 3D tilt on cards; the glow button is not used on public pages; text links get a 1 px line growing from the left; page visits fade/rise 12 px in 240 ms (never on first load); the mobile menu slides in with its link groups rising. Transform/opacity/clip-path only; everything visible without JS; reduced motion, the footer toggle or the setting removes it (MOT-R01…03).

## 8. The outdated style — do not reintroduce

Bold/extra-bold headings (Manrope 600–800) · pill buttons · cards with borders, backgrounds or drop shadows · lift-on-hover · coloured category chips · several coral buttons in one view · carousel dots · three-icons-in-circles feature rows · identical 3-column grids back to back · everything centred · heavy gradients on light sections · coloured section backgrounds other than white / greige / dark teal · uppercase headings · text shadows except over photos · stock "SaaS template" hero layouts.

## 9. Older docs this file supersedes

| Older text | Now |
|---|---|
| foundations §3.1–3.2: Manrope 700/800 headings | §2 above (300/400/500) |
| foundations §5.3: project card 4:3 | 4:5 (`project-card` preset) |
| foundations §2.3 surfaces (stone-50) | greige `--surface-subtle` |
| CMP-BTN-01 radius, no `light` variant | 8 px, `light` added |
| CMP-BADGE-01 coloured badges on photos | neutral white chip, coloured dot |
| CMP-CARD-01 bordered card, 4:3, labelled spec sheet | §6 project card |
| CMP-BLK-STATS on `--surface-brand` | on dark, light numbers |
| CMP-TEST-01 1/2/3 per view, dots | one large quote, counter, arrows |
| CMP-NEWS-01 category chip, date at the bottom | overline meta; lead + compact list on home |
| CMP-MARQ-01 display heading | centred overline caption, hairlines |
| CMP-CTA-01 coral primary | `light` + `on-media` |
| CMP-HERO CTAs teal/coral | `light` + `on-media`; search is the coral CTA |

## 10. Working rules for every UI card

1. Read this file, then the card's Read list. Where a CMP-* look conflicts, build to this file and say so in the reply.
2. Before reporting, check at 1440 / 1024 / 768 / 390 px against §8 and the home page: weights, radii, hairlines, one coral CTA, layout variety, overline metadata.
3. A new visual pattern needs the owner's approval; once approved, add it here (catalogue §5 or §6) and log a DEC.

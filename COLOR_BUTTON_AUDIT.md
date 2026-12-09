# Colour & Button Audit — AMZ Hospital

**Status: findings only — no code changed.** Per your instruction, everything inside
`modules/` was fair game, but the styling layer outside the modules is reported here
rather than edited, so your team can decide. Every entry lists file and line.

Generated 2026-09-14. Counts were produced by scanning `resources/**` and
`modules/**` for `.css`, `.vue`, `.ts`, `.js` and `.php`.

---

## 1. Brand colour: 9 different reds, no single token

The brand red appears in nine distinct values. Three of them are used only for
circular carousel arrows, and each arrow class picked a *different* red.

| Value | Uses | Where it dominates |
|---|---|---|
| `#e01f29` | 49 | `tailwind.config.js` → `amz-red`; `styels.css` → `--color-amz-red` |
| `#d31725` | 37 | `.amz-subpage .text-btn`, sub-page blocks in `styels.css` |
| `#f80d1b` | 21 | Hardcoded in Vue — `Doctor-profile.vue:147,159,161,199,203,210…` |
| `#c8102e` | 10 | Hover state (`hover:bg-[#c8102e]` in `Index.vue`, `Header.vue`, `DoctorCard.vue`) |
| `#c72d35` | 3 | `styels.css` (`.centre-card a`) |
| `#c81423` | 2 | `styels.css` (`.filter-chip.is-active`) |
| `#c9363e` | 1 | `.carousel-arrow` |
| `#fce8e9` / `#f3bbbf` | 2 / 2 | Active-chip tints |

**Three arrow/control classes, three different reds** (`resources/css/styels.css`, all
on line 2 — the file is minified):

```css
.carousel-arrow  { color: #c9363e; }   /* ← departments carousel */
.slider-control  { color: #c62f38; }   /* ← packages / testimonials */
.brand-arrow     { color: #c52d37; }   /* ← partner logos */
```

These render side by side on the homepage and are visibly different.

### 1a. Per-page stylesheets invent their own red variables

Each page stylesheet declares a *local* brand variable instead of reading a shared one:

| File | Variable |
|---|---|
| `resources/css/about.css:233` | `--about-red` (`.about-btn-red`) |
| `resources/css/critical-care.css:58` | `--cc-red` (`.cc-btn-red`) |
| `resources/css/critical-care-single.css:58` | `--cs-red` (`.cs-btn-red`) |

### 1b. Frontend and backend do not share a brand at all

This is the core "backend vs frontend" colour problem.

- **Public site** brand = **red** `#e01f29`.
- **Admin panel** brand = **teal / cyan**. `modules/CORE/Resources/css/admin.css:58`
  is literally commented *"Medical brand scale (teal / cyan) used by the admin panel"*:

  ```css
  --brand-500: 189 82% 46%;   /* teal */
  --brand-600: 191 85% 37%;
  ```

- `admin.css` declares **no** AMZ red token, so the admin cannot render the brand
  colour anywhere. Its `--primary` is `0 0% 9%` — near black
  (`modules/CORE/Resources/css/admin.css:23`).
- `tailwind.config.js` defines `amz-red` for the **frontend** only; the CORE admin
  components have no access to it.

Net effect: the hospital is red to patients and teal to staff, with no shared token
to reconcile them.

---

## 2. Buttons: eight competing systems on the frontend, a ninth in the backend

No two button families agree on height, radius, or colour source.

| # | Family | Defined in | Height / radius |
|---|---|---|---|
| 1 | `.hero-button` | `styels.css:2` | 52px / 10px |
| 2 | `.quiet-button` | `styels.css:2` | 41px / 7px |
| 3 | `.filter-button` | `styels.css:2` | 32px / 5px |
| 4 | `.primary-btn` `.outline-btn` `.text-btn` | `styels.css:2` (`.amz-subpage`) | 46px / 8px, 40px, 32px |
| 5 | `.about-btn` `-red` `-outline` | `about.css:220–235` | own scale |
| 6 | `.cc-btn` `-red` `-light` `-ghost` | `critical-care.css:44–62` | own scale |
| 7 | `.cs-btn` `-red` `-ghost` | `critical-care-single.css:44–60` | own scale |
| 8 | `.btn-book` `.btn-view` `.wish-btn` `.search-btn` `.vbtn` `.gbtn` `.fpill` `.hotline-btn` | `find-doctor.css:64,141,246,327,334,342,354` | own scale |
| 9 | `Button.vue` + `buttonVariants` (shadcn) | `modules/CORE/Resources/js/Components/ui/Button.vue` | backend only |

Plus **ad-hoc Tailwind buttons written directly in components**, which bypass all of
the above:

- `Doctor-profile.vue:198,203,210` — `rounded-full … bg-[#f80d1b]`
- `DoctorCard.vue:49` — `rounded-md bg-amz-red … hover:bg-[#c8102e]`
- `Header.vue` — `rounded-[10px] bg-amz-red px-5 … hover:bg-[#c8102e]`
- `FrontendLayout.vue` — `rounded-md bg-amz-red px-4 py-3`

So a single "primary" button can be rendered as `.hero-button` (52px, radius 10),
`.primary-btn` (46px, radius 8), `.btn-book`, or an inline `rounded-full` — four
different results from four different places.

---

## 3. Structural issue: two Tailwind runtimes loaded on one page

- `resources/css/styels.css:1` is a **committed Tailwind v4.3.3 build output**
  (`/*! tailwindcss v4.3.3 … */`).
- The project itself runs **Tailwind v3.4.1** — `package.json:40`, and
  `vite.config.ts:5,30` pipes CSS through the v3 PostCSS plugin.
- `resources/css/app.css:1` imports the v4 bundle, then lines 2–4 declare the v3
  `@tailwind base/components/utilities` directives.

Both runtimes emit their own preflight and tokens, and they disagree:

| Token | v4 bundle (`styels.css`) | App (`app.css:18–22`) |
|---|---|---|
| `--font-sans` | `"Inter"` | `'Instrument Sans'` |
| spacing scale | `--spacing: .25rem` | v3 defaults |

Whichever wins on cascade order also wins the typography.

### 3a. Broken image URLs in the compiled stylesheet — likely build-breaking

`styels.css` references four images relative to `resources/css/`:

```
url(../images/hero-hospital.jpg)
url(../images/hero-care.jpg)
url(../images/hero-services.jpg)
url(../images/amz-map.png)
```

`resources/images/` **does not exist** — the assets live in `public/assets/images/`
(verified: `amz-map.png`, `hero-*.jpg` are all present there). Vite tries to resolve
and bundle `url()` references at build time, so these four are expected to fail the
build. `app.css:18–26` re-declares the same three hero backgrounds using absolute
`/assets/images/…` paths, so the rules are duplicated as well as broken.

---

## 4. Three pages currently render unstyled (imports are commented out)

`resources/css/app.css:4–16` has the page stylesheets commented out, so only
`styels.css` is active:

```css
/* @import 'about.css';
   @import 'appointment.css';
   …
   @import 'departments.css';
   @import 'doctor-profile.css';
   @import 'find-doctor.css';
   @import 'styles.css'; */
```

Two of those filenames are also **misspelled** and would 404 if re-enabled:

- `critical-care-singles.css` → actual file is `critical-care-single.css`
- `styles.css` → actual file is `styels.css`
- (`critical-care.css` is not in the list at all)

### Impact on the pages made dynamic in this branch

Every homepage class resolves inside `styels.css` (`.hero-button`, `.department-card`,
`.article-card`, `.testimonial-card`, `.package-card`, `.centre-card`, `.stat`,
`.partner-card`, `.news-title`, `.corporate-title` …) — **the homepage is fine.**

But the other pages depend on files that are commented out:

| Page | Needs | Defined in | Loaded? |
|---|---|---|---|
| Find-doctor | `.fd-hero` `.search-wrap` `.sidebar` `.fg` `.fg-head` `.fg-body` `.results` `.dcard` `.dphoto` `.dinfo` `.wish-btn` `.btn-book` `.btn-view` | `find-doctor.css` | ❌ no |
| Departments | `.departments-hero` `.department-kicker` `.all-department-grid` `.all-department-card` `.needs-grid` `.needs-section` `.department-tabs` `.department-centers-grid` `.department-breadcrumb` `.departments-final-cta` | `departments.css` | ❌ no |
| Doctor profile | doctor-profile layout | `doctor-profile.css` | ❌ no (mostly inline Tailwind, so partially OK) |

**This is why the find-a-doctor and department pages look unstyled today.** It is a
styling-layer problem, so it is reported here rather than fixed — but it is the single
highest-impact item on this list.

---

## 5. Broken links inside button/link components

`route('home')` is called in four places but **the `home` route is commented out**
(`routes/web.php:8`):

```php
// Route::get('/', function () {
//     return Inertia::render('Welcome');
// })->name('home');
```

The frontend homepage is registered as `welcome` (`modules/FRONTEND/Routes/web.php`).

| Caller | Guard? | Status |
|---|---|---|
| `resources/js/layouts/auth/AuthCardLayout.vue:15` | none | ❌ throws on render |
| `resources/js/layouts/auth/AuthSimpleLayout.vue:16` | none | ❌ throws on render |
| `resources/js/layouts/auth/AuthSplitLayout.vue:19` | none | ❌ throws on render |
| `modules/FRONTEND/Resources/js/Layouts/SiteFooter.vue:53` | `typeof route === 'function'` | ⚠️ guard passes, so still throws |

Every auth screen (login, register, forgot password, reset, verify email) renders
through one of the three auth layouts, so **the login page is expected to fail**.

The three auth layouts are outside `modules/`, so they were **not** changed here —
they need `route('home')` → `route('welcome')`, or the `home` route reinstated.
`SiteFooter.vue` was fixed (it is inside the FRONTEND module).

### 5a. Dead duplicate layouts

`modules/FRONTEND/Resources/js/Layouts/SiteHeader.vue` and `SiteFooter.vue` are
referenced **nowhere** — `FrontendLayout.vue` uses `Header.vue` and `Footer.vue`
instead. They are earlier drafts of the same two components. Candidates for
deletion; left in place to keep this change set focused. (`SiteFooter.vue:53` was
still worth fixing above in case it is ever wired up.)

---

## 6. Recommended fix (not applied)

1. **One brand token.** Add `--brand-red: 224 31 41%` (i.e. `#e01f29`) to
   `resources/css/app.css` **and** `modules/CORE/Resources/css/admin.css`, expose it as
   `brand` in `tailwind.config.js`, then replace all nine hex values with
   `text-brand` / `bg-brand`. Keep `#c8102e` as the single documented hover value.
2. **Decide the backend brand.** Either adopt the red for the admin too, or keep the
   teal for the admin and document it as intentional — but expose the same token names
   on both sides so "primary" means one thing.
3. **Collapse the button families** to four variants (`primary`, `secondary`, `ghost`,
   `link`) in one stylesheet, with one height and one radius each; map
   `.hero-button` / `.primary-btn` / `.btn-book` onto them as deprecated aliases.
   Have the CORE `Button.vue` consume the same tokens.
4. **Fix the Tailwind split** — pick v3 **or** v4, delete the committed
   `styels.css` build output (it belongs in `.gitignore`), and repoint the four
   `url(../images/…)` rules at `/assets/images/…`.
5. **Re-enable the page stylesheets** (fixing the two filename typos), or fold the
   needed rules into the active stylesheet — otherwise find-a-doctor, departments and
   doctor-profile stay unstyled.

---

## Appendix — files scanned

`resources/css/*.css` (13), `modules/CORE/Resources/css/admin.css`,
`modules/*/Resources/js/**/*.vue`, `tailwind.config.js`, `vite.config.ts`,
`package.json`.

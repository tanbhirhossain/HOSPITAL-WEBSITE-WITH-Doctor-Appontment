# Health check — 19 September 2026

Scope: verify the build and admin coverage, add a news/blog CRUD with real
seeded content, and give the homepage "Critical Care" tile a real page.

---

## 1. Admin coverage audit

Every admin route was compared against `adminNav.ts`.

| Route | In sidebar |
| --- | --- |
| `/admin` Dashboard | yes |
| `/admin/doctors` | yes |
| `/admin/doctors/departments` | yes |
| `/admin/doctors/categories` | yes |
| `/admin/doctors/symptoms` | yes |
| `/admin/centres` | yes |
| `/admin/appointments` | yes |
| `/admin/site/hero-slides` | yes |
| `/admin/site/social-links` | yes |
| `/admin/site/settings` | yes |
| `/admin/access-control/roles` | yes |
| `/admin/access-control/permissions` | yes |
| `/admin/access-control/users` | yes |
| `/admin/seo` | yes |
| `/admin/audit-trail` | yes |
| **`/admin/articles`** | **was missing — added** |

Three further routes have no sidebar entry, deliberately:

- `/admin/doctors/expertises`
- `/admin/doctors/schedules`
- `/admin/doctors/page-sections`

None of these has its own page. All three are edited inline inside the
Doctor and Department forms (22, 29 and 14 references respectively), so a
top-level entry would link to a screen that does not exist.

---

## 2. News and blog

**Was broken.** Six seeded rows shared one title ("Amz Hospital Ltd Dhaka
Checkup Campaign In Gulshan"), one excerpt, and had `body` set to null. The
`/news` and `/blogs` listings therefore showed three identical cards, each
linking to an empty article.

**Now:**

- `AdminArticleController` — index / store / update / destroy at
  `/admin/articles`, each route gated on `article.view` / `.create` /
  `.update` / `.delete`
- `AdminArticleService`, `ArticleRepository`, `ArticleRepositoryInterface`.
  Named `AdminArticleService` on purpose: `ArticleService` already existed
  and serves the public pages, reading through `PageContent` so it still
  works when the articles table has not been created. **I briefly
  overwrote it by accident and restored it from git** — worth a glance if
  you touch either class.
- `Article` gained an `imageUrl` accessor, so an uploaded image wins over
  the URL column, matching `Centre` and `HeroSlide`
- `ArticleSeeder` — six news and six blog posts, each with its own title,
  excerpt and full body
- `PageContentSeeder` no longer seeds articles, so a re-run cannot
  reintroduce the duplicate rows

Sidebar: **Content → Blog & News**.

---

## 3. Critical care

**Was broken.** The homepage "Critical Care" quick action links to
`/critical-care`, which had no route — a dead link.

**Now:**

- Route + `CriticalCareController` + `CriticalCare.vue`, ported from the
  reference `criticalCarePageFigma` markup
- `critical_care_contents` table, `CriticalCareContent` model and
  `CriticalCareContentSeeder`. Shaped like `department_contents` but
  standalone, because critical care is a service and has no department row.
  Reads are guarded on `PageContent::tableReady`, so the page renders with
  empty lists rather than 500ing before the migration runs.
- The reference copy was placeholder: all five care levels were labelled
  "Intensive Care Unit" with the same sentence. The seeder describes what
  ICU, CCU, HDU, post-operative care and NSU are each actually for.
- Added a FAQ section, which the critical care reference lacked but the ICU
  reference page had.

---

## 4. Verification

- `npm run build` — passes. `CriticalCare`, `Article` and `Booking` all emit.
- `phpcheck` over `modules/` — 0 structural issues
- All 16 admin routes resolve to a page that exists
- All nav permissions and all route permission middleware exist in the
  `AccessControlSeeder` catalogue (57 permissions)
- Template balance and relative imports verified on every page touched

---

## 5. Outstanding

**Migrations have still never run**, including the two added here
(`create_critical_care_contents_table`) and the earlier
`create_media_table`. Nothing in this report is runtime-verified, and
uploads will fail until `create_media_table` runs.

Other items carried forward:

- The Language filter omitted from booking step 2 — needs your ruling
- The Content nav entry for Centres of Excellence reuses `department.view`;
  there is no `centre.view` permission
- `resources/css/app.css` imports `critical-care-singles.css`, but the file
  on disk is `critical-care-single.css`. Harmless today — the whole `@import`
  block is commented out — but it would break if uncommented.
- The seeded article and critical care copy is authored demonstration
  content, flagged as such in both seeders. Replace before go-live.

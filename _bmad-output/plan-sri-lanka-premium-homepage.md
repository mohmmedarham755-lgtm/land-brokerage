---
title: 'Premium multilingual property marketplace homepage'
type: feature
ticket: ''
created: '2026-12-24'
status: in-progress
baseline_revision: '79ebc2aed9f4e7419b6f42bab8983d60b6c3ab4a'
route: full
route_source: auto
risk: medium
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context:
  - '{project-root}/AGENTS.md'
  - '{project-root}/README.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The localized homepage currently renders only a hero and introductory note, so customers cannot search or browse the marketplace from its entry page.

**Approach:** Build a premium, responsive, database-driven homepage using the existing locale route, Blade shell, Eloquent relationships, seeded categories/locations, and Bootstrap/Vite assets. Keep property data truthful with validated filters, localized copy, and empty states. The Featured section remains empty until a genuine featured source exists.

**Resolved decisions:** Do not substitute recent listings for featured listings; show disabled, clearly labeled “Coming soon” Login/Register controls without routes or actions; omit testimonials in this phase.

## Boundaries & Constraints

**Always:** Preserve English, Tamil, and Sinhala; use the established forest-green, gold, ivory, charcoal, and white identity; use existing models and routes; use published/available records only; keep PHPUnit on `land_brokerage_test`; use empty states instead of fabricated listings; retain accessible navigation, labels, focus, and document language.

**Never:** Change schema or migrations, add authentication or dashboards, create fake database records, change `.env` or credentials, add dependencies without need, modify `CLAUDE.md` or the pre-existing `AGENTS.md` guidance, run destructive database commands, or link to a route that does not exist.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Localized homepage without listings | `GET /{locale}`; no published/available properties | Render translated page sections and safe property/category empty states | No writes; no fabricated data |
| Featured section without configured source | Existing schema has no featured flag/source | Render its honest empty state; do not promote recent listings | No schema change |
| Valid property search | GET filters for sale/rental, category, province/district/city, and price bounds | Render only published/available properties matching all selected constraints; retain query values | Empty match state, not an unfiltered success result |
| Invalid filter values | Unknown IDs, malformed prices, or minimum above maximum | Reject invalid filters and expose accessible validation feedback | Never interpolate input into SQL |
| Locale switch | Switch `en`, `ta`, or `si` while on the homepage with filters | Keep the current homepage and query filters where practical | Unsupported locales remain 404 |

</frozen-after-approval>

## Code Map

- `routes/web.php` -- `/` redirects to the configured locale; `/{locale}` is the only public route and already applies locale middleware. Do not add a detail route.
- `app/Http/Controllers/Frontend/HomeController.php` -- current invokable controller only returns the home view; prepare and eager-load homepage data here.
- `resources/views/frontend/pages/home.blade.php` and `resources/views/frontend/layouts/app.blade.php` -- replace the stub content while reusing title/meta, skip link, main landmark, and shared shell.
- `resources/views/components/site/navigation.blade.php` and `footer.blade.php` -- extend existing reusable Bootstrap navigation/footer; preserve locale attributes and avoid fake auth/contact destinations.
- `app/Models/Property.php`, `PropertyCategory.php`, `City.php`, `District.php`, `Province.php`, `PropertyImage.php`, and `PropertyTranslation.php` -- reuse enum casts and category/location/image/translation relations; location path is property-to-city-to-district-to-province.
- `database/migrations/2026_12_23_061104_create_property_and_customer_tables.php` -- property, image, translation, and feature fields; there is no featured flag.
- `database/seeders/PropertyCategorySeeder.php` and `SriLankaLocationSeeder.php` -- source existing active category and Sri Lankan location options; do not add records.
- `resources/css/app.css`, `resources/js/app.js`, `vite.config.js`, and `package.json` -- Bootstrap is already imported and Vite builds these asset entry points; reuse CSS tokens and Bootstrap JS, no new package.
- `lang/en/ui.php`, `lang/ta/ui.php`, and `lang/si/ui.php` -- add matching keys for every new UI string; seed category names have stable slugs for localized labels.
- `tests/Feature/HomeLocalizationTest.php`, `tests/Feature/Database/MySqlDatabaseTestCase.php`, and `tests/Feature/Database/Concerns/CreatesDatabaseRecords.php` -- follow existing feature-test and transactional MySQL test-data patterns.
- `phpunit.xml` -- forces MySQL `land_brokerage_test`; do not run tests against the development database.

## Tasks & Acceptance

**Execution:**
- [ ] `app/Http/Controllers/Frontend/HomeController.php` -- validate GET search filters, eager-load relationships, select published/available listings, categories, and location hierarchy -- keep queries out of Blade and avoid N+1 access.
- [ ] `resources/views/frontend/pages/home.blade.php`, `resources/views/components/site/navigation.blade.php`, `resources/views/components/site/footer.blade.php`, and new site property/category card components -- implement the requested responsive homepage, search, data cards, empty states, and navigation/footer using existing routes only.
- [ ] `resources/css/app.css` and `resources/js/app.js` -- add the premium responsive layout, photo treatment, category icons, dependent location controls, and accessible interactions without introducing a CSS framework or dependency.
- [ ] `lang/en/ui.php`, `lang/ta/ui.php`, and `lang/si/ui.php` -- translate all new labels, section copy, status text, and empty states consistently.
- [ ] `tests/Feature/HomeLocalizationTest.php` and focused homepage feature tests -- verify locale rendering, published-only results, search/location/price filtering, invalid input, and empty states using the isolated MySQL test base.

**Acceptance Criteria:**
- Given any supported locale, when its homepage is requested, then the navigation, hero, search, property/category sections, value/process content, CTA, and footer render with matching locale metadata and translated UI copy.
- Given stored published/available records, when the homepage or a valid search is requested, then displayed cards use the stored title/translation, category, location, price, type, and public image where present; drafts and unavailable records never appear.
- Given no matching records or no records, when the homepage/search renders, then an intentional empty state appears and no records are created.
- Given inconsistent province/district/city filters or invalid price bounds, when a search is submitted, then it cannot return unrelated listings and the user receives accessible validation feedback.
- Given this phase's restrictions, when changes are reviewed, then there are no schema, migration, authentication, dashboard, credential, or dependency changes.

## Implementation Notes

## Plan Change Log

## Review Triage Log

## Design Notes

- Keep search on the existing localized GET route; constrain district/city choices through the existing province-to-district-to-city hierarchy. Property images may be shown only from their configured public storage disk; use a neutral fallback for missing/private images.
- Property detail links are omitted because no property-detail route exists. Contact and social sections use visibly labeled placeholders, not invented contact details.

## Verification

**Commands:**
- `npm run build` -- expected: Vite completes and emits assets.
- `php artisan test --compact` -- expected: full PHPUnit suite passes using `land_brokerage_test` from `phpunit.xml`; no database reset/migration command is run.
- `vendor/bin/pint --dirty --format agent` -- expected: changed PHP files are formatted.

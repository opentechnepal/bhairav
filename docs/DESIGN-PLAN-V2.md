# Design plan v2 — "Playful Companion" (execution checklist)

Supersedes the v1 page-by-page direction in `BRAND-UI.md` (which now carries the v2
token table). Commit stream: `feature/motion-signature`.

## Locked decisions

- Intensity: **playful** (not full-cartoon, not subtle).
- Crimson stays the action colour; playful accents (mango/teal/sky/pink) are fills only.
- Dark mode stays, adapted (own eyebrow/ink colours, not a blind invert).
- No client photos: ship illustrated SVG placeholders that swap 1:1 for real media.

## Phases

| # | Phase | Status |
|---|---|---|
| 0 | Tokens, fonts (Fredoka + Nunito), seeder + live shop colours, docs | ✅ `c6ed34c` |
| 1 | Sample imagery `public/images/playful/*` + tinted silhouette placeholders | ✅ `c6ed34c` |
| 2 | Shells: pill buttons/cards globally, ticker stickers, footer paws, hero blobs | ✅ `c6ed34c` |
| 3 | Home: hero, categories, product cards, assurance band | ✅ `c6ed34c` |
| 4 | Product page: pill variant chips, gallery placeholder, buy bar | ✅ `c6ed34c` |
| 5 | Commerce deep-dive: announcement paw separators, pill nav chips, paw checkout separator, error pages rebuilt v2, auth verified playful | ✅ |
| 6 | QA gates per pass: build/Pint/PHPStan/280 tests, overflow 320/390/1440, both themes, Lighthouse, screenshots | ✅ (Lighthouse: home 96, product 98, a11y 100) |

## Phase 5 work items

1. **Announcement bar** — paw-print separators, keep charcoal.
2. **Nav** — pill hover chips, dropdown polish (CSS only).
3. **Checkout + orders + account** — mostly covered by global `.card`/`.btn` rules;
   touch up `checkout-steps` component (pill steps), scan cart drawer/summary on the page.
4. **Auth pages** — card radius + illustration on empty/404 pages.
5. **Error pages** — playful 404/500 with paw + silhouette.
6. **Emails** — verify templates render with v2 tokens (they read `--shop-*` from the
   shop row, so the colour swap is automatic; check radius/CTA pill).

## Guardrails (unchanged)

- No behaviour/API/HTMX changes; partial ids preserved.
- No new JS/animation libraries; motion stays behind `prefers-reduced-motion`.
- Every pass: both themes, zero overflow, tests green before commit.

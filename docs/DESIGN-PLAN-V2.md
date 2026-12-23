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

## v3 pass — card, product page & navigation (follow-up)

| Item | What changed |
|---|---|
| Product card | Flat card (no border), square framed image, paw-dot category eyebrow, Nunito name, hover **quick-add** circle (desktop only) that submits the card's own inline form |
| Product page | Chip breadcrumbs, framed gallery (tinted mat + rounded photo), **price panel** (tinted rounded box: price, save, stock, delivery chips), inline quantity stepper, same panel in the variant swap partial |
| Desktop nav | Category row is now a floating pill bar with pet-silhouette icons per category |
| Mobile nav | New fixed bottom tab bar (Home / Shop / Cart / Account, <1024px); hidden on product pages where the sticky buy bar owns the bottom edge; badge mirrors the header badge via MutationObserver (single OOB source of truth) |
| Mascot | Raised above the tab bar on mobile |

Verified: quick-add updates badge; qty stepper (3) adds 3 to the badge; tab badge syncs;
tab bar hidden/visible as designed; zero overflow at 320/390/1440; both themes.

## Hero carousel UX pass

| Fix | Detail |
|---|---|
| Dot-progress | Dots and the separate progress line merged: the active dot stretches into a 40px pill that fills with the autoplay countdown (was: two competing indicators) |
| Touch swipe | Swipe left/right on the track switches slides (`touch-action: pan-y` keeps vertical scrolling intact); a small scroll resumes autoplay |
| Keyboard | ←/→ arrows work while focus is inside the carousel |
| Arrows | 44px targets, fill with primary + lift on hover, visible focus ring |
| Cleanup | Removed redundant accent dash in the slide panel (eyebrow chip already carries the accent) |

Verified: arrow nav, dot nav, keyboard, swipe (mobile), countdown fill runs (pauses on hover by design), zero overflow at 320/390/1440, both themes, 280/280 tests.

## Category carousel mobile pass

| Fix | Detail |
|---|---|
| Slide affordance | Mobile is now an intentional 3-up slider: evenly sized 100px circles, the next circle peeks in from the edge (with a soft fade), so the row clearly swipes |
| Spacing | Gap 24px → 14px on mobile, scroll-snap mandatory, `overscroll-behavior-x: contain` (no accidental back-gesture) |
| Titles | 2-line clamp with reserved height — "Birds & Small Pets" no longer clips mid-word; rows stay aligned |
| Space use | Circles fill the row edge to edge instead of 2 large circles + a half-cut one |

Verified: snap-to-grid on swipe (scrollLeft lands on 114px steps), zero overflow at 320/390, dark theme, desktop unchanged, 280/280 tests.

## Delight pass — homepage animation signature

| Idea | Detail |
|---|---|
| Paw-trail dividers | New `<x-shop.paw-divider>` between the four main sections: 5 staggered paw pops (alternating accent colors, walking offset) triggered by the existing reveal observer |
| Category circles | Pop in with a spring scale + rotate, staggered per circle (backwards fill so hover tilt still works after) |
| Hero floats | Mango paw + teal bone drift slowly behind the hero copy (`z-index: -1` inside the content stacking context); desktop only; pauses with idle/scroll loops |
| Sticker slap | SALE badge slaps in (scale + rotate settle) as its product card reveals |
| Assurance cards | New tinted icon chips (truck/card/shield/return in the fun palette), per-card staggered reveal, icon hop + card lift on hover |
| Placeholder zoom | Placeholder tint now zooms with the photo on card hover |

All CSS-only (no JS added), reduced-motion shows everything static, hero floats join the pause-on-scroll/idle list.

Verified: no JS errors, overflow 0 at 320/390/1440, Lighthouse home **99/100/100/100**, 280/280 tests.

## Category carousel scroll fix (real devices)

| Fix | Detail |
|---|---|
| Root cause | `touch-action: pan-y` on `html`/`body` restricted horizontal swipes over child scrollers on real touch devices (emulated CDP tests bypass touch-action, which is why it slipped through) |
| Fix | Removed the body-level restriction; page horizontal wiggle is already prevented by `overflow-x: clip`; hero keeps its own scoped `pan-y` |
| Tablet arrows | New prev/next round buttons on the section header (640–1023px only) for mouse users where the scrollbar is hidden |

Verified: `touch-action` now `auto` on html/body, synthesized touch swipe scrolls the row (scrollLeft 0→198), arrows scroll ±1 card and return, desktop arrows hidden, 280/280 tests.

## Hero reimagined: full-bleed ecommerce banner

| Change | Detail |
|---|---|
| Layout | Diagonal split removed — the animal photo now fills the whole slide, copy sits on top of it (overlay, not partition) |
| Scrim | Directional gradient (left→right on desktop, top→bottom on mobile) keeps text readable over any photo |
| Copy | White headline/subtitle with soft shadow, frosted eyebrow chip, white counter, ghost secondary CTA (white pill) |
| Extra content | Perk chips row under the CTAs (Cash on delivery / eSewa & Khalti / Valley delivery 1–2 days), sm+ only |
| Spacing | Copy padding on md+ clears the side arrows (no arrow/text collision) |
| Cleanup | Old diagonal clip-path and behind-copy blobs removed; floats are now soft white marks |

Carousel mechanics unchanged (dots-progress, swipe, keyboard, autoplay pause-on-hover). Fallback (no image) keeps the brand crest on a muted panel.

Verified: both slides, both themes, zero overflow at 320/390/1440, no JS errors, Lighthouse **98/100/100/100**, 280/280 tests.

## Warm Nepal Pet-Store Visual Overhaul & Functional Polish (`opentechnepal/bhairav`)

| Area | What changed |
|---|---|
| Color-blocked Hero Slider | Replaced dark-scrim / low-contrast cream banner with 3 vibrant per-slide color themes (**Berry-Terracotta**, **Himalayan Forest Teal**, **Spiced Honey-Cocoa**), pure white Fredoka headlines, marigold-gold `#FFB830` clay CTAs, warm cream perk pills, straightened white polaroid photo frame with `★ Trusted in Nepal` tucked inside, and overlaid bottom `<` • • • `>` controls |
| Shop by Pet Bento Cards | Replaced empty grey circles with 4 pastel department bento cards (`Dogs`, `Cats`, `Birds & Small Pets`, `Fish & Aquarium`) with colored pet icon badges, 1-line subtitles, and `Explore →` links |
| Elevated Product Cards & Scroll Reveal | Removed `opacity: 0` / heading `clip-path` scroll-reveal washout; upgraded cards to elevated `#FFFFFF` rounded `22px` cards with warm borders/shadows and baseline-aligned `Add to cart` buttons across every row |
| De-gaming Polish | Replaced pitch-black announcement bar with warm apricot/sand ribbon; replaced black `HOT DEAL` / ticker badges with pastel pills; renamed `gaming-effects.css` → `storefront-effects.css`; removed red top laser progress bar; removed redundant 4-card assurance block under the hero |
| Brand Mark & Puppy Mascot | Redesigned `bhairav-mark.svg` (crimson paw + golden heart squircle) and transparent `bhairav-logo.svg`; upgraded all 4 poses of the scroll-driven golden-honey puppy mascot |
| Floating WhatsApp FAB | Added bottom-right `.whatsapp-fab` managed from Filament (`Shops → Shipping & Contact → WhatsApp contact number`), with Nepal `977` auto-prefixing and clean stacking under `#back-to-top` and above mobile bottom bars |
| Storefront Bugs & Dark Mode | Wired `on_sale=1` filter + sidebar toggle + removable active chip; fixed HTMX pagination target; fixed multi-attribute variant picker + out-of-stock sync; fixed broken `route('shop.index')` links (`→ products.index`); deduplicated account flash banners; unified auth pages to Fredoka + Nunito; fixed dark-mode tokens across order timeline, cancel dialog, manual payments, social icons, and static pages |

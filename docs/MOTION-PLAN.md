# Bhairav — signature motion (remodelled from the generic prompt)

This is the **project-specific** version of the animation brief. The original prompt was
written for a different stack (Tailwind 4, Alpine CSP build, Filament 5, `verify:ui`,
`lang/ne`, `Locales::route`, `x-pet-icon`, `.cut`). Those assumptions do not exist here.

## What this project actually is

| Prompt assumption | This repo | Decision |
|---|---|---|
| Tailwind 4 | Tailwind **3.1** (`tailwind.config.js`) | Use existing utilities/config; no upgrade |
| Alpine CSP build | Alpine **3.4 standard** | Keep standard Alpine; motion lives in ES modules |
| Strict CSP | CSP allows `'unsafe-inline'` today | Do **not** migrate CSP for a motion task |
| Filament 5 | Filament **4.12** | Admin untouched |
| `lang/en` + `lang/ne` | No `lang/` directory; English launch approved | Use `__()` with English source; no invented Nepali copy |
| `Locales::route()` | Not present | Use Laravel `route()` |
| `npm run verify:ui` | Not present | Gates: `npm run build`, Pint, PHPStan, PHPUnit, Lighthouse |
| `<x-pet-icon>` | Not present | Step 5 skipped |
| `.cut` chamfer utility | Not present | No clip-path hover on cards |
| Walk-in hero dog | Existing **scroll mascot** already shipped | One mascot, enhanced; no second dog and no CLS |
| Moving category ticker | Existing static trust ticker + main nav | Skip moving ticker (duplicate + mobile-data cost) |

## What ships on this branch

1. **Motion tokens** in `app.css`: `--ease-out`, `--ease-spring`, `--dur-fast/base/slow`,
   `--stagger-step`; reuse them in `animations.css`.
2. **`motion-ready`** gate: hidden reveal state is only possible after the JS bundle adds
   `html.motion-ready`; content stays visible if JS fails.
3. **Hero intro fixed for LCP:** transform-only headline shift (8px, 300ms), no opacity on the headline,
   CTA never delayed. The old whole-column fade (which started at opacity 0) is removed.
4. **Mascot interaction:** keep the scroll mascot, add a real 44px button, aria-label,
   tap/click hop and a short decorative speech tag. Reduced motion stands still.
5. **Fly-to-cart hardening:** source product image, header cart target, skip offscreen,
   success-only trigger, badge bump, failure shake.
6. **Verification:** existing suites + Lighthouse + 320/390/1280 + reduced motion.

## Deliberately skipped

- Alpine CSP migration, `lang/ne`, `Locales::route`, `verify:ui`, `x-pet-icon`, `.cut`.
- Scroll-aware video: no client clip supplied.
- Moving category ticker: the main nav already exposes every real category, the static
  trust ticker carries delivery/payment facts, and a second moving band is redundant.
- Second hero dog: the scroll mascot is already the signature; a reserved hero strip
  would add height/CLS and duplicate the character.

## v2 additions (Playful Companion)

- Product cards: lift on hover, image zoom + slight rotation, SALE sticker wiggle.
- Category circles: lift + tilt on hover.
- Buttons: clay edge with press squish.
- All implemented in CSS with the existing `--ease-spring` / `--dur-*` tokens and
  covered by the global `prefers-reduced-motion` guard. No new JS, no new libraries.

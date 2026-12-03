# UI Library Decision — HyperUI

**Chosen:** [HyperUI](https://hyperui.dev) (free, MIT, open source).

## Why HyperUI fits this stack

| Requirement | HyperUI |
|---|---|
| Blade + Tailwind, no build step per component | Plain HTML + Tailwind classes, copy-paste into Blade |
| HTMX + vanilla JS stack (no Alpine, no React) | Markup-only blocks; interactive parts already wired to our HTMX/vanilla JS |
| Dedicated ecommerce patterns | Carts, checkouts, product cards, empty states, breadcrumbs, quantity steppers |
| Zero signup / paywall | Fully free, MIT; raw HTML viewable + `.md` versions for agents |
| Dark mode | Ships light/dark variants; we swap theirs for our `--shop-*` tokens |

## Candidates rejected

- **Penguin UI, Pines, Sailboat UI, Pinemix** — Alpine.js-first; would add a JS framework our HTMX stack does not need.
- **Flowbite** — free blocks exist, but interactive components need the Flowbite JS/plugin; one more dependency.
- **daisyUI** — a plugin with its own semantic design system (`card`, `drawer`…) that fights our `--shop-*` brand tokens.
- **Mamba UI, Meraki UI, Tailblocks** — nice generic marketing sections, but not ecommerce-specific; less to copy where it matters.

## Adaptation rules (how we use it)

1. Take **structure, spacing, hierarchy and a11y patterns** from HyperUI.
2. **Never copy its colors.** All color stays in our design tokens (`--shop-surface`, `--shop-border`, `--shop-text`, `--shop-primary`, …) so light/dark themes keep working.
3. **No new JS.** HyperUI blocks that depend on Alpine/forms plugins are adapted to our HTMX endpoints and existing partials (ids like `#cart-summary`, `#cart-line-{id}` must survive for OOB swaps).
4. Every adopted block is verified in both themes at 320 / 390 / 1440 px.

## Adopted so far

- **Cart page** (`store/cart/index.blade.php`) — HyperUI "Cart page" pattern: media + line details + quantity + remove rows, order summary aside with sticky positioning, coupon form, "Continue shopping" link, empty state with CTA.
- **Footer** (`components/shop/footer.blade.php`) — restyled to the token system (HyperUI footer hierarchy); the old inline gradient violated the design-language "no gradients" rule.
- **Cart drawer** — HyperUI popup action stack: primary Checkout, bordered View cart, underlined Continue shopping; icon empty state.

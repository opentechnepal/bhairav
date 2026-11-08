# Cursor AI rules

Last updated: 2026-06-10

This Laravel repo does not include Cursor rules by default. If you use the **Nepal_shop_project** workspace (parent folder containing both `nepal-shop/` and `nepal_shop_app/`), rules live at:

```
Nepal_shop_project/.cursor/rules/
```

| Rule file | Applies to |
|-----------|------------|
| `project-overview.mdc` | Always — monorepo layout |
| `laravel-backend.mdc` | `nepal-shop/**` |
| `blade-htmx-storefront.mdc` | Views, JS, Store controllers |
| `filament-admin.mdc` | `app/Filament/**` |
| `api-contract.mdc` | API routes, Resources, Flutter data layer |
| `security-performance.mdc` | Security and performance patterns |

To use rules in this repo only, copy `.cursor/rules/` from the workspace root into this repository root.

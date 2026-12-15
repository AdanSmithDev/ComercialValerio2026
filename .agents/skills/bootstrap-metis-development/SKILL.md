---
name: bootstrap-metis-development
description: Use for changes to this project's Blade, Bootstrap, Metis, Sass, Alpine, or ApexCharts interface. Preserve the established visual system and Laravel server-rendered flows.
---

# Bootstrap and Metis development

Read `AGENTS.md`, `PRODUCT.md`, `DESIGN.md`, and the relevant sibling Blade, Sass, and JavaScript files before editing a screen. The current implementation is the visual authority; `../metis-v1.0.0/src-modern` is an optional upstream reference when that checkout is present.

- Keep Laravel routes, Policies, Form Requests, and Actions as the source of behavior. Blade renders the pages; Alpine handles local interactions. Do not add a SPA or Tailwind.
- Change shared appearance through `resources/css/metis/abstracts/_variables.scss`, the light and dark theme files, and existing components. `resources/css/app.scss` and `resources/js/app.js` are Vite entrypoints; `resources/js/auth.js` serves login.
- Reuse the existing Blade components, Bootstrap 5.3 classes, Bootstrap Icons subset, and ApexCharts wrapper. Preserve the Metis attribution and the pending ApexCharts license review recorded in `docs/04-engineering/tooling.md`.
- On Windows, query UI/UX Pro Max with `npm run ui:search -- "contrast" --domain ux -n 2`. Its Laravel catalog includes Inertia advice; do not apply that advice to this Blade application.
- Check role visibility, named routes, keyboard focus, responsive layout, and both themes. Run `npm run build` and the relevant Playwright checks described in `frontend-visual-testing`.

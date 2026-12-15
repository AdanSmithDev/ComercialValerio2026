---
name: frontend-visual-testing
description: Use to review or verify this project's rendered frontend with Playwright, axe-core, Chrome DevTools MCP, or Playwright MCP, including accessibility and visual regression.
---

# Frontend visual testing

Use the existing `playwright.config.ts` and `e2e/support/serve.mjs`. They start a separate Laravel server and an isolated temporary SQLite database with test accounts. Never point browser tests at a persistent database.

- For accessibility, run `npm run test:a11y`; inspect axe rule IDs, affected selectors, and severity. Automated axe checks complement keyboard, focus, zoom, and assistive-technology review.
- For visual regression, run `npm run test:visual`. The checked-in reference images belong to the local Chromium environment; review image diffs before deliberately running `npm run test:visual:update` and accepting new baselines. Do not silently regenerate baselines to hide regressions.
- Use Chrome DevTools MCP for DOM, computed styles, network, console, and screenshots; use Playwright MCP for browser navigation and reproducible inspection. Record any local-server connection limitation separately from page failures.
- Preserve the existing Metis layout, theme, and test fixture state unless the user requests a design change. Keep screenshots, traces, and reports out of Git except approved visual baselines.

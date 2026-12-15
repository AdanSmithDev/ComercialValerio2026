import { defineConfig, devices } from '@playwright/test';
import base from './playwright.config';

export default defineConfig({
    ...base,
    testIgnore: [],
    testMatch: 'visual.spec.ts',
    projects: [{
        name: 'visual-chromium',
        use: {
            ...devices['Desktop Chrome'],
            viewport: { width: 1280, height: 900 },
            colorScheme: 'light',
            reducedMotion: 'reduce',
        },
    }],
});

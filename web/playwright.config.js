import { defineConfig, devices } from '@playwright/test';

// The package for pages without a CMS, on a plain file server: npx playwright test -c web/playwright.config.js
const port = Number(process.env.WEB_PORT || 8899);

export default defineConfig({
	testDir: 'tests/e2e',
	forbidOnly: !!process.env.CI,
	retries: process.env.CI ? 1 : 0,
	reporter: process.env.CI ? 'github' : 'list',
	use: {
		baseURL: `http://127.0.0.1:${port}`,
		trace: 'retain-on-failure',
	},
	projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
	webServer: {
		command: `../scripts/build-web.sh && PORT=${port} node tests/serve.mjs`,
		url: `http://127.0.0.1:${port}/`,
		reuseExistingServer: false,
		timeout: 60000,
	},
});

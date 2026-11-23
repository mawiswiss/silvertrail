import { defineConfig, devices } from '@playwright/test';

// The Kirby plugin's own suite, run against Kirby's Plainkit: npx playwright test -c kirby/playwright.config.js
export default defineConfig({
	testDir: 'tests',
	forbidOnly: !!process.env.CI,
	retries: process.env.CI ? 1 : 0,
	reporter: process.env.CI ? 'github' : 'list',
	use: {
		baseURL: 'http://127.0.0.1:8895',
		trace: 'retain-on-failure',
	},
	projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
	webServer: {
		command: '../scripts/kirby-demo.sh',
		url: 'http://127.0.0.1:8895',
		reuseExistingServer: !process.env.CI,
		timeout: 180000,
	},
});

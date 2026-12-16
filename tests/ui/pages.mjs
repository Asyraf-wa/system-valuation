// Pages every browser test visits (adapted from CTP-Theme tests/pages.mjs, MIT).
// Each browser context first opens an example estimate, so report.php shows a full report.
export const pages = [
    'index.php', 'estimate.php', 'estimate.php?edit=1', 'report.php', 'contribute.php', 'contribute.php?from_estimate=1',
    'methods.php', 'models.php', 'privacy.php', 'index.php?lang=en', 'report.php?lang=en', 'contribute.php?lang=en',
    '404.php', '500.php',
];
export const themes = ['dark', 'light'];
export const accents = ['teal', 'green', 'blue', 'violet', 'amber', 'rose'];
export const widths = [1440, 390];
export const base = (process.env.BASE_URL || 'http://localhost:8161').replace(/\/$/, '');

// Opens the first example on the home page (a real form POST with the CSRF token), so the session holds an estimate.
export async function openExample(page) {
    await page.goto(`${base}/index.php?lang=ms`);
    await Promise.all([page.waitForURL(/report\.php/), page.locator('form[action="estimate.php"] button[type="submit"]').first().click()]);
}

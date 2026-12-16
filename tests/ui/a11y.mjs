/*
  Accessibility + smoke test: every page × theme × accent × width.
  Fails on any axe-core WCAG 2.2 A/AA violation, horizontal scroll, JavaScript error or PHP warning.
  Run: bin/ui-test.sh  (adapted from CTP-Theme tests/a11y.mjs, MIT)
*/
import { chromium } from 'playwright';
import { readFileSync } from 'fs';
import { pages, themes, accents, widths, base, openExample } from './pages.mjs';

const axeSource = readFileSync(new URL('./node_modules/axe-core/axe.min.js', import.meta.url), 'utf8');
const quick = process.argv.includes('--quick'); // default accent only
const browser = await chromium.launch();
const problems = [];
let runs = 0;

for (const accent of quick ? ['teal'] : accents) {
    for (const theme of themes) {
        for (const width of widths) {
            const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
            await context.addInitScript(([t, a]) => { localStorage.setItem('theme', t); localStorage.setItem('accent', a); }, [theme, accent]);
            const page = await context.newPage();
            await openExample(page);
            const errors = [];
            page.on('pageerror', (e) => errors.push('JS: ' + e.message));
            page.on('response', (r) => { if (r.status() >= 400 && !/\/(404|500)\.php/.test(r.url())) errors.push(r.status() + ' ' + r.url()); });
            for (const path of pages) {
                errors.length = 0;
                await page.goto(`${base}/${path}`, { waitUntil: 'networkidle' });
                await page.evaluate(() => document.fonts.ready);
                const where = `${path} [${accent}/${theme}/${width}]`;
                const html = await page.content();
                if (/<b>(Warning|Notice|Deprecated|Fatal error)<\/b>/.test(html)) problems.push(`${where}: PHP warning in output`);
                if (await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1)) problems.push(`${where}: horizontal scroll`);
                await page.addScriptTag({ content: axeSource });
                const violations = await page.evaluate(async () => {
                    const r = await axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] } });
                    return r.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).slice(0, 3).join(', ')}`);
                });
                violations.forEach((v) => problems.push(`${where}: ${v}`));
                errors.forEach((e) => problems.push(`${where}: ${e}`));
                runs++;
            }
            await context.close();
        }
    }
}
await browser.close();

const unique = [...new Set(problems)];
console.log(`${runs} page checks, ${unique.length} problem(s)`);
unique.forEach((p) => console.log('  ✗ ' + p));
process.exit(unique.length ? 1 : 0);

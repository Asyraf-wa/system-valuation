/*
  Lighthouse scores for the main pages, mobile (slow 4G, slow CPU) and desktop.
  Fails when a page is under the budget below. Run: bin/ui-test.sh lighthouse (adapted from CTP-Theme, MIT)
  Scores vary a little between runs, so each page is measured RUNS times and the median is used.
*/
import lighthouse from 'lighthouse';
import * as chromeLauncher from 'chrome-launcher';
import { chromium } from 'playwright';
import { base } from './pages.mjs';

const PAGES = ['index.php', 'estimate.php', 'contribute.php', 'methods.php'];
const BUDGET = { mobile: 90, desktop: 95, other: 100 }; // performance; accessibility, best practices, SEO = 100
const RUNS = Number(process.env.LH_RUNS || 3);

const median = (xs) => xs.sort((a, b) => a - b)[Math.floor(xs.length / 2)];
const fail = [];
console.log('page'.padEnd(30) + 'perf  a11y  bp   seo  | FCP    LCP    TBT    CLS   | weight');
for (const formFactor of ['mobile', 'desktop']) {
    for (const path of PAGES) {
        const runs = [];
        for (let i = 0; i < RUNS; i++) {
            const config = formFactor === 'desktop' ? (await import('lighthouse/core/config/desktop-config.js')).default : undefined;
            // A fresh browser per run: no cache or state carried over, and no crash spreads to the next run.
            const chrome = await chromeLauncher.launch({ chromePath: chromium.executablePath(), chromeFlags: ['--headless=new', '--no-sandbox', '--disable-dev-shm-usage'] });
            const { lhr } = await lighthouse(`${base}/${path}`, { port: chrome.port, output: 'json', logLevel: 'error',
                onlyCategories: ['performance', 'accessibility', 'best-practices', 'seo'] }, config);
            await chrome.kill();
            runs.push(lhr);
        }
        const pick = runs.sort((a, b) => a.categories.performance.score - b.categories.performance.score)[Math.floor(runs.length / 2)];
        const s = (k) => Math.round(pick.categories[k].score * 100);
        const a = pick.audits;
        console.log(`${path} (${formFactor})`.padEnd(30)
            + [s('performance'), s('accessibility'), s('best-practices'), s('seo')].map((n) => String(n).padEnd(5)).join(' ')
            + '| ' + ['first-contentful-paint', 'largest-contentful-paint', 'total-blocking-time', 'cumulative-layout-shift'].map((k) => a[k].displayValue.padEnd(6)).join(' ')
            + ' | ' + Math.round(a['total-byte-weight'].numericValue / 1024) + ' KB');
        if (s('performance') < BUDGET[formFactor]) fail.push(`${path} ${formFactor}: performance ${s('performance')} < ${BUDGET[formFactor]}`);
        for (const k of ['accessibility', 'best-practices', 'seo']) if (s(k) < BUDGET.other) {
            const why = Object.values(a).filter((x) => x.score === 0 && pick.categories[k].auditRefs.some((r) => r.id === x.id && r.weight > 0)).map((x) => x.id);
            fail.push(`${path} ${formFactor}: ${k} ${s(k)} (${why.join(', ')})`);
        }
    }
}
fail.forEach((f) => console.log('  ✗ ' + f));
console.log(fail.length ? `${fail.length} page(s) under budget` : 'Lighthouse: every page within budget');
process.exit(fail.length ? 1 : 0);

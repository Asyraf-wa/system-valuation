// Print check for the report (F9): what is hidden, kept and coloured on paper, and a PDF of each theme to look at.
// Run through bin/ui-test.sh print. PDFs go to tests/ui/out/ (not committed).
import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';
import { base, openExample } from './pages.mjs';

mkdirSync('out', { recursive: true });
const browser = await chromium.launch();
let problems = 0;
for (const theme of ['light', 'dark']) {
    for (const lang of ['ms', 'en']) {
        const ctx = await browser.newContext();
        await ctx.addInitScript((t) => localStorage.setItem('theme', t), theme);
        const page = await ctx.newPage();
        await openExample(page);
        await page.goto(`${base}/report.php?lang=${lang}`);
        const headOnScreen = await page.locator('.sv-print-head').isVisible();
        await page.emulateMedia({ media: 'print' });
        const r = await page.evaluate(() => {
            const shown = (sel) => [...document.querySelectorAll(sel)].some((el) => getComputedStyle(el).display !== 'none' && el.getClientRects().length > 0);
            const band = document.querySelector('.sv-band-cost');
            return {
                hiddenShown: ['.sidebar', '.topbar', '.page-actions', '.sv-cta', '.sv-help', '.app-footer'].filter(shown),
                printShown: shown('.sv-print-head') && shown('.sv-print-foot'),
                bandColour: band ? getComputedStyle(band).backgroundColor : 'none',
                colourKept: band ? (getComputedStyle(band.closest('.sv-range')).printColorAdjust || getComputedStyle(band.closest('.sv-range')).webkitPrintColorAdjust) : '',
                overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
                bodyBg: getComputedStyle(document.body).backgroundColor,
                textColour: getComputedStyle(document.querySelector('.sv-prose p') || document.body).color,
                trackColour: getComputedStyle(document.querySelector('.sv-range-track')).backgroundColor,
            };
        });
        const issues = [];
        if (headOnScreen) issues.push('print header visible on screen');
        if (r.hiddenShown.length) issues.push(`visible in print: ${r.hiddenShown.join(', ')}`);
        if (!r.printShown) issues.push('print header or footer missing');
        if (r.colourKept !== 'exact' || /rgba?\(0, 0, 0, 0\)/.test(r.bandColour)) issues.push(`chart colour not kept (${r.bandColour}, ${r.colourKept})`);
        if (r.overflow) issues.push('page wider than the paper');
        if (r.bodyBg !== 'rgb(255, 255, 255)') issues.push(`background not white: ${r.bodyBg}`);
        // Text must be dark and the chart track light on paper, in either theme.
        const lum = (c) => { const [r1, g, b1] = c.match(/\d+/g).map(Number); return (0.2126 * r1 + 0.7152 * g + 0.0722 * b1) / 255; };
        if (lum(r.textColour) > 0.4) issues.push(`text too pale: ${r.textColour}`);
        if (!/rgba?\(0, 0, 0, 0\)/.test(r.trackColour) && lum(r.trackColour) < 0.6) issues.push(`chart track too dark: ${r.trackColour}`);
        const file = `out/report-${theme}-${lang}.pdf`;
        await page.pdf({ path: file, format: 'A4', printBackground: false, preferCSSPageSize: true });
        console.log(`${issues.length ? 'FAIL' : 'ok  '} ${theme} ${lang} -> tests/ui/${file}${issues.length ? '\n     ' + issues.join('\n     ') : ''}`);
        problems += issues.length;
        await ctx.close();
    }
}
await browser.close();
console.log(`${problems} problem(s)`);
process.exit(problems ? 1 : 0);

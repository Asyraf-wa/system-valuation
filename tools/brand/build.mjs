/*
  Builds every brand file from three inputs:
    - the wordmark text and colours (arguments, see bin/brand.sh)
    - the mark: the <polyline> in assets/brand/mark.svg (replace that file to change the mark)
    - assets/brand/TitilliumWeb-Bold.ttf (the wordmark font)
  Writes: assets/brand/{mark*,logo*,app-icon*}.svg, og-image.png, assets/img/{favicon.svg, *.png}
*/
import opentype from 'opentype.js';
import { chromium } from 'playwright';
import { readFileSync, writeFileSync } from 'fs';

const [, , wordmark, green, deep, tagline, subline, label = wordmark] = process.argv;
const root = '/project';
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const brand = `${root}/assets/brand`;
const img = `${root}/assets/img`;
const INK = '#151219', PAPER = '#EFEBF3', TEXT_LIGHT = '#1E1B20';

// The mark: viewBox + polyline + stroke width, taken from the current mark.svg.
const markSrc = readFileSync(`${brand}/mark.svg`, 'utf8');
const VB = markSrc.match(/viewBox="([^"]+)"/)[1];
const POLY = markSrc.match(/points="([^"]+)"/)[1];
const SW = (markSrc.match(/stroke-width="([^"]+)"/) || [, '190'])[1];
const [, , vbW, vbH] = VB.split(/\s+/).map(Number);
const mark = (color, attrs = '') => `<svg${attrs} viewBox="${VB}" fill="none" stroke="${color}" stroke-width="${SW}" stroke-linejoin="miter" stroke-linecap="butt"><polyline points="${POLY}"/></svg>`;
const xml = '<?xml version="1.0" encoding="UTF-8"?>\n';
const ns = (s) => s.replace('<svg', '<svg xmlns="http://www.w3.org/2000/svg"');

// Wordmark as outlines (looks the same without the font installed).
const font = opentype.loadSync(`${brand}/TitilliumWeb-Bold.ttf`);
const path = font.getPath(wordmark, 0, 0, 100);
const bb = path.getBoundingBox();
const capH = (font.tables.os2.sCapHeight || 0.68 * font.unitsPerEm) / font.unitsPerEm * 100;
const mh = Math.round(capH * 1.4 * 10) / 10;              // mark height = 1.4 × cap height
const mw = Math.round(mh * vbW / vbH * 10) / 10;
const gap = 33;                                           // ⅓ of the wordmark size
const tx = mw + gap - bb.x1, ty = (mh - capH) / 2 + capH;
const W = Math.round((mw + gap + bb.x2 - bb.x1) * 10) / 10;
const lockup = (mc, tc) => xml + `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${mh}" role="img" aria-label="${esc(label)}"><title>${esc(label)}</title>`
    + mark(mc, ` x="0" y="0" width="${mw}" height="${mh}"`) + `<path transform="translate(${tx.toFixed(1)} ${ty.toFixed(1)})" fill="${tc}" d="${path.toPathData(2)}"/></svg>\n`;
const tileIcon = (bg, fg) => xml + `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="7" fill="${bg}"/>`
    + mark(fg, ` x="5" y="${((32 - 22 * vbH / vbW) / 2).toFixed(2)}" width="22" height="${(22 * vbH / vbW).toFixed(2)}"`) + '</svg>\n';

const files = {
    'mark.svg': xml + ns(mark(green)) + '\n',
    'mark-on-light.svg': xml + ns(mark(deep)) + '\n',
    'mark-white.svg': xml + ns(mark('#FFFFFF')) + '\n',
    'mark-black.svg': xml + ns(mark(INK)) + '\n',
    'logo-on-dark.svg': lockup(green, PAPER),
    'logo-on-light.svg': lockup(deep, TEXT_LIGHT),
    'logo-white.svg': lockup('#FFFFFF', '#FFFFFF'),
    'app-icon.svg': tileIcon(deep, '#FFFFFF'),
    'app-icon-dark.svg': tileIcon(INK, green),
};
for (const [name, svg] of Object.entries(files)) writeFileSync(`${brand}/${name}`, svg);
writeFileSync(`${img}/favicon.svg`, files['app-icon.svg']);

// PNG icons and the 1200×630 link preview, rendered in Chromium.
const browser = await chromium.launch();
const shot = async (html, w, h, out) => {
    const p = await browser.newPage({ viewport: { width: w, height: h } });
    await p.setContent(`<html><body style="margin:0;background:transparent">${html}</body></html>`);
    await p.screenshot({ path: out, omitBackground: true });
    await p.close();
};
const white = mark('#fff');
for (const [s, name] of [[32, 'icon-32.png'], [192, 'icon-192.png'], [512, 'icon-512.png']]) {
    await shot(`<div style="width:${s}px;height:${s}px">${files['app-icon.svg'].replace(xml, '').replace('<svg ', `<svg width="${s}" height="${s}" `)}</div>`, s, s, `${img}/${name}`);
}
await shot(`<div style="width:180px;height:180px;background:${deep};display:grid;place-items:center"><div style="width:112px">${white}</div></div>`, 180, 180, `${img}/apple-touch-icon.png`);
await shot(`<div style="width:512px;height:512px;background:${deep};display:grid;place-items:center"><div style="width:280px">${white}</div></div>`, 512, 512, `${img}/icon-maskable-512.png`);
const inter = readFileSync(`${root}/assets/fonts/inter-latin.woff2`).toString('base64');
const hex = (c, a) => c + Math.round(a * 255).toString(16).padStart(2, '0');
await shot(`<style>@font-face{font-family:Inter;src:url(data:font/woff2;base64,${inter})}</style>
<div style="width:1200px;height:630px;box-sizing:border-box;padding:88px 96px;display:flex;flex-direction:column;justify-content:space-between;font-family:Inter;color:${PAPER};
background:radial-gradient(circle at 15% 10%,${hex(green, 0.28)},transparent 55%),radial-gradient(circle at 90% 100%,${hex(deep, 0.45)},transparent 50%),${INK}">
<div style="width:${Math.min(560, W * 0.62)}px">${files['logo-on-dark.svg'].replace(xml, '')}</div>
<div><div style="font-size:56px;font-weight:700;letter-spacing:-0.03em;line-height:1.1;max-width:900px">${esc(tagline)}</div>
<div style="margin-top:20px;font-size:26px;color:#aba3b4">${esc(subline)}</div></div></div>`, 1200, 630, `${brand}/og-image.png`);
await browser.close();
console.log(`Built ${Object.keys(files).length} SVGs, 5 PNG icons and og-image.png for "${wordmark}"`);

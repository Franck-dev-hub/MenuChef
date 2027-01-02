// Turns tools/section-pictures/*.svg into the landing's pictures, see "castor landing:pictures".
import { mkdir, readFile, readdir } from 'node:fs/promises';
import { chromium } from '@playwright/test';

const sources = 'tools/section-pictures';
const folder = 'public/images/landing';
// The drawings are in the light colours. A colour missing here stays the same in the dark picture.
const DARK = {
  '#1b2230': '#e3e8ec',
  '#566070': '#93a1ae',
  '#7d8796': '#6b7a88',
  '#dde1e6': '#34404c',
  '#ffffff': '#1c232b',
  '#1f6b55': '#4fb892',
};

const faces = await Promise.all(
  (await readdir('public/fonts')).map(async (file) => {
    const family = file.replace(/-.*/, '').replace(/([a-z])([A-Z])/g, '$1 $2');
    const data = (await readFile(`public/fonts/${file}`)).toString('base64');

    return `@font-face { font-family: '${family}'; font-weight: 100 900; font-stretch: 62% 125%; src: url(data:font/woff2;base64,${data}) }`;
  }),
);

await mkdir(folder, { recursive: true });
const browser = await chromium.launch();
const page = await browser.newPage({ deviceScaleFactor: 3 });
for (const file of (await readdir(sources)).filter((name) => name.endsWith('.svg'))) {
  const light = (await readFile(`${sources}/${file}`, 'utf8')).replace(/<\?xml.*?\?>/, '');
  const dark = light.replace(/#[0-9a-f]{6}\b/gi, (colour) => DARK[colour.toLowerCase()] ?? colour);
  for (const [theme, drawing] of Object.entries({ light, dark })) {
    await page.setContent(`<style>
      ${faces.join('\n')}
      body { margin: 0 }
      svg { display: block; width: 240px; height: 144px }
    </style>${drawing}`);
    await page.evaluate(() => document.fonts.ready);
    await page
      .locator('svg')
      .first()
      .screenshot({
        path: `${folder}/${file.replace('.svg', '')}-${theme}.png`,
        omitBackground: true,
        scale: 'device',
      });
  }
}
await browser.close();

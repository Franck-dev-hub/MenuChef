import AxeBuilder from '@axe-core/playwright';
import { expect, Page, test } from '@playwright/test';

// What RGAA a machine can check: axe's WCAG 2.2 AA rules, reflow (1.4.10) and text spacing (1.4.12).
const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const TEXT_SPACING = `* { line-height: 1.5 !important; letter-spacing: 0.12em !important;
  word-spacing: 0.16em !important; } p { margin-bottom: 2em !important; }`;
// The dev account of the auth option, loaded by "castor setup".
const ACCOUNT = { login: 'user', password: 'tabula-dev-password' };
const SIGN_IN = ['/login', '/register', '/forgot-password', '/verify-email', '/external-login', '/link-login'];

// From the page, not page.request: only Chrome maps the dev host to the caddy service.
async function call(
  page: Page,
  path: string,
  body?: object,
): Promise<{ status: number; text: string }> {
  if (page.url() === 'about:blank') {
    await page.goto('/robots.txt');
  }

  return page.evaluate(
    async ([path, body]) => {
      const init = body
        ? {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
          }
        : {};
      const response = await fetch(path as string, init);

      return { status: response.status, text: await response.text() };
    },
    [path, body] as const,
  );
}

// The pages a visitor reaches: those of the sitemap on this host, and the way in of the auth option.
async function publicPages(page: Page): Promise<string[]> {
  const sitemap = (await call(page, '/sitemap.xml')).text;
  const signIn = (await call(page, '/api/auth/me')).status === 404 ? [] : SIGN_IN;

  const paths = [...sitemap.matchAll(/<loc>([^<]+)<\/loc>/g)].map(([, url]) => new URL(url).pathname);
  // One language: the others show the same pages, and all of them took minutes in the CI.
  const language = paths[0].split('/')[1];

  return [...paths.filter((path) => path.split('/')[1] === language), ...signIn];
}

async function open(page: Page, path: string): Promise<void> {
  await page.goto(path);
  await expect(page.locator('main h1').first()).toBeVisible();
  // The account's texts and devices load after the title: before them, its buttons have no name.
  await page.waitForLoadState('networkidle');
}

async function violations(page: Page): Promise<string[]> {
  // A colour halfway through its transition fails the contrast rule for no reason.
  await page.waitForFunction(() =>
    document.getAnimations().every((animation) => animation.playState !== 'running'),
  );
  // The page in view with room to spare, as it grows while it loads: a button halfway under the
  // phone's tab bar would count as too small.
  const size = page.viewportSize();
  if (size) {
    const height = await page.evaluate(() => document.documentElement.scrollHeight);
    await page.setViewportSize({ width: size.width, height: height + 1000 });
  }
  const { violations } = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  if (size) {
    await page.setViewportSize(size);
  }

  return violations.map(
    ({ id, nodes }) =>
      `${page.url()} ${id}: ${nodes.map((node) => node.target.join(' ')).join(', ')}`,
  );
}

function overflows(page: Page): Promise<boolean> {
  return page.evaluate(
    () => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
  );
}

// Every folded section open, so axe reads what they hold.
async function unfold(page: Page): Promise<void> {
  for (const toggle of await page.locator('main [aria-expanded="false"]').all()) {
    await toggle.click();
  }
}

for (const scheme of ['light', 'dark'] as const) {
  const tag = scheme === 'light' ? '@main' : [];
  test(`the public pages pass the WCAG rules in the ${scheme} theme`, { tag }, async ({ page }) => {
    // Every public page in one test: the default 30 seconds are just short of it.
    test.slow();
    await page.emulateMedia({ colorScheme: scheme });
    const failures: string[] = [];
    for (const path of await publicPages(page)) {
      await open(page, path);
      failures.push(...(await violations(page)));
    }
    expect(failures).toEqual([]);
  });
}

test('no public page scrolls sideways on a wide screen', async ({ page }) => {
  await page.setViewportSize({ width: 1280, height: 800 });
  const failures: string[] = [];
  for (const path of await publicPages(page)) {
    await open(page, path);
    if (await overflows(page)) {
      failures.push(path);
    }
  }
  expect(failures).toEqual([]);
});

test('the public pages reflow at 320px, with wider text spacing too', async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 640 });
  const failures: string[] = [];
  for (const path of await publicPages(page)) {
    await open(page, path);
    if (await overflows(page)) {
      failures.push(`${path} scrolls sideways`);
    }
    await page.addStyleTag({ content: TEXT_SPACING });
    if (await overflows(page)) {
      failures.push(`${path} scrolls sideways with wider text spacing`);
    }
  }
  expect(failures).toEqual([]);
});

test('the skip link of a visitor page moves the focus past its header', async ({ page }) => {
  for (const path of (await publicPages(page)).filter((path) => !/about|legal/.test(path))) {
    await open(page, path);
    if ((await page.locator('app-site-header').count()) === 0) {
      continue;
    }
    await page.keyboard.press('Tab');
    await expect(page.locator(':focus')).toHaveAttribute('href', '#main');
    await page.keyboard.press('Enter');
    await expect(page.locator('main h1')).toBeFocused();
  }
});

test.describe('signed in', () => {
  test.beforeEach(async ({ page }) => {
    let status = 0;
    // The tests log in at the same time, past the login limit: the first to succeed resets it.
    await expect(async () => {
      status = (await call(page, '/api/auth/login', ACCOUNT)).status;
      expect(status).not.toBe(429);
    }).toPass({ timeout: 10_000 });
    test.skip(status === 404, 'Without the auth option');
    expect(status).toBe(200);
  });

  test('the settings pass the WCAG rules and reflow', async ({ page }) => {
    for (const scheme of ['light', 'dark'] as const) {
      await page.emulateMedia({ colorScheme: scheme });
      await open(page, '/settings');
      await unfold(page);
      expect(await violations(page)).toEqual([]);
    }
    await page.setViewportSize({ width: 320, height: 640 });
    await page.addStyleTag({ content: TEXT_SPACING });
    expect(await overflows(page)).toBe(false);
  });

  test('the skip link moves the focus to the page', async ({ page }) => {
    await open(page, '/settings');
    await page.keyboard.press('Tab');
    await expect(page.locator(':focus')).toHaveAttribute('href', '#main');
    await page.keyboard.press('Enter');
    await expect(page.locator('main')).toBeFocused();
  });

  test('a dialog holds the focus, then gives it back', async ({ page }) => {
    await open(page, '/settings');
    const opener = page.locator('app-password-change .settings-section__row button');
    await opener.click();
    const dialog = page.locator('dialog[open]');
    await expect(dialog).toBeVisible();
    for (let step = 0; step < 8; step++) {
      await page.keyboard.press('Tab');
      expect(
        await page.evaluate(() => document.activeElement?.closest('dialog[open]') !== null),
      ).toBe(true);
    }
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(opener).toBeFocused();
  });
});

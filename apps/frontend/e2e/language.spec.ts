import { expect, test } from '@playwright/test';

const LANGUAGE_URL = /\/[a-z]{2}(-[A-Z]{2})?$/;

test('switches the language from the landing menu without a reload', { tag: '@main' }, async ({ page }) => {
  await page.goto('/');
  await expect(page).toHaveURL(LANGUAGE_URL);
  const before = new URL(page.url()).pathname.split('/')[1];
  await page.getByRole('button', { name: /language|langue/i }).click();
  const choices = page.getByRole('list', { name: /language|langue/i }).getByRole('button');
  await expect(choices.first()).toBeVisible();
  test.skip((await choices.count()) < 2, 'One language only');

  await page.evaluate(() => ((window as unknown as { marker: boolean }).marker = true));
  await choices.and(page.locator(':not([aria-current])')).first().click();

  await expect(page).not.toHaveURL(new RegExp(`/${before}$`));
  const after = new URL(page.url()).pathname.split('/')[1];
  await expect(page).toHaveURL(new RegExp(`/${after}$`));
  await expect(page.locator('html')).toHaveAttribute('lang', after);
  expect(await page.evaluate(() => (window as unknown as { marker?: boolean }).marker)).toBe(true);
});

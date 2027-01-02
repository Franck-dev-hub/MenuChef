import { expect, test } from '@playwright/test';

// The loop of the app: a recipe, the week, the shopping list, the fridge. It cleans up after itself.
test('a recipe of the week fills the shopping list, and a purchase fills the fridge', async ({
  page,
}, testInfo) => {
  const name = `Soupe test ${testInfo.project.name} ${Date.now()}`;
  const ingredient = `Panais ${testInfo.project.name} ${Date.now()}`;
  const shot = (step: string) =>
    page.screenshot({ path: testInfo.outputPath(`${step}.png`), scale: 'device' });

  await page.goto('/fr/login');
  await page.getByLabel('Identifiant').fill('user');
  await page.getByLabel('Mot de passe').fill('tabula-dev-password');
  await page.getByRole('button', { name: 'Se connecter' }).click();
  await page.waitForURL((url) => !url.pathname.endsWith('/login'));
  await page.goto('/fr/recipes');
  await expect(page.getByRole('heading', { level: 1, name: 'Recettes' })).toBeVisible();
  await shot('1-recipes');

  await page.getByRole('link', { name: 'Nouvelle recette' }).click();
  await page.getByRole('textbox', { name: 'Nom', exact: true }).fill(name);
  await page.getByLabel('Ingrédient 1', { exact: true }).fill(ingredient);
  await page.getByLabel('Quantité 1', { exact: true }).fill('300');
  await page.getByLabel('Étape 1', { exact: true }).fill('Cuire 20 minutes.');
  await shot('2-edit');
  await page.getByRole('button', { name: 'Enregistrer' }).click();

  await expect(page.getByRole('heading', { level: 1, name })).toBeVisible();
  await page.getByRole('button', { name: 'Une portion de plus' }).click();
  await page.getByRole('button', { name: 'Une portion de plus' }).click();
  await expect(page.getByText('450 g')).toBeVisible();
  await shot('3-recipe');
  await page.getByRole('button', { name: 'Ajouter à la semaine' }).click();
  await expect(page.getByText('Ajoutée à la semaine pour 6 portions.')).toBeVisible();

  await page.goto('/fr/week');
  await expect(page.getByRole('link', { name })).toBeVisible();
  await shot('4-week');

  await page.goto('/fr/shopping');
  const line = page.getByRole('main').getByRole('listitem').filter({ hasText: ingredient });
  await expect(line).toContainText('450 g');
  await shot('5-shopping');
  await line.getByRole('button', { name: `Acheté : ${ingredient}` }).click();
  await expect(line).toHaveCount(0);

  await page.goto('/fr/fridge');
  const stored = page.getByRole('main').getByRole('listitem').filter({ hasText: ingredient });
  await expect(stored).toContainText('450 g');
  await shot('6-fridge');

  await stored.getByRole('button', { name: `Retirer ${ingredient}` }).click();
  await expect(stored).toHaveCount(0);
  await page.goto('/fr/recipes');
  await page.getByRole('link', { name }).click();
  await page.getByRole('button', { name: 'Supprimer' }).click();
  await page.getByRole('button', { name: 'Confirmer la suppression' }).click();
  await expect(page.getByRole('heading', { level: 1, name: 'Recettes' })).toBeVisible();
});

import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';
import { ADMIN, ASSOCIADO } from './playwright.config.js';

// As contas de demonstração ficam em um lugar só: o Seeder.
const seeder = readFileSync(new URL('../../src/Kernel/Database/Seeder.php', import.meta.url), 'utf8');
const constante = (nome) => seeder.match(new RegExp(`const ${nome} = '([^']+)'`))[1];

for (const [conta, arquivo] of [['ADMIN', ADMIN], ['PORTAL', ASSOCIADO]]) {
    test(`entrar como ${conta}`, async ({ page }) => {
        await page.goto('/entrar');
        await page.getByLabel('E-mail', { exact: true }).fill(constante(`${conta}_EMAIL`));
        await page.getByLabel('Senha', { exact: true }).fill(constante(`${conta}_SENHA`));
        await page.getByRole('button', { name: 'Entrar', exact: true }).click();
        await expect(page).not.toHaveURL(/entrar/);
        await page.context().storageState({ path: arquivo });
    });
}

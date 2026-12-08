import { readFileSync, writeFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';
import { ADMIN, ASSOCIADO, CONVITE } from './playwright.config.js';

// As contas de demonstração ficam em um lugar só.
const contas = readFileSync(new URL('../../src/Modules/Identidade/Infrastructure/ContasDeDemonstracao.php', import.meta.url), 'utf8');
const constante = (nome) => contas.match(new RegExp(`const string ${nome} = '([^']+)'`))[1];

for (const [conta, arquivo] of [['ADMIN', ADMIN], ['PORTAL', ASSOCIADO]]) {
    test(`entrar como ${conta}`, async ({ page }) => {
        await page.goto('/entrar');
        await page.getByLabel('E-mail', { exact: true }).fill(constante(`${conta}_EMAIL`));
        await page.getByLabel('Senha', { exact: true }).fill(constante(`${conta}_SENHA`));
        await page.getByRole('button', { name: 'Entrar', exact: true }).click();
        await expect(page).not.toHaveURL(/entrar/);
        await page.context().storageState({ path: arquivo });

        if (arquivo === ADMIN) {
            await page.goto('/gestao/eventos/1');
            await page.getByRole('button', { name: 'Gerar link de convidados' }).click();
            writeFileSync(CONVITE, await page.locator('.endereco a').getAttribute('href'));
        }
    });
}

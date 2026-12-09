import { expect, test } from '@playwright/test';
import { medir, medirLetraDobrada, medirPadrao } from './medidas.js';
import { CONTAS, TELAS } from './telas.js';

for (const tela of TELAS) {
    test.describe(tela.nome, () => {
        test.use({ storageState: CONTAS[tela.quem] });

        test('abre sem erro', async ({ page }, info) => {
            const erros = [];
            page.on('pageerror', (e) => erros.push(e.message));
            // O navegador também anota como erro a própria recusa (401, 404) que a tela explica.
            page.on('console', (m) => m.type() === 'error' && !(tela.status && /status of 4/.test(m.text())) && erros.push(m.text()));

            const resposta = await page.goto(tela.endereco);
            expect(resposta.status()).toBe(tela.status || 200);
            expect(erros).toEqual([]);

            // Por último: para fotografar, o Playwright põe um estilo na página, e a nossa política o recusa.
            await page.screenshot({ path: `telas/${info.project.name}/${tela.nome}.png`, fullPage: true });
        });

        test('segue o design system', async ({ page }) => {
            await page.goto(tela.endereco);
            expect(await page.evaluate(medirPadrao)).toEqual([]);
        });

        test('segue as regras do celular', async ({ page }, info) => {
            await page.goto(tela.endereco);

            expect(await page.evaluate(medir)).toEqual([]);
            await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);

            // Todo campo de senha tem o próprio botão de mostrar.
            const senhas = await page.locator('input[type=password]').count();
            await expect(page.getByRole('button', { name: /^Mostrar: / })).toHaveCount(senhas);

            // Letra no dobro do tamanho, sem rolar para o lado. No computador, ampliar é dar zoom, e
            // o zoom já leva ao desenho do celular.
            if (info.project.name !== 'computador') {
                expect(await page.evaluate(medirLetraDobrada)).toEqual([]);
            }
        });
    });
}

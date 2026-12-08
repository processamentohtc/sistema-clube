import { expect, test } from '@playwright/test';
import { medir, medirPadrao } from './medidas.js';
import { ADMIN, ASSOCIADO } from './playwright.config.js';

const VISITANTE = { cookies: [], origins: [] };

/**
 * Tela nova entra aqui.
 * "longa": ainda sem páginas, não cabe em uma foto; fotografa só o começo.
 */
const TELAS = [
    { nome: 'design-system', endereco: '/design-system', quem: VISITANTE },
    { nome: 'entrar', endereco: '/entrar', quem: VISITANTE },
    { nome: 'privacidade', endereco: '/privacidade', quem: VISITANTE },
    { nome: 'eventos-publicos', endereco: '/eventos', quem: VISITANTE },
    { nome: 'evento-publico', endereco: '/eventos/1', quem: VISITANTE },

    { nome: 'conta-associado', endereco: '/conta', quem: ASSOCIADO },
    { nome: 'portal', endereco: '/portal', quem: ASSOCIADO },
    { nome: 'portal-eventos', endereco: '/portal/eventos', quem: ASSOCIADO },
    { nome: 'portal-inscricoes', endereco: '/portal/inscricoes', quem: ASSOCIADO },

    { nome: 'conta-equipe', endereco: '/conta', quem: ADMIN },
    { nome: 'associados', endereco: '/associados', quem: ADMIN },
    { nome: 'associado', endereco: '/associados/1', quem: ADMIN },
    { nome: 'associado-novo', endereco: '/associados/novo', quem: ADMIN },
    { nome: 'associado-editar', endereco: '/associados/1/editar', quem: ADMIN },
    { nome: 'gestao-eventos', endereco: '/gestao/eventos', quem: ADMIN },
    { nome: 'gestao-evento', endereco: '/gestao/eventos/1', quem: ADMIN },
    { nome: 'gestao-evento-novo', endereco: '/gestao/eventos/novo', quem: ADMIN },
    { nome: 'gestao-inscritos', endereco: '/gestao/eventos/1/inscricoes', quem: ADMIN },
    { nome: 'gestao-pagamentos', endereco: '/gestao/eventos/1/pagamentos', quem: ADMIN },
    { nome: 'auditoria', endereco: '/auditoria', quem: ADMIN, longa: true },
];

for (const tela of TELAS) {
    test.describe(tela.nome, () => {
        test.use({ storageState: tela.quem });

        test('abre sem erro', async ({ page }, info) => {
            const erros = [];
            page.on('pageerror', (e) => erros.push(e.message));
            page.on('console', (m) => m.type() === 'error' && erros.push(m.text()));

            const resposta = await page.goto(tela.endereco);
            expect(resposta.status()).toBe(200);
            expect(erros).toEqual([]);

            // Por último: para fotografar, o Playwright põe um estilo na página, e a nossa política o recusa.
            await page.screenshot({ path: `telas/${info.project.name}/${tela.nome}.png`, fullPage: !tela.longa });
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
                await page.evaluate(() => { document.documentElement.style.fontSize = '200%'; });
                expect((await page.evaluate(medir)).filter((p) => p.includes('rola para o lado'))).toEqual([]);
            }
        });
    });
}

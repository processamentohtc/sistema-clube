import { expect, test } from '@playwright/test';
import { medir } from './medidas.js';
import { ADMIN, ASSOCIADO } from './playwright.config.js';

const VISITANTE = { cookies: [], origins: [] };

/**
 * Tela nova entra aqui. "pendente" é a etapa que vai convertê-la: até lá ela só precisa
 * abrir sem erro. Ao converter, apague o "pendente"; nunca acrescente um.
 * "longa": ainda sem páginas, não cabe em uma foto; fotografa só o começo.
 */
const TELAS = [
    { nome: 'entrar', endereco: '/entrar', quem: VISITANTE },
    { nome: 'privacidade', endereco: '/privacidade', quem: VISITANTE, pendente: 'E5.2' },
    { nome: 'eventos-publicos', endereco: '/eventos', quem: VISITANTE, pendente: 'E5.2' },
    { nome: 'evento-publico', endereco: '/eventos/1', quem: VISITANTE, pendente: 'E5.2' },

    { nome: 'conta-associado', endereco: '/conta', quem: ASSOCIADO },
    { nome: 'portal', endereco: '/portal', quem: ASSOCIADO, pendente: 'E5.2' },
    { nome: 'portal-eventos', endereco: '/portal/eventos', quem: ASSOCIADO, pendente: 'E5.2' },
    { nome: 'portal-inscricoes', endereco: '/portal/inscricoes', quem: ASSOCIADO, pendente: 'E5.2' },

    { nome: 'conta-equipe', endereco: '/conta', quem: ADMIN },
    { nome: 'associados', endereco: '/associados', quem: ADMIN },
    { nome: 'associado', endereco: '/associados/1', quem: ADMIN, pendente: 'E5.3' },
    { nome: 'associado-novo', endereco: '/associados/novo', quem: ADMIN, pendente: 'E5.3' },
    { nome: 'gestao-eventos', endereco: '/gestao/eventos', quem: ADMIN, pendente: 'E5.3' },
    { nome: 'gestao-evento', endereco: '/gestao/eventos/1', quem: ADMIN, pendente: 'E5.3' },
    { nome: 'gestao-evento-novo', endereco: '/gestao/eventos/novo', quem: ADMIN, pendente: 'E5.3' },
    { nome: 'gestao-inscritos', endereco: '/gestao/eventos/1/inscricoes', quem: ADMIN, pendente: 'E5.3' },
    { nome: 'gestao-pagamentos', endereco: '/gestao/eventos/1/pagamentos', quem: ADMIN, pendente: 'E5.3' },
    { nome: 'auditoria', endereco: '/auditoria', quem: ADMIN, pendente: 'E5.4', longa: true },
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
            await page.screenshot({ path: `telas/${info.project.name}/${tela.nome}.png`, fullPage: !tela.longa });
            expect(erros).toEqual([]);
        });

        test('segue as regras do celular', async ({ page }, info) => {
            test.skip(!!tela.pendente, `será convertida na ${tela.pendente}`);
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

import { expect, test } from '@playwright/test';
import { ADMIN, ASSOCIADO } from './playwright.config.js';

const noComputador = (info) => info.project.name === 'computador';

test.describe('senha', () => {
    test('o botão mostra, oculta e não tira o foco do campo', async ({ page }) => {
        await page.goto('/entrar');
        const senha = page.getByLabel('Senha', { exact: true });
        await senha.fill('segredo de teste');
        await expect(senha).toHaveAttribute('type', 'password');

        await page.getByRole('button', { name: 'Mostrar: Senha' }).click();
        await expect(senha).toHaveAttribute('type', 'text');
        await expect(senha).toBeFocused(); // sem foco, o teclado do iPhone fecharia
        await expect(senha).toHaveValue('segredo de teste');

        await page.getByRole('button', { name: 'Ocultar: Senha' }).click();
        await expect(senha).toHaveAttribute('type', 'password');
    });

    test('é enviada como senha, mesmo se estava visível', async ({ page }) => {
        await page.goto('/entrar');
        await page.getByLabel('E-mail', { exact: true }).fill('ninguem@clube.test');
        await page.getByLabel('Senha', { exact: true }).fill('segredo de teste');
        await page.getByRole('button', { name: 'Mostrar: Senha' }).click();

        const tipo = await page.evaluate(() => {
            const formulario = document.querySelector('form');
            formulario.addEventListener('submit', (e) => e.preventDefault());
            formulario.requestSubmit();

            return document.querySelector('#senha').type;
        });
        expect(tipo).toBe('password');
    });

    test.describe('sem JavaScript', () => {
        test.use({ javaScriptEnabled: false });

        test('não aparece um botão que não funciona', async ({ page }) => {
            await page.goto('/entrar');
            await expect(page.getByLabel('Senha', { exact: true })).toBeVisible();
            await expect(page.locator('.mostrar-senha')).toHaveCount(0);
        });
    });
});

test.describe('equipe', () => {
    test.use({ storageState: ADMIN });

    test('o menu abre, mostra onde a pessoa está e leva a outra tela', async ({ page }, info) => {
        await page.goto('/associados');
        const menu = page.locator('#menu');
        if (!noComputador(info)) {
            await expect(menu).toBeHidden();
            await page.getByRole('button', { name: 'Menu' }).click();
        }
        await expect(menu.getByRole('link', { name: 'Associados' })).toHaveAttribute('aria-current', 'page');
        await menu.getByRole('link', { name: 'Eventos' }).click();
        await expect(page).toHaveURL(/\/gestao\/eventos$/);
    });

    test('excluir pergunta antes, e Voltar não exclui', async ({ page }) => {
        await page.goto('/gestao/setores/1');
        await page.getByRole('button', { name: 'Excluir setor' }).click();
        const janela = page.getByRole('alertdialog');
        await expect(janela).toContainText('Excluir Secretaria?');
        await expect(janela.getByRole('button', { name: 'Voltar' })).toBeFocused();

        await janela.getByRole('button', { name: 'Voltar' }).click();
        await expect(janela).toHaveCount(0);
        await page.goto('/gestao/setores');
        await expect(page.getByRole('link', { name: 'Secretaria' })).toBeVisible();
    });

    test('o texto da pergunta nunca é interpretado', async ({ page }) => {
        await page.goto('/gestao/setores/1');
        await page.locator('form[data-confirmar]').evaluate((f) => {
            f.dataset.confirmar = `Excluir D'Ávila <img src=x onerror="document.title='invadido'">?`;
        });
        await page.getByRole('button', { name: 'Excluir setor' }).click();
        await expect(page.getByRole('alertdialog')).toContainText(`D'Ávila <img src=x`);
        await expect(page.locator('[role=alertdialog] img')).toHaveCount(0);
    });
});

test.describe('associado', () => {
    test.use({ storageState: ASSOCIADO });

    test('a barra inferior acompanha a tela e sai da frente do teclado', async ({ page }, info) => {
        test.skip(noComputador(info), 'no computador, os destinos ficam no topo');
        await page.goto('/conta');
        const barra = page.locator('.barra-inferior');
        await expect(barra).toBeInViewport({ ratio: 1 });
        await expect(barra.getByRole('link')).toHaveCount(4);

        // O fim da página não fica escondido atrás da barra.
        await page.evaluate(() => window.scrollTo({ top: document.body.scrollHeight, behavior: 'instant' }));
        const fim = page.getByRole('link', { name: 'Política de Privacidade' });
        await expect.poll(async () => {
            const [link, menu] = [await fim.boundingBox(), await barra.boundingBox()];

            return menu.y - (link.y + link.height);
        }).toBeGreaterThanOrEqual(0);

        await page.getByLabel('Nova senha', { exact: true }).focus();
        await expect(barra).toBeHidden();
    });
});

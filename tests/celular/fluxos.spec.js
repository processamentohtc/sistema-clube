import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';
import { medir, medirLetraDobrada, medirPadrao } from './medidas.js';
import { ASSOCIADO, CONVITE } from './playwright.config.js';

/** Os caminhos completos, como a pessoa os percorre. Cada tela do caminho segue as mesmas regras. */
const conferir = async (page, info, nome) => {
    await page.waitForLoadState('load'); // medir antes de o estilo chegar acusaria defeito que não existe
    expect(await page.evaluate(medir)).toEqual([]);
    expect(await page.evaluate(medirPadrao)).toEqual([]);
    if (info.project.name !== 'computador') {
        expect(await page.evaluate(medirLetraDobrada)).toEqual([]);
    }
    await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
    await page.screenshot({ path: `telas/${info.project.name}/fluxo-${nome}.png`, fullPage: true });
};

const tocar = (page, papel, nome) => page.getByRole(papel, { name: nome }).click();

test.describe('associado', () => {
    test.use({ storageState: ASSOCIADO });

    test('se inscreve, paga e cancela', async ({ page }, info) => {
        test.skip(info.project.name !== 'iphone', 'uma conta só: dois aparelhos ao mesmo tempo se atrapalhariam');

        await page.goto('/portal');
        await tocar(page, 'link', /Torneio de Verão/);
        await tocar(page, 'button', 'Inscrever-se');

        await expect(page).toHaveURL(/\/portal\/inscricoes\/\d+$/);
        await expect(page.getByText('Aguardando pagamento')).toBeVisible();
        await conferir(page, info, '1-inscricao-a-pagar');
        const inscricao = page.url();

        await tocar(page, 'button', 'Pagar R$ 50,00');
        await expect(page).toHaveURL(/pagamento-simulado/);
        await conferir(page, info, '2-pagamento');
        await tocar(page, 'button', 'Não aprovar');
        await expect(page.getByRole('alert')).toContainText('não foi aprovado');
        await conferir(page, info, '3-nao-aprovado');

        await tocar(page, 'button', 'Pagar R$ 50,00');
        await tocar(page, 'button', 'Aprovar pagamento');
        await expect(page).toHaveURL(inscricao);
        await expect(page.getByText('Confirmada', { exact: true })).toBeVisible();
        await conferir(page, info, '4-confirmada');

        await page.goto('/portal');
        await conferir(page, info, '5-inicio');

        await page.goto(inscricao);
        await tocar(page, 'button', 'Cancelar inscrição');
        await page.getByRole('alertdialog').getByRole('button', { name: 'Cancelar inscrição' }).click();
        await expect(page.getByText('Esta inscrição foi cancelada.')).toBeVisible();

        await tocar(page, 'link', 'Minhas inscrições');
        await expect(page.getByRole('heading', { name: 'Anteriores e canceladas' })).toBeVisible();
        await conferir(page, info, '6-minhas-inscricoes');
    });
});

test('convidado se inscreve pelo link, paga e guarda o comprovante', async ({ page }, info) => {
    await page.goto(readFileSync(CONVITE, 'utf8'));
    await conferir(page, info, 'convite');

    await page.getByLabel('Nome completo').fill(`Convidado ${info.project.name}`);
    await page.getByRole('checkbox').check();
    await tocar(page, 'button', 'Confirmar inscrição');

    await expect(page).toHaveURL(/\/inscricao\/ins_/);
    await conferir(page, info, 'comprovante');
    await tocar(page, 'button', 'Pagar R$ 80,00');
    await tocar(page, 'button', 'Aprovar pagamento');
    await expect(page.getByRole('heading', { name: 'Inscrição confirmada' })).toBeVisible();
    await conferir(page, info, 'comprovante-confirmado');
});

test('sem ter entrado, a pessoa entra e cai na tela que queria', async ({ page }, info) => {
    await page.goto('/portal/eventos/1');
    await tocar(page, 'link', 'Entrar');
    await expect(page.locator('input[name=para]')).toHaveValue('/portal/eventos/1');
    await conferir(page, info, 'entrar-com-destino');
});

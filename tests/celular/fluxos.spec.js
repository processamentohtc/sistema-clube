import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';
import { medir, medirLetraDobrada, medirPadrao } from './medidas.js';
import { ADMIN, ASSOCIADO, CONVITE } from './playwright.config.js';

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

test.describe('administrador', () => {
    test.use({ storageState: ADMIN });

    test('cria uma conta, envia o link, e a pessoa cria a senha e entra', async ({ page, browser }, info) => {
        const email = `pessoa-${info.project.name}@clube.test`;
        await page.goto('/gestao/usuarios/novo');
        await page.getByLabel('Nome completo').fill(`Pessoa ${info.project.name}`);
        await page.getByLabel('E-mail').fill(email);
        await page.getByLabel('Secretaria').check();
        await tocar(page, 'button', 'Criar conta');
        await expect(page.getByText('Ainda não tem senha')).toBeVisible();
        await conferir(page, info, 'conta-1-nova');

        await tocar(page, 'link', 'Link para criar a senha');
        await tocar(page, 'button', 'Gerar link');
        await expect(page.getByRole('heading', { name: 'Link pronto' })).toBeVisible();
        await conferir(page, info, 'conta-2-link');
        const endereco = await page.locator('.endereco a').getAttribute('href');

        // A pessoa, no aparelho dela.
        const { baseURL, viewport, isMobile, hasTouch, userAgent, deviceScaleFactor } = info.project.use;
        const outro = await browser.newContext({ baseURL, viewport, isMobile, hasTouch, userAgent, deviceScaleFactor, storageState: undefined });
        const dela = await outro.newPage();
        await dela.goto(info.project.use.baseURL + endereco);
        await expect(dela.getByRole('button', { name: 'Mostrar: Senha' })).toBeVisible();
        await conferir(dela, info, 'conta-3-criar-senha');
        await dela.getByLabel('Senha', { exact: true }).fill('saque e voleio');
        await dela.getByLabel('Repita a senha', { exact: true }).fill('saque e voleio');
        await tocar(dela, 'button', 'Criar senha');
        await expect(dela.getByRole('heading', { name: 'Senha criada' })).toBeVisible();

        await tocar(dela, 'link', 'Entrar');
        await dela.getByLabel('E-mail', { exact: true }).fill(email);
        await dela.getByLabel('Senha', { exact: true }).fill('saque e voleio');
        await dela.getByRole('button', { name: 'Entrar', exact: true }).click();
        await expect(dela).toHaveURL(/\/associados$/);
        await outro.close();
    });
});

test.describe('diretoria', () => {
    test.use({ storageState: ADMIN });

    test('vê na auditoria o que mudou em um registro', async ({ page }, info) => {
        const nome = `Setor ${info.project.name}`;
        await page.goto('/gestao/setores/novo');
        await page.getByLabel('Nome').fill(nome);
        await tocar(page, 'button', 'Salvar');
        await tocar(page, 'link', nome);
        await page.getByLabel('Nome').fill(`${nome} reformado`);
        await tocar(page, 'button', 'Salvar');
        await tocar(page, 'link', `${nome} reformado`);

        await tocar(page, 'link', 'Ver o histórico');
        await expect(page.getByRole('heading', { name: 'Histórico' })).toBeVisible();
        await tocar(page, 'link', /foi alterado/);
        await expect(page.getByRole('heading', { name: 'O que mudou' })).toBeVisible();
        await expect(page.getByRole('cell', { name: `${nome} reformado` })).toBeVisible();
        await conferir(page, info, 'auditoria-antes-e-depois');
    });
});

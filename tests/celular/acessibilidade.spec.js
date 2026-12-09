import { expect, test } from '@playwright/test';
import { andarComTeclado, barreiras, medirBordas, medirEspacado } from './acessibilidade.js';
import { ADMIN } from './playwright.config.js';
import { CONTAS, TELAS } from './telas.js';

// No Safari, Tab só passa por links se a pessoa ligar isso nos Ajustes: o teclado é conferido no Chrome.
const comTeclado = (info) => ['android', 'computador'].includes(info.project.name);

for (const tela of TELAS) {
    test.describe(tela.nome, () => {
        test.use({ storageState: CONTAS[tela.quem] });

        test('não tem barreiras conhecidas', async ({ page }) => {
            await page.goto(tela.endereco);
            expect(await barreiras(page)).toEqual([]);
            expect(await page.evaluate(medirBordas)).toEqual([]);
            expect(await page.evaluate(medirEspacado)).toEqual([]);
            await expect(page).toHaveTitle(/^.+ · Harmonia Tênis Clube$|^Harmonia Tênis Clube$/); // é a primeira coisa que o leitor de tela diz
        });

        test('funciona só com o teclado', async ({ page }, info) => {
            test.skip(!comTeclado(info), 'conferido no Chrome');
            await page.goto(tela.endereco);
            expect(await andarComTeclado(page)).toEqual([]);
        });
    });
}

test('"Pular para o conteúdo" é a primeira parada e pula o menu', async ({ page }, info) => {
    test.skip(!comTeclado(info), 'conferido no Chrome');
    await page.goto('/eventos');
    await page.keyboard.press('Tab');
    const pular = page.getByRole('link', { name: 'Pular para o conteúdo' });
    await expect(pular).toBeFocused();
    await expect(pular).toBeInViewport();
    await page.keyboard.press('Enter');
    await expect(page.locator('main')).toBeFocused();
});

test('envio recusado leva a pessoa ao motivo', async ({ page }) => {
    await page.goto('/entrar');
    await page.getByLabel('E-mail', { exact: true }).fill(`ninguem-${Math.random()}@clube.test`);
    await page.getByLabel('Senha', { exact: true }).fill('senha errada');
    await page.getByRole('button', { name: 'Entrar', exact: true }).click();

    await expect(page.getByRole('alert')).toBeFocused();
    await expect(page.getByRole('alert')).toBeInViewport();
    await expect(page).toHaveTitle(/^Erro: Entrar/);
    expect(await barreiras(page)).toEqual([]);
});

test.describe('equipe', () => {
    test.use({ storageState: ADMIN });

    test('campo recusado diz o que houve a quem não vê a tela', async ({ page }) => {
        await page.goto('/associados/novo');
        await page.getByLabel('Nome completo').fill('Ana Souza');
        await page.getByLabel('CPF').fill('111.111.111-11');
        await page.getByRole('checkbox').check();
        await page.getByRole('button', { name: 'Cadastrar' }).click();

        await expect(page.getByRole('alert')).toBeFocused();
        const cpf = page.getByLabel('CPF');
        await expect(cpf).toHaveAttribute('aria-invalid', 'true');
        await expect(cpf).toHaveAccessibleDescription(/CPF/);
        await expect(cpf).toHaveAccessibleName('CPF (obrigatório)');
        expect(await barreiras(page)).toEqual([]);
    });

    test('o que deu certo é dito, e não só mostrado', async ({ page }, info) => {
        // Um evento novo tem endereço próprio: os outros aparelhos, com a mesma conta, não abrem a tela dele.
        await page.goto('/gestao/eventos/novo');
        await page.getByLabel('Título').fill(`Rascunho ${info.project.name}`);
        await page.getByLabel('Início').fill('2099-03-10T09:00');
        await page.getByRole('button', { name: 'Criar evento' }).click();
        await expect(page.locator('#voz')).toHaveText('Evento criado.');
    });

    test('o menu abre com Enter ou espaço, fecha com Esc e devolve o foco', async ({ page }, info) => {
        test.skip(info.project.name !== 'android', 'no computador o menu é fixo; o Safari é conferido pelo toque');
        await page.goto('/associados');
        const botao = page.getByRole('button', { name: 'Menu' });
        const menu = page.locator('#menu');
        for (const tecla of ['Enter', ' ']) {
            await botao.focus();
            await page.keyboard.press(tecla);
            await expect(menu).toBeVisible();
            await expect(menu).toHaveRole('dialog');
            await expect.poll(() => menu.evaluate((m) => m.contains(document.activeElement))).toBe(true);
            expect(await barreiras(page)).toEqual([]);
            await page.keyboard.press('Escape');
            await expect(menu).toBeHidden();
            await expect(botao).toBeFocused();
        }
    });

    test('a pergunta prende o foco, fecha com Esc e o devolve', async ({ page }, info) => {
        test.skip(!comTeclado(info), 'conferido no Chrome');
        await page.goto('/gestao/setores/1');
        const excluir = page.getByRole('button', { name: 'Excluir setor' });
        await excluir.focus();
        await page.keyboard.press('Enter');
        const janela = page.getByRole('alertdialog');
        await expect(janela.getByRole('button', { name: 'Voltar' })).toBeFocused();
        await expect(janela).toHaveAccessibleDescription(/Excluir Secretaria/);
        expect(await barreiras(page)).toEqual([]);
        for (let i = 0; i < 5; i++) {
            await page.keyboard.press('Tab');
            // Depois do último botão vem a barra do próprio navegador, nunca a página de trás.
            expect(await janela.evaluate((j) => document.activeElement === document.body || j.contains(document.activeElement))).toBe(true);
        }
        await janela.getByRole('button', { name: 'Voltar' }).focus();
        await page.keyboard.press('Escape');
        await expect(janela).toHaveCount(0);
        await expect(excluir).toBeFocused();
    });

    test('avisa antes de a sessão terminar, e continuar não perde o que foi escrito', async ({ page }) => {
        await page.clock.install();
        await page.goto('/gestao/setores/novo');
        await page.getByLabel('Nome').fill('Escrito devagar');

        await page.clock.fastForward('01:54:00');
        await expect(page.getByRole('alertdialog')).toHaveCount(0);
        await page.clock.fastForward('01:30');
        const janela = page.getByRole('alertdialog');
        await expect(janela).toContainText('sua sessão termina em poucos minutos');
        await page.clock.runFor(1000); // a animação da janela
        await expect(janela.getByRole('button', { name: 'Continuar' })).toBeFocused();

        const renovada = page.waitForResponse('**/sessao');
        await janela.getByRole('button', { name: 'Continuar' }).click();
        await page.clock.runFor(1000);
        expect((await renovada).status()).toBe(200);
        await expect(janela).toHaveCount(0);
        await expect(page.getByLabel('Nome')).toHaveValue('Escrito devagar');

        await page.clock.fastForward('03:00:00'); // saiu para almoçar
        await expect(page.getByText('Sua sessão terminou por falta de uso.')).toBeVisible();
        await expect(page.getByLabel('Nome')).toHaveValue('Escrito devagar');
    });
});

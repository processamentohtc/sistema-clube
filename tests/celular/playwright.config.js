import { defineConfig, devices } from '@playwright/test';

const PORTA = 8099;
export const ADMIN = 'entradas/admin.json';
export const ASSOCIADO = 'entradas/associado.json';
export const CONVITE = 'entradas/convite.txt';

/**
 * Abre o sistema em navegadores de verdade, com o tamanho de cada aparelho (ADR 0014).
 * O WebKit é o motor do Safari: é o mais perto de um iPhone sem ter um. Não substitui o
 * teste em um iPhone real.
 */
export default defineConfig({
    testDir: '.',
    outputDir: 'resultados',
    forbidOnly: !!process.env.CI,
    retries: 0, // teste que só passa na segunda tentativa esconde defeito
    reporter: [['list']],
    use: {
        baseURL: `http://127.0.0.1:${PORTA}`,
        locale: 'pt-BR',
        timezoneId: 'America/Sao_Paulo',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'entrar', testMatch: 'entrar.preparo.js', use: { ...devices['Desktop Chrome'] } },
        { name: 'iphone', use: { ...devices['iPhone 14'] }, dependencies: ['entrar'] },
        { name: 'iphone-pequeno', use: { ...devices['iPhone SE'] }, dependencies: ['entrar'] },
        { name: 'android', use: { ...devices['Pixel 7'] }, dependencies: ['entrar'] },
        { name: 'computador', use: { ...devices['Desktop Chrome'] }, dependencies: ['entrar'] },
    ],
    webServer: {
        command: `php -S 127.0.0.1:${PORTA} -t public public/index.php`,
        cwd: '../..',
        env: { PHP_CLI_SERVER_WORKERS: '4' },
        url: `http://127.0.0.1:${PORTA}/entrar`,
        reuseExistingServer: !!process.env.CI, // no GitHub, o sistema já está no ar, fora da imagem dos navegadores
    },
});

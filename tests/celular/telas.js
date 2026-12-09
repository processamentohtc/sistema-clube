import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { ADMIN, ASSOCIADO } from './playwright.config.js';

export const CONTAS = { visitante: { cookies: [], origins: [] }, associado: ASSOCIADO, equipe: ADMIN };

/**
 * Cada módulo lista as próprias telas em tests/Modules/<Módulo>/telas.json: nome, endereço e
 * quem abre (visitante, associado ou equipe). Tela nova entra lá.
 * As que dependem de um passo anterior (inscrição, pagamento) são conferidas em fluxos.spec.js.
 */
const MODULOS = new URL('../Modules/', import.meta.url);
export const TELAS = [
    { nome: 'sessao-encerrada', endereco: '/portal/eventos', quem: 'visitante', status: 401 },
    { nome: 'nao-encontrada', endereco: '/pagina-que-nao-existe', quem: 'visitante', status: 404 },
    ...readdirSync(MODULOS)
        .map((modulo) => new URL(`${modulo}/telas.json`, MODULOS))
        .filter((arquivo) => existsSync(arquivo))
        .flatMap((arquivo) => JSON.parse(readFileSync(arquivo, 'utf8'))),
];

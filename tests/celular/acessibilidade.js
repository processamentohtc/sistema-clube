import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const AXE = readFileSync(createRequire(import.meta.url).resolve('axe-core/axe.min.js'), 'utf8');

/**
 * O que a axe-core reconhece (WCAG 2.2 A e AA, e boas práticas). Cobre perto de um terço do que
 * importa; o resto está nas outras medidas deste arquivo e em acessibilidade.spec.js.
 *
 * @returns {Promise<string[]>} cada barreira, em uma linha
 */
export async function barreiras(page) {
    await page.evaluate(AXE);
    const { falhas, semMedida } = await page.evaluate(async () => {
        const { violations, incomplete } = await window.axe.run(document, { resultTypes: ['violations', 'incomplete'] });

        return {
            falhas: violations.flatMap((v) => v.nodes.map((n) => `${v.id}: ${n.html.slice(0, 140)} — ${[...n.any, ...n.all, ...n.none].map((c) => c.message).join('; ')}`)),
            semMedida: incomplete.filter((v) => v.id === 'color-contrast').flatMap((v) => v.nodes.map((n) => n.target.join(' '))),
        };
    });

    // Textos que ela não conseguiu medir, por estarem perto de uma barra fixa ou de um desenho: medimos nós.
    return [...falhas, ...await page.evaluate(medirTextos, semMedida)];
}

/** Roda DENTRO da página: contraste de cada texto com o fundo em que está (WCAG 1.4.3). */
function medirTextos(seletores) {
    const cor = (texto) => (texto.match(/[\d.]+/g) || []).map(Number);
    const luz = (c) => c.slice(0, 3).map((v) => v / 255).map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4))
        .reduce((soma, v, i) => soma + v * [0.2126, 0.7152, 0.0722][i], 0);

    return seletores.flatMap((seletor) => {
        const e = document.querySelector(seletor);
        let fundo = [255, 255, 255];
        for (let pai = e; pai; pai = pai.parentElement) {
            const c = cor(getComputedStyle(pai).backgroundColor);
            if (c.length === 3 || c[3] === 1) {
                fundo = c;
                break;
            }
        }
        const s = getComputedStyle(e);
        const [claro, escuro] = [luz(cor(s.color)), luz(fundo)].sort((a, b) => b - a);
        const contraste = (claro + 0.05) / (escuro + 0.05);
        const grande = parseFloat(s.fontSize) >= 24 || (parseFloat(s.fontSize) >= 18.66 && Number(s.fontWeight) >= 700);

        return contraste >= (grande ? 3 : 4.5) ? [] : [`contraste de ${contraste.toFixed(2)}: ${e.outerHTML.slice(0, 140)}`];
    });
}

/** Roda DENTRO da página: bordas de campos e botões se distinguem do fundo (3 para 1; WCAG 1.4.11). */
export function medirBordas() {
    const cor = (texto) => (texto.match(/[\d.]+/g) || []).map(Number);
    const luz = ([r, g, b]) => [r, g, b].map((c) => c / 255).map((c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4))
        .reduce((soma, c, i) => soma + c * [0.2126, 0.7152, 0.0722][i], 0);
    const contraste = (a, b) => {
        const [x, y] = [luz(a), luz(b)].sort((m, n) => n - m);

        return (x + 0.05) / (y + 0.05);
    };
    const fundo = (e) => {
        for (let pai = e; pai; pai = pai.parentElement) {
            const c = cor(getComputedStyle(pai).backgroundColor);
            if (c.length === 3 || c[3] === 1) {
                return c;
            }
        }

        return [255, 255, 255];
    };

    return [...document.querySelectorAll('.form-control, .form-select, .btn:not(.btn-link, .botao-menu), .filtros > a')]
        .filter((e) => e.checkVisibility() && !e.disabled)
        .filter((e) => {
            const s = getComputedStyle(e);
            const deFora = fundo(e.parentElement);

            return Math.max(contraste(cor(s.borderTopColor), deFora), contraste(fundo(e), deFora)) < 3;
        })
        .map((e) => `borda apagada: <${e.localName}> "${(e.name || e.textContent).trim().slice(0, 40)}"`);
}

/** Roda DENTRO da página: com as letras e linhas mais espaçadas, nada some nem empurra a tela (WCAG 1.4.12). */
export function medirEspacado() {
    const mudados = [...document.querySelectorAll('body, body *')];
    for (const e of mudados) {
        e.style.setProperty('line-height', '1.5', 'important');
        e.style.setProperty('letter-spacing', '0.12em', 'important');
        e.style.setProperty('word-spacing', '0.16em', 'important');
    }
    const problemas = [];
    const largura = document.documentElement.clientWidth;
    if (document.documentElement.scrollWidth > largura) {
        problemas.push(`com o texto espaçado, a página rola para o lado: ${document.documentElement.scrollWidth} px em ${largura}`);
    }
    for (const e of document.querySelectorAll('.btn, .situacao, .filtros > a, .destino, .cartao-link, .aviso, h1, h2, label:not(.visually-hidden)')) {
        const corta = getComputedStyle(e).overflow !== 'visible' && (e.scrollHeight > e.clientHeight + 1 || e.scrollWidth > e.clientWidth + 1);
        if (e.checkVisibility() && corta) {
            problemas.push(`texto cortado: <${e.localName}> "${e.textContent.trim().slice(0, 40)}"`);
        }
    }
    for (const e of mudados) {
        ['line-height', 'letter-spacing', 'word-spacing'].forEach((p) => e.style.removeProperty(p));
    }

    return problemas;
}

/**
 * Anda pela página inteira com a tecla Tab, como quem não usa mouse.
 *
 * @returns {Promise<string[]>} o que não foi alcançado, saiu da ordem, ficou escondido ou sem contorno
 */
export async function andarComTeclado(page) {
    const total = await page.evaluate(() => {
        document.documentElement.style.scrollBehavior = 'auto'; // sem animar, para medir no lugar certo
        const alcancaveis = [...document.querySelectorAll('a[href], button, input, select, textarea, summary, [tabindex]')]
            .filter((e) => e.tabIndex >= 0 && !e.disabled && e.type !== 'hidden' && e.checkVisibility({ visibilityProperty: true }));
        alcancaveis.forEach((e, i) => { e.dataset.ordem = i; });

        return alcancaveis.length;
    });

    const problemas = [];
    const ordem = [];
    for (let i = 0; i < total * 8 + 10; i++) { // um campo de data tem várias paradas
        await page.keyboard.press('Tab');
        const aqui = await page.evaluate(() => {
            const e = document.activeElement;
            if (!e || e === document.body || e.dataset.ordem === undefined) {
                return null;
            }
            const s = getComputedStyle(e);
            const caixa = e.getClientRects()[0];
            const [x, y] = [caixa.left + caixa.width / 2, caixa.top + caixa.height / 2];
            const noPonto = document.elementFromPoint(x, y);

            return {
                ordem: Number(e.dataset.ordem),
                nome: `<${e.localName}> "${(e.getAttribute('aria-label') || e.textContent || e.name || '').trim().replace(/\s+/g, ' ').slice(0, 40)}"`,
                contorno: s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) >= 2,
                aVista: !!noPonto && (e.contains(noPonto) || noPonto.contains(e) || [...(e.labels || [])].some((l) => l.contains(noPonto))),
            };
        });
        if (aqui === null) {
            break;
        }
        if (ordem[ordem.length - 1] === aqui.ordem) {
            continue;
        }
        if (ordem.includes(aqui.ordem)) { // deu a volta
            break;
        }
        ordem.push(aqui.ordem);
        if (!aqui.contorno) {
            problemas.push(`sem contorno ao receber o foco: ${aqui.nome}`);
        }
        if (!aqui.aVista) {
            problemas.push(`recebe o foco escondido atrás de algo: ${aqui.nome}`);
        }
    }
    const esperada = [...Array(total).keys()];
    if (JSON.stringify(ordem) !== JSON.stringify(esperada)) {
        problemas.push(`o teclado não passou por tudo, na ordem da tela: ${JSON.stringify(ordem)} de ${total}`);
    }

    return problemas;
}

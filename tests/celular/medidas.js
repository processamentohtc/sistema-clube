/**
 * Roda DENTRO da página e devolve o que fere as regras do celular (ADR 0014)
 * e do design system.
 * Sem dependências: dá para colar no console do navegador.
 */
export function medir() {
    const problemas = [];
    const visivel = (e) => {
        const caixa = e.getBoundingClientRect();
        // "Pular para o conteúdo" fica fora da tela até receber foco.
        return caixa.width > 0 && caixa.height > 0 && caixa.right > 0 && getComputedStyle(e).visibility !== 'hidden';
    };
    const nome = (e) => `<${e.localName}> "${(e.getAttribute('aria-label') || e.textContent || e.name || '').trim().replace(/\s+/g, ' ').slice(0, 40)}"`;

    const largura = document.documentElement.clientWidth;
    if (document.documentElement.scrollWidth > largura) {
        problemas.push(`a página rola para o lado: ${document.documentElement.scrollWidth} px em uma tela de ${largura}`);
    }

    // O que se toca: 44 px. Link no meio de uma frase é exceção; caixa de marcar conta com o rótulo.
    for (const e of document.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, summary')) {
        const marcar = ['checkbox', 'radio'].includes(e.type);
        const alvo = marcar && e.labels && e.labels[0] ? e.labels[0] : e;
        if (!visivel(alvo) || (e.localName === 'a' && getComputedStyle(e).display === 'inline')) {
            continue;
        }
        const { width, height } = alvo.getBoundingClientRect();
        if (width < 43.5 || height < 43.5) {
            problemas.push(`alvo pequeno: ${nome(e)} tem ${Math.round(width)} × ${Math.round(height)} px`);
        }
        if (!marcar && ['input', 'select', 'textarea'].includes(e.localName) && parseFloat(getComputedStyle(e).fontSize) < 16) {
            problemas.push(`campo com letra menor que 16 px, que faz o iPhone dar zoom: ${nome(e)}`);
        }
    }

    // Texto: 16 px. Na barra inferior, que tem ícone, 13 px.
    const textos = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    while (textos.nextNode()) {
        const e = textos.currentNode.parentElement;
        if (textos.currentNode.data.trim() === '' || ['script', 'style', 'option', 'title'].includes(e.localName) || !visivel(e)) {
            continue;
        }
        const minimo = e.closest('.barra-inferior') ? 13 : 16;
        const tamanho = parseFloat(getComputedStyle(e).fontSize);
        if (tamanho < minimo - 0.01) {
            problemas.push(`letra pequena (${tamanho} px): ${nome(e)}`);
        }
    }

    return [...new Set(problemas)];
}

/** Com a letra no dobro do tamanho, a página continua sem rolar para o lado. */
export function medirLetraDobrada() {
    document.documentElement.style.fontSize = '200%';
    const largura = document.documentElement.clientWidth;
    const sobram = [];
    if (document.documentElement.scrollWidth > largura) {
        for (const e of document.querySelectorAll('body *')) {
            if (e.getBoundingClientRect().right > largura + 1 && getComputedStyle(e).position !== 'absolute') {
                sobram.push(`<${e.localName} class="${e.getAttribute('class') || ''}"> vai até ${Math.round(e.getBoundingClientRect().right)} px`);
            }
        }
        sobram.unshift(`a página rola para o lado: ${document.documentElement.scrollWidth} px em uma tela de ${largura}`);
    }
    document.documentElement.style.fontSize = '';

    return sobram.slice(0, 12);
}

/** Campos, botões e cartões iguais entre si e aos valores do design system, em qualquer tela. */
export function medirPadrao() {
    const problemas = [];
    const raiz = getComputedStyle(document.documentElement);
    const emPixels = (valor) => `${parseFloat(raiz.getPropertyValue(valor)) * parseFloat(raiz.fontSize)}px`;
    const esperado = [
        ['input:not([type=hidden], [type=checkbox], [type=radio]), select, textarea', '--clube-raio'],
        ['.btn', '--clube-raio'],
        ['.aviso, .grupo', '--clube-raio'],
        ['.cartao', '--clube-raio-cartao'],
    ];
    for (const [seletor, canto] of esperado) {
        for (const e of document.querySelectorAll(seletor)) {
            const raio = getComputedStyle(e).borderRadius;
            if (Math.abs(parseFloat(raio) - parseFloat(emPixels(canto))) > 0.1) {
                problemas.push(`canto de ${raio} em <${e.localName} name="${e.getAttribute('name') || ''}" class="${e.className}">; o padrão é ${emPixels(canto)}`);
            }
        }
    }

    // Um campo nunca é diferente do vizinho: altura mínima, letra, fundo e borda (fora o destaque de erro).
    const aparencias = new Map();
    for (const e of document.querySelectorAll(esperado[0][0])) {
        const s = getComputedStyle(e);
        const borda = e.classList.contains('is-invalid') || e === document.activeElement ? '' : s.borderTopColor;
        const chave = [s.minHeight, s.fontSize, s.backgroundColor, s.borderTopWidth].join(' / ');
        aparencias.set(chave, e.name);
        if (borda) {
            aparencias.set(`borda ${borda}`, e.name);
        }
    }
    if (aparencias.size > 2) {
        problemas.push(`campos diferentes entre si: ${JSON.stringify([...aparencias])}`);
    }

    return problemas;
}

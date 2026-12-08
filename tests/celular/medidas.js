/**
 * Roda DENTRO da página e devolve o que fere as regras do celular (ADR 0014).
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

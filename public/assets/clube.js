/*
 * Comportamentos comuns às telas. Tudo aqui é melhoria: sem JavaScript, o essencial
 * continua funcionando. Nada de script dentro das telas (ADR 0010).
 */
(() => {
    'use strict';

    const ICONES = document.documentElement.dataset.icones;

    const icone = (nome, classe) => {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', `icone ${classe || ''}`.trim());
        svg.setAttribute('aria-hidden', 'true');
        const uso = document.createElementNS('http://www.w3.org/2000/svg', 'use');
        uso.setAttribute('href', `${ICONES}#${nome}`);
        svg.append(uso);

        return svg;
    };

    /* ---------------------------------------------------------- Mostrar e ocultar a senha
       Vale para TODO campo de senha, sem a tela pedir (ADR 0014). */
    const prepararSenha = (campo) => {
        let caixa = campo.parentElement;
        if (!caixa.classList.contains('campo-senha')) {
            caixa = document.createElement('div');
            caixa.className = 'campo-senha';
            campo.replaceWith(caixa);
            caixa.append(campo);
        }

        const botao = document.createElement('button');
        botao.type = 'button';
        botao.className = 'mostrar-senha';
        botao.append(icone('ver', 'quando-oculta'), icone('ocultar', 'quando-visivel'));
        if (campo.id) {
            botao.setAttribute('aria-controls', campo.id);
        }
        const rotulo = (campo.labels && campo.labels[0] ? campo.labels[0].textContent : 'Senha').trim();

        const mostrar = (visivel) => {
            campo.type = visivel ? 'text' : 'password';
            botao.classList.toggle('visivel', visivel);
            botao.setAttribute('aria-label', `${visivel ? 'Ocultar' : 'Mostrar'}: ${rotulo}`);
        };

        // O toque não pode tirar o foco do campo: o teclado do iPhone fecharia.
        botao.addEventListener('pointerdown', (e) => e.preventDefault());
        botao.addEventListener('mousedown', (e) => e.preventDefault());
        botao.addEventListener('click', () => {
            const [inicio, fim, focado] = [campo.selectionStart, campo.selectionEnd, document.activeElement === campo];
            mostrar(campo.type === 'password');
            if (focado) {
                campo.setSelectionRange(inicio, fim);
            }
        });

        // Visível, o campo é texto comum: sem correção nem maiúscula automática.
        campo.autocapitalize = 'none';
        campo.setAttribute('autocorrect', 'off');
        campo.spellcheck = false;

        // Antes de sair da tela volta a ser senha, para o navegador não guardá-la como texto.
        if (campo.form) {
            campo.form.addEventListener('submit', () => mostrar(false));
        }
        window.addEventListener('pagehide', () => mostrar(false));

        mostrar(false);
        caixa.append(botao);
    };

    /* ---------------------------------------------------------- Confirmar antes de agir
       <form data-confirmar="Pergunta" data-confirmar-acao="Excluir">. O texto é só texto:
       nada do que ele contém é interpretado. */
    const confirmar = (pergunta, acao) => new Promise((responder) => {
        const janela = document.createElement('div');
        janela.className = 'modal fade';
        janela.tabIndex = -1;
        janela.setAttribute('aria-label', 'Confirmação');
        janela.setAttribute('aria-describedby', 'pergunta-da-confirmacao');
        janela.innerHTML = '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">'
            + '<div class="modal-body"><p class="mb-0" id="pergunta-da-confirmacao"></p></div>'
            + '<div class="modal-footer flex-nowrap"><button type="button" class="btn btn-outline-primary flex-fill" data-bs-dismiss="modal">Voltar</button>'
            + '<button type="button" class="btn btn-danger flex-fill"></button></div></div></div>';
        janela.querySelector('p').textContent = pergunta;
        const sim = janela.querySelector('.btn-danger');
        sim.textContent = acao;

        let resposta = false;
        const modal = new window.bootstrap.Modal(janela);
        sim.addEventListener('click', () => { resposta = true; modal.hide(); });
        janela.addEventListener('shown.bs.modal', () => {
            // O Bootstrap marca como janela comum; esta exige resposta, e o leitor de tela avisa.
            janela.setAttribute('role', 'alertdialog');
            janela.querySelector('[data-bs-dismiss]').focus();
        });
        janela.addEventListener('hidden.bs.modal', () => { modal.dispose(); janela.remove(); responder(resposta); });
        document.body.append(janela);
        modal.show();
    });

    document.addEventListener('submit', async (evento) => {
        const formulario = evento.target;
        const pergunta = formulario.dataset.confirmar;
        if (pergunta && formulario.dataset.confirmado !== 'sim') {
            evento.preventDefault();
            evento.stopImmediatePropagation();
            const botao = evento.submitter;
            if (await confirmar(pergunta, formulario.dataset.confirmarAcao || 'Confirmar')) {
                formulario.dataset.confirmado = 'sim';
                formulario.requestSubmit(botao);
            }
        }
    }, true);

    /* ---------------------------------------------------------- Retorno ao enviar
       Mostra que o envio está em andamento e evita o segundo toque. */
    const conteudoOriginal = new WeakMap();

    document.addEventListener('submit', (evento) => {
        const botao = evento.submitter;
        if (evento.defaultPrevented || !botao || evento.target.method !== 'post') {
            return;
        }
        // Depois do envio: desabilitado antes, o valor do botão não seria enviado.
        setTimeout(() => {
            conteudoOriginal.set(botao, [...botao.childNodes]);
            botao.disabled = true;
            botao.setAttribute('aria-busy', 'true');
            botao.textContent = 'Aguarde…';
        }, 0);
    });

    // O iPhone guarda a página pronta ao voltar: desfaz o "Aguarde…".
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('button[aria-busy="true"]').forEach((botao) => {
            botao.replaceChildren(...conteudoOriginal.get(botao) || [botao.textContent]);
            botao.disabled = false;
            botao.removeAttribute('aria-busy');
        });
        document.querySelectorAll('form[data-confirmado]').forEach((f) => delete f.dataset.confirmado);
    });

    /* ---------------------------------------------------------- Enviar um link
       <button data-compartilhar="/endereco" data-titulo="..." hidden>. Sem endereço, é o da tela.
       Abre o "Compartilhar" do aparelho ou, no computador, copia. */
    const prepararCompartilhar = (botao) => {
        const podeCopiar = navigator.clipboard && navigator.clipboard.writeText;
        if (!navigator.share && !podeCopiar) {
            return;
        }
        botao.hidden = false;
        botao.addEventListener('click', async () => {
            const url = new URL(botao.dataset.compartilhar || location.href, location.href).href;
            try {
                if (navigator.share) {
                    await navigator.share({ title: botao.dataset.titulo, url });
                } else {
                    await navigator.clipboard.writeText(url);
                    const rotulo = botao.textContent;
                    botao.textContent = 'Link copiado';
                    setTimeout(() => { botao.textContent = rotulo; }, 3000);
                }
            } catch {
                // A pessoa desistiu de enviar: nada a fazer.
            }
        });
    };

    document.querySelectorAll('[data-compartilhar]').forEach(prepararCompartilhar);

    /* ---------------------------------------------------------- Linhas repetidas de um formulário
       <fieldset data-repetir="Acrescentar dependente"> com várias .linha-de-campos. Mostra só as
       preenchidas e uma em branco; o botão acrescenta outra. Sem JavaScript, ficam todas. */
    const prepararRepetidas = (grupo) => {
        const linhas = () => [...grupo.querySelectorAll('.linha-de-campos')];
        const emBranco = (linha) => [...linha.querySelectorAll('input')].every((campo) => campo.value === '');
        linhas().filter(emBranco).slice(1).forEach((linha) => linha.remove());

        const botao = document.createElement('button');
        botao.type = 'button';
        botao.className = 'btn btn-outline-primary mb-3';
        botao.append(icone('mais'), grupo.dataset.repetir);
        botao.addEventListener('click', () => {
            const numero = linhas().length + 1;
            const nova = linhas()[numero - 2].cloneNode(true);
            nova.querySelectorAll('input').forEach((campo) => {
                campo.value = '';
                campo.removeAttribute('value');
                campo.id = campo.id.replace(/\d+$/, numero);
            });
            nova.querySelectorAll('label').forEach((rotulo) => {
                rotulo.htmlFor = rotulo.htmlFor.replace(/\d+$/, numero);
                rotulo.textContent = rotulo.textContent.replace(/\d+\s*$/, numero);
            });
            botao.before(nova);
            nova.querySelector('input').focus();
        });
        linhas()[linhas().length - 1].after(botao);
    };

    document.querySelectorAll('[data-repetir]').forEach(prepararRepetidas);

    document.querySelectorAll('[data-imprimir]').forEach((botao) => {
        botao.hidden = false;
        botao.addEventListener('click', () => window.print());
    });
    document.querySelectorAll('input[type="password"]').forEach(prepararSenha);
})();

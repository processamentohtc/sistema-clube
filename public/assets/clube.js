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

    /* ---------------------------------------------------------- Falar com o leitor de tela
       O que muda na tela sem a pessoa pedir precisa ser dito. Só é lido o que aparece DEPOIS de a
       página abrir: por isso a demora, e por isso o recado de "salvo" também passa por aqui. */
    const voz = document.getElementById('voz');
    const dizer = (texto) => {
        if (voz) {
            voz.textContent = '';
            setTimeout(() => { voz.textContent = texto; }, 400);
        }
    };

    document.querySelectorAll('[data-dizer] .aviso').forEach((aviso) => dizer(aviso.textContent.trim()));

    // O envio foi recusado: a pessoa é levada ao motivo, e o nome da página já avisa.
    const recusa = document.querySelector('main .aviso-erro[role="alert"]');
    if (recusa && !recusa.closest('[data-exemplo]')) {
        document.title = `Erro: ${document.title}`;
        recusa.tabIndex = -1;
        recusa.focus();
    }

    // Um link que se apresenta como botão responde também à barra de espaço, como os outros.
    document.addEventListener('keydown', (evento) => {
        if (evento.key === ' ' && evento.target.matches('a[role="button"]')) {
            evento.preventDefault();
            evento.target.click();
        }
    });

    /* ---------------------------------------------------------- Confirmar antes de agir
       <form data-confirmar="Pergunta" data-confirmar-acao="Excluir">. O texto é só texto:
       nada do que ele contém é interpretado. */
    const confirmar = (pergunta, acao, { recusar = 'Voltar', classe = 'btn-danger', comecaNoSim = false } = {}) => new Promise((responder) => {
        const janela = document.createElement('div');
        janela.className = 'modal fade';
        janela.tabIndex = -1;
        janela.setAttribute('aria-label', 'Confirmação');
        janela.setAttribute('aria-describedby', 'pergunta-da-confirmacao');
        janela.innerHTML = '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">'
            + '<div class="modal-body"><p class="mb-0" id="pergunta-da-confirmacao"></p></div>'
            + '<div class="modal-footer flex-nowrap"><button type="button" class="btn btn-outline-primary flex-fill" data-bs-dismiss="modal"></button>'
            + '<button type="button" class="btn flex-fill" data-sim></button></div></div></div>';
        janela.querySelector('p').textContent = pergunta;
        const nao = janela.querySelector('[data-bs-dismiss]');
        nao.textContent = recusar;
        const sim = janela.querySelector('[data-sim]');
        sim.classList.add(classe);
        sim.textContent = acao;

        let resposta = false;
        const deOnde = document.activeElement;
        const modal = new window.bootstrap.Modal(janela);
        sim.addEventListener('click', () => { resposta = true; modal.hide(); });
        janela.addEventListener('shown.bs.modal', () => {
            // O Bootstrap marca como janela comum; esta exige resposta, e o leitor de tela avisa.
            janela.setAttribute('role', 'alertdialog');
            (comecaNoSim ? sim : nao).focus();
        });
        janela.addEventListener('hidden.bs.modal', () => { modal.dispose(); janela.remove(); deOnde?.focus(); responder(resposta); });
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
                    dizer('Link copiado');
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

    /* ---------------------------------------------------------- A sessão vai terminar
       Quem escreve devagar, ou foi atender o telefone, é avisado a tempo e continua com um toque, sem
       perder o que digitou. O servidor diz o prazo em <html data-sessao-minutos>; quem decide é ele. */
    const prazo = Number(document.documentElement.dataset.sessaoMinutos) * 60000;
    if (prazo > 0) {
        const AVISO = Math.min(300000, prazo / 2);
        const memoria = { // outra aba em uso também conta
            ler: () => { try { return Number(localStorage.getItem('sessao-em-uso')) || 0; } catch { return 0; } },
            gravar: () => { try { localStorage.setItem('sessao-em-uso', String(Date.now())); } catch { /* navegação privada */ } },
        };
        let emUso = Date.now();
        let perguntando = false;
        memoria.gravar();

        const acabou = () => {
            const aviso = document.createElement('div');
            aviso.className = 'aviso aviso-atencao';
            aviso.tabIndex = -1;
            aviso.append(icone('atencao'), document.createElement('div'));
            aviso.lastChild.textContent = 'Sua sessão terminou por falta de uso. O que está nesta tela não foi salvo: copie o que precisar antes de entrar de novo.';
            document.querySelector('main').prepend(aviso);
            aviso.focus();
            clearInterval(relogio);
        };
        const conferir = async () => {
            const resta = Math.max(emUso, memoria.ler()) + prazo - Date.now();
            if (perguntando || resta > AVISO) {
                return;
            }
            if (resta <= 0) {
                acabou();

                return;
            }
            perguntando = true;
            const continuar = await confirmar(
                'Por segurança, sua sessão termina em poucos minutos, por falta de uso. Quer continuar?',
                'Continuar',
                { recusar: 'Sair', classe: 'btn-primary', comecaNoSim: true },
            );
            perguntando = false;
            if (!continuar) {
                location.href = '/sair';

                return;
            }
            const resposta = await fetch('/sessao', { cache: 'no-store' }).catch(() => null);
            if (resposta && resposta.ok) {
                emUso = Date.now();
                memoria.gravar();
            } else {
                acabou();
            }
        };
        const relogio = setInterval(conferir, 15000);
        document.addEventListener('visibilitychange', () => document.hidden || conferir()); // o celular congela abas
    }

    document.querySelectorAll('[data-imprimir]').forEach((botao) => {
        botao.hidden = false;
        botao.addEventListener('click', () => window.print());
    });
    document.querySelectorAll('input[type="password"]').forEach(prepararSenha);
})();

# Auditoria (núcleo + módulo de consulta)

A auditoria é **obrigatória, automática e imutável**, gravada em **banco separado** (doc 15 da especificação; decisão em [ADR 0003](../adr/0003-auditoria-banco-separado.md)). A **gravação** é do núcleo; a **consulta** é um módulo de apresentação (somente leitura).

## Como a captura é automática

```
Requisição ─► AuditAccess (middleware)
                │  fixa o AuditContext (usuário, IP, User-Agent)
                │  deixa a requisição seguir…
                ▼
          Controller / Caso de uso ──dispara──► DomainEvent
                │                                   │
                ▼                                   ▼
          dispara AccessOccurred            AuditSubscriber (núcleo)
                │                                   │
                └───────────► AuditStore ◄──────────┘
                                 │  INSERT append-only
                                 ▼
                         Banco de AUDITORIA (separado)
```

- **O que é barrado também entra**: o `AuditAccess` roda antes da autorização e da verificação de origem. Acesso negado (401/403), bloqueio por excesso de tentativas (429) e falha do sistema (500) aparecem como *"Tentou: …"*, com o motivo.
- **Entradas no sistema**: realizadas e recusadas geram eventos próprios. O que foi digitado **não** é guardado.
- **`AuditSubscriber`** (ligado no boot pelo `Application`) ouve `AccessOccurred` e **qualquer** `DomainEvent` — o núcleo não conhece os módulos de origem.
- **`AuditContext`** (instância única por requisição) carrega o ator para os eventos de domínio, que acontecem dentro dos casos de uso e não veem o HTTP. Fora de requisição (CLI/seed) fica "Sistema".
- **`AuditStore`** grava via `AuditConnection` (banco separado), é **append-only** e cria o esquema sob demanda. Se a escrita falhar, espelha no arquivo (`AuditLogger`) sem quebrar a resposta.
- A **frase de cada acesso** é declarada na rota, pelo módulo dono dela (`'auditoria' => ['Consulta', 'Consultou a lista de setores.']`). Um teste exige a de todas.
- **Endereços secretos não são gravados:** convite, comprovante e link de senha aparecem como `/senha/{chave}` (ADR 0019). Registros anteriores a 08/12/2026 podem ter convites e comprovantes completos.
- **`UserAgentParser`** interpreta S.O., navegador e dispositivo; o User-Agent bruto é guardado para perícia.

## O que entra e o que não entra

| Acontece | Na trilha |
|---|---|
| Uma alteração de dados | **um** registro, o do evento de domínio, com o antes e depois |
| Salvar sem mudar nada | nada |
| Um envio recusado, ou que não virou evento | o acesso, com a frase da rota |
| Abrir dado pessoal (operação terminada em "dados pessoais") | o acesso, com **de quem** era |
| Acesso negado, bloqueio, falha | sempre, como "Tentou: …" |
| Abrir uma tela comum | nada |

**Merece atenção** (sensível): exclusões, cancelamentos, mudanças de acesso e senha, dinheiro a devolver, exportações, acessos negados e bloqueios.

**Nunca entram:** senha, código, link secreto. CPF, só mascarado (`Cpf::mascarado()`).

## O que cada registro guarda (tabela `registros_auditoria`)
- **Quem e de onde:** `usuario`, `usuario_id`, `origem` (pessoa, visitante, integração ou sistema), `ip`, aparelho e navegador.
- **O quê:** `descricao` (a frase), `operacao`, `modulo`, `sensivel`, `justificativa`.
- **Sobre o quê:** `registro_tipo`, `registro_id`, `registro_nome`, `registro_endereco`; `mudancas` é a lista de campo, antes e depois.
- **A corrente:** `numero` (sem falhas) e `resumo`.
- `ocorrido_em` em UTC; `busca` sem acento; `detalhes` e `user_agent` para a TI.

## Corrente contra adulteração
Cada registro leva o resumo (SHA-256) do próprio conteúdo com o do anterior. Alterar, apagar ou incluir um direto no banco aparece na conferência, com o número dele. Detecta; não impede. Limites no [ADR 0015](../adr/0015-auditoria-detalhada.md#o-que-a-corrente-não-resolve).

| Comando | Para quê | Roda sozinho |
|---|---|---|
| `php bin/console auditoria:conferir` | refaz a corrente. Se algo não confere, termina com erro e a tela de auditoria passa a mostrar o alerta | todo dia |
| `php bin/console auditoria:descartar` | apaga o que passou do prazo (`AUDITORIA_GUARDA_ANOS`, 5 anos) | todo mês |

A linha que `auditoria:conferir` mostra deve ser guardada **fora do servidor**. Os dois rodam sozinhos pelas [tarefas automáticas](tarefas.md), e o administrador é avisado se a trilha não conferir. Com `AUDITORIA_ENVIAR_PARA` preenchido, a linha vai toda semana por e-mail para fora do servidor.

**Nunca mude `Corrente::COLUNAS`:** toda a trilha existente deixaria de conferir. Coluna nova que precise de proteção exige uma segunda versão do cálculo.

## Banco separado
Conexão própria `AuditConnection` (bloco de config `auditoria`, variável `AUDIT_DB_DSN`). Dev: `storage/auditoria.sqlite`. Produção: outro banco ou servidor. As tabelas ficam em `src/Kernel/Audit/migrations/` e são criadas ou atualizadas na primeira gravação, ou por `db:migrate`.

Se o banco falhar, o registro inteiro vai para `storage/logs/audit.log`, marcado com "FALHA AO GRAVAR". Ele **não** volta sozinho para a trilha.

## Telas (módulo Auditoria)
Internas, **somente leitura**, permissão **`auditoria.ver`** (de início, só o Administrador).

| Endereço | O que faz |
|---|---|
| `/auditoria` | últimos 30 dias, com busca, período, módulo e "só o que merece atenção" |
| `/auditoria/{id}` | um registro: quem, quando, motivo, antes e depois, dados técnicos |
| `/auditoria?tipo=Associado&registro=3` | o histórico de um registro, inclusive quem abriu a ficha. É para onde leva "Ver o histórico" |
| `/auditoria/planilha` | o resultado do filtro em CSV, com fórmulas neutralizadas |
| `/auditoria/relatorio` | o mesmo, para imprimir ou salvar em PDF |

A exportação vai até 5.000 registros e também fica na trilha.

## Em um módulo novo
Nada a ligar. O `Fato` do evento e a opção `auditoria` da rota bastam: veja [convenções](../convencoes.md#auditoria).

## Testes
`TrilhaTest` (adulterações, gravações simultâneas, guarda), `AuditoriaTest` (telas, ruído, dado secreto, motivo), `AuditStoreTest`, `FatoTest`, `PlanilhaTest`. A proteção foi conferida desligando cada parte de propósito. Isso revelou que nenhum teste percebia a falta do próprio encadeamento; agora um percebe.

## Ainda não existe
Gravação por fila (hoje a pessoa espera os milésimos da gravação), alertas de padrões suspeitos e filtro por IP.

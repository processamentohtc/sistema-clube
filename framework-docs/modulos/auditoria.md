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

## O que cada registro guarda (tabela `registros_auditoria`)
`ocorrido_em` (com fuso), `tipo` (acesso/dominio), `usuario` + `usuario_id`, `ip`, `sistema_operacional`, `navegador`, `dispositivo`, `modulo`, `operacao`, `alvo`, **`descricao`** (frase legível), `user_agent` (bruto) e `detalhes` (JSON técnico).

## Banco separado
Conexão própria `AuditConnection` (bloco de config `auditoria`, variável `AUDIT_DB_DSN`). Dev: `storage/auditoria.sqlite` (distinto de `storage/database.sqlite`). Produção: outro banco/servidor. `db:migrate` garante o esquema dos dois bancos.

## Tela de consulta (`/auditoria`, módulo Auditoria)
- Interna, **somente leitura**, permissão sensível **`auditoria.ver`** (semeada só no papel Administrador — a Secretaria não vê a trilha).
- Mostra a **frase legível** por padrão e os **dados técnicos** ao expandir (doc 15 §3).
- Filtros por usuário, módulo e tipo (acessos × mudanças de dados).
- `ConsultaAuditoria` só consulta — a aplicação nunca altera nem apaga a trilha pela interface.

## Exemplo real (verificado)
> **Administrador**, em **06/12/2026 às 17:01**, no módulo **Associados**: *Associado Carlos Andrade (CPF 52998224725) teve o cadastro alterado.*
> Edição · Windows 10/11 · Chrome 156 · Desktop · IP 127.0.0.1

## Próximos passos
Escrita assíncrona garantida (fila), redução de ruído (não auditar leitura de listas comuns — doc 15 §5), filtros por período/IP e exportação (PDF/planilha) para a diretoria.

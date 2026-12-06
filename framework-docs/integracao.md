# Integração com outros sistemas

O sistema nasce **preparado para integrar** (requisito explícito). Isto orienta decisões desde o core, mesmo que a implementação completa venha depois.

## Princípios
- **API-first**: todo caso de uso relevante será exposto também por API REST versionada (`/api/v1`), com contrato estável (ver doc 09 da especificação).
- **Contrato estável**: mudanças que quebram o consumidor exigem nova versão; nunca alterar o significado de um campo existente.
- **Anti-Corruption Layer (ACL)**: ao consumir outro sistema (ex.: o **financeiro** que controla mensalidades), traduzimos o modelo dele para o nosso na camada de Infrastructure — o domínio não se contamina com formatos externos.

## Mecanismos previstos
1. **API REST** — JSON padronizado, autenticação por token; paginação, idempotência em escrita, códigos HTTP coerentes.
2. **Autenticação de máquina** — API key / client credentials para sistemas (distinta do login de usuário).
3. **Eventos de integração** — separados dos eventos de domínio; publicáveis via **webhook** ou fila para outro sistema consumir fatos do clube (ex.: "associado cadastrado").
4. **Consumo externo** — cliente HTTP (PSR-18) encapsulado em *gateways* na Infrastructure, atrás de interfaces do domínio.

## Caso concreto: sistema financeiro
Mensalidades/financeiro **não são construídos** aqui; ficam no sistema atual da empresa + banco. A relação será por **integração de consulta**: o portal poderá exibir a *situação* do associado (adimplente/inadimplente) obtida do financeiro, via gateway + ACL, sem reconstruir cobrança.

> Detalhe: ver doc 16 §13 (integração futura) e doc 17 (MVP) da especificação.

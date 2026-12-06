# ADR 0001 — Framework próprio em PHP (PSR + DDD + data-driven)

- **Data:** 2026-12-06
- **Status:** aceito

## Contexto
O clube precisa de um sistema de gestão com acesso externo, modular, auditável e **integrável com outro sistema** no futuro, sob licença própria. Estudou-se o ERP LivreOS (AGPL) apenas como referência funcional (clean-room). Avaliaram-se: Laravel novo, base MIT pronta (aureuserp/OSPOS) adaptada, e PHP puro.

## Decisão
Construir um **framework próprio e enxuto em PHP**, apoiado em **bibliotecas consagradas** (Composer) para infraestrutura já resolvida, seguindo **PSR**, **DDD** e **design orientado a dados**. Escrever do zero apenas o **domínio do clube**.

## Razões
- Transparência e controle totais; licença própria sem amarras.
- Leveza (só o que o clube usa) e longevidade (PSR torna peças substituíveis).
- Integração futura sob medida (API-first, contratos próprios).
- Risco de "reinventar infraestrutura" mitigado usando bibliotecas PSR maduras.

## Consequências
- Mais responsabilidade de arquitetura sobre a equipe (compensada por convenções e esta documentação).
- Bibliotecas base: PHP-DI (PSR-11), FastRoute, Nyholm PSR-7/17, PSR-15 middleware, PSR-14 eventos, Monolog (PSR-3), Twig, Dotenv, Symfony Console. ORM (Doctrine/Cycle) e demais entram com os módulos que os exigirem.
- Auditoria e RBAC nascem no núcleo (obrigatórios/automáticos).

## Referência
Especificação: docs 02 (§10), 16 (framework) e 17 (MVP) em `processamentohtc/especificacao-sistema`.

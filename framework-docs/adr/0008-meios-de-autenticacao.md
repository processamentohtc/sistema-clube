# ADR 0008 — Vários meios de autenticação

- **Data:** 2026-12-08
- **Status:** aceito e implementado (fase E4 do [planejamento](../planejamento.md)). Como usar: [módulo Identidade](../modulos/identidade.md)

## Contexto
Hoje se entra com e-mail e senha. Virão outros meios, inclusive facial. `SessionAuth` junta três assuntos: conferir a senha, manter a sessão e carregar o usuário.

## Decisão
Três responsabilidades separadas:

| Pergunta | Quem responde | Muda com um meio novo? |
|---|---|---|
| **Quem é?** | `MeioDeAutenticacao` (um adaptador por meio) | sim, só aqui |
| **Continua sendo?** | sessão (web) ou token (máquina) | não |
| **O que pode?** | RBAC central | não |

1. O meio recebe uma tentativa e devolve **identidade verificada**, **recusa** ou **desafio** (falta uma etapa, como código ou aparelho). O desafio é o que permite segundo fator e meios em duas etapas sem mudar o contrato.
2. Tabela **`credenciais`**: uma pessoa, vários meios, cada um revogável. `usuarios` deixa de guardar senha.
3. Meios ativos e exigência de segundo fator são **configuração**, por papel.
4. Limite de tentativas, auditoria e criação da sessão ficam **fora** dos adaptadores: valem para todos, sem que cada um precise lembrar.
5. A mensagem de recusa é sempre a mesma, para não revelar se a conta existe.

## Reconhecimento facial
| Opção | Avaliação |
|---|---|
| **Chave de acesso (passkey/WebAuthn)**: o celular ou computador confere rosto, digital ou PIN | **preferida para entrar no sistema**: a biometria nunca sai do aparelho e resiste a páginas falsas |
| Fornecedor ou equipamento (portaria, catraca) | possível como adaptador: ele confirma a identidade e nós recebemos só o resultado autenticado |
| Reconhecimento próprio | **não para entrar no sistema**. Para confirmar ações em equipamento compartilhado, ver [ADR 0012](0012-confirmacao-facial.md) |

Biometria é dado pessoal **sensível** (LGPD, arts. 5º, II, e 11). Regras: nunca guardar a foto, sempre oferecer alternativa e obter avaliação jurídica antes de ativar.

> **Atualização (08/12/2026):** o clube esclareceu que o rosto servirá para **confirmar ações** (pedido, inscrição), não para entrar no sistema nem para catraca. Essa necessidade tem porta própria, no ADR 0012.

## Trava
Um meio fictício nos testes precisa funcionar só com registro na configuração. Todos os adaptadores passam pela mesma bateria de contrato.

## Consequências
Migração única das senhas para `credenciais`, barata enquanto não há usuários reais.

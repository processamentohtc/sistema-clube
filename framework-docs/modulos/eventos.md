# Módulo Eventos (Fase 2)

Primeiro incremento da **Fase 2** (o "coração" do pedido original: Eventos → Inscrições → taxa/pagamento). Entrega o cadastro de eventos (torneios, aulões, festas) e a **página pública de divulgação**. É a base sobre a qual os próximos incrementos — Inscrições (associado logado e **convidado por token**) e **pagamento online** — vão assentar.

## Duas áreas, um módulo

| Área | Rotas | Acesso |
|------|-------|--------|
| **Divulgação pública** (só leitura, sem dado pessoal) | `GET /eventos`, `GET /eventos/{id}` | pública (`public => true`); mostra **só publicados** |
| **Gestão interna** | `GET/POST /gestao/eventos…` | operacional + permissões `eventos.*` (RBAC) |

As rotas internas ficam sob `/gestao/eventos` para não colidir com a URL pública `/eventos` (que é a divulgação, compartilhável). Desligar o módulo (removê-lo de `config/modulos.php`) faz as duas áreas sumirem juntas, sem afetar o núcleo.

## Domínio (DDD)
- **`Evento`** (agregado): título, descrição, local, início, encerramento das inscrições, vagas (`null` = sem limite), **taxa por perfil** (associado/convidado) e situação. Invariantes: título obrigatório; vagas não-negativas. Método `inscricoesAbertas(agora)` já prepara o próximo incremento.
- **`Dinheiro`** (objeto de valor): dinheiro em **centavos** (inteiro) para evitar erros de ponto flutuante. `deTexto()` interpreta entrada brasileira ("50,00", "1.234,56", "R$ 80,00"); `formatado()` devolve "R$ 50,00" ou "Gratuito". Reutilizável pela taxa de inscrição/pagamento adiante.
- **`SituacaoEvento`** (enum): `rascunho | publicado | encerrado | cancelado`. `ehPublico()` = só **publicado** aparece ao público e aceita inscrição.
- **Eventos de domínio**: `EventoCriado`, `EventoAtualizado` (inclui publicar e encerrar), `EventoCancelado` e `EventoExcluido` — todos auditados automaticamente, com o antes e depois.
- **`EventoRepository`** (contrato): `salvar`, `porId`, `todos` (gestão), `publicados` (divulgação), `excluir` (lógico).

## Aplicação (casos de uso)
`CadastrarEvento`, `EditarEvento`, `CancelarEvento` e `ExcluirEvento` (exclusão **lógica** via `excluido_em` — preserva histórico/auditoria).

**Publicar** um rascunho é um botão na ficha (`PublicarEvento`). Recusa evento com data passada.

**Cancelar e excluir exigem um motivo**, que fica na auditoria. Cancelar tem tela própria (`/gestao/eventos/{id}/cancelar`) e não é mais uma opção do formulário. As inscrições continuam registradas, e o sistema **ainda não avisa os inscritos**: a tela lembra a equipe de avisar.
 A conversão de entrada (datas, situação) fica em `EntradaEvento`, com mensagens humanas (doc 14 §3); o dinheiro é convertido pelo próprio `Dinheiro::deTexto()`.

## Infraestrutura
`SqlEventoRepository` (data-mapper manual). Início e prazo gravados na hora do clube; taxa em centavos. Estrutura em **`0001_base.php`** (tabela `eventos` com `excluido_em` para exclusão lógica e índices por situação/início).

## Apresentação
- `EventoController` (gestão): lista, novo, salvar, ver, editar, atualizar, publicar, cancelar, excluir.
- A **lista** abre nos próximos, do mais perto ao mais distante; os que já aconteceram ficam em "Anteriores". A busca, por título ou local, procura em todos.
- A **ficha** resume inscritos e pagamentos, pedidos aos módulos Inscrições e Pagamentos por `servico(...)`, e avisa se há devolução a avaliar.
- `EventoPublicoController` (divulgação): lista de publicados e detalhe (recusa o que não está publicado).
- Views: `eventos/lista`, `form`, `ficha` (internas) e `publico_lista`, `publico_detalhe` (públicas, sem a navegação interna). O detalhe público já indica se as inscrições estão abertas (o fluxo de inscrição entra no próximo incremento).

## RBAC
Permissões `eventos.ver | criar | editar | excluir`, semeadas e vinculadas à **Secretaria** (o Administrador passa por `is_admin`). Ajuste os papéis conforme a operação do clube.

## Auditoria
Criar/editar/excluir geram eventos de domínio auditados no **banco separado**, com frases legíveis (ex.: *"Evento 'Clínica de Saque' foi criado."*). A ficha leva ao histórico do evento, para quem pode ver a auditoria.

## Verificado
Divulgação pública (`/eventos`, `/eventos/{id}`) mostra só publicados; gestão interna exige login operacional (portal → **403**); criação por **POST real** gravou o evento e **gerou a auditoria** no banco separado; taxa formatada (R$). Testes: `DinheiroTest` (parsing/format) e `EventoTest` (criar/editar-publicar/excluir lógico, visibilidade pública × gestão, validações) — suíte total **57 testes**, PHPStan limpo, smoke OK.

## Ver também
[Inscrições](inscricoes.md) e [Pagamentos](pagamentos.md), que se apoiam neste módulo.

# Módulo Legado

A fronteira com o sistema em Delphi 7 e Firebird. Só este módulo conhece o formato de lá, e **nenhum outro pode usá-lo** (há teste). Ele responde a portas que os outros módulos declaram; hoje, a das [mensalidades](mensalidades.md). Decisões no [ADR 0009](../adr/0009-integracoes-e-legado.md).

> A conexão real **não existe**, por decisão do clube. [Como fazê-la](../ligar-o-legado.md).

## Peças
| Peça | Papel |
|---|---|
| `BancoDoLegado` | como se chega aos dados. É a única a criar para a ligação real |
| `BancoSimulado` | faz o papel do Delphi no desenvolvimento, com as manias dele |
| `LinhaDoLegado` | lê uma linha como entrada hostil |
| `TradutorDoLegado` | decide de quem é a linha e traduz o que ela diz |
| `FabricaDaFonte` | escolhe pela configuração. O simulado é recusado em produção |

## De quem é a linha
Primeiro pelo vínculo guardado; sem ele, pelo CPF. O vínculo nasce sozinho na primeira vez. Nestes casos o tradutor **não responde** e pede conferência em [Tarefas automáticas](tarefas.md): o código agora tem outro CPF, há dois cadastros com o mesmo CPF, o código já é de outro associado ou a linha não faz sentido.

## Configuração
| `LEGADO_FONTE` | Efeito |
|---|---|
| `nenhuma` (padrão) | nada sobre mensalidades aparece |
| `simulada` | dados fictícios; só com `APP_ENV=local` ou `testing` |

Tirar o módulo de `config/modulos.php` não desliga a fonte; quem faz isso é `LEGADO_FONTE=nenhuma`.

## Testes
`ContratoDoBancoTestCase`, que todo caminho até o Delphi precisa cumprir, e `TradutorDoLegadoTest`, conferido desligando cada proteção de propósito.

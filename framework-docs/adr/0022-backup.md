# ADR 0022 — Backup cifrado, conferido e independente do banco

- **Data:** 2026-12-08
- **Status:** aceito e implementado (fase E7)

## Contexto
O sistema guarda CPF, contatos e a trilha de auditoria. Pode rodar em três bancos e mudar de casa. Quem instala pode não ser especialista, e backup que nunca foi restaurado costuma falhar no dia em que é preciso.

## Decisão
1. **Um arquivo com os dois bancos**, feito pelo próprio sistema: `backup:fazer`, e todo dia pelas tarefas automáticas.
2. **Sempre cifrado** (XChaCha20-Poly1305, da libsodium). O arquivo pode ir para uma nuvem ou um pen drive sem expor ninguém. Qualquer alteração ou corte é percebido.
3. **Conferido ao nascer:** o arquivo é relido inteiro antes de valer.
4. **Independente do banco:** o que foi feito em SQLite volta em PostgreSQL. Serve também para mudar de banco.
5. **Só restaura em bancos vazios** e na mesma versão do sistema. Restaurar por cima apagaria o que veio depois. A restauração é tudo ou nada, e a trilha de auditoria é conferida no fim.

## Alternativas
| Opção | Por que não |
|---|---|
| `pg_dump` e equivalentes | um por banco, e não cifram. Continuam boas como **segunda** cópia |
| Copiar os arquivos do banco | corrompe se o banco estiver em uso |
| Chave opcional | alguém deixaria sem |

## O preço
- **Perder a chave é perder os backups.** Ninguém os abre sem ela. O guia manda guardá-la fora do servidor, e o comando que a cria repete.
- É uma cópia diária: num desastre, perde-se até um dia. Para perder menos, o PostgreSQL tem arquivamento contínuo, fora deste sistema.
- Para bases muito grandes, a cópia linha a linha é mais lenta que a ferramenta do banco. Um clube não chega perto disso.

## Travas
`BackupTest` restaura e compara linha a linha, nos três bancos e de um para outro; estraga o arquivo de cinco jeitos. A instalação de ensaio faz e restaura um backup em modo de produção a cada envio ao GitHub.

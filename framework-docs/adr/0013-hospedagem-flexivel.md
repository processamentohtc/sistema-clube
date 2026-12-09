# ADR 0013 — Hospedagem no clube ou fora dele

- **Data:** 2026-12-08
- **Status:** aceito e implementado (fase E7). [Como instalar](../instalar.md)

## Contexto
Ainda não se sabe onde o sistema ficará. Ele precisa servir aos dois casos, e os associados devem acessá-lo de fora mesmo se o servidor estiver no clube.

## Decisão
1. **O mesmo código nos dois casos.** Só muda o ambiente: endereço público (`APP_URL`), bancos, proxies (`APP_PROXIES`), segredos.
2. **HTTPS sempre**, inclusive dentro da rede do clube. Protege as senhas e é exigência do navegador para câmera e chave de acesso.
3. **Um só endereço**, dentro e fora do clube. Na rede interna, o DNS local aponta direto para o servidor. Assim o sistema continua acessível no clube quando a internet cai, e links e sessões funcionam igual.
4. **Exposição mínima.** Só o servidor web fica acessível de fora, nunca os bancos. A área interna e a auditoria podem ser limitadas à rede do clube ou a uma VPN por configuração, além do login. O portal e as páginas públicas ficam abertos.
5. Nada é gravado fora de `storage/` e dos bancos, para backup e mudança de servidor serem simples.
6. Um comando confere o ambiente antes de publicar e **recusa** configuração insegura: depuração ligada, credenciais do seed, provedor simulado, falta de HTTPS.

## Comparação
| | Servidor no clube | Hospedagem externa |
|---|---|---|
| Acesso dos associados | depende da internet e da energia do clube | estável |
| Uso interno sem internet | continua | para |
| Conversa com o Delphi/Firebird | mesma rede | exige programa-ponte (ADR 0009) |
| Manutenção, backup e atualização | por conta do clube | em parte do provedor |
| Como publicar | proxy reverso com porta liberada, ou túnel de saída, que dispensa abrir porta | padrão do provedor |

## Consequências
A integração com o legado não pode supor que os dois estão na mesma rede. O programa-ponte continua sendo o caminho que serve aos dois casos.

## Como ficou
- `ExigirEnderecoOficial`: em produção, só HTTPS e só o endereço de `APP_URL`.
- `APP_REDE_INTERNA` limita a área da equipe a certas redes. O portal e as páginas públicas não mudam.
- `ambiente:conferir` recusa o que é inseguro, e repete a conferência todo dia em produção.
- A instalação é ensaiada no GitHub a cada envio, com nginx, PHP-FPM, PostgreSQL e HTTPS (`tests/ensaio`).

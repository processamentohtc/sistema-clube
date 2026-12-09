# Operar: atualizar, backup e problemas

Para quem cuida do servidor. Os comandos partem de `/srv/clube` e rodam como o servidor web: `sudo -u www-data php bin/console ...`.

## Todo mês, dez minutos
- [ ] Na tela **Tarefas automáticas**, "Nada parado".
- [ ] `ambiente:conferir --pela-internet` termina com "Pronto para o uso real".
- [ ] O backup mais recente está também **fora** do servidor, e `backup:conferir` o aprova.
- [ ] `sudo apt update && sudo apt upgrade`.

A cada seis meses, restaure um backup em um computador de teste.

## Backup
É feito todo dia em `BACKUP_PASTA`, com os dois bancos, cifrado, e ficam os 30 últimos. Decisões no [ADR 0022](adr/0022-backup.md).

**Copie para fora.** Um backup no mesmo disco não salva de um disco queimado, um furto ou um vírus. Como é cifrado, pode ir para qualquer nuvem. Um agendamento com `rclone` ou `rsync` basta.

O arquivo **não** traz o `.env`. Guarde uma cópia dele, com a `BACKUP_CHAVE`, no mesmo lugar seguro da chave.

```bash
php bin/console backup:fazer                         # agora, por exemplo antes de atualizar
php bin/console backup:conferir /caminho/arquivo     # está inteiro e abre com a chave atual?
```

## Restaurar
Em bancos **vazios**. Os atuais ficam intactos, e dá para voltar atrás.

1. Instale o sistema na **mesma versão** em que o backup foi feito ([guia](instalar.md), passos 1 a 4, sem criar o administrador). Se o servidor é o mesmo, pule.
2. Crie dois bancos novos:
   ```sql
   CREATE DATABASE clube_volta OWNER clube;
   CREATE DATABASE clube_volta_auditoria OWNER clube_auditoria;
   ```
3. No `.env`, aponte `DB_DSN` e `AUDIT_DB_DSN` para eles e confira se a `BACKUP_CHAVE` é a do backup.
4. Restaure e confira:
   ```bash
   sudo -u www-data php bin/console backup:restaurar /var/backups/clube/clube-AAAAMMDD-HHMMSS.backup
   sudo -u www-data php bin/console ambiente:conferir --pela-internet
   ```
5. Avise a equipe: o que foi feito depois do backup precisa ser refeito. A restauração fica na auditoria.

Para **mudar de banco**, por exemplo de SQLite para PostgreSQL, o caminho é o mesmo.

## Atualizar
```bash
cd /srv/clube
sudo -u www-data php bin/console backup:fazer
sudo git pull
sudo composer install --no-dev --optimize-autoloader
sudo -u www-data php bin/console db:migrate
sudo systemctl reload php8.3-fpm
sudo -u www-data php bin/console ambiente:conferir --pela-internet
```
Faça fora do horário de movimento: por alguns segundos, uma tela pode falhar. Para voltar atrás, volte o código (`sudo git checkout <versão anterior>`) **e** restaure o backup feito antes.

## Problemas
| Sinal | Onde olhar |
|---|---|
| "Algo não funcionou" na tela | `storage/logs/app-AAAA-MM-DD.log`, guardado por 30 dias |
| E-mails não chegam | `correio:testar`; depois, **Tarefas automáticas** |
| "O servidor não roda as tarefas automáticas" | `/etc/cron.d/clube`, e `systemctl status cron` |
| A página não para de redirecionar | há um proxy na frente: ponha o IP dele em `APP_PROXIES` |
| "A área da equipe só abre na rede do clube", mesmo estando nela | `APP_REDE_INTERNA`. Com proxy ou túnel, também `APP_PROXIES` |
| Ninguém consegue entrar como administrador | `conta:administrador`, no servidor |
| "A trilha não confere" | **não apague nada.** Guarde uma cópia dos dois bancos e compare com os e-mails semanais de `AUDITORIA_ENVIAR_PARA` |

## Se o servidor for invadido
1. Tire-o da internet, sem desligar.
2. Copie os dois bancos e `storage/logs` para análise.
3. Em **outro** servidor, instale do zero e restaure o último backup anterior à invasão.
4. Troque todas as senhas do `.env`, crie outra `BACKUP_CHAVE` e gere links de senha para a equipe.
5. Compare a auditoria com os e-mails semanais.
6. Se dados de associados podem ter vazado, a LGPD exige avisar a ANPD e as pessoas. Chame o jurídico do clube no mesmo dia.

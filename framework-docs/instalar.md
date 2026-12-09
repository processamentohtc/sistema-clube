# Instalar

Do servidor vazio ao sistema no ar, com HTTPS, backup e conferência. Os passos 1 a 8 são executados pelo GitHub em uma máquina limpa a cada envio (`tests/ensaio/instalar.sh`): se mudarem aqui, mudam lá.

Os comandos são para **Ubuntu 24.04** ou Debian equivalente, e servem para os dois casos:

| | Servidor no clube | Hospedagem externa |
|---|---|---|
| O que é preciso | um computador só para isto, sempre ligado, com nobreak | um servidor virtual (VPS) com 2 GB de memória |
| Como o associado chega | [passo 9](#9-no-clube-abrir-para-fora) | já está na internet |
| Se a internet do clube cai | a equipe continua usando | a equipe para |

> Hospedagem compartilhada comum não serve: o sistema precisa de um agendamento a cada minuto e de dois bancos. Windows Server deve funcionar, com outro servidor web, mas **não foi ensaiado**.

## Antes de começar
- [ ] Um endereço, como `sistema.clube.com.br`, apontando para o servidor (registro A no DNS).
- [ ] Um e-mail que possa enviar pelo sistema, com servidor, usuário e senha.
- [ ] Onde guardar a chave dos backups **fora** do servidor. Um cofre ou um gerenciador de senhas do clube.
- [ ] Onde copiar os backups fora do servidor.

## 1. Programas
```bash
sudo apt update
sudo apt install nginx postgresql composer git certbot cron \
  php8.3-fpm php8.3-cli php8.3-pgsql php8.3-mbstring php8.3-xml php8.3-curl
```
Em `/etc/php/8.3/fpm/php.ini`, deixe `expose_php = Off` e reinicie: `sudo systemctl restart php8.3-fpm`.

## 2. Dois bancos, dois usuários
Quem invadir um não alcança o outro. Troque as senhas por longas e diferentes.
```bash
sudo -u postgres psql
```
```sql
CREATE ROLE clube LOGIN PASSWORD 'troque-1';
CREATE ROLE clube_auditoria LOGIN PASSWORD 'troque-2';
CREATE DATABASE clube OWNER clube;
CREATE DATABASE clube_auditoria OWNER clube_auditoria;
REVOKE CONNECT ON DATABASE clube, clube_auditoria FROM PUBLIC;
```

## 3. O sistema
O servidor web lê o código e só escreve em `storage` e na pasta de backups.
```bash
sudo git clone https://github.com/processamentohtc/sistema-clube.git /srv/clube
cd /srv/clube
sudo composer install --no-dev --optimize-autoloader
sudo mkdir -p /var/backups/clube
sudo chown -R www-data:www-data storage /var/backups/clube
sudo chmod 700 /var/backups/clube
```

## 4. Configuração
```bash
sudo cp implantacao/env.exemplo .env
sudo chown root:www-data .env && sudo chmod 640 .env
php bin/console backup:chave        # copie a linha para o .env E para fora do servidor
sudo nano .env                      # endereço, bancos, backup; o e-mail fica para o passo 6
sudo -u www-data php bin/console db:migrate
sudo -u www-data php bin/console conta:administrador
```
**Nunca** rode `db:seed` aqui: ele cria contas com senhas conhecidas, e o sistema recusa.

## 5. Servidor web e certificado
```bash
sudo mkdir -p /var/www/letsencrypt
sudo certbot certonly --standalone -d sistema.clube.com.br \
  --pre-hook "systemctl stop nginx" --post-hook "systemctl start nginx"
sudo cp implantacao/nginx.conf /etc/nginx/conf.d/clube.conf
sudo nano /etc/nginx/conf.d/clube.conf     # troque o que está entre < >
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl restart nginx
```
O certificado se renova sozinho. O nginx do modelo serve **só** a pasta `public` e não registra endereços secretos nem buscas.

## 6. E-mail
No `.env`: `CORREIO_DSN=smtp://usuario:senha@servidor:587` e `CORREIO_REMETENTE=sistema@clube.com.br`. Caracteres especiais da senha vão codificados: `@` vira `%40`, `#` vira `%23`.
```bash
sudo -u www-data php bin/console correio:testar voce@exemplo.com
```
Se cair no lixo eletrônico, peça a quem cuida do domínio do clube para autorizar o servidor de envio (registros SPF, DKIM e DMARC).

Preencha também `AUDITORIA_ENVIAR_PARA` com um e-mail **fora do clube**, de alguém da diretoria. Ele recebe toda semana o código que prova que a auditoria não foi alterada.

## 7. Tarefas automáticas
O único agendamento. Faz o backup do dia, envia os e-mails e confere tudo.
```bash
sed "s#<PASTA>#/srv/clube#" implantacao/clube.cron | sudo tee /etc/cron.d/clube
sudo -u www-data php bin/console tarefas:rodar
```

## 8. Conferir
```bash
sudo -u www-data php bin/console ambiente:conferir --pela-internet
```
Ele diz o que falta e como resolver. **Só use de verdade quando terminar com "Pronto para o uso real".** Depois disso, o sistema repete a conferência todo dia e avisa o administrador.

Por fim, [experimente restaurar o backup](operar.md#restaurar). É a única prova de que ele serve.

## 9. No clube: abrir para fora
Escolha um:
- **Túnel de saída** (recomendado): um programa no servidor mantém uma conexão com um serviço que recebe os visitantes. Não abre portas no roteador e funciona com qualquer internet. Ponha em `APP_PROXIES` o endereço de onde o túnel chega, em geral `127.0.0.1`.
- **Porta liberada no roteador** (80 e 443) e um IP fixo contratado com a operadora.

Nos dois casos, faça o DNS **da rede interna** apontar o mesmo endereço direto para o servidor: a equipe continua trabalhando se a internet cair.

Para a área da equipe só abrir dentro do clube, preencha `APP_REDE_INTERNA` com a rede interna (como `192.168.0.0/24`) e confira de fora, pelo celular. Com túnel, isso só funciona se `APP_PROXIES` estiver certo.

> Este passo depende da rede de cada lugar e **não é ensaiado**. Teste com um celular fora do Wi-Fi.

## Antes de abrir aos associados
- [ ] Entrar com o administrador e criar as contas da equipe, cada uma com o próprio papel.
- [ ] Rever o que cada papel permite em **Usuários → Papéis e permissões**.
- [ ] Ler a Política de Privacidade em `/privacidade` com quem responde pelo jurídico do clube.
- [ ] Cadastrar um associado de teste, entrar no portal pelo celular e depois excluí-lo.

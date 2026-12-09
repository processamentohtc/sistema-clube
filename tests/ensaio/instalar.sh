#!/usr/bin/env bash
# Instalação de ensaio: segue framework-docs/instalar.md em uma máquina limpa, em modo de produção,
# e confere o resultado pela internet (aqui, um endereço que só esta máquina conhece). Roda no
# GitHub a cada envio. NÃO rode em um computador de verdade: mexe no nginx e no /etc/hosts.
set -euo pipefail

ENDERECO=sistema.clube.teste
PASTA=/srv/clube
ORIGEM=$(cd "$(dirname "$0")/../.." && pwd)
PHP_FPM=${PHP_FPM:?diga o socket do PHP, como unix:/run/php/php8.3-fpm.sock}
OFICINA=$(mktemp -d)
chmod 755 "$OFICINA"

passo() { printf '\n\033[1m== %s\033[0m\n' "$1"; }
falhou() { echo "FALHOU: $1" >&2; exit 1; }
console() { sudo -u www-data php "$PASTA/bin/console" "$@"; }
sql() { PGPASSWORD="$DB_PASS" psql -h 127.0.0.1 -U postgres -v ON_ERROR_STOP=1 -qAt "$@"; }

passo 'Bancos e usuários separados'
sql -c "CREATE ROLE clube LOGIN PASSWORD 'ensaio-1'" -c "CREATE ROLE clube_auditoria LOGIN PASSWORD 'ensaio-2'"
sql -c 'CREATE DATABASE ensaio OWNER clube' -c 'CREATE DATABASE ensaio_auditoria OWNER clube_auditoria'
sql -c 'REVOKE CONNECT ON DATABASE ensaio_auditoria FROM PUBLIC' -c 'REVOKE CONNECT ON DATABASE ensaio FROM PUBLIC'

passo 'Código, sem as ferramentas de desenvolvimento'
sudo mkdir -p "$PASTA" /var/backups/clube
git -C "$ORIGEM" archive HEAD | sudo tar -x -C "$PASTA"
sudo composer install --working-dir="$PASTA" --no-dev --optimize-autoloader --no-interaction --no-progress --quiet
sudo chown -R root:root "$PASTA"
sudo chown -R www-data:www-data "$PASTA/storage" /var/backups/clube
sudo chmod 700 /var/backups/clube

passo 'Configuração'
CHAVE=$(php "$PASTA/bin/console" backup:chave | sed -n 's/.*BACKUP_CHAVE=//p')
sed -e "s#^APP_URL=.*#APP_URL=https://$ENDERECO#" \
    -e 's#dbname=clube"#dbname=ensaio"#' -e 's#dbname=clube_auditoria"#dbname=ensaio_auditoria"#' \
    -e 's#^DB_PASS=.*#DB_PASS=ensaio-1#' -e 's#^AUDIT_DB_PASS=.*#AUDIT_DB_PASS=ensaio-2#' \
    -e "s#^BACKUP_CHAVE=.*#BACKUP_CHAVE=$CHAVE#" \
    -e 's#^CORREIO_DSN=.*#CORREIO_DSN=smtp://127.0.0.1:2525#' -e "s#^CORREIO_REMETENTE=.*#CORREIO_REMETENTE=sistema@$ENDERECO#" \
    "$PASTA/implantacao/env.exemplo" | sudo tee "$PASTA/.env" >/dev/null
sudo chown root:www-data "$PASTA/.env"
sudo chmod 640 "$PASTA/.env"

passo 'Antes de terminar, a conferência recusa'
console db:migrate >/dev/null
if console ambiente:conferir; then falhou 'a conferência aprovou uma instalação pela metade'; fi

passo 'Primeiro administrador'
printf 'Maria Diretora\nmaria@exemplo.com\nsaque e voleio\nsaque e voleio\n' | console conta:administrador

passo 'Certificado e servidor web'
openssl req -x509 -newkey rsa:2048 -nodes -days 2 -subj "/CN=$ENDERECO" -addext "subjectAltName=DNS:$ENDERECO" \
    -keyout "$OFICINA/chave.pem" -out "$OFICINA/certificado.pem" 2>/dev/null
sudo cp "$OFICINA/certificado.pem" /usr/local/share/ca-certificates/clube-ensaio.crt
sudo update-ca-certificates >/dev/null
echo "127.0.0.1 $ENDERECO outro.clube.teste" | sudo tee -a /etc/hosts >/dev/null
sed -e "s#<ENDERECO>#$ENDERECO#g" -e "s#<PASTA>#$PASTA#g" -e "s#<PHP>#$PHP_FPM#g" \
    -e "s#<CERTIFICADO>#$OFICINA/certificado.pem#g" -e "s#<CHAVE>#$OFICINA/chave.pem#g" \
    "$PASTA/implantacao/nginx.conf" | sudo tee /etc/nginx/conf.d/clube.conf >/dev/null
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl restart nginx

passo 'Tarefas automáticas, com o backup do dia'
php "$ORIGEM/tests/ensaio/smtp.php" 2525 "$OFICINA" >/dev/null 2>&1 &
trap 'kill %1 2>/dev/null || true' EXIT
sleep 1
console tarefas:rodar
sudo ls /var/backups/clube | grep -q '^clube-.*\.backup$' || falhou 'o backup do dia não foi feito'
# A linha do agendamento, executada como o cron a executaria.
LINHA=$(sed -n 's#^\* \* \* \* \* www-data ##p' "$PASTA/implantacao/clube.cron" | sed "s#<PASTA>#$PASTA#")
sudo -u www-data sh -c "$LINHA" || falhou 'a linha do agendamento não funciona'

passo 'A conferência aprova, por dentro e pela internet'
console ambiente:conferir --pela-internet

passo 'Servidor mal configurado é acusado'
sudo mv /etc/nginx/conf.d/clube.conf "$OFICINA/certo.conf"
sudo tee /etc/nginx/conf.d/clube.conf >/dev/null <<ERRADO
server {
    listen 443 ssl;
    server_name $ENDERECO;
    ssl_certificate $OFICINA/certificado.pem;
    ssl_certificate_key $OFICINA/chave.pem;
    root $PASTA; # o engano clássico: a pasta de cima
    location / { try_files \$uri @sistema; }
    location @sistema {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $PASTA/public/index.php;
        fastcgi_pass $PHP_FPM;
    }
}
ERRADO
sudo systemctl restart nginx
console ambiente:conferir --pela-internet >"$OFICINA/errado" && falhou 'aprovou um servidor que mostra arquivos privados'
grep 'ARQUIVOS PRIVADOS' "$OFICINA/errado" || falhou 'não disse que há arquivos à vista'
sudo mv "$OFICINA/certo.conf" /etc/nginx/conf.d/clube.conf
sudo systemctl restart nginx

passo 'E-mail'
console correio:testar maria@exemplo.com
curl -sS -o /dev/null -w '%{http_code} %{redirect_url}\n' -H 'Sec-Fetch-Site: same-origin' --data-urlencode 'email=maria@exemplo.com' "https://$ENDERECO/esqueci" \
    | grep -q "^303 https://$ENDERECO/esqueci/enviado" || falhou 'o pedido de senha nova não foi aceito'
console tarefas:rodar
LINK=$(cat "$OFICINA"/*.eml | tr -d '\r' | sed -e ':a' -e '/=$/N' -e 's/=\n//' -e 'ta' | grep -oE "https://$ENDERECO/senha/[a-f0-9]{64}" | head -1)
[ -n "$LINK" ] || { cat "$OFICINA"/*.eml; falhou 'o link não chegou por e-mail'; }
[ "$(curl -sS -o /dev/null -w '%{http_code}' "$LINK")" = 200 ] || falhou 'o link do e-mail não abre'

passo 'Acessos'
ver() { # o que se espera, e o pedido
    local esperado=$1; shift
    local veio; veio=$(curl -sS -o /dev/null -w '%{http_code} %{redirect_url}' "$@")
    [ "$veio" = "$esperado" ] || falhou "esperava [$esperado], veio [$veio]: $*"
}
ver "301 https://$ENDERECO/eventos" "http://$ENDERECO/eventos"
ver "301 https://$ENDERECO/eventos" -k https://outro.clube.teste/eventos
ver '401 ' "https://$ENDERECO/associados"
ver '404 ' "https://$ENDERECO/design-system"
ver '404 ' "https://$ENDERECO/hello/ensaio"
ver '404 ' "https://$ENDERECO/assets/../../.env"
curl -sS -D - -o /dev/null "https://$ENDERECO/entrar" | tr -d '\r' >"$OFICINA/cabecalhos"
grep -qi '^strict-transport-security: max-age=' "$OFICINA/cabecalhos" || falhou 'sem a instrução de só usar HTTPS'
if grep -qiE '^(server: nginx/|x-powered-by:)' "$OFICINA/cabecalhos"; then cat "$OFICINA/cabecalhos"; falhou 'o servidor conta a própria versão'; fi

# A pessoa entra, e o cookie só viaja por HTTPS.
curl -sS -c "$OFICINA/cookies" -o /dev/null -w '%{http_code} %{redirect_url}' -H 'Sec-Fetch-Site: same-origin' \
    --data-urlencode 'email=maria@exemplo.com' --data-urlencode 'senha=saque e voleio' "https://$ENDERECO/entrar" | grep -q "^302 https://$ENDERECO/" || falhou 'não entrou'
grep -qE "#HttpOnly_$ENDERECO.*TRUE.*" "$OFICINA/cookies" || falhou 'o cookie não é seguro'
[ "$(curl -sS -b "$OFICINA/cookies" -o /dev/null -w '%{http_code}' "https://$ENDERECO/associados?busca=52998224725")" = 200 ] || falhou 'a lista não abriu'

passo 'O registro de acessos não guarda segredos'
sudo grep -q 'GET /senha/(omitido)' /var/log/nginx/clube.log || falhou 'o acesso ao link não foi registrado'
if sudo grep -rqE '/senha/[a-f0-9]|52998224725' /var/log/nginx/; then falhou 'há um segredo no registro do servidor'; fi

passo 'Desastre: bancos novos, e o backup de volta'
sql -c 'CREATE DATABASE volta OWNER clube' -c 'CREATE DATABASE volta_auditoria OWNER clube_auditoria'
console backup:fazer
ARQUIVO=$(sudo ls /var/backups/clube | tail -1)
sudo sed -i -e 's#dbname=ensaio"#dbname=volta"#' -e 's#dbname=ensaio_auditoria"#dbname=volta_auditoria"#' "$PASTA/.env"
console backup:restaurar "/var/backups/clube/$ARQUIVO"
console tarefas:rodar
console ambiente:conferir --pela-internet
curl -sS -o /dev/null -w '%{http_code} %{redirect_url}' -H 'Sec-Fetch-Site: same-origin' \
    --data-urlencode 'email=maria@exemplo.com' --data-urlencode 'senha=saque e voleio' "https://$ENDERECO/entrar" | grep -q "^302 " || falhou 'a conta não voltou com o backup'

passo 'Ensaio completo'

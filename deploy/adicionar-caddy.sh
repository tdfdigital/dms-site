#!/usr/bin/env bash
# ------------------------------------------------------------------
# Acrescenta o site da DMS Calibrações numa VPS Ubuntu que usa
# CADDY (a mesma do Jornal Espaço e do lava jato). Só ACRESCENTA um bloco novo no Caddyfile, faz backup antes,
# valida e, se der qualquer erro, volta o arquivo original.
# Não mexe nos outros apps, não mexe no firewall.
#
# Uso (como root), com o projeto em /root/dms:
#   bash /root/dms/deploy/adicionar-caddy.sh novo.dmscalibracao.com.br
# ------------------------------------------------------------------
set -euo pipefail

DOMINIO="${1:-}"
ORIGEM="$(cd "$(dirname "$0")/.." && pwd)"
DESTINO="/var/www/dms"
CADDYFILE="/etc/caddy/Caddyfile"
PHPV="8.3"
SOCK="/run/php/php$PHPV-dms.sock"

[[ -z "$DOMINIO" ]] && { echo "Uso: bash deploy/adicionar-caddy.sh dominio"; exit 1; }
[[ $EUID -ne 0 ]] && { echo "Rode como root."; exit 1; }

echo "== Conferindo o Caddy (nada é alterado nesta etapa) =="
command -v caddy >/dev/null || { echo "PAREI: Caddy não encontrado."; exit 2; }
[[ -f "$CADDYFILE" ]] || { echo "PAREI: não existe $CADDYFILE. Mande esta tela para o Claude."; exit 2; }
EXEC="$(systemctl cat caddy 2>/dev/null | grep -E '^ExecStart=.+' | tail -n1 || true)"
echo "Caddy inicia com: $EXEC"
if [[ "$EXEC" != *"$CADDYFILE"* ]] || [[ "$EXEC" == *"--resume"* ]]; then
  echo "PAREI: o Caddy não está usando $CADDYFILE do jeito esperado. Mande esta tela para o Claude."; exit 2
fi
if grep -q "$DOMINIO" "$CADDYFILE"; then echo "PAREI: $DOMINIO já está no Caddyfile. Nada foi alterado."; exit 2; fi
echo "Sites atuais no Caddyfile:"; grep -E '^[^#[:space:]].*\{' "$CADDYFILE" || true

read -r -p $'\nPosso continuar? Os apps atuais não serão alterados. (s/n) ' OK
[[ "$OK" == "s" || "$OK" == "S" ]] || { echo "Cancelado."; exit 0; }

export DEBIAN_FRONTEND=noninteractive
echo "== Instalando PHP $PHPV (não afeta os apps em Node) =="
apt-get update -y
apt-get install -y php$PHPV-fpm php$PHPV-mysql php$PHPV-gd php$PHPV-curl php$PHPV-mbstring php$PHPV-xml php$PHPV-intl php$PHPV-cli unzip rsync git

echo "== Banco de dados =="
if systemctl is-active --quiet mysql || systemctl is-active --quiet mariadb; then
  echo "Já existe um servidor MySQL/MariaDB rodando: vou só criar um banco separado para a DMS."
else
  apt-get install -y mariadb-server
  systemctl enable --now mariadb
fi
DB_PASS="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 28)"
mysql -e "CREATE DATABASE IF NOT EXISTS dmscalibracao CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER IF NOT EXISTS 'dms'@'localhost' IDENTIFIED BY '$DB_PASS';"
mysql -e "ALTER USER 'dms'@'localhost' IDENTIFIED BY '$DB_PASS';"
mysql -e "GRANT SELECT,INSERT,UPDATE,DELETE,CREATE,ALTER,INDEX ON dmscalibracao.* TO 'dms'@'localhost'; FLUSH PRIVILEGES;"

echo "== Usuário próprio do site e arquivos =="
id dms >/dev/null 2>&1 || useradd --system --home "$DESTINO" --shell /usr/sbin/nologin dms
mkdir -p "$DESTINO"
rsync -a --exclude ".git/" "$ORIGEM/" "$DESTINO/"
rm -f "$DESTINO/app/config.php" "$DESTINO/dms.zip"
chown -R root:dms "$DESTINO"
chown -R dms:dms "$DESTINO/storage" "$DESTINO/public/uploads"
chown dms:dms "$DESTINO/app"
find "$DESTINO" -type d -exec chmod 750 {} \;
find "$DESTINO" -type f -exec chmod 640 {} \;
chmod 755 "$DESTINO"
find "$DESTINO/public" -type d -exec chmod 755 {} \;
find "$DESTINO/public" -type f -exec chmod 644 {} \;
# código pedido pelo instalador do site
openssl rand -hex 4 | tr 'a-f' 'A-F' > "$DESTINO/storage/codigo-instalacao.txt"
chown dms:dms "$DESTINO/storage/codigo-instalacao.txt"; chmod 600 "$DESTINO/storage/codigo-instalacao.txt"

echo "== PHP só da DMS =="
CADDY_USER="$(systemctl show -p User --value caddy 2>/dev/null || true)"; CADDY_USER="${CADDY_USER:-caddy}"
cat > /etc/php/$PHPV/fpm/pool.d/dms.conf <<POOL
[dms]
user = dms
group = dms
listen = $SOCK
listen.owner = $CADDY_USER
listen.group = $CADDY_USER
listen.mode = 0660
pm = ondemand
pm.max_children = 8
pm.process_idle_timeout = 30s
php_admin_value[upload_max_filesize] = 40M
php_admin_value[post_max_size] = 48M
php_admin_value[max_file_uploads] = 100
php_admin_value[memory_limit] = 256M
php_admin_value[max_execution_time] = 300
php_admin_value[open_basedir] = $DESTINO:/tmp
php_admin_value[disable_functions] = exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec
php_admin_flag[expose_php] = off
php_admin_flag[display_errors] = off
POOL
php-fpm$PHPV -t
systemctl enable --now php$PHPV-fpm
systemctl reload php$PHPV-fpm

echo "== Caddy: backup e bloco novo para $DOMINIO =="
BACKUP="$CADDYFILE.antes-da-dms.$(date +%Y%m%d%H%M%S)"
cp -a "$CADDYFILE" "$BACKUP"
cat >> "$CADDYFILE" <<CADDY

# ---- DMS Calibrações (adicionado em $(date +%F)) ----
$DOMINIO {
	root * $DESTINO/public
	encode zstd gzip
	request_body {
		max_size 48MB
	}
	header {
		X-Content-Type-Options nosniff
		Referrer-Policy strict-origin-when-cross-origin
		X-Frame-Options SAMEORIGIN
		-Server
	}
	@bloqueado path_regexp bloqueado ^/(uploads/.*\.(php[0-9]?|phtml|phar|html?|svg|js|cgi|pl|py|sh)|(.*/)?\.ht.*)$
	respond @bloqueado 403
	php_fastcgi unix/$SOCK
	file_server
}
CADDY

if ! caddy validate --config "$CADDYFILE" --adapter caddyfile; then
  echo "ERRO na configuração. Voltando o Caddyfile original (os apps não foram afetados)."
  cp -a "$BACKUP" "$CADDYFILE"
  exit 1
fi
if ! systemctl reload caddy; then
  echo "ERRO ao recarregar o Caddy. Voltando o original."
  cp -a "$BACKUP" "$CADDYFILE"; systemctl reload caddy || true
  exit 1
fi

echo "== Backup diário da DMS (banco + fotos, 14 dias) =="
mkdir -p /var/backups/dms && chmod 700 /var/backups/dms
cat > /etc/cron.daily/backup-dms <<CRON
#!/bin/sh
D=\$(date +%F)
mysqldump --single-transaction dmscalibracao | gzip > /var/backups/dms/banco-\$D.sql.gz
tar -czf /var/backups/dms/uploads-\$D.tar.gz -C $DESTINO/public uploads
find /var/backups/dms -type f -mtime +14 -delete
CRON
chmod 755 /etc/cron.daily/backup-dms

echo
echo "=============================================================="
echo " Pronto! O Caddy pega o HTTPS sozinho em alguns segundos."
echo " Abra https://$DOMINIO e preencha o instalador:"
echo "   Código de instalação: $(cat $DESTINO/storage/codigo-instalacao.txt)"
echo "   Servidor do banco: localhost   Banco: dmscalibracao   Usuário: dms"
echo "   Senha do banco: $DB_PASS"
echo " ANOTE a senha do banco num lugar seguro."
echo " Backup do Caddyfile antigo: $BACKUP"
echo "=============================================================="

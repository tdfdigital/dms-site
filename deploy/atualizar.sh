#!/usr/bin/env bash
# ------------------------------------------------------------------
# Atualiza o site da DMS com a versão mais nova do GitHub.
#   bash /root/dms/deploy/atualizar.sh
# Não mexe no banco, nas fotos enviadas (uploads), nos logs nem no app/config.php.
# ------------------------------------------------------------------
set -euo pipefail
ORIGEM="/root/dms"
DESTINO="/var/www/dms"
[[ $EUID -ne 0 ]] && { echo "Rode como root."; exit 1; }
[[ -d "$DESTINO" ]] || { echo "PAREI: $DESTINO não existe. Rode primeiro o deploy/adicionar-caddy.sh."; exit 2; }

echo "== Baixando a versão nova do GitHub =="
git -C "$ORIGEM" pull --ff-only

echo "== Copiando para o site (sem tocar em config, uploads, logs e sessões) =="
rsync -a --delete \
  --exclude 'app/config.php' --exclude 'public/uploads/' --exclude 'storage/' --exclude '.git/' \
  "$ORIGEM/" "$DESTINO/"
chown -R root:dms "$DESTINO"
chown -R dms:dms "$DESTINO/storage" "$DESTINO/public/uploads"
chown dms:dms "$DESTINO/app" "$DESTINO/app/config.php" 2>/dev/null || true
find "$DESTINO" -path "$DESTINO/public/uploads" -prune -o -path "$DESTINO/storage" -prune -o -type d -exec chmod 750 {} \;
find "$DESTINO" -path "$DESTINO/public/uploads" -prune -o -path "$DESTINO/storage" -prune -o -type f -exec chmod 640 {} \;
chmod 755 "$DESTINO"
find "$DESTINO/public" -path "$DESTINO/public/uploads" -prune -o -type d -exec chmod 755 {} \;
find "$DESTINO/public" -path "$DESTINO/public/uploads" -prune -o -type f -exec chmod 644 {} \;
chmod 640 "$DESTINO/app/config.php" 2>/dev/null || true
systemctl reload php8.3-fpm

echo "Pronto: $(git -C "$ORIGEM" log -1 --format='%h %s')"

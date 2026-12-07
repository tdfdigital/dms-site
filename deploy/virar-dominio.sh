#!/usr/bin/env bash
# ------------------------------------------------------------------
# Coloca o site novo no endereço principal (dmscalibracao.com.br).
# Rodar SÓ DEPOIS que o DNS do domínio já apontar para esta VPS.
#   bash /var/www/dms/deploy/virar-dominio.sh
# Faz backup do Caddyfile e volta o original se der qualquer erro.
# ------------------------------------------------------------------
set -euo pipefail
DOM="dmscalibracao.com.br"
CADDYFILE="/etc/caddy/Caddyfile"
DESTINO="/var/www/dms"
IP_VPS="$(curl -s -4 https://api.ipify.org || true)"

[[ $EUID -ne 0 ]] && { echo "Rode como root."; exit 1; }

echo "== Conferindo o DNS =="
for h in "$DOM" "www.$DOM"; do
  A="$(getent ahostsv4 "$h" | awk '{print $1}' | sort -u | tr '\n' ' ')"
  echo "  $h -> $A"
  if [[ -n "$IP_VPS" && "$A" != *"$IP_VPS"* ]]; then
    echo "PAREI: $h ainda não aponta para esta VPS ($IP_VPS). Espere o DNS atualizar e rode de novo."; exit 2
  fi
done
if getent ahostsv6 "$DOM" | grep -q ':'; then
  echo "AVISO: o domínio ainda tem endereço IPv6 (AAAA) apontando para outro lugar. Apague os registros AAAA no hPanel."
fi

echo "== Caddy: o site passa a responder em $DOM =="
if grep -Eq "^[[:space:]]*${DOM//./\\.}[[:space:]]*," "$CADDYFILE"; then
  echo "O Caddyfile já tem $DOM. Só confiro e recarrego."
  caddy validate --config "$CADDYFILE" --adapter caddyfile >/dev/null && systemctl reload caddy
else
if ! grep -Eq "^[[:space:]]*novo\.${DOM//./\\.}([[:space:]]|,|\{)" "$CADDYFILE"; then
  echo "PAREI: não achei o bloco novo.$DOM no Caddyfile. Linhas com o domínio:"; grep -n "$DOM" "$CADDYFILE" || true; exit 2
fi
BACKUP="$CADDYFILE.antes-da-virada.$(date +%Y%m%d%H%M%S)"
cp -a "$CADDYFILE" "$BACKUP"
python3 - "$CADDYFILE" "$DOM" <<'PY'
import re, sys
p, dom = sys.argv[1], sys.argv[2]
s = open(p).read()
pat = re.compile(r"^([ \t]*)novo\." + re.escape(dom) + r"[ \t]*\{[ \t]*\r?\n", re.M)
m = pat.search(s)
if not m:
    sys.exit("bloco não encontrado")
ind = m.group(1)
new = (f"{ind}{dom}, www.{dom}, novo.{dom} {{\n"
       f"{ind}\t@outros host www.{dom} novo.{dom}\n"
       f"{ind}\tredir @outros https://{dom}{{uri}} permanent\n")
s = s[:m.start()] + new + s[m.end():]
open(p, "w").write(s)
PY
if ! caddy validate --config "$CADDYFILE" --adapter caddyfile >/dev/null; then
  echo "ERRO na configuração. Voltando o original."; cp -a "$BACKUP" "$CADDYFILE"; exit 1
fi
systemctl reload caddy || { echo "ERRO ao recarregar. Voltando o original."; cp -a "$BACKUP" "$CADDYFILE"; systemctl reload caddy || true; exit 1; }
fi

echo "== Endereço oficial do site =="
sed -i "s#'site_url' => '[^']*'#'site_url' => 'https://$DOM'#" "$DESTINO/app/config.php"
grep "site_url" "$DESTINO/app/config.php"

echo "== Aguardando o certificado HTTPS (até 60 segundos) =="
for i in $(seq 1 12); do
  if curl -s -o /dev/null -w '%{http_code}' "https://$DOM/" | grep -q 200; then echo "HTTPS OK"; break; fi
  sleep 5
done

echo
echo "=============================================================="
echo " Pronto! O site novo está em https://$DOM"
echo " www.$DOM e novo.$DOM redirecionam para ele."
echo " Backup do Caddyfile: ${BACKUP:-(não precisou mudar)}"
echo "=============================================================="

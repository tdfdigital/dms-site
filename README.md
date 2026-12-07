# DMS Calibrações e Inspeções — site novo

O site foi refeito do zero em PHP 8.3 + MySQL. O site antigo era um Joomla de 2019 e foi invadido em novembro de 2026.
Esta versão não tem Joomla nem plugins, e nenhum arquivo do site antigo foi reaproveitado.
Do site antigo vieram só os textos (lidos do banco de dados) e as imagens, que foram conferidas e convertidas de novo.
Ele usa a mesma base do Jornal Espaço e da Marcelo Simon: painel em endereço secreto, verificação em duas etapas,
bloqueio de tentativas, "esqueci a senha" e fotos reprocessadas.

## Pastas

| Pasta | O que tem |
|---|---|
| `public/` | Única pasta aberta para a internet (index.php, CSS, JS e fotos em `uploads/`) |
| `app/` | Código do site e do painel (bloqueado para a internet) |
| `storage/` | Logs e sessões (bloqueado) |
| `install/` | Estrutura do banco, conteúdo do site antigo (`conteudo.json`) e imagens tratadas |
| `tools/` | Criar/trocar senha de administrador pelo terminal |
| `deploy/` | Scripts de instalação na VPS |

## 1. Criar o endereço de teste

O DNS de dmscalibracao.com.br fica na **Hostinger** (hPanel → Domínios → DNS → dmscalibracao.com.br).
Registro já criado em 07/12/2026:

| Tipo | Nome | Aponta para | TTL |
|---|---|---|---|
| A | `novo` | `189.24.19.60` | 3600 |

Não mexa nos outros registros, principalmente os **MX** (e-mails comercial@ etc. continuam na Hostinger).

## 2. Instalar na VPS (a mesma do Jornal Espaço e da Marcelo Simon)

O código fica no GitHub (`tdfdigital/dms-site`, privado). A VPS baixa direto de lá com uma **chave de leitura**
(deploy key), que só lê este repositório.

**Primeira vez** — na VPS (`ssh root@189.24.19.60`):
```
ssh-keygen -t ed25519 -N "" -f /root/.ssh/dms_deploy -C "vps-dms"
cat /root/.ssh/dms_deploy.pub
```
Copie a linha que aparecer e cole no GitHub em **dms-site → Settings → Deploy keys → Add deploy key**
(título: `VPS`, **sem** marcar "Allow write access"). Depois, ainda na VPS:
```
cat >> /root/.ssh/config <<'CFG'
Host github-dms
  HostName github.com
  User git
  IdentityFile /root/.ssh/dms_deploy
  IdentitiesOnly yes
CFG
cd /root && git clone git@github-dms:tdfdigital/dms-site.git dms
bash /root/dms/deploy/adicionar-caddy.sh novo.dmscalibracao.com.br
```
O script mostra os sites atuais e pergunta antes de mudar algo. Ele faz backup do Caddyfile, acrescenta só o bloco
da DMS e volta o arquivo original se der qualquer erro. O site ganha usuário Linux, PHP e banco próprios.

No final ele mostra o **código de instalação** e a **senha do banco**. Abra `https://novo.dmscalibracao.com.br`,
preencha o instalador e **guarde o endereço secreto do painel** que aparece no fim.
Na instalação, os 5 serviços, 15 produtos, slides, diferenciais e páginas do site antigo já entram sozinhos.

**Atualizações** (depois que algo novo for enviado ao GitHub):
```
bash /root/dms/deploy/atualizar.sh
```

## 3. Colocar no endereço principal

Quando aprovar o site novo:
1. No hPanel, no DNS de dmscalibracao.com.br, apague o **ALIAS `@`** (aponta para o CDN da Hostinger) e o
   **CNAME `www`**, e crie no lugar **A `@` → 189.24.19.60** e **A `www` → 189.24.19.60**.
   **Não mexa nos MX, TXT (SPF/DMARC) nem nos CNAME de e-mail** (`hostingermail-*`, `autodiscover`, `autoconfig`).
2. Depois que o DNS atualizar, na VPS: `bash /var/www/dms/deploy/virar-dominio.sh`

Os endereços antigos (`/index.php/servicos/...`, `/index.php/produtos/...`, `/index.php/contato`) são redirecionados
sozinhos para os novos, então o Google e links antigos continuam funcionando.

## Painel

- **Serviços** e **Produtos**: nome, resumo, descrição, fotos, especificação técnica ("Nome: valor" por linha) e listas.
- **Slides** da página inicial e **Diferenciais**.
- **Páginas**: Empresa, Contato, Política de privacidade e outras que quiser criar.
- **Mensagens** do formulário de contato (também chegam por e-mail se o SMTP estiver configurado).
- **Usuários**: Administrador (tudo) e Funcionário (cadastra e edita, mas não exclui nada).
- **Configurações**: telefone, WhatsApp, endereço, horário, missão/visão/valores, redes sociais, logo e e-mail de envio.

E-mail de envio (Hostinger): servidor `smtp.hostinger.com`, porta `465`, e-mail e senha de uma caixa do domínio.

## Backup

Todo dia a VPS guarda o banco e as fotos em `/var/backups/dms` (14 dias).

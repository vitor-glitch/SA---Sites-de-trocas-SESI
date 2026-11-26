# Segurança

- Prepare statements e PDO sem emulação.
- Sessões usam cookies HttpOnly, SameSite=Lax e Secure em HTTPS.
- Operações mutáveis usam CSRF.
- Senhas usam `password_hash`/`password_verify`.
- Uploads são validados por tamanho, MIME real e geram nomes aleatórios.
- Apenas a faixa institucional é aceita no cadastro público.
- A desativação manual de contas por administradores é necessária até existir integração autorizada com identidade institucional.
- Interações administrativas em conversas privadas exigem justificativa e registro em `admin_audit_logs`.

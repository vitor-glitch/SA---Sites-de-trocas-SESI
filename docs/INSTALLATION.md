# Instalação do TrocAI

## Ubuntu Server

1. Instale Apache, PHP 8.1+, MySQL/MariaDB e extensões `pdo_mysql`, `mbstring`, `fileinfo`.
2. Crie o banco: `mysql -u root -p < database/schema.sql`.
3. Configure um virtual host apontando `public/` para Apache.
4. Habilite `rewrite`, `headers` e `proxy_wstunnel` se usar WSS.
5. Copie `.env.example` para as variáveis do ambiente do servidor. Não exponha o arquivo `.env`.
6. Execute `php scripts/archive_expired_swaps.php` manualmente para testar.
7. Inicie `php websocket/server.php` como serviço supervisado.

## Permissões

Conceda escrita somente aos diretórios `storage/uploads` e `storage/backups` para o usuário do Apache. A raiz pública não deve acessar credenciais ou backups.

## SMTP

Configure o SMTP por variáveis de ambiente. Um adaptador SMTP real deve ser instalado somente antes da publicação; neste estágio os tokens de recuperação ficam registráveis no log por segurança operacional, não por e-mail.

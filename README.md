# TrocaAÍ

Plataforma web em PHP puro para trocas e interesses entre estudantes do SENAI de Joinville.

## Arquitetura

- PHP 8.1+, MVC, PDO/MySQL
- Apache, sessões seguras e CSRF
- WebSocket PHP independente em `websocket/server.php`
- PWA com manifest e service worker
- Arquivos enviados em `storage/uploads`, fora da raiz pública

## Instalação rápida

1. Importe `database/schema.sql` no MySQL.
2. Configure Apache para apontar `public/` como DocumentRoot.
3. Configure variáveis de ambiente usando `.env.example`.
4. Ajuste `config/database.php` se necessário.
5. Crie o diretório `storage/uploads/swaps` com permissões para o Apache.
6. Inicie o WebSocket com `php websocket/server.php`.

As contas administrativas e da direção devem ser criadas diretamente no banco ou por uma implementação administrativa autenticada. O cadastro público cria somente estudantes.

Consulte `docs/INSTALLATION.md` e `docs/DEPLOYMENT.md`.

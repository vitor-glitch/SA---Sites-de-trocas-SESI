# Publicação

A publicação externa depende de autorização da infraestrutura do SENAI. Não exponha MySQL à internet.

## HTTPS e domínio

Use um DNS autorizado apontando para o endereço público, NAT/redirecionamento para a porta 443 da VM e um certificado TLS válido. Configure o virtual host apenas com DocumentRoot em `public/`.

## WebSocket

Disponibilize WSS em `/ws` por proxy reverso Apache para `127.0.0.1:8080`. Configure os módulos `proxy` e `proxy_wstunnel` e reinicie Apache.

## Cron

Em `crontab -e` do usuário autorizado:

```cron
0 3 * * * php /var/www/trocai/scripts/archive_expired_swaps.php >> /var/www/trocai/storage/logs/cron.log 2>&1
0 2 * * * php /var/www/trocai/scripts/backup.php >> /var/www/trocai/storage/logs/backup.log 2>&1
5 0 1 * * php /var/www/trocai/scripts/monthly_ranking_reset.php >> /var/www/trocai/storage/logs/ranking.log 2>&1
```

Backups devem ser copiados diariamente para armazenamento externo, com testes periódicos de restauração.

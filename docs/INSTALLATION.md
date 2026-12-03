# Instalação do TrocAÍ (Ubuntu Server / máquina virtual)

## 1. Pacotes

```bash
sudo apt update
sudo apt install -y apache2 mariadb-server php libapache2-mod-php php-mysql php-mbstring
```

## 2. Banco de dados

No Ubuntu o usuário `root` do MySQL/MariaDB **não aceita login com senha pela aplicação**
(usa `auth_socket`). Por isso crie um usuário próprio:

```bash
sudo mysql < database/schema.sql
sudo mysql -e "CREATE USER 'trocai'@'localhost' IDENTIFIED BY 'troque-esta-senha'; GRANT ALL ON trocai.* TO 'trocai'@'localhost';"
```

## 3. Arquivo .env

```bash
cp .env.example .env
nano .env   # coloque a mesma senha do passo 2
```

O `.env` fica na raiz do projeto (fora de `public/`).

## 4. Apache

O DocumentRoot precisa ser a pasta `public/`. Exemplo com o projeto em `/var/www/trocai`:

```apache
<VirtualHost *:80>
    DocumentRoot /var/www/trocai/public
    <Directory /var/www/trocai/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Salve em `/etc/apache2/sites-available/trocai.conf` e rode:

```bash
sudo a2dissite 000-default && sudo a2ensite trocai && sudo systemctl reload apache2
```

## 5. Permissões de upload

```bash
sudo chown -R www-data:www-data /var/www/trocai/storage
```

## 6. Administrador

```bash
php scripts/create_admin.php admin@estudante.sesisenai.org.br "Administrador TrocAÍ" SUA_SENHA admin
```

Use `director` no último argumento para criar uma conta da direção. Também dá para transformar uma conta
existente em direção pelo Painel Admin → Usuários → “Tornar direção”.

Admin e direção são **equipe da escola**: moderam o site, mas não participam das trocas. Essas contas
não criam anúncios, não favoritam, não conversam com alunos, não confirmam/avaliam trocas e não pedem
retirada em Achados e Perdidos (os botões somem e o servidor recusa mesmo se tentarem pelo link).
Alunos também não conseguem abrir conversa com contas da equipe.

## 7. Teste

Acesse `http://IP-DA-VM/` (no VirtualBox, use rede Host-only/Bridge ou redirecionamento de porta).
Erros aparecem em `/var/log/apache2/error.log`.

## WebSocket (opcional)

`php websocket/server.php` — inicie como serviço supervisionado se for usar.

## Atualizando um banco que já existe

Se o banco foi criado antes desta versão, rode as migrações uma vez:

```bash
sudo mysql trocai < database/migrations/001_recuperacao_sem_email.sql
sudo mysql trocai < database/migrations/002_corrige_acentos.sql
sudo mysql trocai < database/migrations/003_confirmacao_troca.sql
sudo mysql trocai < database/migrations/004_achados_e_perdidos.sql
```

## Senhas sem e-mail

O sistema não depende de e-mail:

- **Cadastro:** a conta já nasce ativa (`APP_AUTO_ACTIVATE=1`; use `0` para o admin aprovar cada conta).
  O aluno recebe um **código de recuperação** (ex.: `ABCD-EFGH-JK23`) que aparece uma única vez.
- **Esqueci minha senha:** e-mail + código de recuperação + nova senha. Depois de usado, um novo código é mostrado.
- **Perdeu o código:** no Painel Admin → Usuários → “Código de senha”, o admin gera um código temporário
  (24h, uso único) e entrega pessoalmente ao aluno.
- **Logado:** Configurações → “Trocar senha” ou “Gerar novo código”.
- **Proteção:** após 5 tentativas erradas (login ou código) em 15 minutos, o e-mail fica bloqueado nesse IP por 15 minutos.
- Contas antigas, sem código, recebem um no próximo login.

## Trocas, avaliações e ranking

1. Na página do anúncio, o dono escolhe com quem trocou (entre quem conversou com ele) ou quem conversou pede a confirmação.
2. A outra pessoa confirma. Só então a troca é concluída e os dois ganham pontos.
3. Cada um avalia o outro uma vez (1 a 5 estrelas + comentário); aparece no perfil.

Pontos (tabela `ranking_settings`): troca concluída 100, primeira troca +50, avaliação recebida de 4–5 estrelas +25.
O ranking mostra só o mês atual, então zera sozinho no dia 1º. O pódio do mês anterior é gravado em
`ranking_winners` na primeira visita à página de ranking do mês (ou pelo `scripts/monthly_ranking_reset.php`).

## Achados e perdidos

1. A direção cadastra o objeto no **Painel da direção** (nome, descrição, local, data e foto opcional).
2. O objeto aparece para os alunos na aba **Achados e Perdidos**.
3. O aluno retira o objeto na direção e clica em **“Retirei este objeto”** (com mensagem opcional).
4. A direção vê a solicitação no painel e clica em **Confirmar retirada** ou **Recusar** (com motivo).
   Ao confirmar, o objeto sai da lista, vai para “Devolvidos recentemente” com o nome de quem retirou,
   e outras solicitações do mesmo objeto são recusadas automaticamente.
5. Objetos cadastrados por engano, descartados ou doados podem ser removidos da lista.

Só a conta da **direção** cadastra, confirma, recusa e remove objetos. O administrador abre o
Painel da direção apenas para acompanhar (sem botões de ação), já que não fica na escola.

### Conta de exemplo da direção (para demonstração)

```bash
php scripts/demo_direcao.php
```

Cria (ou reativa) a conta `diretora.exemplo@sesisenai.org.br` com a senha `Direcao@2026` e publica
3 objetos de exemplo em Achados e Perdidos. Para outra senha: `php scripts/demo_direcao.php NOVA_SENHA`.
Pode rodar de novo sem duplicar nada. Depois da apresentação, suspenda a conta no Painel Admin ou troque a senha.

## Suporte

- Alunos e direção abrem chamados em **Suporte** (menu do topo), escolhendo a categoria e descrevendo o problema.
- O admin vê os chamados em **Suporte** (ou Painel Admin → Suporte), responde e muda a situação:
  Aberto, Em análise, Resolvido ou Fechado. A aba “Pendentes” mostra os abertos e em análise.
- O aluno vê a resposta no próprio chamado (“Suporte respondeu”) e pode responder de volta;
  se estava Resolvido, volta para Aberto. Chamados Fechados não aceitam novas mensagens.

## Avisos, mensagens e favoritos

- **🔔 Avisos** (topo): pedido de confirmação de troca, avaliação recebida, resposta do suporte, decisão da
  direção sobre retirada, anúncio removido. Admin recebe aviso de chamado novo; direção, de pedido de retirada.
  Clicar no aviso leva à página certa e marca como lido.
- **Mensagens** mostra quantas mensagens não lidas existem; o chat busca mensagens novas a cada 4 segundos,
  sem recarregar a página (não precisa de WebSocket).
- **Favoritos**: em Trocas → aba “★ Favoritos”. No anúncio, o botão mostra se já está nos favoritos.

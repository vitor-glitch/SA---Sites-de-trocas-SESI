<?php
return [
    'name' => 'TrocaAÍ',
    'timezone' => 'America/Sao_Paulo',
    'allowed_email_domain' => '@estudante.sesisenai.org.br',
    'base_url' => getenv('APP_URL') ?: 'http://localhost/SA/TrocAI/public',
    'upload_max_bytes' => 5 * 1024 * 1024,
    'session_name' => 'trocai_session',
];

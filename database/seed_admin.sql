-- Execute somente durante a instalação. Substitua os valores pelo usuário autorizado.
-- A senha abaixo é um exemplo temporário e deve ser substituída imediatamente.
INSERT INTO users(email,password_hash,full_name,public_name,role,status,email_verified_at)
VALUES('admin@estudante.sesisenai.org.br','$2y$10$replace-with-password_hash-output','Administrador TrocAI','Administrador','admin','active',NOW());

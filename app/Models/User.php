<?php
class User {
 private PDO $pdo;
 public function __construct(PDO $pdo){$this->pdo=$pdo;}
 public function findByEmail(string $email): ?array{$s=$this->pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1');$s->execute([mb_strtolower(trim($email))]);return $s->fetch() ?: null;}
 public function find(int $id): ?array{$s=$this->pdo->prepare('SELECT * FROM users WHERE id=? LIMIT 1');$s->execute([$id]);return $s->fetch() ?: null;}
 public function create(array $d): int{$s=$this->pdo->prepare('INSERT INTO users(email,password_hash,full_name,public_name,role,status,email_verified_at,created_at,updated_at) VALUES(?,?,?,?,?,?,NULL,NOW(),NOW())');$status=(getenv('APP_AUTO_ACTIVATE')===false||getenv('APP_AUTO_ACTIVATE')==='1')?'active':'pending';$public=$this->publicName($d['full_name']);$s->execute([mb_strtolower(trim($d['email'])),password_hash($d['password'],PASSWORD_DEFAULT),trim($d['full_name']),$public,'student',$status]);return (int)$this->pdo->lastInsertId();}
 public function publicName(string $full): string{$parts=preg_split('/\s+/u',trim($full)) ?: [];if(count($parts)===1)return $parts[0];if(count($parts)>=3)return $parts[0].' '.mb_substr($parts[1],0,1).'. '.$parts[count($parts)-1];return $parts[0].' '.$parts[count($parts)-1];}
}

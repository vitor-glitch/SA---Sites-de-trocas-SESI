<?php
class LostFoundController{private PDO $pdo;public function __construct(PDO $pdo){$this->pdo=$pdo;}public function index(){require_auth();$s=$this->pdo->query("SELECT * FROM lost_found WHERE status='available' ORDER BY created_at DESC")->fetchAll();view('lost-found/index',['title'=>'Achados e Perdidos','items'=>$s]);}}

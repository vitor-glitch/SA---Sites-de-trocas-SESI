<?php
class PageController{public function __construct(PDO $pdo){}public function terms(){view('terms',['title'=>'Termos de Uso']);}public function privacy(){view('privacy',['title'=>'Política de Privacidade']);}}

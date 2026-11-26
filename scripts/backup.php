<?php
require dirname(__DIR__) . '/app/Helpers/bootstrap.php';
$db=require dirname(__DIR__) . '/config/database.php';
$date=date('Y-m-d_H-i-s');$dir=dirname(__DIR__).'/storage/backups';if(!is_dir($dir))mkdir($dir,0750,true);$path=$dir.'/database_'.$date.'.sql';
$command=sprintf('mysqldump --host=%s --port=%s --user=%s --password=%s %s > %s',$db['host'],$db['port'],escapeshellarg($db['username']),escapeshellarg($db['password']),escapeshellarg($db['database']),escapeshellarg($path));
exec($command,$out,$code);$status=$code===0?'success':'failed';$i=$pdo->prepare('INSERT INTO backup_records(backup_type,status,storage_path,details,started_at,finished_at) VALUES("database",?,?,?,?,NOW())');$i->execute([$status,$code===0?$path:null,$code===0?'Backup concluído':'Falha no mysqldump',date('Y-m-d H:i:s')]);exit($code);

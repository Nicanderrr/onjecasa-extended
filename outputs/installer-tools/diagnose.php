<?php
try {
 $root = __DIR__.'/../windows-installer-20261203-101716/payload';
 $data=json_decode(file_get_contents(__DIR__.'/smoke-input.json'),true);
 echo 'JSON: '.json_last_error_msg().PHP_EOL;
 $secret=trim(file_get_contents($root.'/data/db-secret'));
 $pdo=new PDO('mysql:host=127.0.0.1;port=33067;charset=utf8mb4','root',$secret);
 echo 'DB connection OK'.PHP_EOL;
} catch (Throwable $e) {echo get_class($e).' code='.$e->getCode().PHP_EOL;}

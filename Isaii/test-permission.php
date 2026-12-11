<?php
$folder = "D:/Projects/Isaii/backend/bootstrap/cache";
var_dump(is_dir($folder));
var_dump(is_writable($folder));
$result = file_put_contents($folder . "/php-test.txt", "test");
var_dump($result);
?>

<?php
require_once __DIR__ . '/../../../config/init.php';

$session->logout();

header('Location: /login', true, 302);
exit();
?>
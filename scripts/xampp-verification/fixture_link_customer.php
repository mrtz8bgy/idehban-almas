<?php

// fixture آزمون: اتصال کاربر (با موبایل) به پرونده مشتری با همان موبایل — پنل UI برای این کار ندارد
[$_, $db, $mobile] = $argv;
$p = new PDO("mysql:host=127.0.0.1;dbname=$db", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$u = $p->prepare('select id from users where mobile = ?');
$u->execute([$mobile]);
$uid = $u->fetchColumn();
$c = $p->prepare('update customers set user_id = ? where mobile = ? and user_id is null');
$c->execute([$uid, $mobile]);
echo "user #$uid linked to customer with mobile $mobile (rows: {$c->rowCount()})\n";

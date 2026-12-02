<?php

// 在 /user 登录路由组内替换旧的 /shared_account 路由，不要重复注册。
$this->get('/shared_account', App\Controllers\UserController::class . ':sharedAccounts');

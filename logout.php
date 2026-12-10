<?php
require_once 'db.php';

sg_logout();
sg_session_start();
sg_flash('success', 'Вы вышли из аккаунта.');
sg_redirect('index.php');

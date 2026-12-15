<?php
$token = trim($_GET['token'] ?? '');
$verify = "SELECT id FROM users WHERE verify_token = '$token' AND is_verified = 0 LIMIT 1";

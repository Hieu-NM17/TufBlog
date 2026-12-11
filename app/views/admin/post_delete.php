<?php
require __DIR__ . '/../../config/database.php';
$id = $_GET['id'];
$sql = "DELETE from `posts` where id = $id";
$result = mysqli_query($conn, $sql);
header('Location: index.php?page=posts');
exit;
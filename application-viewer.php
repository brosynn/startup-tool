<?php 
require_once 'config.php'; 

$offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0; 

$result = $conn->query("SELECT COUNT(*) AS total FROM orgmembers");
$row = $result->fetch_assoc();
$total = (int)$row['total']; 

if ($total > 0 && $offset >= $total) {
    $offset = $total - 1;
}
?>
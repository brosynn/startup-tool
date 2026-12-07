<?php 
require_once 'config.php'; 

if (isset($_SESSION['selected_org'])) 
    {
        $selected_org = $_SESSION['selected_org'];
    }

$offset = isset($_GET['offset']) ? max(1, (int)$_GET['offset']) : 1; 

$result = $conn->query("SELECT COUNT(*) AS total FROM orgmembers");
$row = $result->fetch_assoc();
$total = (int)$row['total']; 

if ($total > 0 && $offset >= $total) {
    $offset = $total - 1;
}

echo $selected_org['id'] . "\n";
echo $offset;

$sql = "SELECT 
    questions.title, 
    responses.response 
FROM questions 
JOIN responses ON responses.q_id = questions.id 
JOIN organizations ON questions.org_id = organizations.id 
WHERE organizations.id = ? 
ORDER BY questions.id, responses.id 
LIMIT 2 OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $selected_org['id'], $offset);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Query ran, but 0 rows matched.";
}


while ($row = $result->fetch_assoc()) {
    // Access each title and response individually inside the loop
    echo "<h3>" . htmlspecialchars($row['title']) . "</h3>";
    echo "<p>" . htmlspecialchars($row['response']) . "</p>";
}


?>
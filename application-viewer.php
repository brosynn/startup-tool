<?php 
require_once 'config.php'; 

if (isset($_SESSION['selected_org'])) 
    {
        $selected_org = $_SESSION['selected_org'];
    }

$offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0; 

$result = $conn->query("SELECT COUNT(*) AS total FROM orgmembers");
$row = $result->fetch_assoc();
$total = (int)$row['total']; 

if ($total > 0 && $offset >= $total) {
    $offset = $total - 1;
}

$sql = "SELECT 
    questions.title, 
    responses.response 
FROM questions 
LEFT JOIN responses 
    ON responses.q_id = questions.id 
    AND responses.app_id = (
        SELECT DISTINCT responses.app_id 
        FROM responses 
        JOIN questions q ON responses.q_id = q.id 
        WHERE q.org_id = ? 
        ORDER BY responses.app_id ASC 
        LIMIT 1 OFFSET ?
    )
WHERE questions.org_id = ? 
ORDER BY questions.id ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $selected_org['id'], $offset, $selected_org['id']);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Query ran, but 0 rows matched.";
}

echo "<h1>Application Viewer</h1>";
echo "<h2>Application #" . $offset+1 . "</h2>";
while ($row = $result->fetch_assoc()) {
    // Access each title and response individually inside the loop
    echo "<h3>" . htmlspecialchars($row['title']) . "</h3>";
    echo "<p>" . htmlspecialchars($row['response']) . "</p>";
}


?>
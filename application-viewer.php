<?php 
require_once 'config.php'; 

if (isset($_SESSION['selected_org'])) 
    {
        $selected_org = $_SESSION['selected_org'];
    }

$offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0; 

if (isset($_POST['status'])) // make an sql qury using user and org ids to determain actual id of application in table to pass into function
{
  $stmt = $conn->prepare("SELECT id FROM orgmembers WHERE user_id = ? AND org_id = ?");
  $stmt->bind_param("ii", $_POST['u_id'], $selected_org['id']); 
  $stmt->execute();
  $result = $stmt->get_result();
  $member = $result->fetch_assoc();

  orgJoinHandle($member['id'], $_POST['status']);

}


$step = 1; 
$prevOffset = max(0, $offset - $step);
$nextOffset = $offset + $step;

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM orgmembers WHERE org_id = ?");
$stmt->bind_param("i", $selected_org['id']);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total = (int)$row['total'];

$stmt->close();

if ($offset > $total - 1) {
    header("Location: ?offset=0");
    exit(); // Always stop the script after a redirect
}


$sql = "SELECT 
    questions.title, 
    responses.response, 
    responses.user_id, 
    orgmembers.status 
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
LEFT JOIN orgmembers 
    ON orgmembers.user_id = responses.user_id 
    AND orgmembers.status = 0 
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
    $u_id = $row['user_id'];
}


?>

<style>
  .btn {
    display: inline-block;
    padding: 8px 16px;
    background-color: #007bff;
    color: white;
    text-decoration: none;
    border-radius: 4px;
    font-family: sans-serif;
  }
  .btn:hover {
    background-color: #0056b3;
  }
  .btn.disabled {
    background-color: #cccccc;
    pointer-events: none; /* Prevents clicking when offset is 0 */
  }

</style>

<!-- The Buttons -->
<a href="?offset=<?= $prevOffset ?>" class="btn <?= ($offset === 0) ? 'disabled' : '' ?>">
  Previous
</a>

<a href="?offset=<?= $nextOffset ?>" class="btn">
  Next
</a>


<form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>" method="POST">
    <h2>Accept or Deny Application:</h2>
    <strong><label for="accept">Accept</label>
    <input name="status" type="radio" value="1" required><br>
    <label for="deny">Deny</label>
    <input name="status" value="2" type="radio" required></strong><br>
    <input type="hidden" name="u_id" value="<?= htmlspecialchars($u_id) ?>">
    <button type="submit" onclick="window.location.href='application-viewer.php'">Submit</button>
</form>

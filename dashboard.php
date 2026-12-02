<?php
require_once 'config.php';
include 'login-check.php';

function getPosts() {
    $sql = "SELECT * FROM posts"; // will later add parameters that limit post viewing to specific org and role

}
include 'header.php';
?>
    <h1>Welcome to your Dashboard!</h1>
    <p>I hate you</p>
    <button onclick="window.location.href='post-creation.php'">Create Post</button>
    <button onclick="window.location.href='org-creation.php'">Create Organization</button>
    <button onclick="window.location.href='org-join.php'">Join Organization</button>
    <div id="posts">
        <?php ?>
    </div>
    <button onclick="window.location.href='logout.php'">Log Out</button>
<?php include 'footer.php'; ?>
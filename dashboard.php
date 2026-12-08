<?php
require_once 'config.php';
include 'login-check.php';

$post_list = getViewablePosts($_SESSION['user_id']);
include 'header.php';
?>
    <h1>Welcome to your Dashboard!</h1>
    <p>I hate you</p>
    <button onclick="window.location.href='post-creation.php'">Create Post</button>
    <button onclick="window.location.href='org-creation.php'">Create Organization</button>
    <button onclick="window.location.href='org-join.php'">Join Organization</button>
    <div id="posts">
        <?php foreach($post_list as $post) { echo arrayToString($post);
            $post_info = postInfo($post);?>
            <div class="post">
                <h1><?php echo $post['title']?></h1>
                <h2><?php echo userIDtoName($post['author']);?></h2>
                <p><?php echo $post['text']?></p>
                <img src="<?php echo getFileSource($post['file']);?>">
            </div>
        <?php }?>
    </div>
    <button onclick="window.location.href='logout.php'">Log Out</button>
<?php include 'footer.php'; ?>
<?php
require_once 'config.php';
require_once 'login-check.php';

$post_list = getViewablePosts($_SESSION['user_id']);
include 'header.php'; ?>
    <h1>Welcome to your Dashboard!</h1>
    <p><?php openABrowser(); ?></p>
    <button onclick="window.location.href='post-creation.php'">Create Post</button>
    <button onclick="window.location.href='org-creation.php'">Create Organization</button>
    <button onclick="window.location.href='org-join.php'">Join Organization</button>
    <button onclick="window.location.href='manage-roles.php'">Manage Roles</button>
    <button onclick="window.location.href='logout.php'">Log Out</button>
    <div id="posts">
        <?php foreach($post_list as $post) :
            $post_info = postInfo($post);?>
            <div class="post" onclick="window.location.href='post-viewer.php?post=<?php echo $post; ?>'">
                <h1><?php echo $post_info['title'];?></h1>
                <h2><?php echo userIDtoName($post_info['author']);?></h2>
                <p><?php echo $post_info['text'];?></p>
                <img src="<?php if(isset($post_info['file'])) {
                echo getFileSource($post_info['file']);
                } ?>">
            </div>
        <?php endforeach; ?>
    </div>
    <button onclick="window.location.href='logout.php'">Log Out</button>
<?php include 'footer.php'; ?>
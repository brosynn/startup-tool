<?php require_once 'config.php';
require_once 'login-check.php';
include 'header.php';
userInfo($_SESSION['user_id']);
?>
    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>" method="POST">
        <select name="org" id="org">
            <?php 
                $orgs = getUserOrgs($_SESSION['user_id'], 1);
                foreach($orgs['ids'] as $index => $org) { ?>
                <option value="<?php echo $orgs['ids'][$index]; ?>" <?php
                if ($index == 0) {
                    echo "selected";
                }
                ?>><?php echo $orgs['names'][$index];?></option>
            <?php } ?>
        </select>
    </form>
<?php include 'footer.php';?>
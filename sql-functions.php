<?php 
require_once 'config.php';

function userInfo(int $user) {
    $cols = getUserCols($user);
    $orgs = getUserOrgs($user, 1);
    $roles = getUserRoles($user);

    echo "Username: " . $cols[0] . "<br>First Name: " . $cols[1] . "<br>Last Name: " . $cols[2];
    echo "<br>Organization IDs: " . arrayToString($orgs['ids']) . "<br>Organization Names: " . arrayToString($orgs['names']);
    echo "<br>Role IDs: " . arrayToString($roles['ids']) . "<br>Role Names: " . arrayToString($roles['names']);
}

function userIDtoName(int $id) {
    global $conn;

    $sql = "SELECT user FROM users
    WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    $stmt->execute();
    $result = $stmt->get_result()->fetch_all();
    return $result[0][0];
}

function getUserCols(int $user) { // will return an associative array containing the user's 'user', 'first_name', and 'last_name'
    global $conn;

    $sql = "SELECT user, first_name, last_name FROM users
    WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user);

    $stmt->execute();
    $result = $stmt->get_result()->fetch_all();
    return $result[0];
}

function arrayToString(mixed $arr) {
    return implode(", ", $arr);
}

function getUserRoles(int $user) { // will return two indexed arrays with the user's role 'ids' and the role 'names' respectively.
    global $conn;
    $id_list = [];
    $name_list = [];

    $sql = "SELECT roles.id AS id, roles.name AS name FROM roles JOIN rolemembers
    ON rolemembers.user = ? 
    AND rolemembers.org = roles.org";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user);

    $stmt->execute();
    $roles = $stmt->get_result();
    foreach ($roles as $role) { // each $role has 2 associative array values, id and name. 
        if (!in_array($role['id'], $id_list) && !in_array($role['name'], $name_list)) {
            $id_list[] = $role['id'];
            $name_list[] = $role['name'];
        }
    }
    return ['ids' => $id_list, 'names' => $name_list];
}

function getUserOrgRequests(int $user) { // will return two indexed arrays with the ALL of the user's requested organization 'ids' and the organization 'names' respectively, regardless of their status.
    global $conn;
    $id_list = [];
    $name_list = [];

    $sql = "SELECT organizations.id AS id, organizations.org_name AS name FROM organizations JOIN orgmembers
    ON orgmembers.user_id = ?
    AND organizations.id = orgmembers.org_id";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user);

    $stmt->execute();
    $orgs = $stmt->get_result();
    foreach ($orgs as $org) { // each $org has 2 associative array values, id and name. 
        $id_list[] = $org['id'];
        $name_list[] = $org['name'];
    }
    return ['ids' => $id_list, 'names' => $name_list];
}

function getUserOrgs(int $user, int $status) { /* will return two indexed arrays with the user's organization 'ids' and the organization 'names' respectively.
will only return organizations with the parameterred join status (0, 1, or 2)*/
    global $conn;
    $id_list = [];
    $name_list = [];

    $sql = "SELECT organizations.id AS id, organizations.org_name AS name FROM organizations JOIN orgmembers
    ON orgmembers.user_id = ?
    AND organizations.id = orgmembers.org_id
    AND orgmembers.status = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user, $status);

    $stmt->execute();
    $orgs = $stmt->get_result();
    foreach ($orgs as $org) { // each $org has 2 associative array values, id and name. 
        $id_list[] = $org['id'];
        $name_list[] = $org['name'];
    }
    return ['ids' => $id_list, 'names' => $name_list];
}

function uploadFile(mixed $file) { // uploads a file to the db and returns its id in the db
    global $conn;
    $file_name = null;
    $file_id = null;

    if (isset($file['name'])) {
        $target_dir = "bucket/"; 
        $file_name = basename($file['name']); 
        $target_file = $target_dir . $file_name;

        if (is_file($target_file)) { // attributes an incrementing number to a file if it already exists
            $rep = 1;
            $temp_name = $file_name;
            $temp_file = $target_dir . $file_name;;
            while (is_file($temp_file)) {
                $temp_name = "($rep)$file_name";
                $rep++;
                $temp_file = $target_dir . $temp_name;
            }
            $file_name = $temp_name;
            $target_file = $temp_file;
        }
        if (move_uploaded_file($file['tmp_name'], $target_file)) { // if the file can be moved into the target directory, insert its info into the files table

            $sql = "INSERT INTO files (path, name) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);

            // 'ss' means the parameters are strings
            $stmt->bind_param("ss", $target_dir, $file_name);

            $stmt->execute();

            // get the id of the file just inserted
            $file_id = $conn->insert_id;
        } 
        else {
            echo "Error uploading file.";
        }
    }
    return $file_id;
}

function orgJoinRequest(int $user, int $org) { // to be used to initially request to join an org but NOT to accept/deny
    global $conn;
    $orgs_pending = getUserOrgs($user, 0)['ids']; // return all the orgs user IS PENDING to join
    $orgs_accepted = getUserOrgs($user, 1)['ids']; // return all the orgs user IS ACCEPTED in
    $orgs_denied = getUserOrgs($user, 2)['ids']; // return all the orgs user IS DENIED from
    // echo "Pending: " . arrayToString($orgs_pending) . " Accepted: " . arrayToString($orgs_accepted) . " Denied: " . arrayToString($orgs_denied);

    // checks if the user is already pending/approved/denied from the org. if not, submit the request.
    if (in_array($org, $orgs_pending)) {
        return "User already requested to join this organization!";
    }
    else if (in_array($org, $orgs_accepted)) {
        return "You're already in this organization!";
    }
    else if (in_array($org, $orgs_denied)) {
        return "You've been denied from this organization.";
    }
    else {
        $sql = "INSERT INTO orgmembers (user_id, org_id, status) VALUES (?, ?, 0)";
        $stmt = $conn->prepare($sql);

        $stmt->bind_param("ii", $user, $org);

        $stmt->execute();
    }
    return "Join request submitted!";
}

function orgJoinHandle(int $id, int $status)
{
    global $conn;
    $sql = "UPDATE orgmembers SET orgmembers.status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $status, $id);
    $stmt->execute();
}

function postToOrg(int $post, int $org) {
    $sql = "INSERT INTO orgposts (post, org) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);

    $stmt->bind_param("ii", $post, $org);

    $stmt->execute();
}

function createPost(string $title, string $body_text, mixed $file, int $author, int $target_org, mixed $target_roles) { // creates a post
    global $conn;
    $file_id = uploadFile($file);

    $set_check = "\nTitle: $title, Text: $body_text, File id in db: $file_id"; 
    echo $set_check;

    $sql = "INSERT INTO posts (title, text, file, author) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    $stmt->bind_param("ssii", $title, $body_text, $file_id, $author);

    $stmt->execute();

    $post_id = $conn->insert_id;
    echo "id of post just created: $post_id";
    $sql = "INSERT INTO orgposts (post, org) VALUES (?, ?);";
    $stmt = $conn->prepare($sql);

    $stmt->bind_param("ii", $post_id, $target_org);

    $stmt->execute();

    foreach ($target_roles as $role) {
        $sql = "INSERT INTO roleposts (post, role) VALUES (?, ?);";
        $stmt = $conn->prepare($sql);

        $stmt->bind_param("ii", $post_id, $role);

        $stmt->execute();
    }
}

function getViewablePosts(int $user) { // returns an indexed array containing the ids of every post viewable by the entered user.
    // check the organization(s) and role(s) of the user to return which posts they're allowed to view
    global $conn;
    $post_list = [];

    $org_list = getUserOrgs($user, 1)['ids'];
    $role_list = getUserRoles($user)['ids'];

    $org_placeholders = "(" . arrayToString($org_list) . ")";
    $role_placeholders = "(" . arrayToString($role_list) . ")";
    // if they're in an org do this ->
    $sql = "SELECT posts.id AS id FROM posts JOIN orgposts JOIN roleposts
    ON orgposts.post = posts.id
    AND orgposts.org IN $org_placeholders
    AND roleposts.post = posts.id
    AND roleposts.role IN $role_placeholders;";
    echo $sql;
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    foreach ($result as $post) {
        $post_list[] = $post['id'];
    }
    return $post_list;
}

function postInfo(int $post) { // returns an associative array containing the 'title', 'text', 'file', and 'author' of the entered post.
    global $conn;

    $sql = "SELECT title, text, file, author FROM posts
    WHERE id = $post";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result;
}

function getFileSource(int $file) { // returns the directory to the file requested
    global $conn;

    $sql = "SELECT path, name FROM files
    ON id = $file";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result['path'] . $result['name'];
}

function openABrowser() {
    echo "Go fuck yourself";
}

function createRole(int $org, string $name) {
    global $conn;

    $sql = "INSERT INTO roles (org, name) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);

    // 'ss' means the parameters are strings
    $stmt->bind_param("is", $org, $name);

    $stmt->execute();
}

function claimRole(int $user, int $role) { // Allows a user to claim a role
    global $conn;

    $sql = "SELECT id FROM rolemembers
    ON user = ?
    WHERE role = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user, $role);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    // need to make sure the user is in the org that the role is attached to

    if (count($result['id']) == 0) { // makes sure the role is not already owned by the user
        $sql = "INSERT INTO rolemembers (user, role) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $user, $role);
        $stmt->execute();
        return "Gave user $user the role with id $role!";
    }
    return "User $user already has role with id $role.";
}

function getRoleOrg(int $role) {
    global $conn;

    $sql = "SELECT org FROM roles
    WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $role);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['org'];
}

function roleEligible($user, $role) {
    $role_org = getRoleOrg($role); // make sure the user is in the org that the role is attached to

    $org_list = getUserOrgs($user, 1)['ids'];
    $role_list = getUserRoles($user)['ids'];

    $org_placeholders = "(" . arrayToString($org_list) . ")";
    $role_placeholders = "(" . arrayToString($role_list) . ")";
    // if they're in an org do this ->
    $sql = "SELECT posts.id AS id FROM posts JOIN orgposts JOIN roleposts
    ON orgposts.post = posts.id
    AND orgposts.org IN $org_placeholders
    AND roleposts.post = posts.id
    AND roleposts.role IN $role_placeholders;";
    echo $sql;
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
}
<?php include_once 'sql-functions.php'; ?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" type="text/css" href="styles.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=BBH+Bogle&family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
        <title>Startup Tool</title>
    </head>
    <body>
        <header>
            <?php if (isset($_SESSION['user_id'])) {
                echo "Logged in as: " . userIDtoName($_SESSION['user_id']);
            } ?>
        </header>
        <main>
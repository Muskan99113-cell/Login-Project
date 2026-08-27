<?php

$host     = "localhost";
$dbname   = "addressbook_new";
$username = "root";
$password = "";

try {
    
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch(PDOException $e) {

    // Don't leak DB details to the browser — log internally, show a safe message.
    error_log("DB Connection Failed: " . $e->getMessage());
    http_response_code(500);
    die("Something went wrong. Please try again later.");

}

?>
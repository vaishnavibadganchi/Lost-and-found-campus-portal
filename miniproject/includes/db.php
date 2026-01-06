<?php
// Step 1: Set up the PDO connection
try {
    $conn = new PDO("mysql:host=localhost;dbname=findurstuff", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Step 2: Get the conversation_id from somewhere (e.g., GET, POST, or session)
   

  

} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>

<?php

session_start();
include("includes/db.php"); // PDO connection

$email = $password = "";
$error = "";
$success = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
       try {
    $stmt = $conn->prepare("SELECT * FROM registration WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Compare normal/plaintext passwords directly
        if ($password === $user['password']) {
            
          
            $_SESSION['user_name'] = $user['username'];
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'] ?? 'user';
                
            #header("refresh:2; url=dashboard.php");
             if(isset($user['role']) && $user['role'] === 'admin') {
                    $debug_info[] = "User is admin, redirecting to admin panel";
                    header('location:admin_panel.php');
                } else {
                    $debug_info[] = "User is not admin, redirecting to index";
                    header('location:index.php');
                }
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "No account found with that email.";
    }
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login - Lost and Found System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/loginstyle.css" rel="stylesheet">
</head>
    <body>
    <?php include("includes/header.php"); ?>

    <main class="form-page">
        <div class="form-box">
            <h2>Login</h2>
            <form class="needs-validation" method="post" action="" novalidate>
    <?php if (!empty($error)) : ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if (!empty($success)) : ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" name="email" id="email" required 
               value="<?php echo htmlspecialchars($email); ?>"
               placeholder="Enter your email">
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" name="password" id="password" required placeholder="Enter your password">
    </div>

    <button type="submit" name="submit" class="btn btn-primary btn-submit">Login</button>

    <div class="text-center mt-3">
        <p class="mb-0">Don't have an account? <a href="signup.php" class="text-primary">Register now</a></p>
    </div>
</form>


          
    </main>

   

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
</body>
</html>
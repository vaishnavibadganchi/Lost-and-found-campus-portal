<?php
session_start();
require_once 'includes/db.php';

date_default_timezone_set('Asia/Kolkata');
$date = date('Y-m-d');
$time = date('H:i:s');

$errors = [
    'username' => '',
    'email' => '',
    'password' => '',
    'confirm_password' => ''
];

if (isset($_POST['submit'])) {
    $name = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Server-side validation
    if (strlen($name) < 3) {
        $errors['username'] = 'Username must be at least 3 characters long.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format.';
    }
if (strlen($password) < 8) {
    $errors['password'] = 'Password must be at least 8 characters long.';
} elseif (!preg_match('/[A-Z]/', $password)) {
    $errors['password'] = 'Password must include at least one uppercase letter.';
} elseif (!preg_match('/[a-z]/', $password)) {
    $errors['password'] = 'Password must include at least one lowercase letter.';
} elseif (!preg_match('/[0-9]/', $password)) {
    $errors['password'] = 'Password must include at least one number.';
}

if ($password !== $confirm_password) {
    $errors['confirm_password'] = 'Passwords do not match.';
}

    // Proceed only if there are no errors
    if (!array_filter($errors)) {
        try {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM registration WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->rowCount() > 0) {
                $errors['email'] = 'Email is already registered.';
            } else {
                // Hash password
                //$hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insert new user
                $stmt = $conn->prepare("INSERT INTO registration (username,email, password, date, time, role)
                                        VALUES (?, ?, ?, ?, ?, 'user')");
                $result = $stmt->execute([$name, $email, $password, $date, $time]);

           if ($result) {
    $success = true;
    $_POST = [];

}
 else {
                    $errors['general'] = 'Registration failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $errors['general'] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign Up - Lost and Found System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/signupstyle.css" rel="stylesheet">
  
<!-- Font Awesome 6 Free -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-xXb5N8Xx3M/+aFfR6D/5rWqZqg+TLr6R7Y4ZvH7JQF6j0J4T9P7h3fQ8zM8CQ4zU7M/3Xdx0G91xKqkgP1dZAA==" crossorigin="anonymous" referrerpolicy="no-referrer" />


 
    <style>
  .error-message { color: red; margin-top: 10px; }
 .alert-success {
  animation: fadein 0.8s ease-in-out;
}
@keyframes fadein {
  from { opacity: 0; transform: translateY(-10px); }
  to { opacity: 1; transform: translateY(0); }
}

  
  /* ✅ Key fix: always show PHP errors under invalid inputs */
  .is-invalid ~ .invalid-feedback {
      display: block !important;
  }
  .text-danger {
  display: block;
  font-size: 0.875rem;
}
.password-wrapper {
  position: relative;
}
.toggle-password {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  cursor: pointer;
  font-size: 18px;
}
.invalid-feedback.d-block {
  display: block !important;
}


</style>

  
</head>
<body>
<?php include("includes/header.php"); ?>

<main class="form-page">
  <div class="auth-card">
    <h2>Create an Account</h2>
<?php if (!empty($success)): ?>
  <div class="alert alert-success">
    🎉 Registration successful! Redirecting to login page...
  </div>
  <script>
    // Redirect after 3 seconds
    setTimeout(() => {
      window.location.href = 'login.php';
    }, 3000);
  </script>
<?php endif; ?>

    <!-- General server-side error -->
    <?php if (!empty($errors['general'])) : ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($errors['general']); ?></div>
    <?php endif; ?>

    <form action="" method="POST" class="needs-validation" novalidate>
      <!-- Username -->
      <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text"
               class="form-control <?php echo $errors['username'] ? 'is-invalid' : ''; ?>"
               name="username"
               id="username"
               required minlength="3"
               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
        <div class="invalid-feedback">
          <?php echo $errors['username'] ?: 'Username must be at least 3 characters long.'; ?>
        </div>
      </div>

      <!-- Email -->
      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email"
               class="form-control <?php echo $errors['email'] ? 'is-invalid' : ''; ?>"
               name="email"
               id="email"
               required
               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        <div class="invalid-feedback">
          <?php echo $errors['email'] ?: 'Please enter a valid email address.'; ?>
        </div>
      </div>

  <!-- Password -->
<!-- Password -->
<div class="mb-3">
  <label for="password" class="form-label">Password</label>
  <div class="password-wrapper">
    <input type="password"
           class="form-control <?php echo (isset($_POST['submit']) && !empty($errors['password'])) ? 'is-invalid' : ''; ?>"
           name="password"
           id="password"
           required minlength="8"
           value="<?php echo htmlspecialchars($_POST['password'] ?? ''); ?>">
  <i class="fa-solid fa-eye toggle-password" data-target="password" 
     style="position:absolute; top:50%; right:10px; transform:translateY(-50%); cursor:pointer;"></i>

  </div>

  <?php if (isset($_POST['submit'])): ?>
      <?php if (!empty($errors['password'])): ?>
          <div class="invalid-feedback d-block">
              <?php echo htmlspecialchars($errors['password']); ?>
          </div>
      <?php endif; ?>
  <?php endif; ?>
</div>

<!-- Confirm Password -->
<div class="mb-3">
  <label for="confirm-password" class="form-label">Confirm Password</label>
  <div class="password-wrapper">
    <input type="password"
           class="form-control <?php echo (isset($_POST['submit']) && !empty($errors['confirm_password'])) ? 'is-invalid' : ''; ?>"
           name="confirm_password"
           id="confirm-password"
           required>
    <i class=" fa-solid fa-eye toggle-password" data-target="confirm-password" style="cursor:pointer; position:absolute; right:10px; top:50%; transform:translateY(-50%);"></i>

  </div>

  <?php if (isset($_POST['submit'])): ?>
      <?php if (!empty($errors['confirm_password'])): ?>
          <div class="invalid-feedback d-block">
              <?php echo htmlspecialchars($errors['confirm_password']); ?>
          </div>
      <?php endif; ?>
  <?php endif; ?>
</div>
   <button type="submit" class="btn btn-primary btn-submit" name="submit">Sign Up</button>

      <div class="text-center mt-3">
        <p class="mb-0">Already have an account? <a href="login.php" class="text-primary">Log in here</a></p>
      </div>
    </form>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  
// Toggle password visibility
document.querySelectorAll('.toggle-password').forEach(toggle => {
  toggle.addEventListener('click', function() {
    const target = document.getElementById(this.dataset.target);
    if (target.type === 'password') {
      target.type = 'text';
      this.classList.remove('fa-eye');
      this.classList.add('fa-eye-slash');
    } else {
      target.type = 'password';
      this.classList.remove('fa-eye-slash');
      this.classList.add('fa-eye');
    }
  });
});



// Bootstrap client-side validation
(() => {
  'use strict';
  const forms = document.querySelectorAll('.needs-validation');
  Array.from(forms).forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    }, false);
  });
})();
</script>

</body>
</html>

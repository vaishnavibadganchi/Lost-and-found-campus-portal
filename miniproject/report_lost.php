<?php
session_start();
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set('Asia/Kolkata');
$date = date('Y-m-d');
$time = date('H:i:s');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_name'])) {
        header("Location: login.php");
        exit();
    }

    $user_id = $_SESSION['user_id'];
    
    // Sanitize inputs
    $item_name = trim($_POST['item_name']);
    $category = trim($_POST['category']);
    $description = trim($_POST['description']);
    $date_lost = trim($_POST['date']);
    $location = trim($_POST['location']);
    $contact = trim($_POST['contact']);

    // Validate inputs
    if (!isValidMobile($contact)) {
        $errors[] = "Invalid mobile number.";
    }

    if (!isValidDate($date_lost)) {
        $errors[] = "Invalid date format. Use YYYY-MM-DD.";
    }

    // Handle image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $upload_dir = __DIR__ . '/uploads/';
        $file_name = basename($_FILES['image']['name']);
        $target_file = $upload_dir . time() . '_' . $file_name;

        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_type, $allowed_types)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = 'uploads/' . time() . '_' . $file_name;
            } else {
                $errors[] = "Error uploading image.";
            }
        } else {
            $errors[] = "Invalid image type. Allowed types: JPG, JPEG, PNG, GIF.";
        }
    }
   

    // If no errors, insert into database
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO lost (name, category, description, lostdate, lastseen, contact, image, user_id, date, time) 
                VALUES (:name, :category, :description, :lostdate, :location, :contact, :image, :user_id, :date, :time)
            ");

            $stmt->bindValue(':name', $item_name, PDO::PARAM_STR);
            $stmt->bindValue(':category', $category, PDO::PARAM_STR);
            $stmt->bindValue(':description', $description, PDO::PARAM_STR);
            $stmt->bindValue(':lostdate', $date_lost, PDO::PARAM_STR);
            $stmt->bindValue(':location', $location, PDO::PARAM_STR);
            $stmt->bindValue(':contact', $contact, PDO::PARAM_STR);
            $stmt->bindValue(':image', $image_path, PDO::PARAM_STR);
            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindValue(':date', $date, PDO::PARAM_STR);
            $stmt->bindValue(':time', $time, PDO::PARAM_STR);

            if ($stmt->execute()) {
                echo "<script>alert('Lost item report submitted successfully!'); window.location.href = './report_lost.php';</script>";
                exit();
            }
        } catch(PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

function isValidDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function isValidMobile($mobile) {
    return preg_match('/^[6-9]\d{9}$/', $mobile);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Report Lost Item</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2a6adf;
            --secondary-color: #1f4dbf;
            --accent-color: #4a90e2;
            --background-color: #f8f9fa;
            --text-color: #333;
            --border-color: #dee2e6;
            --error-color: #dc3545;
            --success-color: #28a745;
        }

        body {
            background-color: #d3eaff;
            color: var(--text-color);
        }

        .form-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            margin: 2rem auto;
            max-width: 800px;
        }

        .page-title {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 2rem;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-weight: 500;
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }

        .form-control {
            border: 2px solid var(--border-color);
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(42, 106, 223, 0.25);
        }

        .form-select {
            border: 2px solid var(--border-color);
            border-radius: 8px;
            padding: 0.75rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background-color: var(--secondary-color);
            transform: translateY(-1px);
        }

        .error-msg {
            color: var(--error-color);
            background-color: rgba(220, 53, 69, 0.1);
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .form-text {
            color: #6c757d;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }

        .required-field::after {
            content: "*";
            color: var(--error-color);
            margin-left: 4px;
        }

        .image-preview {
            width: 100%;
            height: 200px;
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 0.5rem;
            overflow: hidden;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .custom-file-upload {
            cursor: pointer;
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background-color: #e9ecef;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .custom-file-upload:hover {
            background-color: #dde2e6;
        }
    </style>
</head>
<body>
    <?php include("includes/header.php"); ?>

    <main class="container">
        <div class="form-container">
            <h2 class="page-title">Report a Lost Item</h2>

            <?php if (!empty($errors)): ?>
                <div class="errors">
                    <?php foreach($errors as $error): ?>
                        <div class="error-msg">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                <input type="hidden" name="type" value="lost" />

                <div class="form-group">
                    <label for="item_name" class="form-label required-field">Item Name</label>
                    <input type="text" name="item_name" id="item_name" class="form-control" required 
                           value="<?php echo isset($_POST['item_name']) ? htmlspecialchars($_POST['item_name']) : ''; ?>"
                           placeholder="Enter the name of the lost item" />
                    <div class="form-text">Provide a clear, concise name for your lost item</div>
                </div>

                <div class="form-group">
                    <label for="category" class="form-label required-field">Category</label>
                    <select name="category" id="category" class="form-select" required>
                        <option value="">Select Category</option>
                        <option value="electronics" <?php if(isset($_POST['category']) && $_POST['category'] === 'electronics') echo 'selected'; ?>>Electronics</option>
                        <option value="clothing" <?php if(isset($_POST['category']) && $_POST['category'] === 'clothing') echo 'selected'; ?>>Clothing</option>
                        <option value="books" <?php if(isset($_POST['category']) && $_POST['category'] === 'books') echo 'selected'; ?>>Books</option>
                        <option value="accessories" <?php if(isset($_POST['category']) && $_POST['category'] === 'accessories') echo 'selected'; ?>>Accessories</option>
                        <option value="others" <?php if(isset($_POST['category']) && $_POST['category'] === 'others') echo 'selected'; ?>>Others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="description" class="form-label required-field">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="4" required 
                              placeholder="Provide detailed description of the item including color, brand, distinguishing marks, etc."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    <div class="form-text">The more details you provide, the easier it will be to identify your item</div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="date" class="form-label required-field">Date Lost</label>
                            <input type="date" name="date" id="date" class="form-control" required 
                                   max="<?php echo date('Y-m-d'); ?>"
                                   value="<?php echo isset($_POST['date']) ? htmlspecialchars($_POST['date']) : ''; ?>" />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="location" class="form-label required-field">Last Seen Location</label>
                            <input type="text" name="location" id="location" class="form-control" required 
                                   value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>"
                                   placeholder="Where did you last see the item?" />
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="contact" class="form-label required-field">Contact Number</label>
                    <input type="text" name="contact" id="contact" class="form-control" required 
                           pattern="[6-9]\d{9}"
                           value="<?php echo isset($_POST['contact']) ? htmlspecialchars($_POST['contact']) : ''; ?>"
                           placeholder="Enter your 10-digit mobile number" />
                    <div class="form-text">Enter a valid 10-digit mobile number starting with 6-9</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Upload Image</label>
                    <div class="custom-file-upload">
                        <input type="file" name="image" id="image" accept="image/*" class="form-control" onchange="previewImage(this);" />
                    </div>
                    <div class="form-text">Upload a clear image of your item (Max size: 5MB, Formats: JPG, JPEG, PNG, GIF)</div>
                    <div id="imagePreview" class="image-preview">
                        <i class="fas fa-image fa-2x text-muted"></i>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-primary" name="submit">
                        <i class="fas fa-paper-plane me-2"></i>Submit Report
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php include("includes/footer.php"); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview functionality
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    preview.appendChild(img);
                }
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.innerHTML = '<i class="fas fa-image fa-2x text-muted"></i>';
            }
        }

        // Form validation
        (function () {
            'use strict'
            const forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()
    </script>
</body>
</html>
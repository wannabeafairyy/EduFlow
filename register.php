<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if(isLoggedIn()) {
    redirect('index.php');
}

$database = new Database();
$conn = $database->getConnection();
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Validasi: nama lengkap tidak boleh kosong
    if(empty($full_name)) {
        $error = 'Full name is required!';
    }
    // Validasi: username tidak boleh kosong
    elseif(empty($username)) {
        $error = 'Username is required!';
    }
    // Validasi: email tidak boleh kosong
    elseif(empty($email)) {
        $error = 'Email is required!';
    }
    // Validasi: password minimal 6 karakter
    elseif(strlen($_POST['password']) < 6) {
        $error = 'Password must be at least 6 characters!';
    }
    else {
        $checkSql = "SELECT id FROM users WHERE username = :username OR email = :email";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([':username' => $username, ':email' => $email]);
        
        if($checkStmt->rowCount() > 0) {
            $error = 'Username or email already exists!';
        } else {
            $sql = "INSERT INTO users (username, email, password, full_name) 
                    VALUES (:username, :email, :password, :full_name)";
            $stmt = $conn->prepare($sql);
            
            try {
                $stmt->execute([
                    ':username' => $username, 
                    ':email' => $email, 
                    ':password' => $password,
                    ':full_name' => $full_name
                ]);
                
                $user_id = $conn->lastInsertId();
                
                // Insert default settings
                $conn->prepare("INSERT INTO pomodoro_settings (user_id) VALUES (?)")->execute([$user_id]);
                $conn->prepare("INSERT INTO user_settings (user_id) VALUES (?)")->execute([$user_id]);
                $conn->prepare("INSERT INTO user_streaks (user_id) VALUES (?)")->execute([$user_id]);
                $conn->prepare("INSERT INTO task_labels (user_id, name, color, icon) VALUES 
                    (?, 'Work', '#724CF9', '💼'),
                    (?, 'Personal', '#F896D8', '🏠'),
                    (?, 'Study', '#EDF67D', '📚')")->execute([$user_id, $user_id, $user_id]);
                
                redirect('login.php');
            } catch(PDOException $e) {
                $error = 'Registration failed! Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - EduFlow</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #EDF67D 0%, #F896D8 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            animation: slideUp 0.5s ease;
        }
        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo h1 {
            font-size: 36px;
            background: linear-gradient(135deg, #724CF9, #564592);
            background-clip: text;
        }
        .book-icon {
            font-size: 48px;
            display: inline-block;
            margin-right: 10px;
        }
        .logo-text {
            background: linear-gradient(135deg, #724CF9, #564592);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            font-size: 42px;
        }
        .logo p {
            color: #666;
            margin-top: 5px;
            font-size: 14px;
        }
        h3 {
            text-align: center;
            color: #564592;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #564592;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
        }
        input:focus {
            border-color: #724CF9;
            outline: none;
            box-shadow: 0 0 0 3px rgba(114, 76, 249, 0.1);
        }
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #724CF9, #564592);
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: all 0.3s;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(114, 76, 249, 0.3);
        }
        .error {
            background: #ff4757;
            color: white;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .link a {
            color: #724CF9;
            text-decoration: none;
            font-weight: bold;
        }
        .info-text {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1><span class="book-icon">📚</span> <span class="logo-text">EduFlow</span></h1>
            <p>Let's Manage Your Task!</p>
        </div>
        <h3>Create Account</h3>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="Enter your full name" required>
                <div class="info-text">Your complete name</div>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Choose a username" required>
                <div class="info-text">Used for login (min 3 characters)</div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="your@email.com" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min 6 characters" required>
                <div class="info-text">Use at least 6 characters</div>
            </div>
            <button type="submit">Create Account</button>
        </form>
        
        <div class="link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
</body>
</html>

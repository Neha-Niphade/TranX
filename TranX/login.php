<?php
session_start();

// If already logged in, redirect to index
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Authentication Check (Admin / Admin123)
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['logged_in'] = true;
        $_SESSION['username'] = $username;
        header("Location: index.php");
        exit;
    } else {
        $error = 'Invalid credentials. Hint: use admin / admin123';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TranX - Secure Login</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 50% 50%, rgba(0, 187, 255, 0.08) 0%, transparent 60%);
        }
        .login-box {
            width: 100%;
            max-width: 420px;
            padding: 3rem 2.5rem;
            text-align: center;
        }
        .login-box h1 { margin-bottom: 0.5rem; color: var(--primary); font-size: 2rem;}
        .login-box p { color: var(--text-muted); margin-bottom: 2rem; font-size: 0.95rem; }
        .error-msg { 
            background: rgba(255, 68, 68, 0.1); 
            border: 1px solid rgba(255, 68, 68, 0.3); 
            color: var(--danger); 
            padding: 0.8rem; 
            border-radius: 8px; 
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        .input-icon-wrapper {
            position: relative;
        }
        .input-icon-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }
        .input-icon-wrapper input {
            padding-left: 45px;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="glass login-box">
            <i class="fa-solid fa-shield-halved brand-icon" style="font-size: 3.5rem; margin-bottom: 1.2rem;"></i>
            <h1>TranX Portal</h1>
            <p>Authenticate to access real-time AI security monitoring.</p>
            
            <?php if ($error): ?>
                <div class="error-msg"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="form-group" style="text-align: left;">
                    <label>Admin Username</label>
                    <div class="input-icon-wrapper">
                        <i class="fa-solid fa-user"></i>
                        <input type="text" name="username" required placeholder="e.g. admin">
                    </div>
                </div>
                <div class="form-group" style="text-align: left;">
                    <label>Secure Password</label>
                    <div class="input-icon-wrapper">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" required placeholder="e.g. admin123">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 glow-btn" style="margin-top: 1rem; height: 3rem; font-size: 1.05rem;">
                    Secure Login <i class="fa-solid fa-arrow-right-to-bracket" style="margin-left: 0.5rem;"></i>
                </button>
            </form>
        </div>
    </div>
</body>
</html>

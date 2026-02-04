<?php
/**
 * User Login Page (FR-02)
 */

require_once '../../config/bootstrap.php';

// Redirect if already logged in
if(isLoggedIn()) {
    redirect('/');
}

$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];

    if(empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $userModel = new User($db);
        
        if($userModel->login($email, $password)) {
            $_SESSION['user_id'] = $userModel->id;
            $_SESSION['email'] = $userModel->email;
            $_SESSION['first_name'] = $userModel->first_name;
            $_SESSION['last_name'] = $userModel->last_name;
            $_SESSION['role'] = $userModel->role;
            
            setFlashMessage('Welcome back, ' . $userModel->first_name . '!', 'success');
            
            // Redirect to intended page or homepage
            $redirect_to = $_SESSION['redirect_after_login'] ?? '/';
            unset($_SESSION['redirect_after_login']);
            redirect($redirect_to);
        } else {
            $error = 'Invalid email or password';
        }
    }
}

$page_title = 'Login';
include '../layouts/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow">
                <div class="card-body p-5">
                    <h2 class="text-center mb-4">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </h2>

                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo $_POST['email'] ?? ''; ?>" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>
                    </form>

                    <hr class="my-4">

                    <p class="text-center mb-0">
                        Don't have an account? 
                        <a href="register.php">Register here</a>
                    </p>
                    
                    <div class="alert alert-info mt-3 small">
                        <strong>Demo Credentials:</strong><br>
                        Email: admin@bookstore.com<br>
                        Password: admin123
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>

<?php
session_start();

// Check if already logged in
if(isset($_SESSION['user_id'])) {
    if($_SESSION['role'] == 'admin') {
        header('Location: admin.php');
    } else {
        header('Location: dashboard.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Umair Electrical Services - LMS Portal</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <!-- Header -->
            <div class="login-header">
                <div class="company-logo">⚡</div>
                <h1>Umair Electrical Services</h1>
                <p>Worker Management System</p>
            </div>

            <!-- Error Message -->
            <div id="errorMessage" style="display: none;">
                <div class="alert alert-error">
                    <span class="alert-icon">✕</span>
                    <span id="errorText"></span>
                </div>
            </div>

            <!-- Login Form -->
            <form class="login-form" id="loginForm">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="Enter your username" 
                        required
                        class="form-input"
                    >
                    <span class="input-icon">👤</span>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Enter your password" 
                        required
                        class="form-input"
                    >
                    <span class="input-icon">🔒</span>
                </div>

                <div class="form-remember">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember me</label>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="loginBtn">
                    <span>Login</span>
                    <span class="btn-icon">→</span>
                </button>
            </form>

            <!-- Demo Credentials -->
            <div class="demo-section">
                <p class="demo-title">Demo Credentials</p>
                <div class="demo-card">
                    <div class="demo-item">
                        <strong>Worker:</strong> ahmed_ali / password123
                    </div>
                    <div class="demo-item">
                        <strong>Admin:</strong> admin / admin123
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="login-footer">
                <p>&copy; 2025 Umair Electrical Services. All rights reserved.</p>
            </div>
        </div>

        <!-- Background Decoration -->
        <div class="bg-decoration">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
        </div>
    </div>

    <script>
        // Form submission
        document.getElementById('loginForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            const loginBtn = document.getElementById('loginBtn');
            const errorDiv = document.getElementById('errorMessage');
            const errorText = document.getElementById('errorText');
            
            // Disable button while processing
            loginBtn.disabled = true;
            loginBtn.innerHTML = '<span>Processing...</span>';
            
            try {
                const response = await fetch('api/login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        username: username,
                        password: password
                    })
                });
                
                const data = await response.json();
                
                if(data.success) {
                    // Success - redirect based on role
                    if(data.data.role === 'admin') {
                        window.location.href = 'admin.php';
                    } else {
                        window.location.href = 'dashboard.php';
                    }
                } else {
                    // Show error
                    errorText.textContent = data.message || 'Login failed';
                    errorDiv.style.display = 'block';
                    
                    // Re-enable button
                    loginBtn.disabled = false;
                    loginBtn.innerHTML = '<span>Login</span><span class="btn-icon">→</span>';
                }
            } catch(error) {
                console.error('Error:', error);
                errorText.textContent = 'Connection error occurred. Please try again.';
                errorDiv.style.display = 'block';
                
                // Re-enable button
                loginBtn.disabled = false;
                loginBtn.innerHTML = '<span>Login</span><span class="btn-icon">→</span>';
            }
        });
    </script>
</body>
</html>
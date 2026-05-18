<?php
session_start();
require "db.php";

// Redirect to dashboard if already logged in
if (isset($_SESSION['username']) && isset($_SESSION['role'])) {
    header("Location: dashboard.php");
    exit;
}

// Initialize message variable
$message = "";

// Get message from session if it exists
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
?>  
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Bahay Resident System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index1.css"> 
</head>
<body>
    <nav class="main-header navbar navbar-expand-md">  
    <div class="header">
        <div class="header-content">
            <a href="index.php" class="header-link">
                <img src="images/logo3.png" alt="System Logo" class="logo">
                <h2>BARANGAY BAHAY DOCUMENT ISSUANCE AND INFORMATION SYSTEM</h2>
            </a>
        </div>
    </div>
    </nav>
    
    <div class="container">
        <div class="message"><?= isset($message) ? $message : '' ?></div>
        <div class="button-group">
            <button class="btn btn-primary" onclick="openModal('signinModal')">
                <i class="fas fa-sign-in-alt"></i> Log In 
            </button>
            <button class="btn btn-secondary" onclick="openModal('signupModal')">
                <i class="fas fa-user-plus"></i> Register
            </button>
            <button class="btn btn-tertiary" onclick="openModal('forgotModal')">
                <i class="fas fa-key"></i> Forgot Credentials
            </button>
        </div>
    </div>

    <!-- Sign In Modal -->
    <div id="signinModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>LOG IN</h3>
                <span class="close" onclick="closeModal('signinModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="auth.php">
                    <input type="hidden" name="action" value="signin">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                    </div>
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select class="form-control" id="role" name="role" required>
                            <option value="">Select your role</option>
                            <option value="admin">Admin</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                    <button type="submit" class="submit-btn">Log In</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Sign Up Modal -->
    <div id="signupModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>CREATE ACCOUNT</h3>
                <span class="close" onclick="closeModal('signupModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="auth.php">
                    <input type="hidden" name="action" value="signup">
                    <div class="form-group">
                        <label for="new_username">Username</label>
                        <input type="text" class="form-control" id="new_username" name="username" placeholder="Choose a username" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">Password</label>
                        <input type="password" class="form-control" id="new_password" name="password" placeholder="Create a password" required>
                    </div>
                    <div class="form-group" hidden>
                        <label for="user_role">Role</label>
                        <select class="form-control" id="user_role" name="role" >
                            <!-- <option value="">Select your role</option>
                            <option value="admin">Admin</option> -->
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                    
                    <div class="security-questions">
                        <h4>Security Questions</h4>
                        <div class="form-group">
                            <label for="q1">What is your childhood nickname?</label>
                            <input type="text" class="form-control" id="q1" name="q1" required>
                        </div>
                        <div class="form-group">
                            <label for="q2">What is your favorite teacher's name?</label>
                            <input type="text" class="form-control" id="q2" name="q2" required>
                        </div>
                        <div class="form-group">
                            <label for="q3">What is your favorite subject in school?</label>
                            <input type="text" class="form-control" id="q3" name="q3" required>
                        </div>
                        <div class="form-group">
                            <label for="q4">What is your favorite song?</label>
                            <input type="text" class="form-control" id="q4" name="q4" required>
                        </div>
                        <div class="form-group">
                            <label for="q5">What is your favorite hobby?</label>
                            <input type="text" class="form-control" id="q5" name="q5" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="submit-btn">Register</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div id="forgotModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>FORGOT CREDENTIALS</h3>
                <span class="close" onclick="closeModal('forgotModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="auth.php" id="forgotForm">
                    <input type="hidden" name="action" value="forgot">
                    
                    <div class="security-questions">
                        <h4>Answer Security Questions</h4>
                        <div class="form-group">
                            <label for="fq1">What is your childhood nickname?</label>
                            <input type="text" class="form-control" id="fq1" name="q1" required>
                        </div>
                        <div class="form-group">
                            <label for="fq2">What is your favorite teacher's name?</label>
                            <input type="text" class="form-control" id="fq2" name="q2" required>
                        </div>
                        <div class="form-group">
                            <label for="fq3">What is your favorite subject in school?</label>
                            <input type="text" class="form-control" id="fq3" name="q3" required>
                        </div>
                        <div class="form-group">
                            <label for="fq4">What is your favorite song?</label>
                            <input type="text" class="form-control" id="fq4" name="q4" required>
                        </div>
                        <div class="form-group">
                            <label for="fq5">What is your favorite hobby?</label>
                            <input type="text" class="form-control" id="fq5" name="q5" required>
                        </div>
                    </div>
                    
                    <div id="accountSelection" style="display: none;">
                        <h4>Select Your Account</h4>
                        <div class="form-group">
                            <select class="form-control" id="userAccounts" name="username" required>
                                <option value="">Select your account</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Enter new password" required>
                        </div>
                        
                        <button type="submit" class="submit-btn">Reset Password</button>
                    </div>
                    
                    <button type="button" id="verifyQuestions" class="submit-btn">Verify Answers</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).style.display = "block";
            document.body.style.overflow = "hidden";
        }
        
        function closeModal(id) {
            document.getElementById(id).style.display = "none";
            document.body.style.overflow = "auto";
            // Reset forgot password form
            if (id === 'forgotModal') {
                document.getElementById('forgotForm').reset();
                document.getElementById('accountSelection').style.display = 'none';
                document.getElementById('verifyQuestions').style.display = 'block';
            }
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                document.querySelectorAll('.modal').forEach(function(modal) {
                    modal.style.display = "none";
                    document.body.style.overflow = "auto";
                });
            }
        }
        
        // Handle security question verification
        document.getElementById('verifyQuestions').addEventListener('click', function() {
            const formData = new FormData();
            formData.append('action', 'verify_questions');
            formData.append('q1', document.getElementById('fq1').value);
            formData.append('q2', document.getElementById('fq2').value);
            formData.append('q3', document.getElementById('fq3').value);
            formData.append('q4', document.getElementById('fq4').value);
            formData.append('q5', document.getElementById('fq5').value);
            
            fetch('auth.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const accountSelect = document.getElementById('userAccounts');
                    accountSelect.innerHTML = '<option value="">Select your account</option>';
                    
                    data.accounts.forEach(account => {
                        const option = document.createElement('option');
                        option.value = account.username;
                        option.textContent = `${account.username} (${account.role})`;
                        accountSelect.appendChild(option);
                    });
                    
                    document.getElementById('accountSelection').style.display = 'block';
                    document.getElementById('verifyQuestions').style.display = 'none';
                } else {
                    alert(data.message || 'No accounts found with these security answers.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while verifying your answers.');
            });
        });
    </script>
</body>
</html>
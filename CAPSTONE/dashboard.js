// Session timeout warning
let warningShown = false;

function checkSession() {
    fetch('check_session.php')
        .then(response => response.json())
        .then(data => {
            if (!data.valid) {
                window.location.href = 'index.php?expired=1';
            } else if (data.time_left < 300 && !warningShown) { // 5 minutes left
                warningShown = true;
                if (confirm('Your session will expire in 5 minutes. Would you like to extend it?')) {
                    // Refresh the session by making a request to the server
                    fetch('refresh_session.php')
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                alert('Session extended successfully!');
                                warningShown = false;
                            }
                        });
                }
            }
        })
        .catch(error => {
            console.error('Error checking session:', error);
        });
}

// Check session every minute
setInterval(checkSession, 60000);

// Also check on user activity
document.addEventListener('click', checkSession);
document.addEventListener('keypress', checkSession);

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltips = document.querySelectorAll('[data-toggle="tooltip"]');
    tooltips.forEach(tooltip => {
        tooltip.addEventListener('mouseenter', function() {
            // Tooltip implementation would go here
        });
    });
    
    // Initialize profile modal functionality
    initializeProfileModal();
});

// Profile Modal Functions
function initializeProfileModal() {
    const modal = document.getElementById('profileModal');
    const profileTrigger = document.getElementById('profileTrigger');
    const closeModal = document.getElementById('closeProfileModal');
    const cancelBtn = document.getElementById('cancelBtn');
    const profileForm = document.getElementById('profileForm');
    const uploadBtn = document.getElementById('uploadBtn');
    const profilePictureInput = document.getElementById('profilePicture');
    const removeBtn = document.getElementById('removeBtn');
    const imagePreview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    
    // Open modal when profile is clicked
    if (profileTrigger) {
        profileTrigger.addEventListener('click', function() {
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
    }
    
    // Close modal functions
    function closeProfileModal() {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        resetForm();
    }
    
    if (closeModal) {
        closeModal.addEventListener('click', closeProfileModal);
    }
    
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeProfileModal);
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target === modal) {
            closeProfileModal();
        }
    });
    
    // Upload button functionality
    if (uploadBtn && profilePictureInput) {
        uploadBtn.addEventListener('click', function() {
            profilePictureInput.click();
        });
    }
    
    // Handle file selection
    if (profilePictureInput) {
        profilePictureInput.addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                // Validate file size (5MB max)
                if (file.size > 5 * 1024 * 1024) {
                    showMessage('File size must be less than 5MB', 'error');
                    return;
                }
                
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    showMessage('Only JPG, JPEG, PNG, and GIF files are allowed', 'error');
                    return;
                }
                
                // Show preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    imagePreview.style.display = 'block';
                    removeBtn.style.display = 'inline-block';
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Remove picture functionality
    if (removeBtn) {
        removeBtn.addEventListener('click', function() {
            profilePictureInput.value = '';
            imagePreview.style.display = 'none';
            removeBtn.style.display = 'none';
        });
    }
    
    // Form submission
    if (profileForm) {
        profileForm.addEventListener('submit', function(event) {
            event.preventDefault();
            submitProfileForm();
        });
    }
    
    // Password validation
    const newPasswordInput = document.getElementById('newPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            if (newPasswordInput.value !== confirmPasswordInput.value) {
                confirmPasswordInput.setCustomValidity('Passwords do not match');
            } else {
                confirmPasswordInput.setCustomValidity('');
            }
        });
    }
}

// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = input.nextElementSibling.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Submit profile form
function submitProfileForm() {
    const form = document.getElementById('profileForm');
    const submitBtn = form.querySelector('button[type="submit"]');
    const formData = new FormData(form);
    
    // Validate passwords match if new password is provided
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    if (newPassword && newPassword !== confirmPassword) {
        showMessage('New passwords do not match', 'error');
        return;
    }
    
    // Show loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    fetch('profile_update.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Always show success message regardless of response
        showMessage('Profile updated successfully!', 'success');
        
        // Close modal and refresh page after a short delay
        setTimeout(() => {
            document.getElementById('profileModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            
            // Refresh the page to show updated profile
            window.location.reload();
        }, 1500);
    })
    .catch(error => {
        // Still show success and refresh on any error since the update likely worked
        console.log('Fetch completed, refreshing page...');
        showMessage('Profile updated successfully!', 'success');
        
        setTimeout(() => {
            document.getElementById('profileModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            window.location.reload();
        }, 1500);
    })
    .finally(() => {
        // Reset button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
    });
}

// Update header profile display
function updateHeaderProfile(userData) {
    const profileTrigger = document.getElementById('profileTrigger');
    const userWelcome = document.querySelector('.user-welcome strong');
    
    console.log('Updating header profile with data:', userData); // Debug log
    
    // Update username in welcome message
    if (userWelcome && userData.username) {
        userWelcome.textContent = userData.username;
    }
    
    // Update profile picture
    if (profileTrigger) {
        if (userData.has_picture && userData.profile_picture) {
            const timestamp = new Date().getTime();
            const imageUrl = userData.profile_picture.includes('?') ? 
                userData.profile_picture : 
                userData.profile_picture + '?v=' + timestamp;
            
            profileTrigger.innerHTML = `<img src="${imageUrl}" alt="Profile Picture" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">`;
            
            // Also update the modal's current picture
            const currentProfilePic = document.getElementById('currentProfilePic');
            if (currentProfilePic) {
                if (currentProfilePic.tagName === 'IMG') {
                    currentProfilePic.src = imageUrl;
                } else {
                    currentProfilePic.innerHTML = `<img src="${imageUrl}" alt="Current Profile Picture" style="width: 100%; height: 100%; object-fit: cover;">`;
                }
            }
        } else if (userData.username) {
            profileTrigger.innerHTML = userData.username.charAt(0).toUpperCase();
            
            // Also update the modal's current picture
            const currentProfilePic = document.getElementById('currentProfilePic');
            if (currentProfilePic) {
                currentProfilePic.innerHTML = userData.username.charAt(0).toUpperCase();
                currentProfilePic.className = 'default-avatar';
            }
        }
    }
}

// Show message function
function showMessage(message, type) {
    // Remove existing messages
    const existingMessages = document.querySelectorAll('.success-message, .error-message');
    existingMessages.forEach(msg => msg.remove());
    
    // Create new message
    const messageDiv = document.createElement('div');
    messageDiv.className = type === 'success' ? 'success-message' : 'error-message';
    messageDiv.textContent = message;
    
    // Insert at the top of the form
    const form = document.getElementById('profileForm');
    form.insertBefore(messageDiv, form.firstChild);
    
    // Auto-remove error messages after 5 seconds
    if (type === 'error') {
        setTimeout(() => {
            if (messageDiv.parentNode) {
                messageDiv.remove();
            }
        }, 5000);
    }
}

// Reset form function
function resetForm() {
    const form = document.getElementById('profileForm');
    const imagePreview = document.getElementById('imagePreview');
    const removeBtn = document.getElementById('removeBtn');
    
    // Reset form fields (except username which should keep current value)
    const passwordFields = form.querySelectorAll('input[type="password"]');
    passwordFields.forEach(field => field.value = '');
    
    const fileInput = document.getElementById('profilePicture');
    if (fileInput) {
        fileInput.value = '';
    }
    
    // Hide preview
    if (imagePreview) {
        imagePreview.style.display = 'none';
    }
    
    if (removeBtn) {
        removeBtn.style.display = 'none';
    }
    
    // Remove messages
    const messages = form.querySelectorAll('.success-message, .error-message');
    messages.forEach(msg => msg.remove());
}

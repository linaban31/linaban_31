# Profile Management Feature

## Overview
The profile management feature allows users to update their personal information including:
- Username
- Profile picture
- Password

## How to Use

### Accessing Profile Settings
1. Click on the user avatar in the top right corner of the dashboard
2. The profile modal will open with current user information

### Updating Profile Picture
1. Click the "Change Picture" button
2. Select an image file (JPG, JPEG, PNG, or GIF)
3. Maximum file size: 5MB
4. A preview will be shown before saving
5. Click "Remove" to delete the preview if needed

### Changing Username
1. Edit the username field with your new desired username
2. The system will check if the username is already taken

### Updating Password
1. Enter your current password in the "Current Password" field
2. Enter your new password (minimum 6 characters)
3. Confirm the new password in the "Confirm New Password" field
4. Both new password fields must match

### Saving Changes
1. Click "Save Changes" to apply all updates
2. A success message will be displayed
3. The modal will close automatically after successful update
4. Your new profile information will be reflected in the header

## File Structure
- `dashboard.php` - Main dashboard with profile modal HTML and CSS
- `profile_update.php` - Backend PHP script to handle profile updates
- `dashboard.js` - JavaScript for modal functionality and form handling
- `uploads/profiles/` - Directory for storing profile pictures
- `uploads/.htaccess` - Security configuration for uploads

## Security Features
- File type validation (only images allowed)
- File size limits (5MB maximum)
- Password verification for changes
- Secure file naming (prevents conflicts)
- Activity logging for all profile changes
- Protection against direct PHP file uploads

## Error Handling
The system provides user-friendly error messages for:
- Invalid file types or sizes
- Password mismatches
- Username already taken
- Database connection issues
- File upload failures

## Notes
- Profile pictures are stored in `uploads/profiles/` directory
- Old profile pictures are automatically deleted when new ones are uploaded
- All profile changes are logged in the activity logs
- The feature works with both admin and staff users
# GTvote - Secure Online Voting System

A secure, modern web-based voting system built with PHP and MySQL.

## Features

- **Multi-Position Voting**: Support for multiple election positions (SRC President, Sports Director, etc.)
- **User Registration & Authentication**: Secure voter registration and login system using phone-based recovery
- **Admin Panel**: Complete candidate and position management with results monitoring
- **Flexible Voting**: Users can vote for multiple positions in one session or return later
- **Real-time Results**: Live vote counting and result visualization by position
- **Responsive Design**: Works on desktop, tablet, and mobile devices
- **Image Upload**: Support for candidate photos
- **Security**: Password hashing, SQL injection protection, and session management

## Quick Start

### 1. Database Setup
1. Create a MySQL database named `GTvote_voting_system`
2. Import the database structure from `Database/complete_voting_system.sql`
3. Default credentials (localhost): `root` with no password.

### 2. Default Admin Credentials
- **Username**: `admin`
- **Password**: `admin123`


(These are the initial seeded credentials created automatically in the database.)

## File Structure

```
├── index.php                    # Home page
├── login.php                    # User login
├── register.php                 # User registration
├── vote.php                     # Voting interface
├── admin_login.php              # Admin login
├── admin-dashboard.php          # Admin dashboard
├── admin-candidate-management.php # Candidate management
├── admin-results.php            # Live results
├── admin-sms.php                # Bulk SMS notifications via BMS
├── db.php                       # Database configuration
├── admin_auth.php               # Admin authentication
├── Database/
│   └── complete_voting_system.sql # Consolidated database structure
└── uploads/                     # Candidate images
```

## Usage

### For Voters
1. Visit the home page (`index.php`)
2. Register for an account (`register.php`)
3. Login with your credentials (`login.php`)
4. Vote for candidates in multiple positions (`vote.php`)
   - Vote for all positions at once, or
   - Vote for some positions and return later for others
   - Each user can vote once per position
5. **Note**: Results are only available to administrators and will be announced after the voting period ends

### For Administrators
1. Login to admin panel (`admin_login.php`)
2. Manage candidates and assign them to positions (`admin-candidate-management.php`)
3. Monitor live results organized by position (`admin-results.php`)

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- GD extension for image handling

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention with prepared statements
- Session-based authentication
- File upload validation
- Admin-only access controls
- **Results Privacy**: Regular voters cannot view election results - only administrators can access results
- Proper access control with user-friendly error pages

## Configuration

### Database Settings (`db.php`)
```php
$host = 'localhost';
$db    = 'GTvote_voting_system';
$user = 'root';
$pass = '';
```

### BMS SMS Configuration

GTvote uses the BMS SMS API for server-side SMS notifications. Keep the API
key out of PHP pages, JavaScript, and form fields.

Set these environment variables in the Apache process that runs PHP:

```apache
SetEnv BMS_API_KEY "your BMS API key"
SetEnv BMS_SENDER_ID "your approved sender ID"
```

For XAMPP, add them to `C:\xampp\apache\conf\httpd.conf`, restart Apache, and
confirm that the sender ID is approved in the BMS dashboard. The reusable
`sendBmsSms()` function is defined in `bms_sms.php`; call it from registration,
vote confirmation, or other notification flows after the related database
operation succeeds.

New registrations receive a pending-approval SMS, and approving or rejecting a
voter in `admin-users.php` sends a status SMS. SMS failures are logged without
blocking account registration or approval.

Password recovery uses a six-digit, single-use SMS code that expires after ten
minutes. Users request it from `forgot-password.php` with their username or
registered phone number, then enter the code on `reset-password.php`.

### Multi-Position Database Structure
The system now supports multiple voting positions with these key tables:
- `positions`: Defines voting positions (SRC President, Sports Director, etc.)
- `candidates`: Links candidates to specific positions
- `votes`: Tracks votes per user per position (one vote per position per user)

### Upload Directory
- Images are stored in the `uploads/` directory
- Supported formats: JPG, JPEG, PNG, GIF
- Automatic directory creation with proper permissions

## Troubleshooting

1. **Database Connection Issues**: Check credentials in `db.php`
2. **Upload Errors**: Ensure `uploads/` directory is writable
3. **Missing Tables**: Import `Database/complete_voting_system.sql`

## Development

The system uses:
- **Frontend**: Tailwind CSS, Font Awesome icons
- **Backend**: PHP with MySQLi
- **Security**: Prepared statements, password hashing
- **UI/UX**: Responsive design with modern styling

## License

This project is open source and available under the MIT License.

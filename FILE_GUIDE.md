# GTvote Project File Guide

A simple guide to the files in this project.

## Core Application
- **index.php**: The main landing page of the application.
- **login.php**: Voter login page.
- **register.php**: New voter registration page.
- **vote.php**: The main voting ballot where users cast their votes.
- **logout.php**: Ends the user session.
- **db.php**: Central database connection and timezone configuration.

## Admin Panel
- **admin_login.php**: Login page for system administrators.
- **admin-dashboard.php**: Main control panel for administrators.
- **admin-election-management.php**: Create and manage different elections.
- **admin-candidate-management.php**: Add or edit candidates for each position.
- **admin-change-password.php**: Update the administrator's password.
- **admin_auth.php**: Handles administrator authentication and security.
- **admin_logout.php**: Logs out the administrator.

## Results & Winners
- **results.php**: Displays real-time voting results for voters.
- **admin-results.php**: Detailed result view for administrators.
- **winners.php**: Shows the final winners for completed elections.

## System & Database
- **Database/**: Folder containing SQL schemas and database files.
- **timezone_config.php**: Settings for local time display.

## Storage
- **uploads/**: Directory where candidate photos are stored.

## Documentation
- **README.md**: Project overview and installation guide.
- **TODO.md**: List of planned features and fixes.
- **CHANGELOG.md**: History of changes made to the project.

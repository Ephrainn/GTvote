# GTvote Defense Questions & Answers

---

## General / Overview

**1. What is GTvote and what problem does it solve?**
GTvote is a secure, web-based online voting system. It solves the problem of running fair, transparent elections digitally — removing the need for paper ballots and manual vote counting.

**2. Who is the target audience for this system?**
Based on the registration form (which collects Programme and Year of Study) and the sample election data (SRC President, Sports Director), the primary target is a university or college student body.

**3. What type of elections can GTvote support?**
It supports multi-position elections — meaning one election can have several positions (e.g. President, VP, Sports Director), each with their own set of candidates. Multiple elections can also run independently.

---

## Technology Stack

**4. What backend language and database does GTvote use?**
PHP (7.4 or higher) for the backend and MySQL/MariaDB for the database. The database is named gtvot3_voting_system and is hosted on AlwaysData.

**5. Why was PHP with MySQLi chosen instead of a framework like Laravel?**
The project uses raw PHP and MySQLi directly — no framework is involved. This keeps the setup simple and lightweight, requiring only Apache/Nginx + PHP + MySQL with no Composer dependencies.

**6. What CSS framework is used for the frontend?**
Tailwind CSS, loaded via CDN (cdn.tailwindcss.com). Font Awesome is also used for icons, also via CDN.

**7. What charting library is used in the admin dashboard?**
Chart.js, loaded from jsDelivr CDN. It powers the 7-day voting activity line chart and the election status donut chart on the admin dashboard.

**8. How does the SMS notification system work, and which API does it use?**
It uses the mNotify API (BMS SMS). The sendBmsSms() function in bms_sms.php sends a POST request to api.mnotify.com. It reads the API key and sender ID from server environment variables (BMS_API_KEY, BMS_SENDER_ID). SMS is sent on registration, account approval/rejection, and password reset OTP.

---

## Features

**9. How does the multi-position voting system work?**
Each election contains multiple positions (e.g. Hip Hop, Rap, R&B). Each position has its own candidates. Voters submit one candidate choice per position. The votes table records each choice separately with a position_id.

**10. What happens after a user registers — can they vote immediately?**
No. New registrations set is_approved = 0. The account is pending admin approval. The user is redirected to the login page with a notice, and they receive an SMS saying their account is pending. Only after an admin approves them from admin-users.php can they log in and vote.

**11. How does password recovery work in GTvote?**
The user visits forgot-password.php and enters their username or registered phone number. A 6-digit OTP is generated, stored in the reset_token and reset_token_expires columns (expires in 10 minutes), and sent via SMS. The user enters the code on reset-password.php to set a new password.

**12. What can an admin see and do that a regular voter cannot?**
Admins have access to a full dashboard including:
* Create/manage elections and positions
* Add/manage candidates with photos
* Approve or reject voter registrations
* View live results and voter turnout
* View audit logs
* Send bulk SMS notifications
* Clone elections
* Export results

Voters can only register, log in, vote, and view their profile.

**13. Can a voter change their vote after submitting?**
Yes. If a vote already exists for a position, the system runs an UPDATE instead of an INSERT. The vote.php logic explicitly handles this — it checks for an existing vote per position and updates it if found.

---

## Database & Models

**14. What are the main database tables and how do they relate to each other?**

| Table | Purpose |
|---|---|
| users | Registered voters |
| admins | Admin accounts (separate from users) |
| elections | Election events with start/end dates |
| positions | Voting positions, linked to an election via election_id |
| candidates | Candidates linked to a position via position_id |
| votes | Each vote cast — links user_id, candidate_id, position_id |

**15. How does the system prevent a user from voting twice for the same position?**
Two layers enforce this. First, the database has a UNIQUE KEY unique_user_position (user_id, position_id) on the votes table — the database itself will reject a duplicate insert. Second, the application checks for an existing vote before inserting and updates it instead.

**16. What is the role of the positions table in relation to elections and candidates?**
positions is the bridge between elections and candidates. An election has many positions, and each position has many candidates. When a voter submits their ballot, they pick one candidate per position, and each selection is saved as a separate row in votes.

**17. What does the is_approved field on the users table control?**
It gates access to voting. A value of 1 means approved, 0 means pending. On login, if is_approved is not 1, the session is destroyed and the user is redirected with an account_pending_approval error. Admins toggle this from the user management panel.

---

## Security

**18. How are passwords stored in the database?**
Using PHP's password_hash() with the default algorithm (bcrypt). The hashed strings in the database confirm this — they start with $2y$10$, which is bcrypt with a cost factor of 10. Plain-text passwords are never stored.

**19. How does GTvote prevent SQL injection?**
All database queries that use user input use prepared statements with bound parameters via MySQLi. For example in login.php, vote.php, and register.php, every query uses $conn->prepare() followed by bind_param(). Raw string interpolation into queries is not used.

**20. How does GTvote protect against XSS attacks?**
All user-supplied data rendered in HTML is wrapped with htmlspecialchars(). You can see this throughout the templates — for example htmlspecialchars($_SESSION['username']) in vote.php and candidate names displayed with the same function.

**21. What separates the admin authentication from the voter authentication?**
They use completely separate tables and session variables. Voters authenticate against the users table and set $_SESSION['user_id']. Admins authenticate against the admins table and set $_SESSION['admin_id'] and $_SESSION['admin_username']. Every admin page calls checkAdminAuth() from admin_auth.php, which checks for these admin-specific session keys.

**22. Are there any known security gaps in the current implementation?**
A few worth noting:
* No CSRF tokens on any forms — forms can be submitted from external sites
* No rate limiting on login, registration, or OTP attempts
* The security page claims vote anonymity but the votes table stores user_id directly alongside candidate_id, so vote choices are linkable to users

---

## Deployment

**23. What server requirements does GTvote need to run?**
* PHP 7.4 or higher (with GD extension for image handling)
* MySQL 5.7+ or MariaDB
* Apache or Nginx web server
* The uploads/ directory must be writable by the web server

**24. How are SMS API credentials configured securely?**
They are set as Apache environment variables in httpd.conf using SetEnv:

    SetEnv BMS_API_KEY "your-key"
    SetEnv BMS_SENDER_ID "your-sender-id"

The bms_sms.php file reads them with getenv() — they never appear in PHP source files or form fields.

**25. Where are candidate images stored and what file types are allowed?**
Images are stored in the uploads/ directory in the project root. The supported formats are JPG, JPEG, PNG, and GIF. Filenames are generated using uniqid() to avoid naming conflicts, as seen in the existing upload filenames like 68ff396164f8e.jpeg.

LUX-BET Casino Platform - Deployment Guide
This guide provides step-by-step instructions to deploy the LUX-BET online casino platform on a web server with PHP and MySQL support.

Prerequisites
Web Hosting: An Apache web server with PHP (version 7.4 or newer) and MySQL (or MariaDB) support. The php-curl extension must be enabled for game health checks.

Database Access: Credentials to create and manage a MySQL database (e.g., through cPanel or phpMyAdmin).

FTP/SSH Access: A way to upload files to your server.

Step 1: Database Setup
Create a Database: Using your hosting control panel (like cPanel), create a new MySQL database. Note down the database name.

Create a Database User: Create a new user for the database. Assign a strong password and note down the username and password.

Assign Privileges: Grant the new user "ALL PRIVILEGES" on the database you just created.

Import the Schema:

Open phpMyAdmin and select your newly created database.

If you have existing tables from a previous attempt, "Drop" (delete) them all first. This is important as the table structure has changed.

Go to the "Import" tab.

Upload the database.sql file provided in this package.

Click "Go" to execute the import. This will create all the necessary tables with the correct structure.

Step 2: File Upload
Upload All Files: Using an FTP client (like FileZilla), upload all the files and folders from this package to your server's root directory (often public_html or www).

Verify Folder Structure: The structure is critical. Ensure the .htaccess file is present in the root directory. Note: Files starting with a dot (.) may be hidden by default. You may need to enable "Show Hidden Files".

/public_html
|-- .htaccess
|-- index.html
|-- README.md
|-- database.sql
|-- api/
|   |-- config.php
|   |-- db.php
|   |-- functions.php
|   |-- index.php
|   |-- error.log  (This file will be created automatically)
|-- Games/
|   |-- BigBassBonanza/
|       |-- index.html  (The game loader file)
|       |-- gs2c/       (The original game assets)
|       |-- ...
|-- public/
    |-- images/
    |   |-- logo3.png
    |   |-- favicon.png
    |   |-- mslider3.jpg
    |-- ico/
        |-- BigBassBonanza.png  (Example game thumbnail)
        |-- AnotherGame.jpg     (Example game thumbnail)

Step 3: Asset Management
Place Logos: Put your main logo (logo3.png), favicon, and header image (mslider3.jpg) inside the /public/images/ folder.

Place Game Thumbnails: For the automatic game scanner to work, create a folder named ico inside /public/. Place your game thumbnail images here.

The thumbnail file must be named exactly the same as the game's folder in /Games/.

For a game in /Games/BigBassBonanza/, the thumbnail can be /public/ico/BigBassBonanza.png or /public/ico/BigBassBonanza.jpg.

The system will automatically find and assign these thumbnails when you use the "Scan & Sync" feature.

Step 4: Configuration
Edit api/config.php: This is the most critical step. Open the api/config.php file on your server and update the following lines with the database credentials you created in Step 1:

// --- DATABASE CONNECTION SETTINGS ---
define('DB_HOST', 'localhost'); 
define('DB_USER', 'your_new_database_user'); 
define('DB_PASS', 'your_strong_password'); 
define('DB_NAME', 'your_new_database_name');

Step 5: Final Testing
Visit Your Website: Open your domain. You should now see the LUX-BET login screen with the logo.

Test Admin Login: Log in with the default credentials:

Username: admin

Password: tester123

Configure Systems:

Go to Admin Panel -> Referral Settings and confirm the bonus/commission rates are to your liking.

Go to Admin Panel -> VIP Levels and adjust or add tiers as needed.

Scan for Games: Navigate to the Admin Panel -> Game Management. Click "Scan & Sync Games". The system should find the BigBassBonanza game and add it to the list.

Test Game Health: Click "Test All Games". The health status for "Big Bass Bonanza" should change to "Working."

Activate and Play: Activate the game using the toggle switch, then log out. Register a new account using a referral code from another test account to verify the referral system. Log in as the new player and test launching the game.

Your LUX-BET platform should now be live and fully operational!
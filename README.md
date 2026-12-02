# Student & IT Lab Equipment Inventory Log

A lightweight, single-page PHP (`mysqli`) and MariaDB/MySQL web application for logging borrowed and returned IT lab equipment. Built with zero external frameworks, package managers, or CDNs so it runs immediately on an offline or local Apache Ubuntu Server.

## Files

- `database.sql` — Table schema (`equipment_logs`) and 3 sample rows.
- `db.php` — `mysqli` database connection and error handling.
- `index.php` — Self-contained dashboard with Create, Read, Mark Returned (Update), and Delete functionality.

## Database Credentials (`db.php`)

| Setting  | Value                |
|----------|----------------------|
| Host     | `localhost`          |
| Database | `pit_db`             |
| Username | `pit_user`           |
| Password | `StrongPassword123!` |

## Setup & Deployment (Ubuntu Server / Apache)

1. **Create the database and user** (if not already created):

   ```sql
   CREATE DATABASE IF NOT EXISTS pit_db;
   CREATE USER IF NOT EXISTS 'pit_user'@'localhost' IDENTIFIED BY 'StrongPassword123!';
   GRANT ALL PRIVILEGES ON pit_db.* TO 'pit_user'@'localhost';
   FLUSH PRIVILEGES;
   ```

2. **Import the schema and sample data:**

   ```bash
   mysql -u pit_user -p pit_db < database.sql
   ```

   *(Enter `StrongPassword123!` when prompted.)*

3. **Deploy to Apache:**
   Clone or copy all files into `/var/www/html/` (or a subdirectory) and open the server's IP or `http://localhost/` in your browser. A green **Database Connected: pit_db** badge at the top confirms a successful connection.


# Banque - Microfinance Application (PHP + MySQL)
This is a complete PHP/MySQL sample application ready to run on XAMPP/WAMP/MAMP.
## How to install
1. Copy the `banque` folder into your web server root (e.g., C:\xampp\htdocs\ or /var/www/html/).
2. Import `import.sql` in phpMyAdmin to create the database and sample data.
3. Edit `config.php` to set your MySQL username/password if different.
4. Open in browser: http://localhost/banque/index.php
## Default users
- admin1 / admin@123  (created with password hash in SQL)
- employe1 / employe@123
Note: If login fails, open `tools/hash_password.php` to generate a hash and update DB.

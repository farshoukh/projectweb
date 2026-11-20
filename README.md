# QR2Menu

**CMPS 246 Final Lab Project**  
A digital menu management platform built with HTML, CSS, JavaScript, and PHP that lets restaurants and cafes manage menus in real time and generate scannable QR codes for customers.

## Team Members & Contributions
- **Hussein Farshoukh:** [Frontend (HTML/CSS), Landing Page, Login & Sign Up Pages]
- **Asil Hdedeh:** [MySQL Database]

## Setup Steps
1. **Install a local PHP server:**
   - Download and install **XAMPP**, **WAMP**, or **MAMP**.
2. **Place the project in the server root folder:**
   - Extract the `qr2menu` folder into `htdocs` (XAMPP) or `www` (WAMP)
3. **Start Apache and MySQL:**
   - Open your server control panel and start both **Apache** and **MySQL**.
4. **Import the database:**
   - Open `http://localhost/phpmyadmin` in your browser.
   - Create a new database named `qr2menu`.
   - Click **Import** and upload the `.sql` file located in the project folder.
5. **Check database connection settings:**
   - Verify that your PHP database config file (e.g., `db.php` or `config.php`) matches your local MySQL username (`root`) and password (`""`).
6. **Launch the website:**
   - Open your browser and go to `http://localhost/qr2menu/`.

## Test Admin Account
Use these credentials to test the business owner dashboard:
- **Email:** `admin@qr2menu.com`
- **Password:** `Admin1234!`


## Image credits:
1. **Restaurant Image:** [Unsplash](https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=900&q=85)
2. **Café Image:** [Unsplash](https://images.unsplash.com/photo-1559925393-8be0ec4767c8?w=900&q=85)
3. **Burger Image:** [Unsplash](https://images.unsplash.com/photo-1550547660-d9450f859349?w=900&q=85)
4. **Logo Icon:** [Flaticon](https://www.flaticon.com/free-icon/menu_13103918?term=menu+qr&page=1&position=21&origin=search&related_id=13103918)
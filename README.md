# Assam Reports Live - News Portal CMS

A complete, production-ready, lightweight, and performant News Portal Content Management System built using standard PHP, PDO, MySQL, and Tailwind CSS. The application features a Notion/Linear-styled administration panel, dynamic light/dark theme schemes, search filters, and page analytics tracking.

---

## 1. System Requirements
- **Apache Server** (e.g. standard local XAMPP configuration)
- **PHP Version:** 8.0 or newer
- **MySQL Database Server:** 5.7 or newer (supports InnoDB engine)
- **Apache rewrite module (`mod_rewrite`) enabled** (standard in XAMPP)

---

## 2. Quick Installation Steps

### Step 1: Clone or Copy files
Move the entire `assamreportslive` directory inside your XAMPP installation's `htdocs` folder:
- **Windows:** `C:\xampp\htdocs\assamreportslive\`
- **Linux:** `/opt/lampp/htdocs/assamreportslive/`

### Step 2: Set Folder Permissions
Ensure the web server possesses write permissions for the uploads folders to allow Media Manager uploads:
```bash
chmod -R 755 backend/uploads/
chmod -R 755 backend/logs/
```

### Step 3: Database Import
1. Start XAMPP Control Panel and enable **Apache** and **MySQL**.
2. Open your browser and navigate to the database manager: `http://localhost/phpmyadmin/`.
3. Create a fresh database named `news_portal` with collation `utf8mb4_unicode_ci`.
4. Click on **Import**, choose the SQL file located at:  
   `backend/database/news_portal.sql`  
   and click **Import / Go**.

### Step 4: Configuration Setup
Database connection settings are stored in [backend/config/database.php](file:///c:/xampp/htdocs/assamreportslive/backend/config/database.php):
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // standard XAMPP default is empty
define('DB_NAME', 'news_portal');
```
Modify these credentials if you have configured custom MySQL permissions.

---

## 3. Running the CMS Portal

Once directories and DB files are imported, navigate to the site in your browser:
- **Frontend Portal:** `http://localhost/assamreportslive/` (clean SEO URLs resolve automatically)
- **Administrative Portal:** `http://localhost/assamreportslive/backend/auth/login.php`

---

## 4. Default Login Credentials

Access the administration dashboard using the pre-seeded credentials:
- **Username:** `admin`
- **Email:** `admin@newsportal.com`
- **Password:** `Admin@123`

*Note: After logging in, you can modify these details inside the `users` table or system management options.*

---

## 5. Directory Layout overview
```
assamreportslive/
│
├── backend/
│   ├── api/             # Comments, media, newsletter, and ads API routes
│   ├── config/          # DB config setting configurations (database.php)
│   ├── includes/        # Helper scripts and session validation (functions.php)
│   ├── uploads/         # Uploaded assets (news/, category/, users/)
│   ├── database/        # MySQL Schema (news_portal.sql)
│   ├── auth/            # Sign in, recover, and log out forms
│   ├── admin/           # Administrative panels (dashboard, editors, catalog)
│   ├── middleware/      # Lock checking routines (auth_middleware.php)
│   └── logs/            # Automated simulated mail.log outputs
│
├── frontend/
│   ├── assets/          # Static browser scripts
│   ├── includes/        # Layout panels (header.php, footer.php)
│   └── pages/           # Page templates (articles, catalog, tag list, 404, contact)
│
├── index.php            # Primary dynamic router and frontend controller
├── .htaccess            # Clean URL rewrites and protection blocks
└── README.md            # Installation & project guide
```

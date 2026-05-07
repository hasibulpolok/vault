# VaultStream — Private Media Platform

A fully private video & image streaming platform. Admin-controlled, zero public registration.

---

## 🚀 Quick Setup

### Requirements
- PHP 7.4+ (8.x recommended)
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite` enabled (or Nginx)
- PHP extensions: `pdo_mysql`, `fileinfo`, `mbstring`

### Step 1 — Clone / Place Files
Place the `/project` folder inside your web root (e.g., `/var/www/html/` or `htdocs/`).

### Step 2 — Create the Database
```sql
mysql -u root -p < database.sql
```
Or import `database.sql` via phpMyAdmin.

### Step 3 — Configure
Edit `config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'private_media');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('APP_URL', 'http://yourdomain.com/project');
```

### Step 4 — Set Permissions
```bash
chmod 755 uploads/
chmod 755 uploads/videos/ uploads/images/ uploads/thumbnails/
# Make sure the web server user (www-data) can write:
chown -R www-data:www-data uploads/
```

### Step 5 — Log In
- URL: `http://yourdomain.com/project/`
- Email: `admin@vaultstream.local`
- Password: `password`

⚠️ **CHANGE THE PASSWORD IMMEDIATELY** after first login!

---

## 📁 Project Structure

```
/project
├── config.php              — DB config, constants
├── database.sql            — Database schema + default admin
├── index.php               — Root redirect
├── login.php               — Login page
├── logout.php              — Session destroyer
├── dashboard.php           — Main dashboard
├── media.php               — Media gallery/listing
├── view.php                — Single media viewer (video player / image)
├── stream.php              — Secure video streaming (byte-range)
├── file.php                — Secure image/thumbnail serving
├── .htaccess               — Apache security rules
│
├── admin/
│   ├── upload.php          — Media upload form
│   ├── users.php           — User management (CRUD)
│   └── delete.php          — Media deletion handler
│
├── auth/
│   └── auth.php            — Session, login, CSRF, role helpers
│
├── includes/
│   ├── header.php          — Sidebar + topbar layout
│   ├── footer.php          — Closing tags + JS
│   └── 403.php             — Forbidden page
│
├── assets/
│   ├── css/main.css        — Full stylesheet (dark theme)
│   └── js/main.js          — Video player, lightbox, DnD upload
│
└── uploads/                — Protected media storage
    ├── videos/
    ├── images/
    └── thumbnails/
```

---

## 🔐 Security Features

| Feature | Implementation |
|---------|---------------|
| Auth | PHP sessions + `password_hash()` BCRYPT cost-12 |
| CSRF | Token on every POST form |
| File serving | All via `stream.php` / `file.php`, never direct URL |
| Upload guard | `/uploads/.htaccess` blocks all direct access |
| Path traversal | `realpath()` validation in `file.php` |
| Role control | Admin/user checked on every protected page |
| Session security | HttpOnly, SameSite=Strict, secure cookies |
| PHP exec in uploads | Blocked via .htaccess |
| Anti-download | Right-click disabled, keyboard shortcuts blocked, watermark overlay |

---

## 🎥 Video Streaming

`stream.php` implements HTTP byte-range support so:
- Videos can be seeked without downloading the whole file
- Works with all major browsers' native HTML5 players
- No direct file URL ever exposed

---

## 🖼️ Image Lightbox

- Click any image to open full-screen
- Arrow keys / buttons for navigation
- ESC to close
- Right-click and drag-drop disabled

---

## ⚙️ Nginx Configuration (alternative to Apache)

```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/html;

    # Block direct uploads access
    location /project/uploads/ {
        deny all;
        return 403;
    }

    location /project/ {
        try_files $uri $uri/ /project/index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

---

## 🔧 Generating a New Admin Password

```bash
php -r "echo password_hash('YourNewPassword', PASSWORD_BCRYPT, ['cost'=>12]);"
```
Then update directly in MySQL:
```sql
UPDATE users SET password='<hash>' WHERE email='admin@vaultstream.local';
```

---

## 📝 Notes

- Screenshot/screen recording **cannot** be fully prevented in browsers — this is a browser limitation.
- The watermark overlay shows the logged-in user's email, acting as a social deterrent.
- For production, use HTTPS. Set `'secure' => true` in `auth.php` session cookie params.
- Max upload size is set to 500MB in `config.php`. Also update `upload_max_filesize` and `post_max_size` in `php.ini`.

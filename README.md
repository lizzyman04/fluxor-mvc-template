# Fluxor MVC Template 🚀

**A complete, production-ready MVC template built on the Fluxor PHP Framework** - File-based routing, Cycle ORM, authentication, mailer, uploader, and beautiful views.

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.2-8892BF.svg)](https://php.net)
[![Fluxor Version](https://img.shields.io/badge/fluxor-%5E2.0-4f46e5.svg)](https://github.com/lizzyman04/fluxor)

📚 **Framework documentation:** [https://lizzyman04.com/fluxor-php](https://lizzyman04.com/fluxor-php)

## ⚡ One-Line Installation

**New project:**
```bash
composer create-project lizzyman04/fluxor-php my-app
cd my-app
curl -fsSL https://raw.githubusercontent.com/lizzyman04/fluxor-mvc-template/main/install.sh | bash
```

**Existing Fluxor project:**
```bash
cd your-existing-fluxor-app
curl -fsSL https://raw.githubusercontent.com/lizzyman04/fluxor-mvc-template/main/install.sh | bash
```

**Windows (PowerShell):**
```powershell
irm https://raw.githubusercontent.com/lizzyman04/fluxor-mvc-template/main/install.ps1 | iex
```

> The installer is **idempotent** — safe to run multiple times. On an existing project it backs up replaced directories with a `.bak.TIMESTAMP` suffix and never overwrites existing `.env` values.

---

## 📋 Table of Contents

1. [Overview](#-overview)
2. [Features](#-features)
3. [Requirements](#-requirements)
4. [Installation](#-installation)
5. [Project Structure](#-project-structure)
6. [Configuration](#-configuration)
7. [Database Setup](#-database-setup)
8. [File-Based Routing](#-file-based-routing)
9. [Controllers](#-controllers)
10. [Models & Cycle ORM](#-models--cycle-orm)
11. [Authentication](#-authentication)
12. [Views & Layouts](#-views--layouts)
13. [Mailer](#-mailer)
14. [Uploader](#-uploader)
15. [Core Helpers](#-core-helpers)
16. [API Reference](#-api-reference)
17. [Deployment](#-deployment)
18. [Troubleshooting](#-troubleshooting)
19. [License](#-license)

---

## 📖 Overview

**Fluxor MVC Template** is a complete, production-ready web application template built on top of the [Fluxor PHP Framework](https://github.com/lizzyman04/fluxor) ([docs](https://lizzyman04.com/fluxor-php)). It combines the elegance of file-based routing with the power of Cycle ORM, providing a solid foundation for building modern PHP applications.

Unlike traditional MVC templates, Fluxor MVC Template uses **file-based routing** inspired by Next.js, where your route structure is defined by your folder structure. This makes routes intuitive, maintainable, and self-documenting.

---

## ✨ Features

| Category | Features |
|----------|----------|
| **Architecture** | MVC pattern, PSR-4 autoloading, Service Container |
| **Routing** | File-based routing (Next.js style), dynamic parameters, route groups |
| **Database** | Cycle ORM, database migrations, MySQL/PostgreSQL/SQLite support |
| **Authentication** | Secure sessions, CSRF protection, "Remember Me", role-based access |
| **Views** | Layout system, sections, partials, asset management, XSS protection |
| **Email** | SMTP mailer with HTML templates |
| **File Upload** | Secure upload with hash naming, MIME validation, duplicate prevention |
| **Security** | CSRF tokens, XSS escaping, secure session handling, password hashing |
| **Development** | Hot reload, detailed error pages, debug mode |

---

## 📦 Requirements

- **PHP** >= 8.2
- **Composer** >= 2.0
- **Database**: MySQL 5.7+, PostgreSQL 10+, or SQLite 3+
- **Extensions**: PDO, JSON, Session, Fileinfo, OpenSSL

---

## 🚀 Installation

### New Project

```bash
# 1. Create a bare Fluxor project
composer create-project lizzyman04/fluxor-php my-app
cd my-app

# 2. Run the installer (Linux / macOS)
curl -fsSL https://raw.githubusercontent.com/lizzyman04/fluxor-mvc-template/main/install.sh | bash

# Windows (PowerShell)
irm https://raw.githubusercontent.com/lizzyman04/fluxor-mvc-template/main/install.ps1 | iex
```

The installer will:
1. Download and copy `app/`, `src/`, `db/`, and `public/assets/` from this template
2. Merge `composer.json` (your `name`, `description`, `authors` are preserved)
3. Add missing keys to `.env` without touching your existing values
4. Run `composer update` to install dependencies
5. Run migrations and seeders **only if `DB_DATABASE` is set in `.env`**

### Existing Fluxor Project

```bash
cd your-existing-fluxor-app
curl -fsSL https://raw.githubusercontent.com/lizzyman04/fluxor-mvc-template/main/install.sh | bash
```

The installer detects an existing project (via `app/router/` or `composer.json`) and:
- **Backs up** replaced directories as `app.bak.YYYYMMDD_HHmmss`, `src.bak.…`, `db.bak.…`
- **Preserves** existing files in `public/assets/` (copies only new files)
- **Preserves** all existing `.env` values — only missing keys are added

### Production Install (no dev dependencies)

```bash
FLUXOR_NO_DEV=true curl -fsSL https://raw.githubusercontent.com/lizzyman04/fluxor-mvc-template/main/install.sh | bash

# PowerShell
$env:FLUXOR_NO_DEV = "true"; irm https://raw.githubusercontent.com/lizzyman04/fluxor-mvc-template/main/install.ps1 | iex
```

### Manual Install

```bash
git clone https://github.com/lizzyman04/fluxor-mvc-template.git my-app
cd my-app
composer install
cp .env.example .env
# Edit .env with your database credentials
composer migrate
composer seed
composer dev
```

### Development Commands

```bash
composer dev                  # Start development server (localhost:8000)
composer prod                 # Start production server (0.0.0.0:8000)
composer migrate              # Run pending migrations
composer migrate:rollback     # Rollback last migration batch
composer migrate:rollback:all # Rollback all migrations
composer migrate:status       # Show migration status
composer seed                 # Run all seeders
composer migration:create     # Scaffold a new migration class
composer test                 # Run PHPUnit tests
```

---

## 📁 Project Structure

```
fluxor-mvc-template/
├── app/
│   ├── Core/                    # Core helpers
│   │   ├── Auth.php             # Authentication helper
│   │   ├── Mailer.php           # Email helper
│   │   ├── ORMHelper.php        # Cycle ORM helper
│   │   └── Uploader.php         # File upload helper
│   └── router/                  # File-based routes (Next.js style)
│       ├── index.php            # GET /
│       ├── about.php            # GET /about
│       ├── auth/                # Authentication routes
│       │   ├── login.php        # GET/POST /auth/login
│       │   ├── register.php     # GET/POST /auth/register
│       │   └── logout.php       # POST /auth/logout
│       └── posts/               # Post management routes
│           ├── index.php        # GET /posts
│           ├── create.php       # GET/POST /posts/create
│           ├── [id]/            # Dynamic route
│           │   ├── index.php    # GET /posts/{id}
│           │   ├── edit.php     # GET/POST /posts/{id}/edit
│           │   └── delete.php   # POST /posts/{id}/delete
├── db/
│   ├── core/                    # Database core files
│   │   ├── bootstrap.php        # Database bootstrap
│   │   ├── connection.php       # Database connection config
│   │   ├── orm.php              # Cycle ORM factory
│   │   └── phinx.php            # Phinx migration configuration
│   ├── migrations/              # Phinx PHP migration classes
│   │   ├── 20240101000001_create_users_table.php
│   │   └── 20240101000002_create_posts_table.php
│   └── seeders/                 # Phinx seeder classes
│       └── DefaultUsersSeeder.php
├── public/
│   ├── index.php                # Front controller
│   ├── .htaccess                # Apache rewrite rules
│   ├── assets/                  # Static assets
│   │   ├── css/
│   │   ├── js/
│   │   └── img/
│   └── uploads/                 # Uploaded files directory
├── src/
│   ├── Controllers/             # Application controllers
│   │   ├── AuthController.php
│   │   ├── HomeController.php
│   │   └── PostController.php
│   ├── Models/                  # Database models
│   │   ├── User.php
│   │   └── Post.php
│   └── Views/                   # View templates
│       ├── layouts/
│       │   └── main.php         # Main layout
│       ├── auth/                # Authentication views
│       │   ├── login.php
│       │   └── register.php
│       ├── posts/               # Post views
│       │   ├── index.php
│       │   ├── show.php
│       │   ├── create.php
│       │   └── edit.php
│       ├── errors/
│       │   └── 404.php          # 404 error page
│       └── home.php             # Homepage
├── .env.example                 # Environment configuration example
├── .gitignore                   # Git ignore rules
├── composer.json                # Composer dependencies
├── LICENSE                      # MIT License
└── README.md                    # This file
```

---

## ⚙️ Configuration

### Environment Variables (.env)

```env
# Application Configuration
APP_NAME="Fluxor App"
# development, production, testing
APP_ENV=development
APP_DEBUG=true
APP_TIMEZONE=UTC
APP_KEY=base64:...

# Database Configuration
# mysql, pgsql, sqlite
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fluxor_db
DB_USERNAME=root
DB_PASSWORD=your_password

# Authentication Security
# Required. Generate with: php -r "echo bin2hex(random_bytes(32));"
AUTH_SECRET_KEY=
AUTH_SESSION_EXPIRY=1800
AUTH_REMEMBER_EXPIRY=2592000

# Mail Configuration (optional)
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="Fluxor App"

# Upload Configuration (optional)
# 5MB
UPLOAD_MAX_SIZE=5242880
UPLOAD_ALLOWED_TYPES=jpg,jpeg,png,gif,webp,pdf
```

### Application Configuration

```php
// public/index.php
$app = new Fluxor\Core\App();

$app->setConfig([
    'router_path' => __DIR__ . '/../app/router',
    'views_path' => __DIR__ . '/../src/Views',
]);

$app->run();
```

---

## 🗄️ Database Setup

Fluxor uses **[Phinx](https://phinx.org/)** for database migrations — a framework-agnostic migration tool with rollback support, migration tracking, and PHP-based migration classes.

### Running Migrations

```bash
# Run all pending migrations
composer migrate

# Check migration status
composer migrate:status

# Rollback last batch
composer migrate:rollback

# Rollback everything (reset)
composer migrate:rollback:all

# Seed default data
composer seed

# Scaffold a new migration
composer migration:create MyMigrationName
```

### Creating a Migration

```php
// db/migrations/20240101000003_add_avatar_to_users.php
use Phinx\Migration\AbstractMigration;

final class AddAvatarToUsers extends AbstractMigration
{
    public function change(): void
    {
        $this->table('users')
            ->addColumn('avatar', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->update();
    }
}
```

Phinx automatically tracks which migrations have run in the `phinx_migrations` table and generates `up()`/`down()` rollback logic from `change()`.

### Default Users

After running `composer migrate && composer seed`, two users are created:

| Name | Email | Password | Role |
|------|-------|----------|------|
| Admin User | `admin@example.com` | `admin123` | admin |
| Demo User | `demo@example.com` | `demo123` | user |

> **Security**: These passwords are public. The seeder skips the users when `APP_ENV` is `production`; elsewhere, change them before exposing the app.

---

## 🛣️ File-Based Routing

Fluxor uses **file-based routing** inspired by Next.js. Your route structure is defined by your folder structure.

### Basic Routes

| File | URL |
|------|-----|
| `app/router/index.php` | `/` |
| `app/router/about.php` | `/about` |
| `app/router/contact.php` | `/contact` |

### Dynamic Routes

Use `[param]` syntax for dynamic segments:

```
app/router/users/[id].php          # /users/123
app/router/posts/[slug]/edit.php   # /posts/my-post/edit
```

```php
// app/router/users/[id].php
use Fluxor\Core\Routing\Flow;
use Fluxor\Core\Http\Response;

Flow::GET()->do(function($req) {
    $userId = $req->param('id');
    return Response::json(['user' => $userId]);
});
```

### Route Groups (Prefixes)

Use `(group)` for logical grouping without affecting URLs:

```
app/router/(admin)/dashboard.php    # /dashboard
app/router/(admin)/users.php         # /users
app/router/(api)/v1/users.php        # /v1/users
```

### Route with Multiple HTTP Methods

```php
// app/router/auth/login.php
use Fluxor\Core\Routing\Flow;
use Source\Controllers\AuthController;

Flow::GET()->to(AuthController::class, 'showLogin');
Flow::POST()->to(AuthController::class, 'login');
```

---

## 🎮 Controllers

Controllers extend `Fluxor\Core\Controller`. Action methods receive the `Request` as an argument — declare `Request $request` in the signature when you need it.

```php
<?php
// src/Controllers/PostController.php
namespace Source\Controllers;

use Fluxor\Core\Controller;
use Fluxor\Core\Http\Request;
use Fluxor\Core\Http\Response;
use App\Core\Auth;
use App\Core\ORMHelper;
use Source\Models\Post;

class PostController extends Controller
{
    public function index()
    {
        $user = Auth::requireAuth();
        
        $posts = ORMHelper::findAllBy(Post::class, 'userId', $user['user_id']);
        
        return Response::view('posts/index', [
            'title' => 'My Posts',
            'posts' => $posts,
            'user' => $user
        ]);
    }
    
    public function show(Request $request)
    {
        $user = Auth::requireAuth();
        $id = $request->param('id');
        
        $post = ORMHelper::findOneBy(Post::class, 'id', $id);
        
        if (!$post || $post->getUserId() !== $user['user_id']) {
            return Response::view('errors/404', [
                'message' => 'Post not found'
            ], 404);
        }
        
        return Response::view('posts/show', [
            'title' => $post->getTitle(),
            'post' => $post
        ]);
    }
}
```

### Controller Response Methods

```php
// JSON responses
return Response::json($data);
return Response::success($data, 'Message');
return Response::error('Error message', 400);

// HTML responses
return Response::view('view-name', $data);
return Response::html('<h1>Hello</h1>');

// Redirects
return Response::redirect('/dashboard');

// File download
return Response::download('/path/to/file.pdf', 'custom-name.pdf');
```

---

## 📊 Models & Cycle ORM

### Defining Models

```php
<?php
// src/Models/Post.php
namespace Source\Models;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use Cycle\Annotated\Annotation\Relation\BelongsTo;
use DateTime;

#[Entity(table: "posts")]
class Post
{
    #[Column(type: "bigPrimary")]
    private int $id;
    
    #[Column(type: "string", length: 255)]
    private string $title;
    
    #[Column(type: "text")]
    private string $content;
    
    #[Column(type: "bigInteger", name: "user_id")]
    private int $userId;
    
    #[BelongsTo(target: User::class, innerKey: 'user_id', outerKey: 'id')]
    private $user;
    
    #[Column(type: "datetime", name: "created_at")]
    private DateTime $createdAt;
    
    // Getters and setters...
}
```

### Using ORMHelper

```php
use App\Core\ORMHelper;
use Source\Models\User;
use Source\Models\Post;

// Find by primary key
$user = ORMHelper::findByPK(User::class, 1);

// Find one by field
$user = ORMHelper::findOneBy(User::class, 'email', 'user@example.com');

// Find all by field
$posts = ORMHelper::findAllBy(Post::class, 'userId', 1);

// Custom select
$users = ORMHelper::select(User::class)
    ->where('role', 'admin')
    ->fetchAll();

// Create entity
$post = new Post();
$post->setTitle('My Post');
$post->setContent('Content...');

$manager = ORMHelper::getManager();
$manager->persist($post);
$manager->run();

// Update entity
$post->setTitle('Updated Title');
$manager->persist($post);
$manager->run();

// Delete entity
$manager->delete($post);
$manager->run();
```

---

## 🔐 Authentication

### Basic Usage

```php
use App\Core\Auth;

// Check if user is logged in
if (Auth::check()) {
    $user = Auth::user();
    echo "Welcome, " . $user['name'];
}

// Require authentication (redirects if not logged in)
$user = Auth::requireAuth();

// Get current user (returns null if not logged in)
$user = Auth::user();

// Logout (the bundled route accepts only POST with a CSRF token)
Auth::logout();
```

### Login

```php
Auth::login($user->credentials(), $remember = true);
```

Sessions end after `AUTH_SESSION_EXPIRY` seconds without requests. With `$remember`, a cookie keeps the user signed in for `AUTH_REMEMBER_EXPIRY` seconds; the database stores only a hash of its token. Logging out revokes that token.

If you add a password change, revoke the user's other devices:

```php
use App\Core\RememberToken;

RememberToken::revokeAllFor($user->getId());
```

This stops "remember me" on every device. Sessions already open elsewhere last until they expire.

### CSRF Protection

```php
// In your view
<input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">

// In your controller
public function store(Request $request)
{
    if (!Auth::validateCsrf($request->input('csrf_token'))) {
        return Response::error('Invalid CSRF token', 419);
    }
    // ...
}
```

### Login Throttling

After 5 failed logins for the same account and address (or 50 from one address) within 15 minutes, login responds 429 with `Retry-After`. Counters live in `storage/ratelimit`, which must be writable. Behind a reverse proxy, set `TRUSTED_PROXIES` to its address; otherwise all clients share one counter.

### Protecting Routes

```php
// In your controller
public function dashboard()
{
    $user = Auth::requireAuth(); // Redirects to /auth/login if not logged in
    
    // User is authenticated
    return Response::view('dashboard', ['user' => $user]);
}
```

---

## 👁️ Views & Layouts

### Layout System

```php
// src/Views/layouts/main.php
<?php use Fluxor\Core\View; ?>
<!DOCTYPE html>
<html>
<head>
    <title><?= View::yield('title', 'Default Title') ?></title>
    <link href="<?= View::asset('css/app.css') ?>" rel="stylesheet">
    <?= View::yield('styles') ?>
</head>
<body>
    <?= View::yield('content') ?>
    <?= View::yield('scripts') ?>
</body>
</html>
```

### Using Layouts

```php
// src/Views/posts/index.php
<?php use Fluxor\Core\View; ?>
<?php View::extend('layouts/main'); ?>

<?php View::section('title'); ?>
<?= View::e($title) ?>
<?php View::endSection(); ?>

<?php View::section('content'); ?>
<div class="container">
    <h1><?= View::e($title) ?></h1>
    <?php foreach ($posts as $post): ?>
        <div class="post">
            <h2><?= View::e($post->getTitle()) ?></h2>
            <p><?= nl2br(View::e($post->getExcerpt())) ?></p>
        </div>
    <?php endforeach; ?>
</div>
<?php View::endSection(); ?>

<?php View::section('scripts'); ?>
<script src="<?= View::asset('js/posts.js') ?>"></script>
<?php View::endSection(); ?>
```

### Helper Methods

```php
// Escaping (XSS protection)
View::e($unsafeString);

// Raw output (use carefully!)
View::raw($safeHtml);

// Include partial view
View::include('components/header', ['title' => 'My Page']);

// Assets
View::asset('css/app.css');  // /assets/css/app.css
View::url('dashboard');       // /dashboard

// CSRF field
View::csrfField();  // <input type="hidden" name="_token" value="..."> (read it with $request->input('_token'))

// Method spoofing
View::method('PUT');  // <input type="hidden" name="_method" value="PUT">
```

---

## 📧 Mailer

```php
use App\Core\Mailer;

$mailer = new Mailer();

// Send plain email
$mailer->send(
    'recipient@example.com',
    'Subject',
    '<h1>HTML Body</h1>',
    'Plain text body'  // Optional
);

// Send email with template
$mailer->sendTemplate('user@example.com', 'welcome', [
    'subject' => 'Welcome!',
    'name' => 'John Doe'
]);
```

Template location: `src/Views/emails/welcome.php`

Messages go through the SMTP server in `MAIL_HOST`. Port 465 uses TLS from the start; other ports upgrade with STARTTLS when the server offers it. `send()` returns `false` and logs the reason on failure.

---

## 📁 Uploader

```php
use App\Core\Uploader;

// Single file upload
$file = $_FILES['avatar'];
$url = Uploader::upload($file, ['jpg', 'png'], 5 * 1024 * 1024);

// Get file info
$info = Uploader::getFileInfo('path/to/file.jpg');

// Delete file
Uploader::delete('path/to/file.jpg');

// Get all uploaded files
$files = Uploader::getAll(['sort' => 'created', 'direction' => 'desc']);

// Clean old files (older than 24 hours)
$deleted = Uploader::cleanOldFiles(86400);
```

SVG, HTML, XML, JavaScript and server scripts are always rejected, even if listed in `UPLOAD_ALLOWED_TYPES`.

---

## 🛠️ Core Helpers

### ORMHelper Methods

| Method | Description |
|--------|-------------|
| `getORM()` | Get Cycle ORM instance |
| `getManager()` | Get EntityManager for persist/delete |
| `getRepository($entityClass)` | Get repository for queries |
| `select($entityClass)` | Create select query |
| `findByPK($entityClass, $id)` | Find by primary key |
| `findOneBy($entityClass, $field, $value)` | Find one by field |
| `findAllBy($entityClass, $field, $value)` | Find all by field |
| `findAll($entityClass)` | Get all entities |

### Auth Methods

| Method | Description |
|--------|-------------|
| `check()` | Check if user is logged in |
| `user()` | Get current user or null |
| `requireAuth($redirectUrl)` | Require authentication or redirect |
| `login($credentials, $remember)` | Login user |
| `logout()` | Logout user |
| `csrfToken()` | Generate CSRF token |
| `validateCsrf($token)` | Validate CSRF token |

### Mailer Methods

| Method | Description |
|--------|-------------|
| `send($to, $subject, $htmlBody, $textBody)` | Send email |
| `sendTemplate($to, $template, $data)` | Send email using template |

### Uploader Methods

| Method | Description |
|--------|-------------|
| `upload($file, $allowedTypes, $maxSize)` | Upload file |
| `delete($filePath)` | Delete file |
| `getUrl($filePath)` | Get public URL |
| `getFileInfo($filePath)` | Get file information |
| `getAll($options)` | Get all uploaded files |
| `cleanOldFiles($olderThan)` | Delete old files |

---

## 🌐 Deployment

### Production Checklist

1. **Update .env for production**:
```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:your-secure-key
```

2. **Configure web server**:

**Apache (.htaccess)**:
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

**Nginx**:
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

3. **Set proper permissions**:
```bash
chmod -R 755 public/
chmod -R 775 storage/
```

4. **Optimize Composer**:
```bash
composer install --no-dev --optimize-autoloader
```

---

## 🐛 Troubleshooting

### Common Issues

| Issue | Solution |
|-------|----------|
| **Database connection failed** | Verify `.env` database credentials and ensure database server is running |
| **Migrations skipped after install** | Set `DB_DATABASE` in `.env` and run `composer migrate` manually |
| **Migration errors** | Run `composer migrate:rollback:all` then `composer migrate` to recreate tables |
| **404 errors** | Check `.htaccess` or nginx configuration |
| **Authentication not working** | Verify `AUTH_SECRET_KEY` in `.env` |
| **Views not found** | Check `views_path` configuration in `public/index.php` |
| **CSRF token invalid** | Clear browser cookies and session |
| **Installer overwrote my files** | Restore from the `.bak.TIMESTAMP` backup directories created at install time |
| **Install script fails on macOS** | `grep -P` requires GNU grep — install via `brew install grep` and retry |

### Logs

```bash
# Check PHP error log
tail -f storage/logs/php-error.log

# Check web server logs
tail -f /var/log/apache2/error.log
```

---

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

---

## 🙏 Acknowledgments

- Built on [Fluxor PHP Framework](https://github.com/lizzyman04/fluxor) — [documentation](https://lizzyman04.com/fluxor-php)
- ORM by [Cycle ORM](https://cycle-orm.dev/)
- Styling by [Tailwind CSS](https://tailwindcss.com/)

---

**Fluxor MVC Template** - Build modern PHP applications with joy! 🚀
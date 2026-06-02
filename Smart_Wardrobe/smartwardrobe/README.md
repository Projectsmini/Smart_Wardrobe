# SmartWardrobe AI

<p align="center">
  <img src="assets/uploads/logo.svg" alt="SmartWardrobe AI Logo" width="120">
</p>

<p align="center">
  <strong>Intelligent Digital Wardrobe Management System</strong><br>
  A production-ready, AI-powered fashion assistant platform
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.0+-purple" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL-8.0+-blue" alt="MySQL">
  <img src="https://img.shields.io/badge/Tailwind-CSS-cyan" alt="Tailwind CSS">
  <img src="https://img.shields.io/badge/License-MIT-green" alt="License">
</p>

---

## 📋 Table of Contents

- [Features](#-features)
- [Demo](#-demo)
- [Tech Stack](#-tech-stack)
- [Installation](#-installation)
- [Configuration](#-configuration)
- [Usage](#-usage)
- [API Documentation](#-api-documentation)
- [Database Schema](#-database-schema)
- [File Structure](#-file-structure)
- [Screenshots](#-screenshots)
- [Contributing](#-contributing)
- [License](#-license)

---

## ✨ Features

### Core Features
- 👔 **Smart Clothing Management** - Upload, categorize, and organize your entire wardrobe
- 🎨 **Outfit Creation** - Manually create outfits or let AI generate them for you
- 🤖 **AI Outfit Generator** - Intelligent outfit recommendations based on color matching, occasion, and freshness
- 🔄 **Repetition Prevention** - Never wear the same outfit twice in a row with smart tracking
- 📅 **Outfit Planner** - Plan your outfits ahead for events, meetings, or trips
- 📊 **Analytics Dashboard** - Track your fashion choices with beautiful charts

### Smart Features
- ✅ Recently worn detection and warnings
- ❤️ Favorite items and outfits
- 📈 Wear count tracking
- ⚠️ Underused items alerts
- 🌟 New items prioritization
- 🎯 Occasion-based recommendations

### UI/UX Features
- 🌙 Dark mode by default
- 💎 Glassmorphism design
- ✨ Smooth animations (GSAP-style)
- 📱 Fully responsive
- 🚀 AJAX-powered interactions
- 🔔 Toast notifications

---

## 🎮 Demo

### Default Login Credentials
- **Username:** `demo_user`
- **Password:** `password123`

---

## 🛠 Tech Stack

| Category | Technology |
|----------|------------|
| **Backend** | PHP 8.0+ (Core PHP, Modular Architecture) |
| **Database** | MySQL 8.0+ |
| **Frontend** | HTML5, CSS3, JavaScript ES6+ |
| **Styling** | Tailwind CSS (via CDN), Custom CSS |
| **Animations** | GSAP-style CSS animations |
| **Charts** | Chart.js |
| **Server** | Apache (XAMPP/WAMP/LAMP) |
| **Icons** | Native Emoji + SVG |

### Why This Stack?
- ✅ No Node.js required
- ✅ No build process needed
- ✅ Easy deployment on shared hosting
- ✅ Simple XAMPP setup
- ✅ Beginner-friendly

---

## 📥 Installation

### Prerequisites
- XAMPP (or WAMP/LAMP) with PHP 8.0+ and MySQL
- PHP must have the `pdo_mysql` driver enabled
- Modern web browser (Chrome, Firefox, Safari, Edge)
- 500MB+ disk space

### Step-by-Step Installation

#### 1. Install XAMPP
Download and install XAMPP from [apache-friends.org](https://www.apachefriends.org/)

#### 2. Start Services
Open XAMPP Control Panel and start:
- Apache
- MySQL

#### 3. Clone/Copy Project
Copy the `smartwardrobe` folder to your XAMPP htdocs directory:
```bash
# Windows
C:\xampp\htdocs\smartwardrobe

# macOS
/Applications/XAMPP/htdocs/smartwardrobe

# Linux
/opt/lampp/htdocs/smartwardrobe
```

#### 4. Create Database
1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click "New" to create a database
3. Name it `smartwardrobe`
4. Select utf8mb4_unicode_ci collation

#### 5. Import Database Schema
1. Select the `smartwardrobe` database
2. Go to "Import" tab
3. Click "Choose File" and select `database/schema.sql`
4. Click "Go" to import

#### 6. Configure Database Connection
Edit `includes/config.php` if needed:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'smartwardrobe');
define('DB_USER', 'root');
define('DB_PASS', '');  // Default XAMPP has no password
```

#### 7. Set Permissions (Linux/macOS only)
```bash
chmod -R 755 /opt/lampp/htdocs/smartwardrobe
chmod -R 777 /opt/lampp/htdocs/smartwardrobe/assets/uploads
```

#### 8. Access the Application
Open your browser and navigate to:
```
http://localhost/smartwardrobe
```

#### 9. Run Script
If you prefer to run the app using PHP's built-in server, from the `smartwardrobe/` folder use:
```bash
make run
```

Or on Windows:
```powershell
.\run.bat 8000
```

Both scripts now load the required PHP extensions for MySQL and file uploads from the downloaded PHP install.

If `php` is not in your PATH, use the PowerShell script instead:
```powershell
.\run.ps1 -Port 8000
```

A local `php.ini` file is included in this project to point to the correct PHP `ext` folder and enable `pdo_mysql`, `fileinfo`, `mysqli`, `openssl`, and `mbstring`.

If you still get a driver error, set `PHP_PATH` to the correct `php.exe` location before running the server.

If PHP is still not found, install PHP or set the `PHP_PATH` environment variable to the full path of `php.exe`.

Then open:
```
http://localhost:8000
```

---

## ⚙️ Configuration

### Application Settings (`includes/config.php`)

```php
// Application
define('APP_NAME', 'SmartWardrobe AI');
define('APP_URL', 'http://localhost/smartwardrobe');
define('APP_DEBUG', true);

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'smartwardrobe');
define('DB_USER', 'root');
define('DB_PASS', '');

// File Upload
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_PATH', APP_ROOT . '/assets/uploads/');
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// AI Settings
define('AI_CONFIDENCE_THRESHOLD', 70);
define('RECENT_WORN_DAYS', 7);
define('UNDERUSED_THRESHOLD_DAYS', 30);
```

### Email Configuration (for password reset)
In production, configure email settings in the `Auth` class for password reset functionality.

---

## 🚀 Usage

### User Registration
1. Click "Get Started" on the landing page
2. Fill in your details
3. You'll be automatically logged in

### Adding Clothes
1. Navigate to "My Wardrobe"
2. Click "+ Add Item"
3. Fill in the details (name, category, color, etc.)
4. Upload an image (optional)
5. Click "Save Item"

### Creating Outfits
1. Go to "Outfits" page
2. Click "+ Create Outfit"
3. Enter outfit name and select occasion
4. Select at least 2 items from your wardrobe
5. Click "Create Outfit"

### Using AI Outfit Generator
1. Go to "Outfits" page
2. Select occasion type
3. Click "Generate Outfit"
4. AI will create a fresh outfit combination for you
5. Review the explanation and confidence score

### Planning Outfits
1. Navigate to "Planner"
2. Click on a date or "+ Plan Outfit"
3. Select an outfit and add event details
4. Save your plan

### Tracking Wears
- Click "Mark as Worn" on any item or outfit
- The system will track when it was worn
- AI will avoid recommending recently worn items

---

## 📚 API Documentation

### Authentication API (`api/auth.php`)

| Action | Method | Parameters | Description |
|--------|--------|------------|-------------|
| `register` | POST | username, email, password, first_name, last_name | Register new user |
| `login` | POST | username, password | User login |
| `logout` | POST | - | User logout |
| `check` | GET | - | Check auth status |
| `update_profile` | POST | first_name, last_name, bio, etc. | Update profile |

### Wardrobe API (`api/wardrobe.php`)

| Action | Method | Parameters | Description |
|--------|--------|------------|-------------|
| `get_items` | GET | category_id, season, search, sort | Get all items |
| `get_item` | GET | item_id | Get single item |
| `add_item` | POST | item_name, category_id, color_primary, etc. | Add new item |
| `update_item` | POST | item_id, ... | Update item |
| `delete_item` | POST | item_id | Delete item |
| `toggle_favorite` | POST | item_id | Toggle favorite status |
| `mark_worn` | POST | item_id | Mark as worn today |

### Outfits API (`api/outfits.php`)

| Action | Method | Parameters | Description |
|--------|--------|------------|-------------|
| `get_outfits` | GET | occasion, season, sort | Get all outfits |
| `create_outfit` | POST | outfit_name, item_ids, occasion | Create outfit |
| `generate_ai` | POST | occasion, season | AI generate outfit |
| `mark_worn` | POST | outfit_id | Mark outfit as worn |
| `check_repetition` | GET | outfit_id | Check repetition status |

---

## 🗄 Database Schema

### ER Diagram Overview

```
┌─────────────┐       ┌─────────────────┐
│   users     │       │ clothing_items  │
├─────────────┤       ├─────────────────┤
│ user_id (PK)│───┐   │ item_id (PK)    │
│ username    │   │   │ user_id (FK)    │───┐
│ email       │   │   │ category_id(FK) │   │
│ password    │   │   │ item_name       │   │
│ ...         │   │   │ color_primary   │   │
└─────────────┘   │   │ wear_count      │   │
                  │   └─────────────────┘   │
                  │                         │
┌─────────────┐   │   ┌─────────────────┐   │
│  outfits    │   │   │  categories     │   │
├─────────────┤   │   ├─────────────────┤   │
│ outfit_id   │───┼───│ category_id(PK) │◄──┘
│ user_id(FK) │◄──┘   │ category_name   │
│ outfit_name │       └─────────────────┘
│ ai_generated│
└─────────────┘
       │
       ▼
┌─────────────────┐
│  outfit_items   │
├─────────────────┤
│ outfit_id (FK)  │
│ item_id (FK)    │
└─────────────────┘
```

### Tables
- **users** - User accounts and profiles
- **categories** - Clothing categories
- **clothing_items** - User's wardrobe items
- **outfits** - Created/AI-generated outfits
- **outfit_items** - Many-to-many relationship
- **wardrobe_history** - Activity logging
- **planned_outfits** - Calendar planning

---

## 📁 File Structure

```
smartwardrobe/
├── api/
│   ├── auth.php           # Authentication endpoints
│   ├── wardrobe.php       # Clothing items API
│   ├── outfits.php        # Outfits API
│   └── planner.php        # Planner API
├── assets/
│   ├── css/
│   │   └── style.css      # Main stylesheet
│   ├── js/
│   │   └── app.js         # Main JavaScript
│   └── uploads/
│       ├── clothes/       # Clothing images
│       └── profiles/      # Profile pictures
├── database/
│   └── schema.sql         # Database schema + seed data
├── includes/
│   ├── config.php         # Configuration
│   └── classes/
│       ├── Database.php   # DB connection
│       ├── Auth.php       # Authentication
│       ├── Wardrobe.php   # Clothing management
│       ├── Outfit.php     # Outfit management
│       ├── AIRecommendation.php  # AI engine
│       ├── Planner.php    # Planning system
│       └── History.php    # Activity tracking
├── pages/
│   ├── dashboard.php      # Main dashboard
│   ├── wardrobe.php       # Wardrobe page
│   ├── outfits.php        # Outfits page
│   ├── planner.php        # Calendar planner
│   ├── history.php        # Activity history
│   └── analytics.php      # Analytics page
├── logs/                  # Error logs
├── index.php              # Landing page
└── README.md              # This file
```

---

## 📸 Screenshots

### Landing Page
Beautiful dark-themed landing page with glassmorphism design.

### Dashboard
Analytics overview with stats cards and AI recommendations.

### Wardrobe Grid
Pinterest-style grid layout for clothing items with hover effects.

### Outfit Generator
AI-powered outfit creation with confidence scores and explanations.

### Calendar Planner
Interactive calendar for planning future outfits.

---

## 🔒 Security Features

- ✅ **SQL Injection Prevention** - PDO prepared statements
- ✅ **XSS Protection** - htmlspecialchars() on all output
- ✅ **CSRF Protection** - Token verification on POST requests
- ✅ **Password Hashing** - bcrypt with configurable cost
- ✅ **Session Security** - Secure session handling
- ✅ **Input Validation** - Server-side validation
- ✅ **File Upload Security** - Type and size validation

---

## 🤝 Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

---

## 📝 License

This project is licensed under the MIT License - see the LICENSE file for details.

---

## 🙏 Acknowledgments

- Design inspiration from Pinterest, Apple, Zara, and Notion
- Icons from native emoji set
- Chart.js for beautiful visualizations
- Tailwind CSS for utility classes

---

## 📞 Support

For support, please open an issue on GitHub or contact the development team.

---

<p align="center">
  Made with ❤️ by SmartWardrobe Team
</p>

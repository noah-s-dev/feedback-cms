# Client Feedback & Rating

A comprehensive PHP-based web application for collecting, managing, and displaying client feedback and ratings. Built with security, usability, and responsive design in mind.

## 🚀 Project Overview

Client Feedback & Rating is a modern web application designed to help businesses collect, manage, and showcase client feedback and ratings. It provides a complete solution for feedback management with an intuitive admin interface and beautiful public display of reviews.

The application features a secure authentication system, comprehensive feedback management tools, rating analytics, and a responsive design that works seamlessly across all devices.

## 🛠️ Technologies Used

- **Backend**: PHP 8.0+
- **Database**: MySQL 8.0+ / MariaDB 10.5+
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Web Server**: Apache/Nginx
- **Security**: PDO prepared statements, CSRF protection, password hashing
- **Styling**: Custom CSS with responsive design
- **Session Management**: PHP native sessions with timeout protection

## ✨ Key Features

### Core Functionality
- **User Authentication**: Secure registration and login system with password hashing
- **Feedback Submission**: Easy-to-use forms for collecting client feedback with ratings
- **Feedback Management**: Complete CRUD operations for feedback entries
- **Rating Analytics**: Comprehensive rating summaries and statistics
- **Public Display**: Beautiful public-facing feedback showcase
- **Admin Panel**: Powerful administrative interface for content moderation

### Security Features
- Password hashing using PHP's `password_hash()` with bcrypt
- CSRF token protection on all forms
- Input sanitization and validation
- SQL injection prevention using prepared statements
- Session management with timeout
- Rate limiting for login attempts

### User Experience
- Responsive design that works on all devices
- Interactive star rating system
- Advanced filtering and sorting options
- Pagination for large datasets
- Flash messaging system for user feedback
- Clean, modern interface

## 👥 User Roles

### Public Users
- View public feedback and ratings
- Submit new feedback and ratings
- Register for an account
- Login to access personal dashboard

### Registered Users
- All public user capabilities
- Access personal dashboard
- View submission history
- Edit own feedback (if allowed)

### Administrators
- All user capabilities
- Moderate and approve feedback
- Manage user accounts
- Access comprehensive admin panel
- View detailed analytics and statistics
- Manage system settings

## 📁 Project Structure

```
feedback-cms/
├── config/                 # Configuration files
│   ├── config.php         # Main application configuration
│   └── database.php       # Database connection settings
├── public/                # Public web files
│   ├── css/              # Stylesheets
│   │   └── style.css     # Main CSS file
│   ├── index.php         # Home page
│   ├── login.php         # User login
│   ├── register.php      # User registration
│   ├── dashboard.php     # User dashboard
│   ├── admin.php         # Admin panel
│   ├── feedback.php      # Feedback listing
│   ├── submit-feedback.php # Submit new feedback
│   ├── edit-feedback.php # Edit feedback
│   ├── delete-feedback.php # Delete feedback
│   └── logout.php        # User logout
├── sql/                  # Database files
│   └── setup.sql        # Database schema and sample data
├── .htaccess            # Apache configuration
└── README.md            # This file
```

## ⚙️ Setup Instructions

### Prerequisites
- PHP 8.0 or higher
- MySQL 8.0+ or MariaDB 10.5+
- Web server (Apache/Nginx)
- PDO MySQL extension
- mod_rewrite enabled (Apache)

### 1. Download and Setup
```bash
# Download or clone the project
cd feedback-cms

# Set proper permissions (Linux/Mac)
chmod 755 public/
chmod 644 public/*.php
chmod 644 public/css/*.css
```

### 2. Database Setup
1. Create a MySQL database:
```sql
CREATE DATABASE feedback_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import the database schema:
```bash
mysql -u your_username -p feedback_cms < sql/setup.sql
```

3. Update database configuration in `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'feedback_cms');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### 3. Web Server Configuration
The application includes a `.htaccess` file for Apache that handles URL rewriting and redirects.

**Important**: The application is configured to work with `http://localhost/project_name` (where `project_name` is your project folder name, e.g., `feedback-cms`). The configuration automatically detects the base URL and removes any port numbers (like `:8080`) to ensure proper redirects.

If your project is in a subdirectory, access it via:
- `http://localhost/feedback-cms` (or your project folder name)
- `http://localhost/feedback-cms/public` (if accessing directly)

If your project is in the web root, access it via:
- `http://localhost`
- `http://localhost/public` (if accessing directly)

### 4. Default Login
After setup, you can login with:
- **Username**: admin
- **Password**: admin123

**Important**: Change the default password immediately after first login!

## 📖 Usage

### For End Users
1. **View Feedback**: Browse public feedback and ratings on the home page
2. **Submit Feedback**: Use the "Submit Feedback" form to share your experience
3. **Create Account**: Register for an account to access additional features
4. **Login**: Access your personal dashboard and submission history

### For Administrators
1. **Login**: Access the admin panel with administrator credentials
2. **Moderate Feedback**: Review and approve submitted feedback
3. **Manage Users**: Handle user accounts and permissions
4. **View Analytics**: Access comprehensive feedback statistics and reports
5. **System Settings**: Configure application parameters and preferences

### For Developers
1. **Customization**: Modify CSS files for branding and styling
2. **Extension**: Add new features and functionality
3. **Integration**: Connect with external systems and APIs
4. **Deployment**: Deploy to production environments

## 🎯 Intended Use

### Personal Projects
- Portfolio websites
- Personal business feedback collection
- Learning and educational purposes
- Small business feedback systems

### Business Applications
- Customer feedback collection
- Service rating systems
- Product review management
- Client testimonial showcases

### Educational Purposes
- Learning PHP development
- Understanding web application architecture
- Studying security best practices
- Database design examples

### Development and Testing
- Prototyping feedback systems
- Testing web application concepts
- Learning modern PHP practices
- Understanding responsive design

## 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).

---

**Note**: This application is provided as-is for educational and personal use. For production deployments or commercial use, please contact RiverTheme.com for licensing information.
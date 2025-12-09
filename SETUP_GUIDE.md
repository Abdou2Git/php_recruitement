# Recruitment Platform - Setup Guide for XAMPP

Welcome to the Recruitment Platform! This guide will help you set up and run the project using XAMPP.

## 📋 Prerequisites

Before you begin, make sure you have:

- **XAMPP** installed (with PHP 8.2+ and MySQL)
- **Composer** installed (PHP dependency manager)
- A web browser
- A text editor or IDE

## 🚀 Step-by-Step Setup Instructions

### Step 1: Start XAMPP Services

1. Open **XAMPP Control Panel**
2. Start **Apache** service (for PHP)
3. Start **MySQL** service (for the database)
4. Verify both services are running (they should show green status)

### Step 2: Navigate to Project Directory

Open your terminal (Command Prompt or PowerShell) and navigate to the project directory:

```bash
cd C:\Users\Mariem\Desktop\php_project
```

### Step 3: Verify Composer Installation

Check if Composer is installed:

```bash
composer --version
```

You should see something like: `Composer version 2.8.12`

### Step 4: Install Project Dependencies

If you haven't already installed the dependencies, run:

```bash
composer install
```

This will install all required Symfony packages and dependencies.

### Step 5: Configure Database Connection

The database configuration is already set in the `.env` file:

```
DATABASE_URL="mysql://root:@127.0.0.1:3306/recruitment_db?serverVersion=8.0.32&charset=utf8mb4"
```

This configuration uses:
- **Username**: root
- **Password**: (empty)
- **Database**: recruitment_db
- **Server**: localhost (127.0.0.1)
- **Port**: 3306

> **Note**: If your XAMPP MySQL uses a different configuration, update the `.env` file accordingly.

### Step 6: Create the Database

Run the following command to create the database:

```bash
php bin/console doctrine:database:create
```

You should see: `Created database recruitment_db`

> **Note**: If the database already exists, you'll see a message saying it already exists. That's fine!

### Step 7: Run Database Migrations

Create all the necessary tables in the database:

```bash
php bin/console doctrine:migrations:migrate
```

Type `yes` when prompted. This will create the following tables:
- `user` (for both recruiters and candidates)
- `offer` (for job offers)
- `favorite` (for candidate's favorite offers)

### Step 8: Start the Symfony Development Server

Start the built-in Symfony web server:

```bash
php -S localhost:8000 -t public
```

Alternative command using Symfony CLI (if you have it installed):

```bash
symfony server:start
```

You should see output indicating the server is running on `http://localhost:8000`

### Step 9: Access the Application

Open your web browser and navigate to:

```
http://localhost:8000
```

You should see the **Recruitment Platform** homepage!

## 👥 Using the Application

### For Recruiters:

1. **Register**: Click "Register" and select "Recruiter" as your account type
2. Fill in your details (name, email, password)
3. **Login** with your credentials
4. You'll be redirected to your dashboard where you can:
   - Create new job offers
   - View your posted offers
   - Edit existing offers
   - Delete offers
   - Change offer status (Active, Draft, Closed)

### For Candidates:

1. **Register**: Click "Register" and select "Candidate" as your account type
2. Fill in your details (name, email, password)
3. **Login** with your credentials
4. You'll be redirected to the offers page where you can:
   - Browse all active job offers
   - View detailed job descriptions
   - Add offers to your favorites
   - Remove offers from favorites
   - View your saved favorite offers

## 🗂️ Project Structure

```
php_project/
├── config/                 # Configuration files
│   └── packages/
│       └── security.yaml  # Security and authentication config
├── migrations/            # Database migrations
├── src/
│   ├── Controller/       # Application controllers
│   │   ├── HomeController.php
│   │   ├── SecurityController.php
│   │   ├── RecruiterController.php
│   │   └── CandidateController.php
│   ├── Entity/          # Database entities
│   │   ├── User.php
│   │   ├── Offer.php
│   │   └── Favorite.php
│   ├── Form/           # Form types
│   │   ├── RegistrationFormType.php
│   │   └── OfferType.php
│   └── Repository/     # Database repositories
├── templates/          # Twig templates
│   ├── base.html.twig
│   ├── home/
│   ├── security/
│   ├── recruiter/
│   └── candidate/
├── public/            # Public web root
│   └── index.php     # Entry point
└── .env              # Environment configuration
```

## 🔐 Security Features

The application includes several security measures:

- **Password Hashing**: All passwords are hashed using bcrypt
- **CSRF Protection**: All forms include CSRF tokens
- **Role-Based Access Control**:
  - Recruiters can only access `/recruiter` routes
  - Candidates can only access `/candidate` routes
  - Users can only modify their own data
- **Form Validation**: All inputs are validated
- **SQL Injection Protection**: Using Doctrine ORM with parameterized queries

## 🛠️ Useful Commands

### Clear Cache
```bash
php bin/console cache:clear
```

### View Routes
```bash
php bin/console debug:router
```

### Create a New Migration (after entity changes)
```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### Access Database via phpMyAdmin
```
http://localhost/phpmyadmin
```
- Username: root
- Password: (leave empty)

## 🐛 Troubleshooting

### Problem: Database connection error

**Solution**: Make sure MySQL is running in XAMPP Control Panel

### Problem: Port 8000 already in use

**Solution**: Use a different port:
```bash
php -S localhost:8080 -t public
```
Then access: `http://localhost:8080`

### Problem: Class not found errors

**Solution**: Clear cache and regenerate autoloader:
```bash
php bin/console cache:clear
composer dump-autoload
```

### Problem: Migration errors

**Solution**: Check if database exists and recreate migrations:
```bash
php bin/console doctrine:database:drop --force
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

## 📝 Test Accounts

You can create test accounts through the registration page:

**Example Recruiter:**
- Name: John Recruiter
- Email: recruiter@example.com
- Password: password123
- Type: Recruiter

**Example Candidate:**
- Name: Jane Candidate
- Email: candidate@example.com
- Password: password123
- Type: Candidate

## 🎯 Features Checklist

- ✅ User Registration (Recruiter & Candidate)
- ✅ User Login & Logout
- ✅ Role-Based Access Control
- ✅ Recruiter: Create Job Offers
- ✅ Recruiter: Edit Job Offers
- ✅ Recruiter: Delete Job Offers
- ✅ Recruiter: View All Their Offers
- ✅ Candidate: Browse All Active Offers
- ✅ Candidate: View Offer Details
- ✅ Candidate: Add Offers to Favorites
- ✅ Candidate: Remove Offers from Favorites
- ✅ Candidate: View Favorite Offers
- ✅ CSRF Protection
- ✅ Password Hashing
- ✅ Form Validation
- ✅ Responsive Design (Bootstrap 5)

## 🎓 Learning Resources

- [Symfony Documentation](https://symfony.com/doc/6.0/index.html)
- [Doctrine ORM](https://www.doctrine-project.org/projects/doctrine-orm/en/latest/)
- [Twig Template Engine](https://twig.symfony.com/)
- [Bootstrap 5 Documentation](https://getbootstrap.com/docs/5.3/)

## 💡 Tips

1. **Development Mode**: The application runs in development mode by default, showing detailed error messages
2. **Database Backup**: Use phpMyAdmin to export your database regularly
3. **Code Changes**: Most code changes take effect immediately, but you might need to clear cache for config changes
4. **Logs**: Check `var/log/dev.log` for detailed application logs

## 🎉 Congratulations!

You've successfully set up the Recruitment Platform! You can now:
- Experiment with the features
- Add more functionality
- Customize the design
- Learn Symfony development

Happy coding! 🚀

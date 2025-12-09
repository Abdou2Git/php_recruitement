# Technical Documentation

## Project Overview

This is a recruitment platform built with Symfony 6.0, MySQL database, and Twig templating engine. The application runs on XAMPP and allows two types of users: recruiters who post job offers and candidates who apply to these offers.

## Technology Stack

### Backend
- **Framework**: Symfony 6.0
- **Language**: PHP 8.2.12
- **Database**: MySQL 8.0.32 (via XAMPP)
- **ORM**: Doctrine ORM

### Frontend
- **Template Engine**: Twig
- **CSS Framework**: Bootstrap 5.3.0
- **Icons**: Bootstrap Icons 1.10.0

### Development Environment
- **Server**: XAMPP (Apache + MySQL)
- **Dependency Manager**: Composer 2.8.12
- **Database Management**: phpMyAdmin

## Database Architecture

### Tables

#### user
Stores all users (recruiters and candidates).

```sql
CREATE TABLE user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(180) UNIQUE NOT NULL,
    roles JSON NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL
);
```

Fields:
- `id`: Primary key
- `email`: Unique identifier for login
- `roles`: JSON array containing user roles (ROLE_RECRUITER, ROLE_CANDIDATE, ROLE_ADMIN)
- `password`: Hashed password using bcrypt
- `full_name`: User's display name
- `created_at`: Account creation timestamp

#### offer
Stores job offers posted by recruiters.

```sql
CREATE TABLE offer (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recruiter_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    company VARCHAR(255) NOT NULL,
    location VARCHAR(255) NULL,
    salary VARCHAR(100) NULL,
    contract_type VARCHAR(50) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    FOREIGN KEY (recruiter_id) REFERENCES user(id)
);
```

Fields:
- `id`: Primary key
- `recruiter_id`: Foreign key to user table
- `title`: Job position title (minimum 3 characters)
- `description`: Detailed job description (minimum 10 characters)
- `company`: Company name
- `location`: Work location (optional)
- `salary`: Salary range (optional)
- `contract_type`: Type of contract (full-time, part-time, contract, internship, freelance)
- `status`: Offer status (active, closed, draft)
- `created_at`: Creation timestamp
- `updated_at`: Last modification timestamp

#### favorite
Junction table for many-to-many relationship between candidates and offers.

```sql
CREATE TABLE favorite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    candidate_id INT NOT NULL,
    offer_id INT NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY favorite_unique (candidate_id, offer_id),
    FOREIGN KEY (candidate_id) REFERENCES user(id),
    FOREIGN KEY (offer_id) REFERENCES offer(id)
);
```

Fields:
- `id`: Primary key
- `candidate_id`: Foreign key to user table
- `offer_id`: Foreign key to offer table
- `created_at`: When the offer was favorited
- Unique constraint prevents duplicate favorites

#### application
Stores job applications with CV uploads.

```sql
CREATE TABLE application (
    id INT AUTO_INCREMENT PRIMARY KEY,
    candidate_id INT NOT NULL,
    offer_id INT NOT NULL,
    cv_filename VARCHAR(255) NOT NULL,
    cover_letter TEXT NULL,
    additional_info TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    UNIQUE KEY application_unique (candidate_id, offer_id),
    FOREIGN KEY (candidate_id) REFERENCES user(id),
    FOREIGN KEY (offer_id) REFERENCES offer(id)
);
```

Fields:
- `id`: Primary key
- `candidate_id`: Foreign key to user table
- `offer_id`: Foreign key to offer table
- `cv_filename`: Stored filename of uploaded CV
- `cover_letter`: Optional cover letter text
- `additional_info`: Optional additional information
- `status`: Application status (pending, accepted, rejected)
- `created_at`: Application submission timestamp
- Unique constraint prevents duplicate applications

#### notification
Stores notifications for candidates.

```sql
CREATE TABLE notification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    application_id INT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'info',
    link VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user(id),
    FOREIGN KEY (application_id) REFERENCES application(id)
);
```

Fields:
- `id`: Primary key
- `user_id`: Foreign key to user table
- `application_id`: Optional reference to application
- `title`: Notification title
- `message`: Notification message text
- `type`: Notification type (success, info, warning, danger)
- `link`: URL to redirect when clicked
- `is_read`: Boolean flag for read status
- `created_at`: Notification creation timestamp

## Entity Relationships

### User Entity
**Location**: `src/Entity/User.php`

Implements:
- `UserInterface` (Symfony security)
- `PasswordAuthenticatedUserInterface` (Symfony security)

Properties:
```php
private ?int $id
private ?string $email
private array $roles
private ?string $password
private ?string $fullName
private ?\DateTimeImmutable $createdAt
private Collection $offers          // One-to-Many (as recruiter)
private Collection $favorites       // One-to-Many (as candidate)
private Collection $applications    // One-to-Many (as candidate)
private Collection $notifications   // One-to-Many
```

Key Methods:
- `getUserIdentifier()`: Returns email for authentication
- `getRoles()`: Returns user roles array
- `eraseCredentials()`: Clears sensitive data (required by interface)
- Collection management methods for all relationships

### Offer Entity
**Location**: `src/Entity/Offer.php`

Properties:
```php
private ?int $id
private ?string $title
private ?string $description
private ?string $company
private ?string $location
private ?string $salary
private ?string $contractType
private ?string $status
private ?\DateTimeImmutable $createdAt
private ?\DateTimeImmutable $updatedAt
private ?User $recruiter           // Many-to-One
private Collection $favorites      // One-to-Many
private Collection $applications   // One-to-Many
```

Validation Constraints:
- `title`: NotBlank, Length(min: 3, max: 255)
- `description`: NotBlank, Length(min: 10)
- `company`: NotBlank
- `contractType`: NotBlank

Default Values:
- `status`: 'active'
- `createdAt`: Current timestamp
- `updatedAt`: Current timestamp

### Favorite Entity
**Location**: `src/Entity/Favorite.php`

Properties:
```php
private ?int $id
private ?User $candidate           // Many-to-One
private ?Offer $offer             // Many-to-One
private ?\DateTimeImmutable $createdAt
```

Constraints:
- Unique constraint on (candidate_id, offer_id) combination

### Application Entity
**Location**: `src/Entity/Application.php`

Properties:
```php
private ?int $id
private ?User $candidate           // Many-to-One
private ?Offer $offer             // Many-to-One
private ?string $cvFilename
private ?string $coverLetter
private ?string $additionalInfo
private ?string $status
private ?\DateTimeImmutable $createdAt
```

Constraints:
- Unique constraint on (candidate_id, offer_id) combination
- UniqueEntity validation

Default Values:
- `status`: 'pending'
- `createdAt`: Current timestamp

### Notification Entity
**Location**: `src/Entity/Notification.php`

Properties:
```php
private ?int $id
private ?User $user               // Many-to-One
private ?string $title
private ?string $message
private ?string $type
private ?string $link
private ?bool $isRead
private ?\DateTimeImmutable $createdAt
private ?Application $application // Many-to-One
```

Default Values:
- `type`: 'info'
- `isRead`: false
- `createdAt`: Current timestamp

## Security Implementation

### Authentication System

**Configuration File**: `config/packages/security.yaml`

#### Password Hashing
```yaml
password_hashers:
    App\Entity\User:
        algorithm: auto
```
Uses bcrypt algorithm automatically selected by Symfony based on PHP version.

#### User Provider
```yaml
providers:
    app_user_provider:
        entity:
            class: App\Entity\User
            property: email
```
Users authenticate using their email address.

#### Firewall Configuration
```yaml
firewalls:
    main:
        lazy: true
        provider: app_user_provider
        form_login:
            login_path: app_login
            check_path: app_login
            default_target_path: app_home
            enable_csrf: true
        logout:
            path: app_logout
            target: app_home
```

Features:
- Form-based authentication
- CSRF protection enabled
- Lazy loading for performance
- Custom login/logout paths

#### Access Control Rules
```yaml
access_control:
    - { path: ^/login, roles: PUBLIC_ACCESS }
    - { path: ^/register, roles: PUBLIC_ACCESS }
    - { path: ^/recruiter, roles: ROLE_RECRUITER }
    - { path: ^/candidate, roles: ROLE_CANDIDATE }
    - { path: ^/notifications, roles: ROLE_CANDIDATE }
    - { path: ^/admin, roles: ROLE_ADMIN }
    - { path: ^/, roles: PUBLIC_ACCESS }
```

Access rules:
- Public pages: login, register, home
- Recruiter pages: all `/recruiter/*` routes
- Candidate pages: all `/candidate/*` routes and `/notifications/*`
- Admin pages: all `/admin/*` routes (prepared for future admin features)

### Authorization Mechanisms

#### Controller-Level Protection

Using PHP attributes:
```php
#[Route('/recruiter')]
#[IsGranted('ROLE_RECRUITER')]
class RecruiterController extends AbstractController
```

This protects all routes in the controller.

#### Method-Level Protection

Using access denied exceptions:
```php
if ($offer->getRecruiter() !== $this->getUser()) {
    throw $this->createAccessDeniedException('You cannot edit this offer.');
}
```

This ensures users can only access their own resources.

### CSRF Protection

#### On Forms
All forms include CSRF tokens automatically:
```php
$form = $this->createForm(OfferType::class, $offer);
```

#### On Actions
Manual CSRF validation for POST actions:
```php
if (!$this->isCsrfTokenValid('delete'.$offer->getId(), $request->request->get('_token'))) {
    // Handle invalid token
}
```

Token formats:
- Delete actions: `'delete' . $entityId`
- Favorite actions: `'favorite' . $offerId`
- Unfavorite actions: `'unfavorite' . $offerId`
- Status changes: `'status' . $applicationId`
- Mark all read: `'mark_all_read'`

### Input Validation

#### Form-Level Validation
```php
use Symfony\Component\Validator\Constraints as Assert;

#[Assert\NotBlank(['message' => 'Please enter a job title'])]
#[Assert\Length(['min' => 3, 'max' => 255])]
private ?string $title = null;
```

#### File Upload Validation
```php
new File([
    'maxSize' => '5M',
    'mimeTypes' => [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ],
    'mimeTypesMessage' => 'Please upload a valid CV file (PDF, DOC, DOCX)',
])
```

Allowed CV formats:
- PDF (`.pdf`)
- Microsoft Word (`.doc`)
- Microsoft Word Open XML (`.docx`)

Maximum file size: 5 megabytes

### File Upload Security

#### Filename Sanitization
```php
$originalFilename = pathinfo($cvFile->getClientOriginalName(), PATHINFO_FILENAME);
$safeFilename = preg_replace('/[^A-Za-z0-9\-\_]/', '', str_replace(' ', '_', $originalFilename));
$safeFilename = strtolower(substr($safeFilename, 0, 50));
$newFilename = $safeFilename . '-' . uniqid() . '.' . $cvFile->guessExtension();
```

Security measures:
- Remove special characters
- Convert spaces to underscores
- Limit filename length to 50 characters
- Add unique identifier to prevent overwrites
- Use guessed extension from MIME type

#### Storage Location
Files stored in: `public/uploads/cvs/`

This directory is web-accessible for recruiters to download CVs.

## Controllers and Routes

### SecurityController
**Location**: `src/Controller/SecurityController.php`

#### Routes:

**POST /login** (`app_login`)
- Displays login form
- Handles authentication
- Redirects based on user role after successful login

**GET /register** (`app_register`)
- Displays registration form
- Creates new user account
- Hashes password before storage
- Assigns role based on form selection (ROLE_RECRUITER or ROLE_CANDIDATE)

**GET /logout** (`app_logout`)
- Logs out current user
- Handled by Symfony security system
- Method body is never executed

#### Methods:

`redirectBasedOnRole()`: Private method that redirects users to their appropriate dashboard based on role.

### HomeController
**Location**: `src/Controller/HomeController.php`

#### Routes:

**GET /** (`app_home`)
- Landing page
- Redirects authenticated users to their dashboard:
  - Recruiters → `/recruiter/offers`
  - Candidates → `/candidate/offers`
- Shows welcome page for guests

### RecruiterController
**Location**: `src/Controller/RecruiterController.php`

Protected by `#[IsGranted('ROLE_RECRUITER')]`

#### Routes:

**GET /recruiter/offers** (`recruiter_offers`)
- Lists all offers created by the logged-in recruiter
- Ordered by creation date (newest first)
- Shows application count for each offer

**GET /recruiter/offers/new** (`recruiter_offer_new`)
- Displays form to create new offer
- Automatically sets recruiter to current user
- Redirects to offer list after creation

**GET /recruiter/offers/{id}/edit** (`recruiter_offer_edit`)
- Displays form to edit existing offer
- Validates ownership before allowing edit
- Updates `updatedAt` timestamp
- Throws AccessDeniedException if user doesn't own the offer

**POST /recruiter/offers/{id}/delete** (`recruiter_offer_delete`)
- Deletes an offer
- Validates ownership
- Requires CSRF token
- Cascades deletion to related favorites and applications

**GET /recruiter/offers/{id}** (`recruiter_offer_show`)
- Shows detailed view of single offer
- Validates ownership
- Displays all offer information

**GET /recruiter/applications** (`recruiter_applications`)
- Lists all applications for recruiter's offers
- Ordered by creation date (newest first)
- Shows candidate information and status

**GET /recruiter/offers/{offerId}/applications** (`recruiter_offer_applications`)
- Lists applications for specific offer
- Validates offer ownership
- Shows candidate details for each application

**GET /recruiter/applications/{id}** (`recruiter_application_show`)
- Shows full application details
- Displays CV download link
- Shows cover letter and additional info
- Allows status changes (Accept/Reject)
- Validates that application is for recruiter's offer

**POST /recruiter/applications/{id}/status/{status}** (`recruiter_application_status`)
- Changes application status
- Creates notification for candidate when accepted/rejected
- Validates ownership and CSRF token
- Allowed statuses: pending, accepted, rejected

### CandidateController
**Location**: `src/Controller/CandidateController.php`

Protected by `#[IsGranted('ROLE_CANDIDATE')]`

#### Routes:

**GET /candidate/offers** (`candidate_offers`)
- Lists all active job offers
- Shows which offers are favorited
- Shows which offers candidate has applied to
- Displays "Apply Now" or "Applied" button

**GET /candidate/offers/{id}** (`candidate_offer_show`)
- Shows detailed view of single offer
- Displays favorite status
- Displays application status
- Shows "Apply Now" button if not applied

**POST /candidate/offers/{id}/favorite** (`candidate_offer_favorite`)
- Adds offer to favorites
- Requires CSRF token
- Prevents duplicate favorites
- Redirects back to offer list

**POST /candidate/offers/{id}/unfavorite** (`candidate_offer_unfavorite`)
- Removes offer from favorites
- Requires CSRF token
- Redirects back to offer list

**GET /candidate/favorites** (`candidate_favorites`)
- Lists all favorited offers
- Ordered by favorite creation date (newest first)
- Shows when each offer was favorited

**GET /candidate/offers/{id}/apply** (`candidate_offer_apply`)
- Displays application form
- Checks if already applied
- Handles CV file upload
- Stores application with status 'pending'

**GET /candidate/applications** (`candidate_applications`)
- Lists all submitted applications
- Shows application status (pending/accepted/rejected)
- Ordered by submission date (newest first)

### NotificationController
**Location**: `src/Controller/NotificationController.php`

Protected by `#[IsGranted('ROLE_CANDIDATE')]`

#### Routes:

**GET /notifications** (`notifications_index`)
- Lists all notifications for current user
- Shows unread notifications highlighted
- Ordered by creation date (newest first)

**GET /notifications/{id}/read** (`notification_mark_read`)
- Marks notification as read
- Validates notification ownership
- Redirects to notification link if available

**POST /notifications/mark-all-read** (`notifications_mark_all_read`)
- Marks all notifications as read for current user
- Requires CSRF token

## Forms

### RegistrationFormType
**Location**: `src/Form/RegistrationFormType.php`

Fields:
- `fullName`: TextType
  - Constraints: NotBlank, Length(min: 2, max: 255)

- `email`: EmailType
  - Constraints: NotBlank, Email validation

- `plainPassword`: RepeatedType (PasswordType)
  - First field: Password input
  - Second field: Confirm password
  - Mapped: false (not directly mapped to entity)
  - Constraints: NotBlank, Length(min: 6, max: 4096)
  - Invalid message: "The password fields must match."

- `userType`: ChoiceType
  - Choices: Candidate or Recruiter
  - Expanded: true (radio buttons)
  - Mapped: false
  - Constraints: NotBlank

### OfferType
**Location**: `src/Form/OfferType.php`

Fields:
- `title`: TextType
  - Constraints: NotBlank, Length(min: 3, max: 255)
  - Placeholder: "e.g. Senior PHP Developer"

- `description`: TextareaType
  - Rows: 6
  - Constraints: NotBlank, Length(min: 10)
  - Placeholder: Detailed job description

- `company`: TextType
  - Constraints: NotBlank
  - Placeholder: "e.g. Tech Solutions Inc."

- `location`: TextType
  - Required: false
  - Placeholder: "e.g. Paris, France or Remote"

- `salary`: TextType
  - Required: false
  - Placeholder: "e.g. 45K-60K EUR/year"

- `contractType`: ChoiceType
  - Choices: full-time, part-time, contract, internship, freelance
  - Constraints: NotBlank

- `status`: ChoiceType
  - Choices: active, closed, draft

### ApplicationType
**Location**: `src/Form/ApplicationType.php`

Fields:
- `cvFile`: FileType
  - Mapped: false (handled manually in controller)
  - Required: true
  - Constraints:
    - NotBlank
    - File validation (max 5MB, PDF/DOC/DOCX only)
  - Accept attribute: `.pdf,.doc,.docx`

- `coverLetter`: TextareaType
  - Required: false
  - Rows: 6
  - Constraints: Length(max: 2000)
  - Placeholder: Cover letter text

- `additionalInfo`: TextareaType
  - Required: false
  - Rows: 4
  - Constraints: Length(max: 1000)
  - Placeholder: Additional information

## Repositories

### UserRepository
**Location**: `src/Repository/UserRepository.php`

Implements `PasswordUpgraderInterface` for password rehashing.

Methods:
- `upgradePassword()`: Updates user password hash

### OfferRepository
**Location**: `src/Repository/OfferRepository.php`

Methods:
- `findActiveOffers()`: Returns all offers with status 'active', ordered by creation date

### FavoriteRepository
**Location**: `src/Repository/FavoriteRepository.php`

Methods:
- `isFavorited(User $candidate, Offer $offer)`: Checks if offer is favorited
- `findFavorite(User $candidate, Offer $offer)`: Returns favorite entity if exists

### ApplicationRepository
**Location**: `src/Repository/ApplicationRepository.php`

Methods:
- `hasApplied(User $candidate, Offer $offer)`: Checks if candidate has applied
- `findApplication(User $candidate, Offer $offer)`: Returns application entity if exists
- `findByOffer(Offer $offer)`: Returns all applications for specific offer
- `findByRecruiter(User $recruiter)`: Returns all applications for recruiter's offers
- `countByOffer(Offer $offer)`: Counts applications for specific offer

### NotificationRepository
**Location**: `src/Repository/NotificationRepository.php`

Methods:
- `countUnread(User $user)`: Returns count of unread notifications
- `findRecentUnread(User $user, int $limit = 5)`: Returns recent unread notifications
- `markAllAsRead(User $user)`: Marks all user's notifications as read

## Templates Structure

### Base Template
**Location**: `templates/base.html.twig`

Components:
- HTML5 doctype and meta tags
- Bootstrap 5.3.0 CSS CDN
- Bootstrap Icons 1.10.0 CDN
- Custom CSS for cards, buttons, navigation
- Navigation bar with role-based menu items
- Flash message display area
- Content block
- Footer with Tekup University branding
- Bootstrap 5.3.0 JS bundle CDN

Navigation sections:
- Recruiter menu: My Offers, New Offer, Applications
- Candidate menu: Browse Offers, Favorites, My Applications, Notifications (with unread count)
- User dropdown: Logout option
- Guest menu: Login, Register

### Home Template
**Location**: `templates/home/index.html.twig`

Sections:
- Hero section with platform description
- Feature cards for recruiters and candidates
- Call-to-action buttons based on authentication status
- Personalized welcome message for logged-in users

### Security Templates

**Location**: `templates/security/login.html.twig`
- Email and password inputs
- Remember me checkbox
- CSRF token hidden input
- Error message display
- Link to registration page

**Location**: `templates/security/register.html.twig`
- Full name input
- Email input
- Password and confirm password inputs
- User type selection (radio buttons with descriptions)
- CSRF token handled by form
- Link to login page

### Recruiter Templates

**Location**: `templates/recruiter/index.html.twig`
- Grid display of offers (3 columns)
- Offer cards with details
- Application count button
- Edit, view, delete buttons
- Delete confirmation modals with CSRF protection

**Location**: `templates/recruiter/new.html.twig`
- Form to create new offer
- All offer fields
- Cancel and submit buttons
- Form validation messages

**Location**: `templates/recruiter/edit.html.twig`
- Form to edit existing offer
- Pre-filled with current values
- Shows last updated timestamp
- Cancel and update buttons

**Location**: `templates/recruiter/show.html.twig`
- Full offer details
- Company and location information
- Creation and update timestamps
- Edit and delete buttons
- Delete confirmation modal

**Location**: `templates/recruiter/applications.html.twig`
- Table of all applications
- Candidate name and email
- Job title and company
- Application date and status
- View details button

**Location**: `templates/recruiter/offer_applications.html.twig`
- Applications for specific offer
- Table format with candidate information
- Status badges
- View details links

**Location**: `templates/recruiter/application_detail.html.twig`
- Full application information
- Candidate contact details
- Job offer information
- CV download button
- Cover letter display (if provided)
- Additional info display (if provided)
- Status management buttons (Pending/Accept/Reject)
- CSRF-protected status change forms

### Candidate Templates

**Location**: `templates/candidate/index.html.twig`
- Grid display of active offers
- Offer cards with details
- Favorite heart icon (filled/outlined)
- "Applied" or "Apply Now" buttons
- View details links

**Location**: `templates/candidate/show.html.twig`
- Full offer details
- Company information
- Salary and location (if provided)
- Job description
- Favorite button
- Apply Now button (or "Already Applied" if submitted)
- Posted and updated dates

**Location**: `templates/candidate/favorites.html.twig`
- Grid of favorited offers
- Cards with red border
- Remove from favorites button
- View details and remove options
- Shows when offer was favorited

**Location**: `templates/candidate/apply.html.twig`
- Application form
- CV file upload field with format restrictions
- Cover letter textarea
- Additional information textarea
- Cancel and submit buttons
- Form validation and help text

**Location**: `templates/candidate/applications.html.twig`
- Table of submitted applications
- Job title and company
- Application date
- Status badges (Pending/Accepted/Rejected)
- View offer links

### Notification Template

**Location**: `templates/notifications/index.html.twig`
- List of all notifications
- Unread notifications highlighted
- Icon based on notification type
- "New" badge for unread items
- Click to mark as read and redirect
- "Mark all as read" button
- Timestamp display

## File Upload System

### Storage Structure
```
public/
└── uploads/
    └── cvs/
        └── [sanitized-filename]-[uniqueid].pdf
```

### Upload Process

1. Form validation checks file type and size
2. Original filename extracted from uploaded file
3. Filename sanitized:
   - Special characters removed
   - Spaces converted to underscores
   - Limited to 50 characters
   - Converted to lowercase
4. Unique ID appended to prevent conflicts
5. File extension determined from MIME type
6. File moved to `public/uploads/cvs/` directory
7. Filename stored in database

### Download Process

Recruiters can download CVs:
```html
<a href="{{ asset('uploads/cvs/' ~ application.cvFilename) }}" download>
    Download CV
</a>
```

Files are served directly by Apache from the public directory.

## Notification System

### Trigger Events

Notifications are created when:
1. Recruiter accepts an application
2. Recruiter rejects an application

### Notification Creation

When application status changes:
```php
if ($status === 'accepted') {
    $notification = new Notification();
    $notification->setUser($application->getCandidate());
    $notification->setApplication($application);
    $notification->setTitle('Application Accepted!');
    $notification->setMessage(sprintf(
        'Good news! Your application for "%s" at %s has been accepted.',
        $application->getOffer()->getTitle(),
        $application->getOffer()->getCompany()
    ));
    $notification->setType('success');
    $notification->setLink('/candidate/offers/' . $application->getOffer()->getId());
    $entityManager->persist($notification);
}
```

### Notification Types

- `success`: Application accepted (green icon)
- `info`: Application reviewed/rejected (blue icon)

### Display Features

- Badge on navigation showing unread count
- Highlighted background for unread notifications
- "New" badge on unread items
- Click to mark as read and redirect to related page
- Bulk "Mark all as read" functionality

## User Workflows

### Recruiter Workflow

1. Register account selecting "Recruiter" type
2. Login redirected to `/recruiter/offers`
3. Create new job offer via form
4. View all created offers with application counts
5. Edit or delete offers (with confirmation)
6. View applications for each offer
7. Review application details including:
   - Candidate information
   - Download CV
   - Read cover letter
   - View additional information
8. Accept or reject applications
9. Logout

### Candidate Workflow

1. Register account selecting "Candidate" type
2. Login redirected to `/candidate/offers`
3. Browse active job offers
4. View offer details
5. Add/remove offers to/from favorites
6. Apply to offers by:
   - Uploading CV (required)
   - Writing cover letter (optional)
   - Adding additional info (optional)
7. Track applications in "My Applications"
8. Receive notifications when applications are reviewed
9. View notifications and status updates
10. Logout

## Flash Messages

### Types Used
- `success`: Green background for successful operations
- `warning`: Yellow background for warnings
- `error`: Red background for errors
- `info`: Blue background for information

### Common Messages

Success:
- "Offer created successfully!"
- "Offer updated successfully!"
- "Offer deleted successfully!"
- "Your application has been submitted successfully!"
- "Application status updated successfully!"
- "All notifications marked as read."

Warning:
- "This offer is already in your favorites."
- "You have already applied to this offer."

Error:
- "Invalid CSRF token."
- "Failed to upload CV. Please try again."

## Configuration Files

### Database Configuration
**File**: `.env`

```
DATABASE_URL="mysql://root:@127.0.0.1:3306/recruitment_db?serverVersion=8.0.32&charset=utf8mb4"
```

Connection parameters:
- Driver: MySQL
- Host: 127.0.0.1
- Port: 3306
- Database: recruitment_db
- Username: root
- Password: (empty)
- Charset: utf8mb4
- Server version: 8.0.32

### Security Configuration
**File**: `config/packages/security.yaml`

See Security Implementation section for details.

## Directory Structure

```
php_project/
├── config/
│   └── packages/
│       └── security.yaml
├── migrations/
│   └── Version*.php
├── public/
│   ├── index.php
│   ├── images/
│   │   └── tekup-logo.png (to be added)
│   └── uploads/
│       └── cvs/
├── src/
│   ├── Controller/
│   │   ├── CandidateController.php
│   │   ├── HomeController.php
│   │   ├── NotificationController.php
│   │   ├── RecruiterController.php
│   │   └── SecurityController.php
│   ├── Entity/
│   │   ├── Application.php
│   │   ├── Favorite.php
│   │   ├── Notification.php
│   │   ├── Offer.php
│   │   └── User.php
│   ├── Form/
│   │   ├── ApplicationType.php
│   │   ├── OfferType.php
│   │   └── RegistrationFormType.php
│   └── Repository/
│       ├── ApplicationRepository.php
│       ├── FavoriteRepository.php
│       ├── NotificationRepository.php
│       ├── OfferRepository.php
│       └── UserRepository.php
├── templates/
│   ├── base.html.twig
│   ├── candidate/
│   │   ├── apply.html.twig
│   │   ├── applications.html.twig
│   │   ├── favorites.html.twig
│   │   ├── index.html.twig
│   │   └── show.html.twig
│   ├── home/
│   │   └── index.html.twig
│   ├── notifications/
│   │   └── index.html.twig
│   ├── recruiter/
│   │   ├── application_detail.html.twig
│   │   ├── applications.html.twig
│   │   ├── edit.html.twig
│   │   ├── index.html.twig
│   │   ├── new.html.twig
│   │   ├── offer_applications.html.twig
│   │   └── show.html.twig
│   └── security/
│       ├── login.html.twig
│       └── register.html.twig
├── var/
│   ├── cache/
│   └── log/
├── vendor/
├── .env
├── composer.json
├── composer.lock
└── SETUP_GUIDE.md
```

## Dependencies

### Core Symfony Components
- symfony/framework-bundle: ^6.0
- symfony/console: ^6.0
- symfony/dotenv: ^6.0
- symfony/flex: ^2
- symfony/runtime: ^6.0
- symfony/yaml: ^6.0

### Doctrine ORM
- doctrine/doctrine-bundle: ^2.7
- doctrine/doctrine-migrations-bundle: ^3.2
- doctrine/orm: ^2.13

### Twig
- symfony/twig-bundle: ^6.0
- twig/extra-bundle: ^3.4

### Forms & Validation
- symfony/form: ^6.0
- symfony/validator: ^6.0

### Security
- symfony/security-bundle: ^6.0
- symfony/password-hasher: ^6.0

### HTTP
- symfony/http-foundation: ^6.0
- symfony/http-kernel: ^6.0

### Other
- sensio/framework-extra-bundle: ^6.2 (ParamConverter)
- symfony/property-info: ^6.0
- phpstan/phpdoc-parser: ^1.33

## Running the Application

### Prerequisites
1. XAMPP installed and running (Apache + MySQL)
2. Composer installed
3. PHP 8.2+ with required extensions

### Installation Steps

1. Navigate to project directory:
```bash
cd C:\Users\Mariem\Desktop\php_project
```

2. Install dependencies (if not done):
```bash
composer install
```

3. Configure database in `.env` file

4. Create database:
```bash
php bin/console doctrine:database:create
```

5. Run migrations:
```bash
php bin/console doctrine:migrations:migrate
```

6. Start development server:
```bash
php -S localhost:8000 -t public
```

7. Access application at: http://localhost:8000

### Clearing Cache

```bash
php bin/console cache:clear
```

Run this after:
- Configuration changes
- Template modifications (in production mode)
- Entity changes

## Database Migrations

Migrations track database schema changes.

### Creating Migration
```bash
php bin/console make:migration
```

### Executing Migrations
```bash
php bin/console doctrine:migrations:migrate
```

### Viewing Migration Status
```bash
php bin/console doctrine:migrations:status
```

## Features Summary

### Authentication & Authorization
- User registration with role selection
- Secure login with CSRF protection
- Password hashing with bcrypt
- Role-based access control
- Session management
- Automatic logout functionality

### Recruiter Features
- Create job offers with validation
- Edit existing offers
- Delete offers with confirmation
- View all created offers
- See application count per offer
- Review candidate applications
- Download candidate CVs
- Accept or reject applications
- Automatic notification sending

### Candidate Features
- Browse active job offers
- View detailed offer information
- Add offers to favorites
- Remove offers from favorites
- View all favorited offers
- Apply to offers with CV upload
- Write optional cover letter
- Provide optional additional information
- Track application status
- Receive notifications on status changes
- View notification history

### Data Management
- Unique email per user
- Unique favorite per user-offer combination
- Unique application per user-offer combination
- Automatic timestamps on all entities
- Cascade deletion of related records
- Orphan removal for child entities

### UI/UX Features
- Responsive design with Bootstrap 5
- Icon integration with Bootstrap Icons
- Flash messages for user feedback
- Confirmation modals for destructive actions
- Form validation with helpful messages
- Pagination-ready structure
- Mobile-friendly navigation
- Tekup University branding

### File Management
- Secure CV upload with validation
- File type restrictions (PDF, DOC, DOCX)
- File size limit (5MB)
- Filename sanitization
- Unique filename generation
- Web-accessible storage
- Download functionality for recruiters

### Notification System
- Real-time notification creation
- Unread count display
- Visual notification indicators
- Click-to-mark-as-read functionality
- Bulk mark all as read
- Notification types (success, info)
- Link to related resources

## Security Measures

1. **Password Security**
   - Bcrypt hashing algorithm
   - Minimum 6 characters requirement
   - Password confirmation on registration

2. **CSRF Protection**
   - All forms protected
   - All state-changing POST requests validated
   - Unique tokens per action

3. **Access Control**
   - Route-level protection
   - Controller-level protection
   - Resource ownership validation
   - Role-based menu display

4. **Input Validation**
   - Server-side validation on all forms
   - File type validation
   - File size validation
   - Email format validation
   - Length constraints on text fields

5. **File Upload Security**
   - MIME type checking
   - Extension validation
   - Filename sanitization
   - Size limits
   - Unique filenames to prevent overwrites

6. **SQL Injection Prevention**
   - Doctrine ORM parameterized queries
   - No raw SQL queries
   - Query builder with parameter binding

7. **XSS Prevention**
   - Twig automatic escaping
   - HTML entity encoding
   - No raw HTML output without explicit marking

8. **Session Security**
   - Symfony session management
   - Automatic session regeneration on login
   - Session timeout
   - Secure session cookies

## Code Organization Principles

### Separation of Concerns
- Controllers handle HTTP requests/responses
- Entities define data structure
- Repositories handle database queries
- Forms handle validation and rendering
- Templates handle presentation

### Single Responsibility
- Each controller method handles one action
- Each repository method performs one query
- Each form handles one entity

### DRY (Don't Repeat Yourself)
- Base template for layout
- Form types for reusable forms
- Repository methods for common queries
- Twig macros for repeated UI elements

### Convention Over Configuration
- Standard Symfony directory structure
- Naming conventions for routes
- Naming conventions for templates
- Doctrine annotations for mapping

## Error Handling

### Development Mode
- Detailed error pages with stack traces
- Query logging
- Debug toolbar
- Profiler integration

### Exception Handling
- AccessDeniedException for authorization failures
- Form validation errors displayed inline
- Flash messages for operation feedback
- Try-catch blocks for file operations

### Validation Errors
- Displayed next to form fields
- Preserved form data on error
- Clear error messages
- Multiple errors shown simultaneously

## Performance Considerations

### Database
- Indexed foreign keys automatically
- Unique constraints on frequently queried combinations
- Eager loading relationships where needed
- Lazy loading by default

### Caching
- Twig template caching
- Doctrine metadata caching
- Query result caching (can be enabled)
- HTTP caching headers (can be configured)

### Assets
- CDN for Bootstrap CSS/JS
- CDN for Bootstrap Icons
- Minimal custom CSS
- No JavaScript framework dependencies

## Browser Compatibility

Tested with:
- Chrome (latest)
- Firefox (latest)
- Edge (latest)
- Safari (latest)

Requirements:
- JavaScript enabled
- Cookies enabled
- Modern CSS support (for Bootstrap 5)

## Accessibility Features

- Semantic HTML5 elements
- ARIA labels where appropriate
- Form labels associated with inputs
- Keyboard navigation support
- Screen reader friendly alerts
- Sufficient color contrast
- Focus indicators on interactive elements

## Future Enhancement Possibilities

### Features
- Admin dashboard for platform management
- Email notifications
- Advanced search and filters
- Application tracking system
- Interview scheduling
- Messaging between recruiters and candidates
- Profile pictures for users
- Company profiles
- Skill tags and matching
- Resume parser
- Application analytics

### Technical
- API endpoints for mobile app
- Elasticsearch for advanced search
- Redis for caching
- Queue system for background jobs
- Multi-language support
- Two-factor authentication
- OAuth integration
- PDF generation for applications
- Email service integration
- File preview functionality

## Testing Recommendations

### Unit Tests
- Entity validation
- Form validation
- Repository methods
- Service methods

### Integration Tests
- Controller actions
- Form submissions
- Authentication flows
- Authorization checks

### Functional Tests
- Complete user workflows
- File upload process
- Notification creation
- Database transactions

### Manual Testing Checklist
- Register as recruiter
- Register as candidate
- Create job offer
- Edit job offer
- Delete job offer
- Apply to offer
- Upload different file types
- Add/remove favorites
- Accept application
- Reject application
- Check notifications
- Mark notifications as read
- Test all form validations
- Test CSRF protections
- Test access controls

## Maintenance Tasks

### Regular
- Monitor error logs: `var/log/dev.log`
- Review failed login attempts
- Check disk space for uploads
- Backup database regularly
- Update dependencies for security patches

### Periodic
- Clear cache: `php bin/console cache:clear`
- Clear old logs
- Optimize database tables
- Review and archive old applications
- Clean up orphaned files

### As Needed
- Run migrations after updates
- Regenerate assets
- Update documentation
- Review and update security policies

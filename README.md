# Lab Equipment & Lab Booking System

A comprehensive web-based platform designed for educational institutions to manage and streamline the booking process for laboratories and scientific equipment. This system allows students and lecturers to reserve resources while providing administrators with powerful management tools.

## 🚀 Features

### 👤 For Students & Lecturers
- **Browse Resources**: View available labs and equipment with detailed descriptions and status.
- **Easy Booking**: Request specific dates and times for your academic needs.
- **My Bookings**: Track the status of your requests (Pending, Approved, Rejected).
- **Automated Availability**: See real-time status of items (`Available`, `Maintenance`, `Unavailable`).

### 🛡️ For Administrators
- **Manage Requests**: Approve or reject booking requests with custom remarks.
- **Resource Management**: Add, update, or remove labs and equipment from the system.
- **User Overview**: Monitor registered users and their booking activities.
- **System Dashboard**: Quick view of total bookings, pending approvals, and registered users.

## 🛠️ Tech Stack

- **Backend**: PHP 8.x
- **Database**: MySQL / MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Styling**: Bootstrap 5.3 & Bootstrap Icons
- **Database Logic**: PDO (PHP Data Objects) for secure database interactions.

## 📁 Project Structure

```text
├── admin_requests.php  # Admin management interface
├── book.php            # Booking logic and form
├── dashboard.php       # User/Admin summary dashboard
├── database.sql        # Database schema and initial data
├── db_config.php       # Database connection settings
├── functions.php       # Core utility functions
├── items.php           # Catalog of labs and equipment
├── login.php           # Authentication system
├── my_bookings.php     # User booking history
├── register.php        # User registration
└── style.css           # Custom styling
```

## ⚙️ Installation & Setup

1. **Clone the repository**:
   ```bash
   git clone https://github.com/RoshanSinhabahu/Lab-Equipment-Booking-System.git
   ```

2. **Database Setup**:
   - Create a database named `lab_booking`.
   - Import the `database.sql` file using PHPMyAdmin or MySQL CLI:
     ```bash
     mysql -u your_username -p lab_booking < database.sql
     ```

3. **Configure Connection**:
   - Open `db_config.php`.
   - Update the database credentials to match your environment:
     ```php
     $host = 'localhost';
     $db   = 'lab_booking';
     $user = 'your_username';
     $pass = 'your_password';
     ```

4. **Launch**:
   - Move the project folder to your web server directory (e.g., `htdocs` for XAMPP).
   - Access via `http://localhost/PHP project/` (or your specific path).

## 🔑 Default Credentials

- **Admin Account**:
  - Username: `admin`
  - Password: `admin123`

## 📄 License
This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

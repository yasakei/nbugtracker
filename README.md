# Neutron Bug Tracker

A modern, open-source bug tracking system designed for development teams to efficiently report, track, and resolve software issues. Built with PHP, MySQL, and Tailwind CSS.

## Features

- **User Management**: User registration and authentication system
- **Bug Reporting**: Comprehensive bug submission with rich details
- **Categorization**: Organize bugs by category, status, and priority
- **Voting System**: Community-driven prioritization of issues
- **Commenting System**: Threaded discussions on bug reports
- **Responsive Design**: Works seamlessly on desktop and mobile
- **Admin Dashboard**: Administrative controls for system management

## Tech Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript, Tailwind CSS
- **Icons**: Font Awesome

## Installation

### Prerequisites

- Web server (Apache/Nginx)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Composer (optional, for dependency management)

### Setup Instructions

1. Clone the repository:
   ```bash
   git clone https://github.com/yasakei/nbugtracker.git
   cd nbugtracker
   ```

2. Create a MySQL database:
   ```sql
   CREATE DATABASE nbug_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Import the database schema:
   ```bash
   mysql -u username -p nbug_tracker < database/schema.sql
   ```

4. Set up initial data (optional, recommended):
   - After schema import, you can add default categories:
     ```sql
     INSERT INTO categories (name, description, color) VALUES
     ('Bug', 'A problem that causes the application to malfunction', '#ef4444'),
     ('Feature Request', 'A suggestion for a new feature or enhancement', '#3b82f6'),
     ('Improvement', 'An enhancement to an existing feature', '#10b981'),
     ('Documentation', 'Issues related to documentation', '#8b5cf6');
     ```
   - Add default statuses:
     ```sql
     INSERT INTO statuses (name, description, color) VALUES
     ('Open', 'The bug has been reported and is pending review', '#3b82f6'),
     ('In Progress', 'The bug is being actively worked on', '#f59e0b'),
     ('Resolved', 'The bug has been fixed and verified', '#10b981'),
     ('Closed', 'The issue has been closed without a fix', '#6b7280');
     ```

5. Configure environment variables:
   - Copy `.env.example` to `.env`
   - Update database credentials in `.env`:
     ```env
     DB_HOST=localhost
     DB_USER=your_db_user
     DB_PASS=your_db_password
     DB_NAME=nbug_tracker
     ```

6. Set up your web server:
   - Point your web server document root to the project directory
   - Ensure URL rewriting is enabled if needed
   - Make sure the `config/` directory is readable

7. Access the application:
   Navigate to your configured domain in a web browser.

## Creating an Admin Account

After installation, you can create an admin account manually by inserting directly into the database:
```sql
INSERT INTO reporters (username, email, full_name, password, is_admin, is_verified)
VALUES ('admin', 'admin@yoursite.com', 'Administrator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1);
```
Note: The password above is 'password' hashed with bcrypt.

## Customization

- **Themes**: Modify CSS in the `assets/css/` directory
- **Colors**: Update Tailwind configuration in relevant files
- **Database**: Adjust schema in `database/schema.sql` as needed
- **Features**: Add functionality in the `includes/` directory

## Contributing

We welcome contributions to the Neutron Bug Tracker project! To contribute:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## Security

If you discover a security vulnerability, please contact us directly instead of using the public issue tracker.

## License

Neutron Public License 1.0

## Support

No Support

## Acknowledgments

- Inspired by the need for simple, effective bug tracking
- Built with open-source tools and libraries
- Thank you to all contributors who help maintain this project

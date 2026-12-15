## Local Setup and Testing

Follow these instructions to run the Expense Management API locally.

### Requirements

Ensure the following dependencies are installed:

- PHP (compatible with Laravel 10)
- Composer
- MySQL
- Redis
- Git

### 1. Clone the Repository

```bash
git clone https://github.com/oluwaCyna/ExpenseManagementSystem-API.git

cd ExpenseManagementSystem-API
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment Variables

Create your environment file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Update your `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_db_name
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```

### 4. Configure Mail

The application uses email functionality for notifications. For local development, you can use a testing SMTP service such as Mailtrap.

Configure your mail settings in `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=your_smtp_host
MAIL_PORT=your_smtp_port
MAIL_USERNAME=your_smtp_username
MAIL_PASSWORD=your_smtp_password
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS=example@example.com
MAIL_FROM_NAME="${APP_NAME}"
```

Replace the placeholder values with your SMTP credentials.

### 5. Configure Redis

Ensure Redis is running and configure the connection in your `.env` file:

```env
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 6. Run Database Migrations

Create the database tables:

```bash
php artisan migrate
```

To populate the database with sample data for development and testing:

```bash
php artisan db:seed
```

### 7. Start the Application

Start the Laravel development server:

```bash
php artisan serve
```

The API will be available at:

```text
http://127.0.0.1:8000
```

### 8. Start the Queue Worker

In a separate terminal, run:

```bash
php artisan queue:work --queue=default,report-emails
```

Keep the worker running to process queued jobs and email notifications.

### 9. Run Scheduled Tasks

Laravel's scheduler handles recurring background tasks.

For local development, start the scheduler using:

```bash
php artisan schedule:work
```

This keeps the scheduler running and executes tasks according to their configured schedules.

### 10. Run Tests

Execute the automated test suite:

```bash
php artisan test
```

Ensure your testing environment is configured with an appropriate test database and any required supporting services.

---

**Note:** The application requires the database, Redis, queue worker, and scheduler to be available for the corresponding features to work correctly.
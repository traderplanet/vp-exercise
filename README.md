# Lead Management System - VantagePoint AI

A Laravel application for managing leads with automated reporting functionality.

## Features

- Lead creation and validation
- Source-based lead tracking
- Automated weekly and monthly lead reports
- Email delivery of reports with CSV attachments
- Comprehensive test coverage

## Installation

1. Clone the repository
2. Install dependencies:
   ```bash
   composer install
   npm install
   ```
3. Copy environment file:
   ```bash
   cp .env.example .env
   ```
4. Generate application key:
   ```bash
   php artisan key:generate
   ```
5. Run migrations:
   ```bash
   php artisan migrate
   ```
6. Seed the database (optional):
   ```bash
   php artisan db:seed
   ```

## Configuration

### Email Recipients

Configure email recipients for lead reports in your `.env` file:

```env
REPORT_EMAIL_RECIPIENTS=email1@example.com,email2@example.com
```

Multiple email addresses should be comma-separated. Both weekly and monthly reports will be sent to all addresses specified.

The configuration is accessed via `config('reports.email_recipients')` in the codebase.

### Mail Configuration

Configure your mail settings in `.env`:

```env
MAIL_MAILER=log  # or smtp, array, etc.
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="Lead Report System"
```

## Lead Reports

### Scheduled Reports

The system automatically generates and emails lead reports on the following schedule:

- **Weekly Report**: Every Monday at 6:00 AM (America/New_York timezone) - covers current month to date
- **Monthly Report**: First day of each month at 6:00 AM (America/New_York timezone) - covers previous month

To enable scheduled reports, ensure your cron is set up:

```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

### Manual Report Generation

You can manually generate reports using the artisan command:

```bash
# Generate weekly report (current month to date)
php artisan leads:generate-report --type=weekly

# Generate monthly report (previous month)
php artisan leads:generate-report --type=monthly
```

### Report Contents

#### Summary Report
Contains a line for each source with:
- Source (Company) Name
- Total Leads Received
- Count of Valid Leads
- Count of Invalid Leads

#### Detail Report
Contains a line for each lead with:
- Source (Company) Name
- First Name
- Last Name
- Ad Source
- Email
- Phone
- Valid
- Creation Date

### Report Notes

- If a source has no leads in the report timeframe, it will not appear in the summary report
- If no leads are found for the report period, an email will be sent indicating this, but no CSV files will be attached
- Report files are temporarily created and automatically deleted after sending

## Testing Emails

### 1. Using Log Driver (Default - Easiest)

With the `log` driver, emails are written to Laravel's log files. This is the simplest way to test without sending real emails.

**How it works:**
- Emails are logged to `storage/logs/laravel.log`
- You can view the full email content including headers, body, and attachments

**To test:**
```bash
# Run the command
php artisan leads:generate-report --type=weekly

# View the email in the log file
tail -f storage/logs/laravel.log
```

**Pros:**
- No configuration needed
- Safe - no real emails sent
- Easy to view email content

**Cons:**
- Can't test actual email delivery
- Log files can get large

### 2. Using Mail::fake() in Tests (Recommended for Automated Testing)

This is the best method for automated testing. Emails are intercepted and can be asserted without actually sending them.

**Run tests:**
```bash
php artisan test --filter LeadReportEmailTest
```

**Pros:**
- Fast and reliable
- No side effects
- Can assert email content, recipients, etc.
- Part of your test suite

**Cons:**
- Only works in test environment
- Doesn't test actual email delivery

### 3. Using Mailtrap (Recommended for Development)

Mailtrap is a service that captures emails in a fake inbox. Perfect for testing email appearance and delivery.

**Setup:**
1. Sign up at [mailtrap.io](https://mailtrap.io) (free tier available)
2. Get your SMTP credentials from your inbox
3. Update your `.env` file:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="Lead Report System"
REPORT_EMAIL_RECIPIENTS=test@example.com
```

4. Run the command and check your Mailtrap inbox

**Pros:**
- See actual email rendering
- Test HTML/text formatting
- Test attachments
- Safe - emails don't leave Mailtrap

**Cons:**
- Requires external service
- Need to set up account

### 4. Using Array Driver (For Programmatic Testing)

The array driver stores emails in memory. Useful for testing in code.

**Setup:**
Update `.env`:
```env
MAIL_MAILER=array
```

**Pros:**
- No external dependencies
- Can inspect emails programmatically

**Cons:**
- Emails only exist in memory during request
- Not persistent

### 5. Using Real SMTP (For Production Testing)

Use a real SMTP server (Gmail, SendGrid, etc.) to test actual delivery.

**Example with Gmail:**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-email@gmail.com
MAIL_FROM_NAME="Lead Report System"
REPORT_EMAIL_RECIPIENTS=recipient@example.com
```

**Note:** For Gmail, you'll need to:
1. Enable 2-factor authentication
2. Generate an app-specific password
3. Use that password in `MAIL_PASSWORD`

**Pros:**
- Tests real email delivery
- See how emails appear in real clients

**Cons:**
- Requires SMTP credentials
- Sends real emails (be careful!)

## Quick Testing Commands

### Test Weekly Report
```bash
php artisan leads:generate-report --type=weekly
```

### Test Monthly Report
```bash
php artisan leads:generate-report --type=monthly
```

### Run Email Tests
```bash
php artisan test --filter LeadReportEmailTest
```

### View Logged Emails
```bash
tail -f storage/logs/laravel.log | grep -A 50 "Lead Report"
```

## Troubleshooting

### Email not appearing in logs
- Check `storage/logs/laravel.log` exists and is writable
- Verify `MAIL_MAILER=log` in `.env`
- Clear config cache: `php artisan config:clear`

### Test failing with Mail::fake()
- Make sure you're using `Mail::fake()` before sending emails
- Check that you're using the correct mailable class name
- Verify the command actually sends emails

### SMTP connection errors
- Verify SMTP credentials are correct
- Check firewall/network settings
- For Gmail, ensure app password is used (not regular password)

## Recommended Workflow

1. **Development:** Use `log` driver to quickly see email content
2. **Local Testing:** Use Mailtrap to see formatted emails
3. **Automated Tests:** Use `Mail::fake()` in test suite
4. **Staging:** Use Mailtrap or test SMTP server
5. **Production:** Use production SMTP service (SendGrid, SES, etc.)

## Database Seeders

The application includes seeders for testing:

- **SourceSeeder**: Creates test sources (enabled, disabled, default)
- **LeadSeeder**: Creates 100 leads distributed across the last 3 months

Run seeders:
```bash
php artisan db:seed
```

Or run individually:
```bash
php artisan db:seed --class=SourceSeeder
php artisan db:seed --class=LeadSeeder
```

## Running Tests

```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --filter LeadTest
php artisan test --filter LeadReportEmailTest
```

## API Endpoints

### Create Lead

**POST** `/api/v1/lead`

Requires authentication via `auth:source-match` middleware. The source is determined by the `ad_source`, `coreg_id`, or `source` field in the request.

**Request Body:**
```json
{
  "ad_source": "campaign_source_prefix_12345",
  "first_name": "John",
  "last_name": "Doe",
  "email": "john@example.com",
  "phone": "1234567890"
}
```

**Response:**
- `201`: Lead created successfully (valid lead)
- `400`: Bad request (invalid lead or missing required data)

## License

[Your License Here]

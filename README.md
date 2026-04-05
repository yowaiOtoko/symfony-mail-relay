# Symfony Mail Relay API

A standalone Symfony API for email queuing and sending via Brevo (Sendinblue) with multi-tenant support.

## Features

- **Email Queuing**: Queue emails with priority, retry logic, and rate limiting
- **Multi-tenant**: Isolated tenant data with API key authentication
- **Brevo Integration**: Send emails via Brevo SMTP API
- **Webhook Support**: Handle delivery status webhooks from Brevo
- **Background Processing**: Worker command to process email queue
- **Rate Limiting**: Configurable rate limits per tenant
- **Comprehensive Logging**: Track all email lifecycle events

## Requirements

- PHP 8.2+
- PostgreSQL 16+
- Composer
- Symfony CLI (optional)

## Installation

1. **Clone the repository:**
   ```bash
   git clone <repository-url>
   cd symfony-mail-relay
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Configure environment:**
   ```bash
   cp .env.example .env
   # Edit .env with your configuration
   ```

4. **Set up database:**
   ```bash
   php bin/console doctrine:migrations:migrate
   ```

5. **Start the application:**
   ```bash
   symfony server:start
   ```

## Configuration

### Environment Variables

| Variable | Description | Required |
|----------|-------------|----------|
| `MAIL_RELAY_DATABASE_URL` | PostgreSQL connection for mail relay data | Yes |
| `BREVO_API_KEY` | Brevo API key for sending emails | Yes |
| `BREVO_WEBHOOK_SECRET` | Secret for validating Brevo webhooks | Yes |
| `MAIL_RELAY_REPORT_API_KEY` | API key for accessing reports | Yes |
| `MAIL_RELAY_PUBLIC_URL` | Public URL of the API | Yes |
| `MAIL_RELAY_RATE_LIMIT_MAX` | Max emails per hour per tenant | No (default: 500) |
| `MAILER_DELIVERY_ADDRESS` | Override recipient for dev/testing | No |

### Database Schema

The application uses three main entities:

- **EmailQueue**: Queued emails waiting to be sent
- **EmailLog**: Audit log of email sending events
- **MailRelayTenantCredential**: API credentials for tenants

## API Endpoints

### Enqueue Email

**POST** `/api/mail-relay/enqueue`

Queue an email for sending.

**Headers:**
```
X-API-Key: <tenant-api-key>
Content-Type: application/json
```

**Request Body:**
```json
{
  "odoo_database": "tenant1",
  "company_id": 1,
  "email_to": "recipient@example.com",
  "email_from": "sender@example.com",
  "reply_to": "reply@example.com",
  "subject": "Email Subject",
  "body_html": "<p>Email content</p>",
  "brevo_template_id": "123",
  "template_vars": {"key": "value"},
  "priority": 10,
  "max_retries": 5,
  "process_after": "2024-01-01T10:00:00Z"
}
```

**Response:**
```json
{
  "status": "ok",
  "id": 123
}
```

### Get Email Logs

**GET** `/api/mail-relay/logs`

Retrieve email sending logs.

**Headers:**
```
X-API-Key: <report-api-key>
```

**Query Parameters:**
- `odoo_database`: Filter by tenant
- `limit`: Max results (default: 100)
- `offset`: Pagination offset

### Webhook Endpoint

**POST** `/api/mail-relay/webhook`

Handle delivery status updates from Brevo.

This endpoint is called by Brevo when email status changes (delivered, bounced, etc.).

## Commands

### Process Email Queue

```bash
php bin/console app:emails:dequeue
```

Process pending emails in the queue. Run this command periodically or as a background service.

**Options:**
- `--once`: Process only one email then exit

## Usage Examples

### Basic Email Sending

```bash
curl -X POST http://localhost:8000/api/mail-relay/enqueue \
  -H "X-API-Key: your-tenant-api-key" \
  -H "Content-Type: application/json" \
  -d '{
    "odoo_database": "mycompany",
    "company_id": 1,
    "email_to": "customer@example.com",
    "email_from": "noreply@mycompany.com",
    "subject": "Welcome!",
    "body_html": "<h1>Welcome to our service</h1>"
  }'
```

### Using Brevo Templates

```json
{
  "odoo_database": "mycompany",
  "company_id": 1,
  "email_to": "customer@example.com",
  "brevo_template_id": "12345",
  "template_vars": {
    "customer_name": "John Doe",
    "activation_link": "https://example.com/activate"
  }
}
```

## Development

### Running Tests

```bash
php bin/phpunit
```

### Code Style

```bash
php bin/console cache:clear
php bin/console debug:container
```

### Database Migrations

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## Deployment

### Docker

```bash
docker build -t symfony-mail-relay .
docker run -p 8000:8000 symfony-mail-relay
```

### Production

1. Set `APP_ENV=prod` in `.env`
2. Configure proper database credentials
3. Set up web server (nginx/apache) with PHP-FPM
4. Configure SSL certificates
5. Set up background job processing for email queue

## Security

- API key authentication for tenant isolation
- Rate limiting to prevent abuse
- Input validation on all endpoints
- Secure credential storage with password hashing
- Webhook signature validation

## License

This project is proprietary software.
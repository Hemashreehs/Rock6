# ROCK6 Global R&D Group — Website

A responsive, professional corporate website for ROCK6 Global Research and Development Group.

## 📁 File Structure

```
rock6/
├── index.html              # Home page
├── industries.html         # Industries page
├── about.html              # About page
├── contact.html            # Contact / Proposal submission page
├── style.css               # Main stylesheet
├── main.js                 # Frontend JavaScript
├── api/
│   └── submit-proposal.php # Backend form handler (PHP)
└── README.md
```

## 🚀 Getting Started

### Frontend (Static)
The HTML/CSS/JS files are fully static and can be opened directly in a browser during development. No build step needed.

### Backend Setup (PHP)

1. **Requirements**
   - PHP 7.4+ with PDO and MySQL extensions
   - MySQL or MariaDB database
   - Web server: Apache or Nginx with SSL

2. **Database**
   The PHP handler auto-creates the `proposals` table on first run. Just configure your DB credentials:

   ```bash
   export DB_HOST=localhost
   export DB_NAME=rock6_db
   export DB_USER=your_db_user
   export DB_PASS=your_db_password
   export ROCK6_ADMIN_EMAIL=admin@rock6global.com
   export ROCK6_FROM_EMAIL=noreply@rock6global.com
   ```
   Or set these as environment variables in your hosting panel / `.env` file.

3. **Connect Frontend to Backend**
   In `main.js`, find the comment:
   ```javascript
   // await fetch('/api/submit-proposal.php', { method: 'POST', body: formData });
   ```
   Replace the simulated delay block with the actual fetch call and handle the JSON response.

4. **File Uploads Directory**
   Create the uploads directory and secure it:
   ```bash
   mkdir -p uploads/proposals
   chmod 750 uploads/proposals
   # Add .htaccess to block direct PHP execution:
   echo "php_flag engine off" > uploads/.htaccess
   ```

5. **SMTP / Email (Recommended for Production)**
   Replace `mail()` calls in `submit-proposal.php` with PHPMailer:
   ```bash
   composer require phpmailer/phpmailer
   ```
   Then configure your SMTP credentials (SendGrid, Mailgun, AWS SES, etc.)

## 🌐 Hosting Recommendations

- **AWS**: EC2 + RDS + S3 for file uploads + CloudFront CDN
- **DigitalOcean**: App Platform or Droplet
- **Vercel/Netlify**: For the static frontend (contact a serverless backend separately)
- **cPanel/Shared Hosting**: Upload files via FTP, configure MySQL from control panel

## 🔐 Security Checklist

- [x] Honeypot spam protection
- [x] Server-side input sanitization
- [x] Parameterized SQL queries (no SQL injection)
- [x] File type & size validation
- [x] Rate limiting per IP (session-based; upgrade to Redis in production)
- [x] MIME type verification for uploads
- [ ] Add SSL certificate (required — Let's Encrypt is free)
- [ ] Set up CSP headers in web server config
- [ ] Enable HSTS
- [ ] Add reCAPTCHA v3 for additional bot protection

## 🎨 Design Customization

All design tokens are in `style.css` under `:root {}`:
- `--gold`: Primary accent color
- `--bg`, `--bg-2`, `--bg-3`: Background levels
- `--font-display`: Heading font (Cormorant Garamond)
- `--font-body`: Body font (DM Sans)

## 📱 Browser Support

- Chrome 90+, Firefox 88+, Safari 14+, Edge 90+
- Mobile: iOS Safari 14+, Chrome Android 90+

## 🔮 Future Enhancements (per SRD)

- Admin dashboard for proposal management
- Investor portal with authentication
- Blog / Research publications section
- Multi-language support (i18n)
- CRM integration (HubSpot, Salesforce)

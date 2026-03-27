<?php
/**
 * SMTP Configuration
 * 
 * Create this file with your SMTP credentials
 * Make sure to add this file to .gitignore
 */

// SMTP Configuration
putenv('SMTP_HOST=smtp.gmail.com');
putenv('SMTP_PORT=465');
putenv('SMTP_USERNAME=mechtitan23@gmail.com');
putenv('SMTP_PASSWORD=kaazyrxxcixkmqon'); // Use App Password, not your regular password
putenv('SMTP_SECURE=ssl');

// Email settings
putenv('MAIL_FROM_EMAIL=mechtitan23@gmail.com');
putenv('MAIL_FROM_NAME=CNAHS TestBank');

// Debugging (development only)
putenv('APP_DEBUG=0');

// End of smtp_config.php

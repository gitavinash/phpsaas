<?php

/* Email Server setup configuration */

if (defined('EMAIL_SMTP_DEFAULT') && EMAIL_SMTP_DEFAULT == 0) {
    if (!defined('SMTP_HOST')) define('SMTP_HOST', defined('EMAIL_SMTP_HOST') ? EMAIL_SMTP_HOST : '');
    if (!defined('SMTP_SSL')) define('SMTP_SSL', defined('EMAIL_SMTP_SSL') ? EMAIL_SMTP_SSL : 'tls'); // is email server is using ssl if yes then change to true
    if (!defined('SMTP_PORT')) define('SMTP_PORT', defined('EMAIL_SMTP_PORT') ? EMAIL_SMTP_PORT : '587'); // PORT id of their email server like :- 587, 465
    if (!defined('SMTP_USERNAME')) define('SMTP_USERNAME', defined('EMAIL_SMTP_USERNAME') ? EMAIL_SMTP_USERNAME : ''); // email user like :- contact@blumox.com
    if (!defined('SMTP_PASSWORD')) define('SMTP_PASSWORD', defined('EMAIL_SMTP_PASSWORD') ? EMAIL_SMTP_PASSWORD : ''); // password of the email
    if (!defined('SMTP_EMAIL')) define('SMTP_EMAIL', defined('EMAIL_SMTP_EMAIL') ? EMAIL_SMTP_EMAIL : ''); // Which email is display to receiver end like :- donotreply@blumox.com
    if (!defined('SMTP_NAME')) define('SMTP_NAME', defined('EMAIL_SMTP_NAME') ? EMAIL_SMTP_NAME : (defined('SITE_NAME') ? SITE_NAME : '')); // Show Name on email :- Blumox Technologies, Avinash Kumar
    if (!defined('REPLY_EMAIL')) define('REPLY_EMAIL', (defined('EMAIL_SMTP_REPLY_EMAIL') && !empty(EMAIL_SMTP_REPLY_EMAIL)) ? EMAIL_SMTP_REPLY_EMAIL : (defined('EMAIL_SMTP_EMAIL') ? EMAIL_SMTP_EMAIL : '')); // Reply email where user can send a reply mail
    if (!defined('REPLY_EMAIL_NAME')) define('REPLY_EMAIL_NAME', defined('EMAIL_SMTP_REPLY_NAME') ? EMAIL_SMTP_REPLY_NAME : (defined('SITE_NAME') ? SITE_NAME : ''));
} else {
    if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.zeptomail.in');
    if (!defined('SMTP_SSL')) define('SMTP_SSL', 'true');
    if (!defined('SMTP_PORT')) define('SMTP_PORT', '587');
    if (!defined('SMTP_USERNAME')) define('SMTP_USERNAME', 'emailapikey');
    if (!defined('SMTP_PASSWORD')) define('SMTP_PASSWORD', '');
    if (!defined('SMTP_EMAIL')) define('SMTP_EMAIL', 'donotreply@blumox.com');
    if (!defined('SMTP_NAME')) define('SMTP_NAME', defined('SITE_NAME') ? SITE_NAME : 'SITE_NAME');
    if (!defined('REPLY_EMAIL')) define('REPLY_EMAIL', 'donotreply@blumox.com');
    if (!defined('REPLY_EMAIL_NAME')) define('REPLY_EMAIL_NAME', defined('SITE_NAME') ? SITE_NAME : '');
}

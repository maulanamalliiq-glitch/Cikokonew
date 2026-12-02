CIKOKO SMART - Web Push iPhone 2625
PHP 8.4, curl, OpenSSL, mbstring, HTTPS; Composer dependencies are bundled.
1. Extract app/ and mobile-api/webpush2625/ under public_html.
   Back up the previous app folder and mobile-api/pjlp_sick_2624.php.
   The optional updated sick API is based on 2625 and adds private inbox events.
   Do not overwrite a newer/customized sick API without comparing it.
2. Run once from cPanel Terminal (change PHP path if needed):
   /usr/local/bin/php "$HOME/public_html/mobile-api/webpush2625/setup.php"
   This creates VAPID keys at $HOME/private/cikoko-webpush-2625.json.
   Back up the keys privately. Do not regenerate them or share them.
3. Add a SEPARATE Cron Job every minute:
   /usr/local/bin/php "$HOME/public_html/mobile-api/webpush2625/dispatch.php"
   Do not replace cron_dispatch.php (Android FCM).
4. iPhone iOS 16.4+: Safari /app/, Add to Home Screen, open icon,
   login, tap bell, prepare/enable notifications and grant permission.
5. Test with test accounts: send one targeted Admin push, check inbox and
   lock-screen notification, tap to open event, log out and check revocation.
   Check HTTP access to vendor/autoload.php, core.php, setup.php is denied.
   API key action requires authenticated user. No private VAPID key exposed.
6. If /app/ redirects to website root, adjust existing root .htaccess
   to exempt actual directories/files or /app/ before catch-all route.
   Do not overwrite the root .htaccess from another backup.
Notes: server accepts one explicit recipient per inbox event only.
Existing Android dispatcher remains independent. Browser permissions,
APNs network access and cPanel cron must be tested on actual devices.

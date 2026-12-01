<?php
/**
 * Copy to config/app.local.php to override settings (not committed to git).
 *
 * Pin a fixed base URL (recommended for correct links in emails on XAMPP):
 *
 * return [
 *     'url' => 'http://localhost/finalyearproject',
 *     'auto_detect_url' => false,
 * ];
 *
 * Ngrok / public tunnel: prefer auto-detect (no domain to hardcode):
 * return [ 'auto_detect_url' => true ];
 * AppConfig also auto-detects when HTTP_HOST is not localhost.
 */
return [];

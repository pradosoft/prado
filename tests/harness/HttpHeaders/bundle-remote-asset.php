<?php
/**
 * Cross-origin script of the `bundle-remote` asset bundle for the functional tests.
 *
 * The PHP built-in server serves this file directly (outside Prado routing). BundlePage
 * requests it via `localhost` while the page is served from `127.0.0.1`, so the script is
 * remote: `script-src 'self'` does not cover it, and its tag carries `integrity` and
 * `crossorigin`, which needs the `Access-Control-Allow-Origin` header.
 */

$js = include __DIR__ . '/bundle-remote-content.php';

header('Content-Type: application/javascript');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');
echo $js;

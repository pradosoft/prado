<?php
/**
 * Shared body of the cross-origin bundle script.
 *
 * Both the asset endpoint (bundle-remote-asset.php) and the page that gives the script
 * its integrity (BundlePage) include this file, so the hash matches the bytes served.
 */

return "(window.__bundleOrder = window.__bundleOrder || []).push('remote');\n";

<?php

use Prado\Web\HttpHeaders\TCspDirective;
use Prado\Web\HttpHeaders\THttpHeaderCsp;
use Prado\Web\Javascripts\TJavaScript;
use Prado\Web\TAssetBundleManager;
use Prado\Web\TIntegrityManager;
use Prado\Web\UI\TPage;

/**
 * BundlePage — harness page for asset bundles under a nonce-based Content-Security-Policy.
 *
 * The application configuration defines three bundles:
 *   - `bundle-dep`    — one published script.
 *   - `bundle-remote` — one cross-origin script with an integrity. This page gives the
 *                       bundle its base URL and file, since the URL has the server port.
 *   - `bundle-late`   — requires both; a deferred script, a stylesheet for all media, and
 *                       a print stylesheet.
 * Each script appends its name to `window.__bundleOrder`.
 *
 * Query parameters:
 *   bundle — `page` registers `bundle-late` in the page render, through TClientScript.Bundles.
 *            Otherwise the callback of the button registers it.
 *   integrity — `wrong` gives the cross-origin script a mismatching integrity.
 */
class BundlePage extends TPage
{
	public function onPreInit($param): void
	{
		parent::onPreInit($param);
		$csp = new THttpHeaderCsp();
		$csp->init(['policies' => [['name' => TCspDirective::ScriptSrc, 'value' => "'self' " . THttpHeaderCsp::NONCE]]]);
		$this->getApplication()->getModule('httpHeaders')->addHeader($csp);

		$content = include dirname(__DIR__, 2) . '/bundle-remote-content.php';
		$integrity = $this->getRequest()->itemAt('integrity') === 'wrong'
			? 'sha384-' . base64_encode(str_repeat("\0", 48))
			: TIntegrityManager::calculateIntegrity($content);
		$port = (string) ($_SERVER['SERVER_PORT'] ?? '8037');
		$remote = TAssetBundleManager::getInstance()->getBundle('bundle-remote');
		$remote->setBaseUrl('http://localhost:' . $port . '/tests/harness/HttpHeaders');
		$remote->addScript(['path' => 'bundle-remote-asset.php', 'integrity' => $integrity]);
	}

	public function onInit($param): void
	{
		parent::onInit($param);
		if ($this->getRequest()->itemAt('bundle') === 'page') {
			$this->findControl('Bundles')->setBundles('bundle-late');
		}
	}

	public function getNonce(): string
	{
		return (string) TJavaScript::getScriptNonce();
	}

	public function runCallback($sender, $param): void
	{
		$this->getClientScript()->registerBundle('bundle-late');
		$this->getClientScript()->registerEndScript('bundle-order', "document.documentElement.dataset.bundleOrder = (window.__bundleOrder || []).join(',');");
	}
}

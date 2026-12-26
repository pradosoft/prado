/**
 * Tests for Prado.ScriptManager, Prado.StyleSheetManager, and the asset lists of a
 * callback response (ajax3.js): entries with attributes, the order of the integrity
 * and the url, the timestamp comparison, and the load order.
 * Source: framework/Web/Javascripts/source/prado/activecontrols/ajax3.js
 *
 * An entry of a list is a url, or an object with the url and the attributes of the
 * element, as TClientScriptManager::getCallbackScriptList() gives them.
 *
 * ESM note: only tests/js/adapters/ajax.js changes on ESM conversion.
 */

import '../adapters/ajax.js';

const scripts = () => global.Prado.ScriptManager;
const styles = () => global.Prado.StyleSheetManager;
const origin = () => window.location.origin;

/** A request that holds a script list and a stylesheet list, with the loaders of ajax3.js. */
function request(scriptList, styleList) {
	const req = new global.Prado.CallbackRequest('ctl0', {});
	const part = (header, list) => (list === undefined ? '' : `<!--${header}-->${JSON.stringify(list)}<!--//${header}-->`);
	req.data = part(global.Prado.CallbackRequestManager.SCRIPTLIST_HEADER, scriptList)
		+ part(global.Prado.CallbackRequestManager.STYLESHEETLIST_HEADER, styleList);
	return req;
}

const added = (tag) => Array.from(document.head.querySelectorAll(tag));

/**
 * Makes document.createElement give elements that record, in order, the name of each
 * property that is set and of each attribute that setAttribute sets.
 */
function recordElementWrites() {
	const order = [];
	const real = document.createElement.bind(document);
	vi.spyOn(document, 'createElement').mockImplementation((tag) => new Proxy(real(tag), {
		set(target, property, value) {
			order.push(property);
			target[property] = value;
			return true;
		},
		get(target, property) {
			if (property === 'setAttribute')
				return (name, value) => {
					order.push(name);
					target.setAttribute(name, value);
				};
			const value = target[property];
			return typeof value === 'function' ? value.bind(target) : value;
		},
	}));
	return order;
}

beforeEach(() => {
	scripts().loadedAssets = [];
	scripts().loadingAssets = {};
	styles().loadedAssets = [];
	styles().loadingAssets = {};
});

afterEach(() => {
	document.head.innerHTML = '';
	document.body.innerHTML = '';
	global.Prado.Element._pageNonce = '';
	vi.restoreAllMocks();
});

describe('Prado.AssetManagerClass.normalizeAsset', () => {
	it('wraps a url in an object', () => {
		expect(scripts().normalizeAsset('/a.js')).toEqual({ url: '/a.js', async: false, defer: false });
	});

	it('keeps an object with a url', () => {
		const asset = { url: ' /a.js ', defer: true, integrity: 'sha384-aaaa', media: 'print', timestamp: 'v' };
		expect(scripts().normalizeAsset(asset)).toEqual({ url: '/a.js', async: false, defer: true, integrity: 'sha384-aaaa', media: 'print', timestamp: 'v' });
	});

	it('keeps only the known attributes, and async and defer only when true', () => {
		const asset = JSON.parse('{"url":"/a.js","async":"false","defer":1,"onload":"x","innerHTML":"y","__proto__":{"polluted":true}}');
		expect(scripts().normalizeAsset(asset)).toEqual({ url: '/a.js', async: false, defer: false });
		expect({}.polluted).toBeUndefined();
	});

	it('refuses an entry whose integrity is no string, and a blank url', () => {
		expect(scripts().normalizeAsset({ url: '/a.js', integrity: {} })).toBeNull();
		expect(scripts().normalizeAsset({ url: '/a.js', integrity: '' })).toBeNull();
		expect(scripts().normalizeAsset({ url: ' ' })).toBeNull();
		expect(scripts().normalizeAsset({ url: '#top' })).toBeNull();
		expect(scripts().normalizeAsset('?x=1')).toBeNull();
	});

	it('gives null for an entry without a string url', () => {
		for (const entry of [null, undefined, 7, '', {}, { url: 7 }, { url: '' }, ['/a.js']])
			expect(scripts().normalizeAsset(entry)).toBeNull();
	});
});

describe('Prado.AssetManagerClass.isAssetLoaded', () => {
	it('finds a marked url', () => {
		scripts().markAssetAsLoaded('/js/a.js');
		expect(scripts().isAssetLoaded('/js/a.js')).toBe(true);
		expect(scripts().isAssetLoaded(`${origin()}/js/a.js`)).toBe(true);
		expect(scripts().isAssetLoaded('/js/b.js')).toBe(false);
	});

	it('treats another query as another asset without a timestamp name', () => {
		scripts().markAssetAsLoaded('/js/a.js?nc=100');
		expect(scripts().isAssetLoaded('/js/a.js?nc=200')).toBe(false);
		expect(scripts().isAssetLoaded('/js/a.js')).toBe(false);
	});

	it('ignores the timestamp parameter that is named', () => {
		scripts().markAssetAsLoaded('/js/a.js?nc=100');
		scripts().markAssetAsLoaded('/js/b.js?v=1&nc=100');
		expect(scripts().isAssetLoaded('/js/a.js?nc=200', 'nc')).toBe(true);
		expect(scripts().isAssetLoaded('/js/a.js', 'nc')).toBe(true);
		expect(scripts().isAssetLoaded('/js/b.js?v=1&nc=300', 'nc')).toBe(true);
		expect(scripts().isAssetLoaded('/js/b.js?v=2&nc=100', 'nc')).toBe(false);
		expect(scripts().isAssetLoaded('/js/c.js?nc=100', 'nc')).toBe(false);
		expect(scripts().isAssetLoaded('/js/a.js?nc=200', 'other')).toBe(false);
	});
});

describe('Prado.ScriptManager.createAssetElement', () => {
	it('creates a script without attributes for a url', () => {
		const script = scripts().createAssetElement('/a.js');
		expect(script.getAttribute('src')).toBe('/a.js');
		expect(script.hasAttribute('integrity')).toBe(false);
		expect(script.hasAttribute('crossorigin')).toBe(false);
		expect(script.hasAttribute('defer')).toBe(false);
	});

	it('sets the integrity, crossorigin, async, and defer of the attributes', () => {
		const script = scripts().createAssetElement('https://cdn.example.com/a.js', { integrity: 'sha384-aaaa', async: true, defer: true });
		expect(script.getAttribute('integrity')).toBe('sha384-aaaa');
		expect(script.getAttribute('crossorigin')).toBe('anonymous');
		expect(script.async).toBe(true);
		expect(script.defer).toBe(true);
	});

	it('sets the integrity and the nonce before the url', () => {
		const order = recordElementWrites();
		global.Prado.Element._pageNonce = 'page-nonce';
		scripts().createAssetElement('https://cdn.example.com/a.js', { integrity: 'sha384-aaaa' });
		expect(order.indexOf('integrity')).toBeGreaterThan(-1);
		expect(order.indexOf('crossorigin')).toBeGreaterThan(-1);
		expect(order.indexOf('src')).toBeGreaterThan(-1);
		expect(order.indexOf('crossorigin')).toBeLessThan(order.indexOf('src'));
		expect(order.indexOf('integrity')).toBeLessThan(order.indexOf('src'));
		expect(order.indexOf('nonce')).toBeLessThan(order.indexOf('src'));
	});

	it('ignores an integrity that is no string', () => {
		const script = scripts().createAssetElement('/a.js', { integrity: true });
		expect(script.hasAttribute('integrity')).toBe(false);
	});
});

describe('Prado.StyleSheetManager.createAssetElement', () => {
	it('creates a link for all media', () => {
		const link = styles().createAssetElement('/a.css');
		expect(link.rel).toBe('stylesheet');
		expect(link.getAttribute('href')).toBe('/a.css');
		expect(link.hasAttribute('media')).toBe(false);
	});

	it('sets the media and the integrity of the attributes', () => {
		const link = styles().createAssetElement('https://cdn.example.com/a.css', { media: 'print', integrity: 'sha384-bbbb' });
		expect(link.media).toBe('print');
		expect(link.getAttribute('integrity')).toBe('sha384-bbbb');
		expect(link.getAttribute('crossorigin')).toBe('anonymous');
	});

	it('sets the integrity before the url', () => {
		const order = recordElementWrites();
		styles().createAssetElement('https://cdn.example.com/a.css', { integrity: 'sha384-bbbb' });
		expect(order.indexOf('integrity')).toBeGreaterThan(-1);
		expect(order.indexOf('href')).toBeGreaterThan(-1);
		expect(order.indexOf('integrity')).toBeLessThan(order.indexOf('href'));
	});
});

describe('Prado.AssetManagerClass.ensureAssetIsLoaded', () => {
	it('adds the element of an object entry once', () => {
		expect(scripts().ensureAssetIsLoaded({ url: 'https://cdn.example.com/a.js', integrity: 'sha384-aaaa' })).toBe(false);
		expect(scripts().ensureAssetIsLoaded({ url: 'https://cdn.example.com/a.js', integrity: 'sha384-aaaa' })).toBe(false);
		const elements = added('script');
		expect(elements).toHaveLength(1);
		expect(elements[0].getAttribute('integrity')).toBe('sha384-aaaa');
		elements[0].onload(new Event('load'));
		expect(scripts().ensureAssetIsLoaded('https://cdn.example.com/a.js')).toBe(true);
		expect(added('script')).toHaveLength(1);
	});

	it('makes a second caller wait for a script that is loading', () => {
		const first = vi.fn();
		const second = vi.fn();
		scripts().ensureAssetIsLoaded('/js/lib.js', first);
		expect(scripts().isAssetLoaded('/js/lib.js')).toBe(false);
		expect(scripts().ensureAssetIsLoaded({ url: '/js/lib.js?v=2', timestamp: 'v' }, second)).toBe(false);
		expect(added('script')).toHaveLength(1);
		expect(second).not.toHaveBeenCalled();
		added('script')[0].onload(new Event('load'));
		expect(first).toHaveBeenCalledTimes(1);
		expect(second).toHaveBeenCalledTimes(1);
		expect(scripts().isAssetLoaded('/js/lib.js')).toBe(true);
		expect(scripts().loadingAssets).toEqual({});
	});

	it('requests a script again after it failed to load', () => {
		vi.spyOn(console, 'error').mockImplementation(() => {});
		scripts().ensureAssetIsLoaded('/js/gone.js', vi.fn());
		added('script')[0].onerror(new Event('error'));
		expect(scripts().isAssetLoaded('/js/gone.js')).toBe(false);
		expect(scripts().ensureAssetIsLoaded('/js/gone.js', vi.fn())).toBe(false);
		expect(added('script')).toHaveLength(2);
	});

	it('marks a stylesheet as loaded when its element is added', () => {
		expect(styles().ensureAssetIsLoaded('/css/a.css')).toBe(false);
		expect(styles().ensureAssetIsLoaded('/css/a.css')).toBe(true);
		expect(added('link')).toHaveLength(1);
	});

	it('compares two spellings of one url as equal', () => {
		scripts().markAssetAsLoaded('https://cdn.example.com/lib/a.js');
		expect(scripts().ensureAssetIsLoaded('https://CDN.Example.com:443/lib/a.js')).toBe(true);
		expect(scripts().ensureAssetIsLoaded('https://cdn.example.com/lib/x/../a.js')).toBe(true);
		expect(added('script')).toHaveLength(0);
	});

	it('skips an entry without a url', () => {
		expect(scripts().ensureAssetIsLoaded({ integrity: 'sha384-aaaa' })).toBe(true);
		expect(added('script')).toHaveLength(0);
	});

	it('does not load a script again for a new timestamp', () => {
		scripts().markAssetAsLoaded('/js/a.js?nc=100');
		expect(scripts().ensureAssetIsLoaded({ url: '/js/a.js?nc=200', timestamp: 'nc' })).toBe(true);
		expect(added('script')).toHaveLength(0);
	});

	it('continues after an asset that fails to load', () => {
		const error = vi.spyOn(console, 'error').mockImplementation(() => {});
		const callback = vi.fn();
		scripts().ensureAssetIsLoaded({ url: 'https://cdn.example.com/bad.js', integrity: 'sha384-aaaa' }, callback);
		const script = added('script')[0];
		script.onerror(new Event('error'));
		script.onerror(new Event('error'));
		expect(callback).toHaveBeenCalledTimes(1);
		expect(callback.mock.calls[0][2]).toBe(false);
		expect(error).toHaveBeenCalledTimes(1);
	});
});

describe('Prado.CallbackRequest.loadScripts', () => {
	it('loads the entries in list order, each after the one before it', () => {
		const done = vi.fn();
		const req = request(['/js/one.js', { url: 'https://cdn.example.com/two.js', integrity: 'sha384-aaaa', defer: true }, '/js/three.js']);
		req.loadScripts(done);
		expect(added('script').map((s) => s.getAttribute('src'))).toEqual([`${origin()}/js/one.js`]);
		added('script')[0].onload();
		expect(added('script')).toHaveLength(2);
		expect(added('script')[1].getAttribute('integrity')).toBe('sha384-aaaa');
		expect(done).not.toHaveBeenCalled();
		added('script')[1].onload();
		added('script')[2].onload();
		expect(done).toHaveBeenCalledTimes(1);
	});

	it('does not wait for a script with async', () => {
		const done = vi.fn();
		const req = request([{ url: '/js/async.js', async: true }, '/js/next.js']);
		req.loadScripts(done);
		expect(added('script')).toHaveLength(2);
		expect(done).not.toHaveBeenCalled();
		added('script')[1].onload();
		expect(done).toHaveBeenCalledTimes(1);
	});

	it('skips the loaded scripts and the scripts with a new timestamp', () => {
		scripts().markAssetAsLoaded('/js/one.js');
		scripts().markAssetAsLoaded('/js/two.js?nc=100');
		const done = vi.fn();
		request(['/js/one.js', { url: '/js/two.js?nc=200', timestamp: 'nc' }, { url: 7 }]).loadScripts(done);
		expect(added('script')).toHaveLength(0);
		expect(done).toHaveBeenCalledTimes(1);
	});

	it('loads the scripts after one that fails', () => {
		vi.spyOn(console, 'error').mockImplementation(() => {});
		const done = vi.fn();
		request(['/js/bad.js', '/js/good.js']).loadScripts(done);
		added('script')[0].onerror(new Event('error'));
		expect(added('script')).toHaveLength(2);
		added('script')[1].onload();
		expect(done).toHaveBeenCalledTimes(1);
	});

	it('makes a second callback wait for the script the first one is loading', () => {
		const first = vi.fn();
		const second = vi.fn();
		request(['/js/lib.js']).loadScripts(first);
		request(['/js/lib.js']).loadScripts(second);
		expect(added('script')).toHaveLength(1);
		expect(second).not.toHaveBeenCalled();
		added('script')[0].onload();
		expect(first).toHaveBeenCalledTimes(1);
		expect(second).toHaveBeenCalledTimes(1);
	});

	it('loads a long list of async scripts without recursion', () => {
		const done = vi.fn();
		const list = Array.from({ length: 20000 }, () => ({ url: '/js/same.js', async: true }));
		request(list).loadScripts(done);
		expect(added('script')).toHaveLength(1);
		expect(done).toHaveBeenCalledTimes(1);
	});

	it('does not treat an async value other than true as async', () => {
		const done = vi.fn();
		request([{ url: '/js/a.js', async: 'false' }, '/js/b.js']).loadScripts(done);
		expect(added('script')).toHaveLength(1);
	});
});

describe('Prado.CallbackRequest.loadStyleSheetsAsync', () => {
	it('adds a link for each entry with its attributes', () => {
		request(undefined, ['/css/a.css', { url: '/css/print.css', media: 'print' }, { url: 'https://cdn.example.com/a.css', integrity: 'sha384-bbbb' }]).loadStyleSheetsAsync();
		const links = added('link');
		expect(links).toHaveLength(3);
		expect(links[0].hasAttribute('media')).toBe(false);
		expect(links[1].media).toBe('print');
		expect(links[2].getAttribute('integrity')).toBe('sha384-bbbb');
	});

	it('adds a stylesheet once', () => {
		request(undefined, ['/css/a.css']).loadStyleSheetsAsync();
		request(undefined, [{ url: '/css/a.css', media: 'print' }]).loadStyleSheetsAsync();
		expect(added('link')).toHaveLength(1);
	});
});

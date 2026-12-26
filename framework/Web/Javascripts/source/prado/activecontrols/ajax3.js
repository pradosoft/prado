/*! PRADO Ajax javascript file | github.com/pradosoft/prado */

Prado.CallbackRequestManager =
{
	/**
	 * Callback request target POST field name.
	 */
	FIELD_CALLBACK_TARGET : 'PRADO_CALLBACK_TARGET',
	/**
	 * Callback request parameter POST field name.
	 */
	FIELD_CALLBACK_PARAMETER : 'PRADO_CALLBACK_PARAMETER',
	/**
	 * Callback request page state field name,
	 */
	FIELD_CALLBACK_PAGESTATE : 'PRADO_PAGESTATE',
	/**
	 * Response redirect header name.
	 */
	REDIRECT_HEADER : 'X-PRADO-REDIRECT',
	/**
	 * Response data header name.
	 */
	DATA_HEADER : 'X-PRADO-DATA',
	/**
	 * Response javascript execution statement header name.
	 */
	ACTION_HEADER : 'X-PRADO-ACTIONS',
	/**
	 * Response errors/exceptions header name.
	 */
	ERROR_HEADER : 'X-PRADO-ERROR',
	/**
	 * Response debug header name.
	 */
	DEBUG_HEADER : 'X-PRADO-DEBUG',
	/**
	 * Page state header name.
	 */
	PAGESTATE_HEADER : 'X-PRADO-PAGESTATE',
	/**
	 * Hidden field holding the CSRF token, and the response part holding a fresh one.
	 */
	FIELD_CSRF_TOKEN : 'PRADO_CSRF_TOKEN',
	CSRFTOKEN_HEADER : 'X-PRADO-CSRF-TOKEN',
	/**
	 * Script list header name.
	 */
	SCRIPTLIST_HEADER : 'X-PRADO-SCRIPTLIST',
	/**
	 * Stylesheet code header name.
	 */
	STYLESHEET_HEADER : 'X-PRADO-STYLESHEET',
	/**
	 * Stylesheet list header name.
	 */
	STYLESHEETLIST_HEADER : 'X-PRADO-STYLESHEETLIST',
	/**
	 * Hidden field list header name.
	 */
	HIDDENFIELDLIST_HEADER : 'X-PRADO-HIDDENFIELDLIST',
	/**
	 * Response part present when the actions run inside a view transition.
	 * @since 4.4.0
	 */
	VIEWTRANSITION_HEADER : 'X-PRADO-VIEWTRANSITION',
	/**
	 * Log debug informations when a callback fails, default true
	 */
	LOG_ERROR : true,
	/**
	 * Log debug informations when a callback succedes, default false
	 */
	LOG_SUCCESS : false,

	/**
	 * Formats the exception message for display in console.
	 */
	logFormatException(log, e) {
		log.info(`${e.type} with message "${e.message}" in ${e.file}(${e.line})`);
		log.info("Stack trace:");
		const trace = e.trace;
		let args;
		for(let i = 0; i<trace.length; i++)
		{
			const msg = `#${i} ${trace[i].file}(${trace[i].line})`;
			if(i == 0)
			{
				if(typeof log.group === "function")
					log.group(msg);
				else
					log.info(msg);
			} else {
				if(typeof log.groupCollapsed === "function")
					log.groupCollapsed(msg);
				else
					log.info(msg);
			}

			if(trace[i]["args"] === undefined) {
				args = "";
			} else {
				args = trace[i]["args"].join(", ");
			}
			log.info(`${trace[i]["class"]}->${trace[i]["function"]}(${args})`);

			if(typeof log.groupEnd === "function")
				log.groupEnd();
		}
		log.info(`${e.version} ${e.time}`);
	},

	/**
	 * Formats the debug message for display in console.
	 */
	logDebug(log, blocks) {
		const groupFunc = blocks.length < 10 ? 'group': 'groupCollapsed';
		if(typeof log[groupFunc] === "function")
			log[groupFunc](`Callback logs (${blocks.length} entries)`);

		for(let i = 0; i<blocks.length; i++)
		{
			log[blocks[i][0]](`[${blocks[i][1]}] [${blocks[i][2]}] ${blocks[i][3]}`);
		}

		if(typeof log.groupEnd === "function")
			log.groupEnd();
	},

	/*! jQuery Ajax Queue - v0.1.2pre - 2013-03-19
	* https://github.com/gnarf37/jquery-ajaxQueue
	* Copyright (c) 2013 Corey Frang; Licensed MIT
	* Slightly adapted for use within prado by Fabio Bas <ctrlaltca@gmail.com>
	*/

	// jQuery on an empty object, we are going to use this as our Queue
	ajaxQueue : jQuery({}),

	/**
	 * Send gates: functions called with each queued CallbackRequest before its inputs are
	 * serialized. A gate returns null to let the request go, or a Promise that holds the
	 * request, and the requests queued after it, until the Promise settles.
	 * @since 4.4.0
	 */
	sendGates : [],

	/**
	 * Adds a send gate.
	 * @param {function} gate called with the CallbackRequest; returns null or a Promise
	 * @since 4.4.0
	 */
	addSendGate(gate) {
		if (!this.sendGates.includes(gate))
			this.sendGates.push(gate);
	},

	/**
	 * Removes a send gate.
	 * @param {function} gate the gate added with addSendGate()
	 * @since 4.4.0
	 */
	removeSendGate(gate) {
		const index = this.sendGates.indexOf(gate);
		if (index > -1)
			this.sendGates.splice(index, 1);
	},

	/**
	 * Calls each send gate for a request.
	 * @param {object} request the CallbackRequest
	 * @return {Promise[]} the Promises that hold the request; empty when none do
	 * @since 4.4.0
	 */
	collectSendGates(request) {
		const holds = [];
		for (const gate of this.sendGates.slice()) {
			const hold = gate(request);
			if (hold && typeof hold.then === 'function')
				holds.push(hold);
		}
		return holds;
	},

	ajax(ajaxOpts) {
        let jqXHR;
        let aborted = false;
        const dfd = jQuery.Deferred();
        const promise = dfd.promise();

        // run the actual query
        function doRequest( next ) {
			const send = () => {
				if (aborted) {
					next();
					return;
				}
				// Add request data just before send to have it actual
				ajaxOpts.data = ajaxOpts.context.getParameters();
				jqXHR = jQuery.ajax( ajaxOpts );
				jqXHR.done( dfd.resolve )
					.fail( dfd.reject )
					.then( next, next );
			};
			// A gate that holds the request delays the send; with no hold the send is synchronous.
			const holds = Prado.CallbackRequestManager.collectSendGates(ajaxOpts.context);
			if (holds.length === 0)
				send();
			else
				Promise.all(holds).then(send, send);
		}

        // queue our ajax request
        Prado.CallbackRequestManager.ajaxQueue.queue( doRequest );

        // add the abort method
        promise.abort = statusText => {

			// proxy abort to the jqXHR if it is active
			if ( jqXHR ) {
				return jqXHR.abort( statusText );
			}
			aborted = true;

			// if there wasn't already a jqXHR we need to remove from queue
			const queue = Prado.CallbackRequestManager.ajaxQueue.queue(), index = jQuery.inArray( doRequest, queue );

			if ( index > -1 ) {
				queue.splice( index, 1 );
			}

			// and then reject the deferred
			dfd.rejectWith( ajaxOpts.context || ajaxOpts, [ promise, statusText, "" ] );
			return promise;
		};

        return promise;
    }
};

/**
 * Serialize every `<input>`, `<select>` and `<textarea>` on the page into
 * an application/x-www-form-urlencoded string. Matches the legacy behavior
 * of `jQuery('input, select, textarea').serialize()` which ignored form
 * boundaries and skipped:
 *   - disabled controls, including those in a disabled `<fieldset>`
 *   - elements without a `name`
 *   - file inputs
 *   - submit/button/image/reset inputs
 *   - unchecked checkboxes and radios
 *   - disabled options and the options of a disabled `<optgroup>`
 * Line breaks in a value are sent as CRLF, as a form submission sends them.
 * @since 4.4.0
 */
Prado.CallbackRequest_serializePageInputs = function() {
	const out = [];
	const enc = (s) => encodeURIComponent(String(s).replace(/\r?\n/g, '\r\n')).replace(/%20/g, '+');
	const skipTypes = new Set(['file', 'submit', 'reset', 'button', 'image']);
	const fields = document.querySelectorAll('input, select, textarea');
	for (const el of fields) {
		if (!el.name || el.matches(':disabled')) continue;
		const tag = el.tagName.toLowerCase();
		if (tag === 'input') {
			const t = (el.type || 'text').toLowerCase();
			if (skipTypes.has(t)) continue;
			if ((t === 'checkbox' || t === 'radio') && !el.checked) continue;
			out.push(`${enc(el.name)}=${enc(el.value)}`);
		} else if (tag === 'select') {
			for (const opt of el.options) {
				if (opt.selected && !opt.matches(':disabled')) out.push(`${enc(el.name)}=${enc(opt.value)}`);
			}
		} else { // textarea
			out.push(`${enc(el.name)}=${enc(el.value)}`);
		}
	}
	return out.join('&');
};

Prado.CallbackRequest = Prado.Class(Prado.PostBack,
{

	options : {},
	data    : '',

	initialize(id, options) {
		this.options = {
			RequestTimeOut : 30000, // 30 second timeout.
			EnablePageStateUpdate : true,
			CausesValidation : true,
			ValidationGroup : null,
			PostInputs : true,
			RetryLimit : 1,

			type: "POST",
			context:  this,
			success:  this.successHandler,
			error:    this.errorHandler,
			complete: this.completeHandler
		};

		Object.assign(this.options, options || {});

		if(this.options.onUninitialized)
			this.options.onUninitialized(this,null);
	},

	/**
	 * Sets the request options
	 * @return {Array} request options.
	 */
	setOptions(options) {
		Object.assign(this.options, options || {});
	},

	/**
	 * Gets the form of the callback: the form owner of the target element, or the
	 * form that holds PRADO_PAGESTATE. A `<form method="dialog">` never submits to
	 * the server, so its controls call back through the page form.
	 * @return {?HTMLFormElement} the form of the callback
	 */
	getForm() {
		const el = document.getElementById(this.options.ID);
		const owned = el && (el.form || el.closest('form'));
		if (owned && (owned.getAttribute('method') || '').toLowerCase() !== 'dialog') return owned;
		const ps = document.getElementById('PRADO_PAGESTATE');
		return ps ? ps.form : null;
	},

	/**
	 * Gets the url from the forms that contains the PRADO_PAGESTATE
	 * @return {String} callback url.
	 */
	getCallbackUrl() {
		return this.getForm().action;
	},

	/**
	 * Sets the request parameter
	 * @param {Object} parameter value
	 */
	setCallbackParameter(value) {
		this.options['CallbackParameter'] = value;
	},

	/**
	 * @return {Object} request paramater value.
	 */
	getCallbackParameter() {
		return JSON.stringify(this.options['CallbackParameter']);
	},

	/**
	 * Sets the callback request timeout.
	 * @param {integer} timeout in  milliseconds
	 */
	setRequestTimeOut(timeout) {
		this.options['RequestTimeOut'] = timeout;
	},

	/**
	 * @return {integer} request timeout in milliseconds
	 */
	getRequestTimeOut() {
		return this.options['RequestTimeOut'];
	},

	/**
	 * Set true to enable validation on callback dispatch.
	 * @param {boolean} true to validate
	 */
	setCausesValidation(validate) {
		this.options['CausesValidation'] = validate;
	},

	/**
	 * @return {boolean} validate on request dispatch
	 */
	getCausesValidation() {
		return this.options['CausesValidation'];
	},

	/**
	 * Sets the validation group to validate during request dispatch.
	 * @param {string} validation group name
	 */
	setValidationGroup(group) {
		this.options['ValidationGroup'] = group;
	},

	/**
	 * @return {string} validation group name.
	 */
	getValidationGroup() {
		return this.options['ValidationGroup'];
	},

	/**
	 * Sets the number of retries before an ajax callback is considered failed
	 * @param {integer}
	 */
	setRetryLimit(limit) {
		this.options['RetryLimit'] = limit;
	},

	/**
	 * @return {integer} number of retries before an ajax callback is considered failed
	 */
	getRetryLimit() {
		return this.options['RetryLimit'];
	},

	dispatch() {
		//trigger tinyMCE to save data.
		if(typeof tinyMCE != "undefined")
			tinyMCE.triggerSave();

		if(this.options['CausesValidation'] && typeof(Prado.Validation) != "undefined")
		{
			if(!Prado.Validation.validate(this.getForm().id, this.options['ValidationGroup'], this))
				return false;
		}

		if(this.options.onPreDispatch)
			this.options.onPreDispatch(this,null);

		// prepare callback paramters
		this.options.url = this.getCallbackUrl();
		this.options.timeout = this.getRequestTimeOut();

		// jQuery don't have all these states.. simulate them to avoid breaking old scripts
		if (this.options.onLoading)
			this.options.onLoading(this,null);
		if (this.options.onLoaded)
			this.options.onLoaded(this,null);
		if (this.options.onInteractive)
			this.options.onInteractive(this,null);

		// a morphed update keeps what the user types after this point
		this.focusSnapshot = Prado.Element.getFocusSnapshot();
		this.actionsApplied = null;
		this.request = Prado.CallbackRequestManager.ajax(this.options);
	},

	abort() {
		if(this.request != "undefined")
			this.request.abort();
	},

	/**
	 * Collects the form inputs, encode the parameters, and sets the callback
	 * target id. The resulting string is the request content body.
	 * @return string request body content containing post data.
	 */
	getParameters() {
		const data = {};

		if(typeof(this.options.CallbackParameter) != "undefined")
			data[Prado.CallbackRequestManager.FIELD_CALLBACK_PARAMETER] = this.getCallbackParameter();
		if(this.options.EventTarget)
			data[Prado.CallbackRequestManager.FIELD_CALLBACK_TARGET] = this.options.EventTarget;

		if(this.options.PostInputs != false)
		{
			// Serialize every form-bearing input on the page (matches the legacy
			// behavior of jQuery('input, select, textarea').serialize() which
			// ignored form boundaries) plus the extra `data` object.
			return `${Prado.CallbackRequest_serializePageInputs()}&${new URLSearchParams(data).toString()}`;
		} else {
			const pagestate = document.getElementById(Prado.CallbackRequestManager.FIELD_CALLBACK_PAGESTATE);
			if(pagestate)
				data[Prado.CallbackRequestManager.FIELD_CALLBACK_PAGESTATE] = pagestate.value;
			return new URLSearchParams(data).toString();
		}
	},

	/**
	 * Extract content from a text by its boundary id.
	 * Boundaries have this form:
	 * <pre>
	 * &lt;!--123456--&gt;Democontent&lt;!--//123456--&gt;
	 * </pre>
	 * @function {string} ?
	 * @param {string} boundary - Boundary id
	 * @returns Content from given boundaries
	 */
	extractContent(boundary) {
		const tagStart = `<!--${boundary}-->`;
		const tagEnd = `<!--//${boundary}-->`;
		let start = this.data.indexOf(tagStart);
		if(start > -1)
		{
			start += tagStart.length;
			const end = this.data.indexOf(tagEnd,start);
			if(end > -1)
				return this.data.substring(start,end);
		}
		return null;
	},

	getLogger() {
		if(typeof Logger != "undefined")
			return Logger;

		// use the browser console if no Logger is available
		if(typeof console != "undefined")
			return console;

		return null;
	},

	errorHandler(request, textStatus) {
		let log;
		this.data = request.responseText;

		if(Prado.CallbackRequestManager.LOG_ERROR && (log = this.getLogger()))
		{
			log.error("PRADO Ajax callback error:", request.status, `(${request.statusText})`);
			if(request.status==500)
			{
				/**
				 * Server returns 500 exception. Just log it.
				 */
				let errorData = this.extractContent(Prado.CallbackRequestManager.ERROR_HEADER);
				if (typeof(errorData) == "string" && errorData.length > 0)
				{
					errorData = JSON.parse(errorData);
					if(typeof(errorData) == "object")
						Prado.CallbackRequestManager.logFormatException(log, errorData);
				}
			}
		}

		if (textStatus == 'timeout') {
			if (--this.options.RetryLimit) {
				//try again
				this.dispatch();
				return;
			}
		}

		if (this.options.onFailure)
			this.options.onFailure(this,textStatus);
	},

	/**
	 * Callback OnComplete event. While a view transition holds the actions of the
	 * response, onComplete waits until they ran, so it sees the updated page.
	 */
	completeHandler(request, textStatus) {
//"success", "notmodified", "error", "timeout", "abort", or "parsererror"
		if (!this.options.onComplete)
			return;
		if (this.actionsApplied)
			this.actionsApplied.then(() => this.options.onComplete(this,textStatus));
		else
			this.options.onComplete(this,textStatus);
	},

	/**
	 * Uncaught exceptions during callback response.
	 */
	exceptionHandler(e) {
		let log;
		if(Prado.CallbackRequestManager.LOG_ERROR && (log = this.getLogger()))
		{
			log.error("Uncaught Callback Client Exception:", e.message);
			log.info('Stack:', e.stack);
		}

		if (this.options.onException)
			this.options.onException(this,e);
	},

	/**
	 * Callback OnSuccess event,logs reponse and data to console.
	 * Dispatches `prado:callbackRedirect` on document before a server redirect, and
	 * `prado:callbackUpdated` after the response actions run.
	 */
	successHandler(data, textStatus, request) {
		let log;
		this.data = data;

		if(Prado.CallbackRequestManager.LOG_SUCCESS && (log = this.getLogger()))
		{
			log.info(`HTTP ${request.status} with response : \n`);

			const tagStart = '<!--';
			const tagEnd = '<!--//';
			let start = request.responseText.indexOf(tagStart);
			while(start > -1)
			{
				const end = request.responseText.indexOf(tagEnd,start);
				if(end > -1)
					log.info(`${request.responseText.substring(start,end)}\n`);
				start = request.responseText.indexOf(tagStart,end+6);
			}
		}

		if (this.options.onSuccess)
		{
			let customData=this.extractContent(Prado.CallbackRequestManager.DATA_HEADER);
			if (typeof(customData) == "string" && customData.length > 0)
				customData = JSON.parse(customData);

			this.options.onSuccess(this,customData);
		}

		const redirectUrl = this.extractContent(Prado.CallbackRequestManager.REDIRECT_HEADER);
		if (redirectUrl)
		{
			// a server redirect is a leave the page asked for; TUnsavedChangesGuard lets it pass
			document.dispatchEvent(new CustomEvent('prado:callbackRedirect', { detail: { url: redirectUrl } }));
			document.location.href = redirectUrl;
		}

		this.outputDebug();

		try {
			this.updatePageState();
			this.updateCsrfToken();
			this.checkHiddenFields();
			const obj = this;
			const transition = this.getIsViewTransition();
			this.loadAssets(() => {
				const apply = () => {
					try {
						obj.dispatchActions();
					} catch (e) {
						obj.exceptionHandler(e);
					}
					// the response's DOM updates have run; TUnsavedChangesGuard re-checks its fields
					document.dispatchEvent(new CustomEvent('prado:callbackUpdated', { detail: { request: obj } }));
				};
				if (transition)
					obj.applyInViewTransition(apply);
				else
					apply();
			}
			);

		} catch (e) {
			this.exceptionHandler(e);
		}
	},

	/**
	 * Returns whether the actions of the response run inside a view transition: the
	 * response carries the {@link Prado.CallbackRequestManager.VIEWTRANSITION_HEADER}
	 * part, and {@link Prado.Element.canViewTransition} is true.
	 * @return {boolean} whether the response animates its update
	 * @since 4.4.0
	 */
	getIsViewTransition() {
		return this.extractContent(Prado.CallbackRequestManager.VIEWTRANSITION_HEADER) !== null
			&& Prado.Element.canViewTransition();
	},

	/**
	 * Runs the actions of the response inside a view transition. Until they ran, a
	 * send gate holds the next callback request, so it posts the updated inputs, and
	 * {@link Prado.CallbackRequest.completeHandler} holds onComplete.
	 * An error in `apply` surfaces through {@link Prado.CallbackRequest.exceptionHandler}.
	 * @param {function} apply - Runs the actions
	 * @since 4.4.0
	 */
	applyInViewTransition(apply) {
		let release;
		const applied = new Promise((resolve) => { release = resolve; });
		const gate = () => applied;
		Prado.CallbackRequestManager.addSendGate(gate);
		this.actionsApplied = applied;
		const done = () => {
			Prado.CallbackRequestManager.removeSendGate(gate);
			if (this.actionsApplied === applied)
				this.actionsApplied = null;
			release();
		};
		Prado.Element.viewTransition(apply).then(done, (e) => {
			this.exceptionHandler(e);
			done();
		});
	},

	/**
	 * Updates the page state. It will update only if EnablePageStateUpdate is true.
	 */
	updatePageState() {
		let log;
		const pagestate = document.getElementById(Prado.CallbackRequestManager.FIELD_CALLBACK_PAGESTATE);
		const enabled = this.options.EnablePageStateUpdate;
		const aborted = false; //typeof(self.currentRequest) == 'undefined' || self.currentRequest == null;
		if(enabled && !aborted && pagestate)
		{
			const data = this.extractContent(Prado.CallbackRequestManager.PAGESTATE_HEADER);
			if(typeof(data) == "string" && data.length > 0)
				pagestate.value = data;
			else
			{
				if(Prado.CallbackRequestManager.LOG_ERROR && (log = this.getLogger()))
					log.warn(`Missing page state:${data}`);
				//Logger.warn('## bad state: setting current request to null');
				//self.endCurrentRequest();
				//self.tryNextRequest();
				return false;
			}
		}
		//self.endCurrentRequest();
		//Logger.warn('## state updated: setting current request to null');
		//self.tryNextRequest();
		return true;
	},

	/**
	 * Replaces the CSRF token field with the token of the response, so a secret
	 * replaced during the callback, by a login or logout, is the one the next
	 * request sends. A page without the field, or a response without the token,
	 * is left alone.
	 * @return {boolean} whether the field was updated
	 */
	updateCsrfToken() {
		const field = document.getElementById(Prado.CallbackRequestManager.FIELD_CSRF_TOKEN);
		const data = this.extractContent(Prado.CallbackRequestManager.CSRFTOKEN_HEADER);
		if (field && typeof(data) == "string" && data.length > 0)
		{
			field.value = data;
			return true;
		}
		return false;
	},

	checkHiddenField(name, value) {
		if (!document.getElementById(name))
		{
			const field = document.createElement('input');
			field.setAttribute('type','hidden');
			field.id = name;
			field.name = name;
			field.value = value;
			document.body.appendChild(field);
		}
	},

	checkHiddenFields() {
		let log, json;
		const data = this.extractContent(Prado.CallbackRequestManager.HIDDENFIELDLIST_HEADER);
		if (typeof(data) == "string" && data.length > 0)
		{
			json = JSON.parse(data);
			if(typeof(json) != "object")
			{
				if(Prado.CallbackRequestManager.LOG_ERROR && (log = this.getLogger()))
					log.warn(`Invalid hidden field list:${data}`);
			} else {
				for(const key in json)
					this.checkHiddenField(key,json[key]);
			}
		}
	},

	/*
	 * Checks which assets are used by the response and ensures they're loaded
	 */
	loadAssets(callback) {
		/*

		  ! This is the callback-based loader for stylesheets, which loads them one-by-one, and
		  ! waits for all of them to be loaded before loading scripts and processing the rest of
		  ! the callback.
		  !
		  ! That however is not neccessary, as stylesheets can be loaded asynchronously too.
		  !
		  ! I leave this code here for the case that this turns out to be a compatibility issue
		  ! (for ex. I can imagine some scripts trying to access stylesheet properties and such)
		  ! so if need can be reactivated. If you do so, comment out the async stylesheet loader below!

		var obj = this;
		this.loadStyleSheets(request,transport, function() {
			obj.loadScripts(request,transport,callback);
		});

		*/

		this.loadStyleSheetsCode();

		this.loadStyleSheetsAsync();

		this.loadScripts(callback);
	},

	/*
	 * Checks which scripts are used by the response and ensures they're loaded.
	 * An entry of the list is a URL, or an object with the url and the attributes of
	 * the script: integrity, async, defer, and timestamp.
	 */
	loadScripts(callback) {
		let log, json;
		const data = this.extractContent(Prado.CallbackRequestManager.SCRIPTLIST_HEADER);
		if (!this.ScriptsToLoad) this.ScriptsToLoad = new Array();
		this.ScriptLoadFinishedCallback = callback;
		if (typeof(data) == "string" && data.length > 0)
		{
			json = JSON.parse(data);
			if(typeof(json) != "object")
			{
				if(Prado.CallbackRequestManager.LOG_ERROR && (log = this.getLogger()))
					log.warn(`Invalid script list:${data}`);
			} else {
				for(const key in json)
					if (/^\d+$/.test(key))
					{
						const asset = Prado.ScriptManager.normalizeAsset(json[key]);
						if (asset && !Prado.ScriptManager.isAssetLoaded(asset.url, asset.timestamp))
							this.ScriptsToLoad.push(asset);
					}
			}
		}
		this.loadNextScript();
	},

	/*
	 * Loads the scripts in list order, each after the one before it has loaded or
	 * failed. A script with async does not hold back the next one.
	 */
	loadNextScript() {
		while (this.ScriptsToLoad && this.ScriptsToLoad.length > 0)
		{
			const asset = this.ScriptsToLoad.shift();
			if (asset && asset.async === true)
				Prado.ScriptManager.ensureAssetIsLoaded(asset);
			else if (!Prado.ScriptManager.ensureAssetIsLoaded(asset, () => this.loadNextScript()))
				return;
		}
		if (this.ScriptLoadFinishedCallback)
		{
			const cb = this.ScriptLoadFinishedCallback;
			this.ScriptLoadFinishedCallback = null;
			cb();
		}
	},

	loadStyleSheetsCode() {
		let log, json;
		const data = this.extractContent(Prado.CallbackRequestManager.STYLESHEET_HEADER);
		if (typeof(data) == "string" && data.length > 0)
		{
			json = JSON.parse(data);
			if(typeof(json) != "object")
			{
				if(Prado.CallbackRequestManager.LOG_ERROR && (log = this.getLogger()))
					log.warn(`Invalid stylesheet list:${data}`);
			} else {
				for(const key in json)
					if (/^\d+$/.test(key))
						Prado.StyleSheetManager.createStyleSheetCode(json[key],null);
			}
		}
	},

	loadStyleSheetsAsync() {
		let log, json;
		const data = this.extractContent(Prado.CallbackRequestManager.STYLESHEETLIST_HEADER);
		if (typeof(data) == "string" && data.length > 0)
		{
			json = JSON.parse(data);
			if(typeof(json) != "object")
			{
				if(Prado.CallbackRequestManager.LOG_ERROR && (log = this.getLogger()))
					log.warn(`Invalid stylesheet list:${data}`);
			} else {
				for(const key in json)
					if (/^\d+$/.test(key))
						Prado.StyleSheetManager.ensureAssetIsLoaded(json[key],null);
			}
		}
	},

	loadStyleSheets(callback) {
		let log, json;
		const data = this.extractContent(Prado.CallbackRequestManager.STYLESHEETLIST_HEADER);
		if (!this.StyleSheetsToLoad) this.StyleSheetsToLoad = new Array();
		this.StyleSheetLoadFinishedCallback = callback;
		if (typeof(data) == "string" && data.length > 0)
		{
			json = JSON.parse(data);
			if(typeof(json) != "object")
			{
				if(Prado.CallbackRequestManager.LOG_ERROR && (log = this.getLogger()))
					log.warn(`Invalid stylesheet list:${data}`);
			} else {
				for(const key in json)
					if (/^\d+$/.test(key))
					{
						const asset = Prado.StyleSheetManager.normalizeAsset(json[key]);
						if (asset && !Prado.StyleSheetManager.isAssetLoaded(asset.url))
							this.StyleSheetsToLoad.push(asset);
					}
			}
		}
		this.loadNextStyleSheet();
	},

	loadNextStyleSheet() {
		const done = (!this.StyleSheetsToLoad || (this.StyleSheetsToLoad.length==0));
		if (!done)
			{
				const url = this.StyleSheetsToLoad.shift(); const obj = this;
				if (
					Prado.StyleSheetManager.ensureAssetIsLoaded(url,
						() => {
							obj.loadNextStyleSheet();
						}
					)
				   )
				   this.loadNextStyleSheet();
			} else {
				if (this.StyleSheetLoadFinishedCallback)
				{
					const cb = this.StyleSheetLoadFinishedCallback;
					this.StyleSheetLoadFinishedCallback = null;
					cb();
				}
			}
	},

	/**
	 * Dispatch callback response actions.
	 */
	dispatchActions() {
		let log, json;
		const data = this.extractContent(Prado.CallbackRequestManager.ACTION_HEADER);
		if (typeof(data) == "string" && data.length > 0)
		{
			json = JSON.parse(data);
			if(typeof(json) != "object")
			{
				if(Prado.CallbackRequestManager.LOG_ERROR && (log = this.getLogger()))
					log.warn(`Invalid action:${data}`);
			} else {
				const that = this;
				for (const item of json) {
					that.__run(that, item);
				}
			}
		}
	},

	/**
	 * Output callback response debug.
	 */
	outputDebug() {
		let log, json;
		const data = this.extractContent(Prado.CallbackRequestManager.DEBUG_HEADER);
		if (typeof(data) == "string" && data.length > 0 && (log = this.getLogger()))
		{
			json = JSON.parse(data);
			if(typeof(json) == "object")
			{
				Prado.CallbackRequestManager.logDebug(log, json);
			}
		}
	},

	/**
	 * Prase and evaluate a Callback clien-side action
	 */
	__run(request, command) {
		for(const method in command)
		{
			try {
				method.toFunction().apply(request,command[method]);
			} catch(e) {
				this.exceptionHandler(e);
			}
		}
	}
});

/**
 * Create a new callback request using default settings.
 * @param string callback handler unique ID.
 * @param mixed parameter to pass to callback handler on the server side.
 * @param function client side onSuccess event handler.
 * @param object additional request options.
 * @return Prado.CallbackRequest request that was created
 */
// Callable as both `Prado.Callback(id, ...)` and `new Prado.Callback(id, ...)` —
// PHP-emitted client script (TJuiDialogButton among others) uses the `new` form.
// Must be a regular function declaration, not an arrow function, so `new` works.
Prado.Callback = function(UniqueID, parameter, onSuccess, options) {
	const callback =
	{
		'EventTarget' : UniqueID || '',
		'CallbackParameter' : parameter || '',
		'onSuccess' : onSuccess || (() => {})
	};

	Object.assign(callback, options || {});

	const request = new Prado.CallbackRequest(UniqueID, callback);
	request.dispatch();
	return request;
};

/**
 * Create a new callback request initiated by jQuery-UI elements.
 * @param event object as sent by jQuery-UI events
 * @param ui object as sent by jQuery-UI events
 * @return Prado.CallbackRequest request that was created
 */
Prado.JuiCallback = (UniqueID, eventType, event, ui, target) => {
	// Retuns an array of all properties of the object received as parameter and their values.
	// If a property represent a jQuery element, its id is returnet instead
	const cleanUi = {};
	jQuery.each( ui, (key, value) => {
		if(value instanceof jQuery)
			cleanUi[key]=value[0].id;
		else
			cleanUi[key]=value;
	});

	target=jQuery(target);
	cleanUi['target']= {
		'position' : target.position(),
		'offset' : target.offset()
	};

	const callback =
	{
		'EventTarget' : UniqueID,
		'CallbackParameter' : {
			'event' : eventType,
			'ui' : cleanUi
		}
	};

	const request = new Prado.CallbackRequest(UniqueID, callback);
	request.dispatch();
	return request;
};

/**
* Asset manager classes for lazy loading of scripts and stylesheets
* @author Gabor Berczi (gabor.berczi@devworx.hu)
*/

if (typeof(Prado.AssetManagerClass)=="undefined") {

	Prado.AssetManagerClass = Prado.Class();
	Prado.AssetManagerClass.prototype = {

		initialize() {
			this.loadedAssets = new Array();
			this.loadingAssets = {};
			this.discoverLoadedAssets();
		},


		/**
		 * Detect which assets are already loaded by page markup.
		 * This is done by looking up all <asset> elements and registering the values of their src attributes.
		 */
		discoverLoadedAssets() {

			// wait until document has finished loading to avoid javascript errors
			if (!document.body) return;

			const assets = this.findAssetUrlsInMarkup();
			for(let i=0;i<assets.length;i++)
				this.markAssetAsLoaded(assets[i]);
		},

		/**
		 * Extend url to a fully qualified url, in the form the browser gives the url of an
		 * element, so that two spellings of one url compare equal.
		 * @param string url
		 */
		makeFullUrl(url) {
			try {
				return new URL(url, document.baseURI).href;
			} catch {
				return url;
			}
		},

		/**
		 * Converts an entry of a callback asset list to an object with the known attributes.
		 * An entry whose integrity is no string is refused, so its file never loads unchecked.
		 * An entry whose url is blank, or only a query or fragment, names the page and is refused.
		 * @param string|object asset the url, or an object with the url and the attributes of the element
		 * @return object|null the object with a string url, or null for an entry that is not valid
		 */
		normalizeAsset(asset) {
			if (typeof(asset) == 'string')
				asset = { url: asset };
			if (!asset || typeof(asset) != 'object' || typeof(asset.url) != 'string' || /^\s*([?#]|$)/.test(asset.url))
				return null;
			const normalized = { url: asset.url.trim(), async: asset.async === true, defer: asset.defer === true };
			if (asset.integrity !== undefined && asset.integrity !== null)
			{
				if (typeof(asset.integrity) != 'string' || asset.integrity == '')
					return null;
				normalized.integrity = asset.integrity;
			}
			if (typeof(asset.media) == 'string' && asset.media != '')
				normalized.media = asset.media;
			if (typeof(asset.timestamp) == 'string' && asset.timestamp != '')
				normalized.timestamp = asset.timestamp;
			return normalized;
		},

		/**
		 * Returns url without the query parameter name.
		 * @param string url fully qualified url
		 * @param string name of the query parameter
		 * @return string the url, unchanged when it cannot be parsed
		 */
		removeUrlParameter(url, name) {
			try {
				const parsed = new URL(url);
				parsed.searchParams.delete(name);
				return parsed.toString();
			} catch {
				return url;
			}
		},

		/**
		 * Returns whether an asset is loaded. With timestamp, an asset whose url differs
		 * from a loaded one only in that query parameter is loaded too, so a file that
		 * changed on the server after the page loaded does not run a second time.
		 * @param string url of the asset
		 * @param string timestamp name of the timestamp query parameter of the url, optional
		 * @return boolean whether the asset is loaded
		 */
		isAssetLoaded(url, timestamp) {
			url = this.makeFullUrl(url);
			if (this.loadedAssets.includes(url))
				return true;
			if (typeof(timestamp) != 'string' || timestamp == '')
				return false;
			const bare = this.removeUrlParameter(url, timestamp);
			return this.loadedAssets.some((loaded) => this.removeUrlParameter(loaded, timestamp) == bare);
		},

		/**
		 * Mark asset as being already loaded
		 * @param string url of the asset
		 */
		markAssetAsLoaded(url) {
			url = this.makeFullUrl(url);
			if (!this.loadedAssets.includes(url))
				this.loadedAssets.push(url)
		},

		/**
		 * Returns the url of the asset that is loading and is url, or differs from it only
		 * in the timestamp query parameter.
		 * @param string url fully qualified url of the asset
		 * @param string timestamp name of the timestamp query parameter of the url, optional
		 * @return string|null the url that is loading, or null
		 */
		findLoadingAsset(url, timestamp) {
			if (Object.hasOwn(this.loadingAssets, url))
				return url;
			if (typeof(timestamp) != 'string' || timestamp == '')
				return null;
			const bare = this.removeUrlParameter(url, timestamp);
			const found = Object.keys(this.loadingAssets).find((loading) => this.removeUrlParameter(loading, timestamp) == bare);
			return found === undefined ? null : found;
		},

		assetReadyStateChanged(url, element, callback, finalevent) {
			if (finalevent || (element.readyState == 'loaded') || (element.readyState == 'complete'))
				this.finishAssetLoad(url, element, true);
		},

		/**
		 * Reports an asset that failed to load, such as one that does not match its
		 * integrity. The callbacks waiting for it are called, so the assets after it load.
		 */
		assetLoadFailed(url, element) {
			this.finishAssetLoad(url, element, false);
		},

		/**
		 * Ends the load of an asset once: an asset that loaded is marked as loaded, one
		 * that failed is requested again by the next callback that needs it. Calls every
		 * callback that waits for the asset.
		 * @param string url of the asset
		 * @param element element the script or link element
		 * @param boolean loaded whether the asset loaded
		 */
		finishAssetLoad(url, element, loaded) {
			if (element.assetCallbackFired)
				return;
			element.assetCallbackFired = true;
			const waiting = Object.hasOwn(this.loadingAssets, url) ? this.loadingAssets[url] : [];
			delete this.loadingAssets[url];
			if (loaded)
				this.markAssetAsLoaded(url);
			else if (Prado.CallbackRequestManager.LOG_ERROR && window.console)
				console.error(`Failed to load asset: ${url}`);
			waiting.forEach((callback) => callback(url, element, loaded));
		},

		/**
		 * Load a new asset dynamically into the page.
		 * Loading is asynchronous: the asset is not loaded and ready when this function returns.
		 * A manager with tracksLoading marks the asset as loaded when it has loaded; any
		 * other manager marks it when its element is added.
		 * @param string url of the asset to load
		 * @param callback will be called when the asset has loaded (or failed to load)
		 * @param object attributes of the element: integrity, async, defer, media; optional
		 */
		startAssetLoad(url, callback, attributes) {

			// create new <asset> element in page header
			const asset = this.createAssetElement(url, attributes || {});

			if (callback || this.tracksLoading)
			{
				this.loadingAssets[url] = callback ? [callback] : [];
				asset.onreadystatechange = this.assetReadyStateChanged.bind(this, url, asset, callback, false);
				asset.onload = this.assetReadyStateChanged.bind(this, url, asset, callback, true);
				asset.onerror = this.assetLoadFailed.bind(this, url, asset);
				asset.assetCallbackFired = false;
			}

			const head = document.getElementsByTagName('head')[0];
				head.appendChild(asset);

			if (!this.tracksLoading)
				this.markAssetAsLoaded(url);

			return (callback!=false);
		},

		/**
		 * Sets the integrity of an element before its url, so the browser checks the file.
		 * An element with an integrity is fetched with CORS, as a page render does it.
		 * @param element element the script or link element
		 * @param object attributes of the element; its integrity is optional
		 */
		applyIntegrity(element, attributes) {
			if (typeof(attributes.integrity) == 'string' && attributes.integrity != '')
			{
				element.setAttribute('crossorigin', 'anonymous');
				element.setAttribute('integrity', attributes.integrity);
			}
		},

		/**
		 * Check whether a asset is loaded into the page, and if itsn't, load it now
		 * @param string|object asset the url of the asset to check/load, or an object with the url and the attributes of the element
		 * @return boolean returns true if asset is already loaded, or false, if it is loading. callback will be called when loading has finished.
		 */
		ensureAssetIsLoaded(asset, callback) {
			asset = this.normalizeAsset(asset);
			if (!asset)
				return true;
			const url = this.makeFullUrl(asset.url);
			if (this.isAssetLoaded(url, asset.timestamp))
				return true;
			const loading = this.findLoadingAsset(url, asset.timestamp);
			if (loading === null)
				this.startAssetLoad(url, callback, asset);
			else if (callback)
				this.loadingAssets[loading].push(callback);
			return false;
		}

	}

};

Prado.ScriptManagerClass = Prado.Class(Prado.AssetManagerClass, {

	/** A script counts as loaded once it has loaded, so a second callback waits for it. */
	tracksLoading: true,

	findAssetUrlsInMarkup() {
		const urls = new Array();
		const scripts = document.getElementsByTagName('script');
		for(let i=0;i<scripts.length;i++)
		{
			const e = scripts[i]; const src = e.src;
			if (src!="")
				urls.push(src);
		}
		return urls;
	},

	/**
	 * Creates a script element for `url` that carries the page CSP nonce,
	 * {@link Prado.Element.getPageNonce}. The integrity is set before the url.
	 * @param string url of the script
	 * @param object attributes of the script: integrity, async, defer; optional
	 * @return element the script element
	 */
	createAssetElement(url, attributes) {
		attributes = attributes || {};
		const asset = document.createElement('script');
		asset.type = 'text/javascript';
		const nonce = Prado.Element.getPageNonce();
		if (nonce)
			asset.nonce = nonce;
		this.applyIntegrity(asset, attributes);
		if (attributes.async === true)
			asset.async = true;
		if (attributes.defer === true)
			asset.defer = true;
		asset.src = url;
		return asset;
	}

});

Prado.StyleSheetManagerClass = Prado.Class(Prado.AssetManagerClass, {

	findAssetUrlsInMarkup() {
		const urls = new Array();
		const scripts = document.getElementsByTagName('link');
		for(let i=0;i<scripts.length;i++)
		{
			const e = scripts[i]; const href = e.href;
			if ((e.rel=="stylesheet") && (href.length>0))
				urls.push(href);
		}
		return urls;
	},

	/**
	 * Creates a stylesheet link element for `url` that carries the page CSP nonce,
	 * {@link Prado.Element.getPageNonce}. The integrity is set before the url.
	 * A stylesheet without a media applies to all media, as in a page render.
	 * @param string url of the stylesheet
	 * @param object attributes of the stylesheet: integrity, media; optional
	 * @return element the link element
	 */
	createAssetElement(url, attributes) {
		attributes = attributes || {};
		const asset = document.createElement('link');
		asset.rel = 'stylesheet';
		if (typeof(attributes.media) == 'string' && attributes.media != '')
			asset.media = attributes.media;
		asset.setAttribute('type', 'text/css');
		const nonce = Prado.Element.getPageNonce();
		if (nonce)
			asset.nonce = nonce;
		this.applyIntegrity(asset, attributes);
		asset.href = url;
		return asset;
	},

	/**
	 * Appends a style element with `code` to the head; the element carries the
	 * page CSP nonce, {@link Prado.Element.getPageNonce}.
	 * @param string code CSS of the style element
	 */
	createStyleSheetCode(code) {
		const asset = document.createElement('style');
		asset.setAttribute('type', 'text/css');
		const nonce = Prado.Element.getPageNonce();
		if (nonce)
			asset.nonce = nonce;

		if(asset.styleSheet)
			asset.styleSheet.cssText = code; // IE7+IE8
		else {
			const cssCodeNode = document.createTextNode(code);
			asset.appendChild(cssCodeNode);
		}

		const head = document.getElementsByTagName('head')[0];
		head.appendChild(asset);
	}

});

if (typeof(Prado.ScriptManager)=="undefined") Prado.ScriptManager = new Prado.ScriptManagerClass();
if (typeof(Prado.StyleSheetManager)=="undefined") Prado.StyleSheetManager = new Prado.StyleSheetManagerClass();

// make sure we scan for loaded scripts again when the page has been loaded
const discover = () => {
	Prado.ScriptManager.discoverLoadedAssets();
	Prado.StyleSheetManager.discoverLoadedAssets();
};
if (window.attachEvent) window.attachEvent('onload', discover);
else if (window.addEventListener) window.addEventListener('load', discover, false);

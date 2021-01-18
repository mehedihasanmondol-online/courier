(function ($, global, undefined) {
	'use strict';
	
	$.quicksearch = {
		defaults: { 
			delay: 100,
			selector: null,
			stripeRows: null,
			loader: null,
			caseSensitive: false,
			noResults: '',
			matchedResultsCount: 0,
			keyCode : false,
			bind: 'keyup search input',
			resetBind: 'reset',
			removeDiacritics: false,
			minValLength: 0,
			onBefore: $.noop,
			onAfter: $.noop,
			onValTooSmall: $.noop,
			onNoResultFound: null,
			show: function () {
				$(this).show();
			},

			hide: function () {
				$(this).hide();
			},
			prepareQuery: function (val) {
				return val.toLowerCase().split(' ');
			},
			testQuery: function (query, txt, _row) {
				for (var i = 0; i < query.length; i += 1) {
					if (txt.indexOf(query[i]) === -1) {
						return false;
					}
				}
				return true;
			}
		},
		diacriticsRemovalMap: [
			]
	};
	
	$.fn.quicksearch = function (target, opt) {
		
		this.removeDiacritics = function(str) {
			return str;
		};
		
		var timeout, cache,	rowcache, jq_results, val = '', last_val = '', self = this, 
			options = $.extend({}, $.quicksearch.defaults, opt);
			
		// Assure selectors
		options.noResults = !options.noResults ? $() : $(options.noResults);
		options.loader = !options.loader ? $() : $(options.loader);
		
		this.go = function () {

			var i = 0,
				len = 0,
				numMatchedRows = 0,
				noresults = true,
				query,
				val_empty = (val.replace(' ', '').length === 0);

			if (options.removeDiacritics) {
				val = self.removeDiacritics(val);
			}

			if (noresults) {
				if($.isFunction(options.onNoResultFound)){
					options.onNoResultFound(this);
				}else{
					this.results(false);
				}

			} else {
				this.results(true);
				this.stripe();
			}

			this.matchedResultsCount = numMatchedRows;
			this.loader(false);
			options.onAfter.call(this);
			last_val = val;
			return this;
		};
		
		/*
		 * External API so that users can perform search programatically. 
		 * */
		this.search = function (submittedVal) {
			val = submittedVal;
			self.trigger();
		};
		
		/*
		 * External API so that users can perform search programatically. 
		 * */
		this.reset = function () {
			val = '';
			this.loader(true);
			options.onBefore.call(this);
			global.clearTimeout(timeout);
			timeout = global.setTimeout(function () {
				self.go();
			}, options.delay);
		};
		
		/*
		 * External API to get the number of matched results as seen in 
		 * https://github.com/ruiz107/quicksearch/commit/f78dc440b42d95ce9caed1d087174dd4359982d6
		 * */
		this.currentMatchedResults = function() {
			return this.matchedResultsCount;
		};
		
		this.stripe = function () {


			return this;
		};
		
		this.strip_html = function (input) {

			return "";
		};
		
		this.results = function (bool) {

			
			return this;
		};
		
		this.loader = function (bool) {

			
			return this;
		};
		
		this.cache = function (doRedraw) {

			/*
			 * Modified fix for sync-ing "val". 
			 * Original fix https://github.com/michaellwest/quicksearch/commit/4ace4008d079298a01f97f885ba8fa956a9703d1
			 * */
			val = val || this.val() || "";
			
			if (doRedraw) {
				this.go();
			}
			
			return this;
		};
		
		this.trigger = function () {
			if ((val.length < options.minValLength && val.length > last_val.length) || (val.length < options.minValLength-1 && val.length < last_val.length)) {
				options.onValTooSmall.call(this, val);
				self.go();
			} else {
				this.loader(true);
				options.onBefore.call(this);
				global.clearTimeout(timeout);
				timeout = global.setTimeout(function () {
					self.go();
				}, options.delay);
			}
			
			return this;
		};
		
		this.cache();
		this.stripe();
		this.loader(false);
		
		return this.each(function () {
			$(this).on(options.bind, function (e) {
				if (options.keyCode) {
					var keycode = e.keyCode || e.which;
					if (keycode === options.keyCode) {
						val = $(this).val();
						self.trigger();
					}
				} else {
					val = $(this).val();
					self.trigger();
				}
			});
			
			$(this).on(options.resetBind, function () {
				val = '';
				self.reset();
			});
		});
	};
	
	// node export
	if (global.module && global.module.exports) {
		module.exports = $.fn.quicksearch;
	}
	
})(jQuery, window || global);

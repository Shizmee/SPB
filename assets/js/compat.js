// Lightweight cross-browser compatibility helpers and polyfills
(function () {
  try {
    // NodeList.forEach
    if (window.NodeList && !NodeList.prototype.forEach) {
      NodeList.prototype.forEach = Array.prototype.forEach;
    }

    // Element.closest
    if (!Element.prototype.closest) {
      Element.prototype.closest = function (s) {
        var el = this;
        do {
          if (el.matches && el.matches(s)) return el;
          el = el.parentElement || el.parentNode;
        } while (el !== null && el.nodeType === 1);
        return null;
      };
    }

    // Element.matches
    if (!Element.prototype.matches) {
      Element.prototype.matches = Element.prototype.msMatchesSelector || Element.prototype.webkitMatchesSelector;
    }

    // String.startsWith / includes
    if (!String.prototype.startsWith) {
      String.prototype.startsWith = function (search, pos) {
        pos = pos || 0;
        return this.substring(pos, pos + search.length) === search;
      };
    }
    if (!String.prototype.includes) {
      String.prototype.includes = function (search, start) {
        if (typeof start !== 'number') start = 0;
        if (start + search.length > this.length) return false;
        return this.indexOf(search, start) !== -1;
      };
    }

    // Array.from
    if (!Array.from) {
      Array.from = function (iterable) {
        return [].slice.call(iterable);
      };
    }

    // Object.assign
    if (typeof Object.assign !== 'function') {
      Object.assign = function (target) {
        if (target == null) throw new TypeError('Cannot convert undefined or null to object');
        target = Object(target);
        for (var i = 1; i < arguments.length; i++) {
          var source = arguments[i];
          if (source != null) {
            for (var key in source) {
              if (Object.prototype.hasOwnProperty.call(source, key)) {
                target[key] = source[key];
              }
            }
          }
        }
        return target;
      };
    }

    // URLSearchParams (basic)
    if (typeof URLSearchParams === 'undefined') {
      window.URLSearchParams = function (search) {
        this._data = {};
        if (typeof search === 'string') {
          search.replace(/^\?/, '').split('&').forEach(function (pair) {
            if (!pair) return;
            var parts = pair.split('=');
            var key = decodeURIComponent(parts[0]);
            var val = decodeURIComponent(parts[1] || '');
            if (!Object.prototype.hasOwnProperty.call(this._data, key)) this._data[key] = [];
            this._data[key].push(val);
          }, this);
        }
      };
      URLSearchParams.prototype.get = function (key) {
        var vals = this._data[key];
        return vals && vals.length ? vals[0] : null;
      };
      URLSearchParams.prototype.has = function (key) {
        return Object.prototype.hasOwnProperty.call(this._data, key);
      };
    }

    // fetch (very small XHR-based polyfill if Promise exists)
    if (typeof window.fetch !== 'function' && typeof Promise === 'function') {
      window.fetch = function (input, init) {
        return new Promise(function (resolve, reject) {
          try {
            var xhr = new XMLHttpRequest();
            xhr.open((init && init.method) || 'GET', typeof input === 'string' ? input : input.url, true);
            if (init && init.headers) {
              for (var h in init.headers) {
                if (Object.prototype.hasOwnProperty.call(init.headers, h)) {
                  xhr.setRequestHeader(h, init.headers[h]);
                }
              }
            }
            xhr.onload = function () {
              var headers = xhr.getAllResponseHeaders();
              var response = {
                ok: (xhr.status >= 200 && xhr.status < 300),
                status: xhr.status,
                statusText: xhr.statusText,
                url: xhr.responseURL,
                text: function () { return Promise.resolve(xhr.responseText); },
                json: function () { return Promise.resolve(JSON.parse(xhr.responseText)); }
              };
              resolve(response);
            };
            xhr.onerror = reject;
            xhr.send(init && init.body ? init.body : null);
          } catch (err) {
            reject(err);
          }
        });
      };
    }

    // Service Worker safety: only register where supported
    if (!('serviceWorker' in navigator)) {
      console.log('Service Worker not supported; skipping SW registration');
    }
  } catch (err) {
    console.warn('Compatibility layer error:', err);
  }
})();



import notifier from './../js-notifier/notifier.js';

const translator = (function(window, document) {
    'use strict';
    
    function keyToName(key) {
        // If it already looks like foo[bar] just return it
        if (key.indexOf('[') !== -1) {
            return key;
        }

        var parts = key.split('.');
        var base = parts.shift(); // "foo"
        var name = base;

        for (var i = 0; i < parts.length; i++) {
            name += '[' + parts[i] + ']';
        }

        return name;
    }

    function extractLocale(name) {
        var matches = name.match(/\[([^\]]+)\]/g);

        if (!matches) {
            return null;
        }

        var last = matches[matches.length - 1]; // e.g. "[baz]"
        return last.substring(1, last.length - 1); // "baz"
    }
    
    function getElementText(el) {
        if (!el) return '';
        return ('value' in el) ? el.value : el.textContent.trim();
    }

    function resolveFromSelector(selector) {
        const el = document.querySelector(selector);
        if (!el) return null;

        return {
            el,
            name: null,
            locale: null,
            text: getElementText(el),
        };
    }

    function resolveFromNameSelector(key) {
        const name = keyToName(key);
        const el = document.querySelector('[name="'+name+'"]');
        return {
            el,
            locale: extractLocale(name),
            text: getElementText(el)
        };
    }

    function resolveFirstNonEmpty(el, selector) {
        const root = el.closest(selector);
        if (!root) return null;

        const fields = root.querySelectorAll('[name]');
        let result = null;

        fields.forEach(el => {
            if (result) return;

            const value = getElementText(el);
            if (value) {
                const name = el.getAttribute('name');
                result = {
                    el,
                    name,
                    text: value,
                    locale: extractLocale(name)
                };
            }
        });

        return result;
    }

    function resolveToSelector(selector) {
        const el = document.querySelector(selector);
        if (!el) return null;

        return {
            el,
            locale: null
        };
    }
    
    function resolveToNameSelector(key) {
        const name = keyToName(key);
        const el = document.querySelector('[name="'+name+'"]');
        if (!el) return null;

        return {
            el,
            locale: extractLocale(name)
        };
    }    
    
    class Translator {
        constructor(e, el) {
            this.event = e;
            this.el = el;
            this.config = JSON.parse(el.getAttribute('data-machine-translator'));
            this.from = this.resolveFrom();
            this.to = this.resolveTo();
            this.handleClick();
        }
        handleClick() {
            this.event.preventDefault();
            this.event.stopPropagation();
            
            // No source text
            if (!this.from || !this.from.text) {
                notifier.send({
                    status: 'info',
                    text: this.config.empty_message || 'No text found to translate from.',
                });
                return;
            }
            
            // Target already has text: do not overwrite
            if (this.to && this.to.el) {
                const current = getElementText(this.to.el);

                // Allow translation if target equals source text (placeholder)
                if (current && current !== this.from.text) {
                    notifier.send({
                        status: 'info',
                        text: this.config.target_not_empty_message || 'Target already contains text.',
                    });
                    return;
                }
            }
            
            this.translate();
        }
        resolveFrom() {
            const from = this.config.from;
            
            // Case: from_selector
            if (this.config.from_selector) {
                return resolveFromSelector(this.config.from_selector);
            }
            
            // Case: from_first
            if (this.config.from_first) {
                return resolveFirstNonEmpty(this.el, this.config.from_first);
            }

            // Case: single string (name-based)
            if (typeof from === 'string') {
                return resolveFromNameSelector(from);
            }

            // Case: array of fallbacks
            if (Array.isArray(from)) {
                for (const key of from) {
                    const result = resolveFromNameSelector(key);
                    if (result && result.text) {
                        return result;
                    }
                }
                return null;
            }

            return null;
        }
        resolveTo() {
            // Case: to_selector
            if (this.config.to_selector) {
                return resolveToSelector(this.config.to_selector);
            }

            // Case: to (name-based)
            if (this.config.to) {
                return resolveToNameSelector(this.config.to);
            }

            return null;
        }
        translate() {
            if (!this.from || !this.from.text) {
                return;
            }
            
            this.el.classList.add('loading');
            
            const locale = this.config.locale || this.from.locale;
            const translatorName = this.config.translator || null;
            
            fetch(this.config.url, {
                method: 'POST',
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    locale: locale,
                    text: this.from.text,
                    translator: translatorName
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    notifier.send({
                        status: 'error',
                        text: data.message,
                    });
                    return;
                }

                if (!data.translated) {
                    notifier.send({
                        status: 'error',
                        text: 'No translated text returned.',
                    });
                    return;
                }

                this.applyTranslation(data);
            })
            .catch(() => {
                notifier.send({
                    status: 'error',
                    text: 'Network error while translating.',
                });
            })
            .finally(() => {
                this.el.classList.remove('loading');
            });
        }
        applyTranslation(data) {
            if (!this.to || !this.to.el) return;

            const translated = data.translated || '';
            
            // Normal input fields
            if ('value' in this.to.el) {
                this.to.el.value = translated;
            } else {
                this.to.el.textContent = translated;
            }

            // js-editor support
            const name = this.to.el.getAttribute('name');
            const editor = document.querySelector('[data-editor-id="'+name+'"]');

            if (editor) {
                editor.innerHTML = translated;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', (e) => {
        // we add click event globally as not to loose listeners on update DOM
        document.addEventListener('click', (e) => {
            const el = e.target.closest('[data-machine-translator]');

            if (el) {
                new Translator(e, el);
            }
        });
    });
    
    return Translator;
    
})(window, document);

export default translator;
(function (window, document, $) {
    'use strict';

    if (!$ || !$.validator) {
        return;
    }

    function translate(key, replacements) {
        if (window.CRM && typeof window.CRM.t === 'function') {
            return window.CRM.t(key, replacements);
        }
        var dict = window.CRM_I18N || {};
        var text = Object.prototype.hasOwnProperty.call(dict, key) ? dict[key] : key;
        if (replacements && typeof replacements === 'object') {
            Object.keys(replacements).forEach(function (k) {
                text = text.replace(new RegExp(':' + k, 'g'), replacements[k]);
            });
        }
        return text;
    }

    function escapeSelectorId(id) {
        if (window.CSS && typeof window.CSS.escape === 'function') {
            return window.CSS.escape(id);
        }
        return String(id).replace(/([ !"#$%&'()*+,./:;<=>?@[\\\]^`{|}~])/g, '\\$1');
    }

    function cleanLabelText(labelEl) {
        if (!labelEl) return '';
        var clone = labelEl.cloneNode(true);
        $(clone).find('.crm-required, .crm-muted, input, select, textarea, button, svg, .material-symbols-outlined').remove();
        var text = (clone.textContent || '').replace(/[\s\u00A0]+/g, ' ').trim();
        text = text.replace(/\(\s*Optional\s*\)/gi, '').replace(/[*:\s]+$/, '').trim();
        return text;
    }

    function resolveFieldLabel(element) {
        if (!element) return '';
        var $el = $(element);
        var id = element.getAttribute('id');
        if (id) {
            var $forLabel = $('label[for="' + escapeSelectorId(id) + '"]').first();
            if ($forLabel.length) {
                var txt = cleanLabelText($forLabel[0]);
                if (txt && txt.length <= 64) return txt;
            }
        }
        var $groupLabel = $el.closest('.crm-field, .crm-form-group').children('label').first();
        if ($groupLabel.length) {
            var gTxt = cleanLabelText($groupLabel[0]);
            if (gTxt && gTxt.length <= 64) return gTxt;
        }
        var ariaLabel = (element.getAttribute('aria-label') || '').trim();
        if (ariaLabel && ariaLabel.length <= 64) return ariaLabel;
        return '';
    }

    function isChoiceElement(element) {
        if (!element) return false;
        var tag = (element.tagName || '').toLowerCase();
        if (tag === 'select') return true;
        var type = (element.getAttribute('type') || '').toLowerCase();
        return type === 'checkbox' || type === 'radio' || type === 'file';
    }

    // Custom validation methods
    $.validator.addMethod('tel', function (value, element) {
        if (this.optional(element)) {
            return true;
        }
        var trimmed = String(value || '').trim();
        var digitsCount = trimmed.replace(/\D/g, '').length;
        return /^[+\d][\d\s().-]{5,24}$/.test(trimmed) && digitsCount >= 7;
    }, function () {
        return translate('Please enter a valid phone or WhatsApp number.');
    });

    $.validator.addMethod('crmFieldKey', function (value, element) {
        if (this.optional(element)) {
            return true;
        }
        return /^[a-z][a-z0-9_]*$/.test(String(value || '').trim());
    }, function () {
        return translate('Use lowercase letters, numbers, and underscores, starting with a letter.');
    });

    // Localized validation messages (active locale via window.CRM_I18N)
    $.extend($.validator.messages, {
        required: function (_params, element) {
            var label = resolveFieldLabel(element);
            if (label) {
                var key = isChoiceElement(element) ? 'Please select :field.' : 'Please enter :field.';
                return translate(key, { field: label });
            }
            return translate('This field is required.');
        },
        remote: function () {
            return translate('Please fix this field.');
        },
        email: function () {
            return translate('Please enter a valid email address.');
        },
        url: function () {
            return translate('Please enter a valid URL.');
        },
        date: function () {
            return translate('Please enter a valid date.');
        },
        dateISO: function () {
            return translate('Please enter a valid date.');
        },
        number: function () {
            return translate('Please enter a valid number.');
        },
        digits: function () {
            return translate('Please enter only digits.');
        },
        equalTo: function () {
            return translate('Please enter the same value again.');
        },
        maxlength: function (params) {
            return $.validator.format(translate('Please enter no more than {0} characters.'))(params);
        },
        minlength: function (params) {
            return $.validator.format(translate('Please enter at least {0} characters.'))(params);
        },
        rangelength: function (params) {
            return $.validator.format(translate('Please enter a value between {0} and {1} characters long.'))(params);
        },
        range: function (params) {
            return $.validator.format(translate('Please enter a value between {0} and {1}.'))(params);
        },
        max: function (params) {
            return $.validator.format(translate('Please enter a value less than or equal to {0}.'))(params);
        },
        min: function (params) {
            return $.validator.format(translate('Please enter a value greater than or equal to {0}.'))(params);
        },
        step: function (params) {
            return $.validator.format(translate('Please enter a valid step value.'))(params);
        }
    });

    var IGNORED_KEY_CODES = {
        9: true, 16: true, 17: true, 18: true, 20: true, 27: true,
        33: true, 34: true, 35: true, 36: true, 37: true, 38: true, 39: true, 40: true,
        91: true, 92: true, 93: true
    };

    $.validator.setDefaults({
        ignore: ':hidden',
        errorElement: 'div',
        errorClass: 'crm-field-error crm-validator-error',
        validClass: 'crm-input-valid',
        focusInvalid: true,
        onfocusout: function (element) {
            var type = (element.getAttribute('type') || '').toLowerCase();
            if (type === 'button' || type === 'submit' || type === 'reset' || type === 'hidden') {
                return;
            }
            if ($(element).closest('form').data('crmSuppressBlur')) {
                return;
            }
            this.element(element);
        },
        onkeyup: function (element, event) {
            if (event && IGNORED_KEY_CODES[event.which]) {
                return;
            }
            if (element.name in this.submitted ||
                element === this.lastElement ||
                $(element).hasClass('crm-input-invalid') ||
                this.elementValue(element) !== '') {
                this.element(element);
            }
        },
        onclick: function (element) {
            if (element.name in this.submitted || $(element).is(':checkbox, :radio, select')) {
                this.element(element);
            }
        },
        highlight: function (element) {
            var $el = $(element);
            $el.addClass('crm-input-invalid').removeClass('crm-input-valid').attr('aria-invalid', 'true');
            var $wrap = $el.closest('.crm-input-wrap');
            if ($wrap.length) {
                $wrap.addClass('crm-input-wrap-invalid');
            }
            var $cbGroup = $el.closest('.crm-capture-checkbox-group, .crm-checkbox-group');
            if ($cbGroup.length) {
                $cbGroup.addClass('crm-input-invalid');
            }
        },
        unhighlight: function (element) {
            var $el = $(element);
            $el.removeClass('crm-input-invalid').attr('aria-invalid', 'false');
            var $wrap = $el.closest('.crm-input-wrap');
            if ($wrap.length) {
                $wrap.removeClass('crm-input-wrap-invalid');
            }
            var $cbGroup = $el.closest('.crm-capture-checkbox-group, .crm-checkbox-group');
            if ($cbGroup.length) {
                $cbGroup.removeClass('crm-input-invalid');
            }
        },
        errorPlacement: function (error, element) {
            var $wrap = element.closest('.crm-input-wrap');
            if ($wrap.length) {
                error.insertAfter($wrap);
                return;
            }
            var $cbGroup = element.closest('.crm-capture-checkbox-group, .crm-checkbox-group');
            if ($cbGroup.length) {
                error.insertAfter($cbGroup);
                return;
            }
            var $parent = element.parent();
            if ($parent.length && $parent.is('form') && $parent.hasClass('crm-flex')) {
                error.insertAfter($parent);
                return;
            }
            if ($parent.length && !$parent.is('form') && $parent.css('display') === 'flex') {
                error.insertAfter($parent);
                return;
            }
            var $labelWrap = element.closest('label');
            if ($labelWrap.length && element.is(':checkbox, :radio')) {
                error.insertAfter($labelWrap);
                return;
            }
            error.insertAfter(element);
        }
    });

    function getPerFormOptions(form) {
        var id = form.getAttribute('id') || '';
        if (id === 'reg-form') {
            return {
                rules: {
                    password: {
                        minlength: 8
                    },
                    password_confirmation: {
                        equalTo: '#password'
                    }
                },
                messages: {
                    password: {
                        minlength: function () {
                            return translate('Password must be at least 8 characters.');
                        }
                    },
                    password_confirmation: {
                        equalTo: function () {
                            return translate('Password and confirmation do not match.');
                        }
                    }
                }
            };
        }
        return {};
    }

    function shouldSkipForm(form) {
        if (!form || form.nodeName !== 'FORM') return true;
        if (form.hasAttribute('data-no-validate')) return true;
        if (form.classList.contains('crm-lang-switcher-form')) return true;
        if (form.closest('#crm-lang-modal')) return true;

        var action = form.getAttribute('action') || '';
        if (/\/(logout|locale|cache\/flush)(\?|$)/.test(action)) return true;

        var onsubmit = form.getAttribute('onsubmit') || '';
        if (onsubmit.indexOf('confirm(') !== -1) return true;

        var hasInputs = $(form).find('input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="reset"]), select, textarea').length > 0;
        return !hasInputs;
    }

    function bindCaptureGuard(form) {
        if (form.dataset.crmValidatorCapture === '1') {
            return;
        }
        form.dataset.crmValidatorCapture = '1';

        form.addEventListener('submit', function (e) {
            var validator = $(form).data('validator');
            if (!validator) {
                return;
            }
            if (!validator.form()) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                validator.focusInvalid();
                return false;
            }
        }, true);
    }

    var CrmValidator = {
        initForm: function (form, customOptions) {
            if (!form || shouldSkipForm(form)) {
                return null;
            }

            var $form = $(form);
            var existing = $form.data('validator');
            if (existing && !customOptions) {
                bindCaptureGuard(form);
                return existing;
            }

            if (existing && customOptions) {
                $form.removeData('validator');
            }

            var perForm = getPerFormOptions(form);
            var mergedOptions = $.extend(true, {}, perForm, customOptions || {});
            var validator = $form.validate(mergedOptions);

            if ($form.data('crmValidatorEvents') !== '1') {
                $form.data('crmValidatorEvents', '1');
                $form.on('change.crmValidator', 'select, input[type="date"], input[type="datetime-local"], input[type="checkbox"], input[type="radio"]', function () {
                    var v = $form.data('validator');
                    if (v) {
                        v.element(this);
                    }
                });
            }

            bindCaptureGuard(form);
            return validator;
        },

        resetForm: function (form) {
            if (!form) return;
            var $form = $(form);
            var validator = $form.data('validator');
            if (validator) {
                validator.resetForm();
            }
            $form.find('.crm-input-invalid').removeClass('crm-input-invalid').removeAttr('aria-invalid');
            $form.find('.crm-input-wrap-invalid').removeClass('crm-input-wrap-invalid');
            $form.find('.crm-validator-error').remove();
        },

        initAll: function (root) {
            var scope = root || document;
            if (!scope || !scope.querySelectorAll) return;
            var forms = scope.querySelectorAll('form');
            for (var i = 0; i < forms.length; i++) {
                CrmValidator.initForm(forms[i]);
            }
        }
    };

    window.CrmValidator = CrmValidator;

    $(function () {
        CrmValidator.initAll(document);

        // Suppress blur validation while clicking cancel/close buttons inside forms
        $(document).on('mousedown', 'button[type="button"], .crm-modal-close, [data-crm-modal-close], [data-close-modal]', function () {
            var $modal = $(this).closest('.crm-modal-backdrop');
            var $forms = $modal.length ? $modal.find('form') : $(this).closest('form');
            $forms.data('crmSuppressBlur', true);
            setTimeout(function () {
                $forms.removeData('crmSuppressBlur');
            }, 250);
        });

        // Reset validation errors when closing modals via click
        $(document).on('click', '[data-crm-modal-close], .crm-modal-close, [data-close-modal]', function () {
            var $modal = $(this).closest('.crm-modal-backdrop');
            if ($modal.length) {
                $modal.find('form').each(function () {
                    CrmValidator.resetForm(this);
                });
            }
        });

        // Watch for dynamically injected forms (Livewire modals, dynamic stage rows) and modal close state
        if (window.MutationObserver && document.body) {
            var observer = new MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    var m = mutations[i];
                    if (m.type === 'childList' && m.addedNodes && m.addedNodes.length) {
                        for (var j = 0; j < m.addedNodes.length; j++) {
                            var node = m.addedNodes[j];
                            if (node.nodeType !== 1) continue;
                            if (node.nodeName === 'FORM') {
                                CrmValidator.initForm(node);
                            } else if (node.querySelectorAll) {
                                var nestedForms = node.querySelectorAll('form');
                                if (nestedForms.length) {
                                    for (var k = 0; k < nestedForms.length; k++) {
                                        CrmValidator.initForm(nestedForms[k]);
                                    }
                                }
                            }
                        }
                    } else if (m.type === 'attributes' && m.attributeName === 'class') {
                        var target = m.target;
                        if (target.classList && target.classList.contains('crm-modal-backdrop') && !target.classList.contains('open')) {
                            $(target).find('form').each(function () {
                                CrmValidator.resetForm(this);
                            });
                        }
                    }
                }
            });
            observer.observe(document.body, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['class']
            });
        }

        if (window.Livewire && typeof window.Livewire.hook === 'function') {
            window.Livewire.hook('morph.updated', function (ctx) {
                if (ctx && ctx.el) {
                    CrmValidator.initAll(ctx.el);
                }
            });
        }
    });
})(window, document, window.jQuery);

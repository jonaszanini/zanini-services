(function () {
  "use strict";

  function initThemeToggle() {
    var toggles = document.querySelectorAll("[data-theme-toggle]");
    if (!toggles.length) {
      return;
    }

    function getTheme() {
      return document.documentElement.getAttribute("data-theme") || "light";
    }

    function setTheme(theme) {
      document.documentElement.setAttribute("data-theme", theme);
      localStorage.setItem("theme", theme);
      document.cookie = "theme=" + theme + ";path=/;max-age=31536000;SameSite=Lax";
    }

    toggles.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var current = getTheme();
        setTheme(current === "dark" ? "light" : "dark");
      });
    });
  }

  function initSidebarToggle() {
    var menuBtn = document.querySelector("[data-sidebar-toggle]");
    var sidebar = document.querySelector("[data-sidebar]");
    var backdrop = document.querySelector("[data-sidebar-backdrop]");

    if (!menuBtn || !sidebar || !backdrop) {
      return;
    }

    function open() {
      sidebar.classList.add("is-open");
      backdrop.classList.add("is-open");
      menuBtn.setAttribute("aria-expanded", "true");
    }

    function close() {
      sidebar.classList.remove("is-open");
      backdrop.classList.remove("is-open");
      menuBtn.setAttribute("aria-expanded", "false");
    }

    menuBtn.addEventListener("click", function () {
      sidebar.classList.contains("is-open") ? close() : open();
    });

    backdrop.addEventListener("click", close);
  }

  function initPasswordToggles() {
    document.querySelectorAll("[data-password-toggle]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var input = document.getElementById(btn.getAttribute("data-password-toggle"));

        if (!input) {
          return;
        }

        var isHidden = input.type === "password";
        input.type = isHidden ? "text" : "password";
        btn.textContent = isHidden ? "Hide" : "Show";
        btn.setAttribute("aria-pressed", isHidden ? "true" : "false");
      });
    });
  }

  /**
   * Calculator-style CAD currency mask.
   * Digits enter from the right into cents: 1 → 0.01, 12 → 0.12, 123 → 1.23.
   * Mark inputs with data-currency-mask (use the Blade partial).
   */
  var MAX_CENTS = 999999999; // $9,999,999.99

  function parseToCents(value) {
    if (value === null || value === undefined || String(value).trim() === "") {
      return 0;
    }

    var cleaned = String(value).replace(/[^0-9.]/g, "");
    if (cleaned === "" || cleaned === ".") {
      return 0;
    }

    var num = parseFloat(cleaned);
    if (isNaN(num)) {
      return 0;
    }

    return Math.min(MAX_CENTS, Math.round(num * 100));
  }

  function formatCad(cents) {
    var dollars = (cents / 100).toFixed(2);
    var parts = dollars.split(".");
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    return parts.join(".");
  }

  function decimalString(cents) {
    return (cents / 100).toFixed(2);
  }

  function renderCurrencyInput(input, cents, dirty) {
    var allowEmpty = input.getAttribute("data-currency-allow-empty") === "1";
    input._currencyCents = cents;
    input._currencyDirty = !!dirty;

    if (allowEmpty && !dirty && cents === 0) {
      input.value = "";
      return;
    }

    input.value = formatCad(cents);
  }

  function bindCurrencyInput(input) {
    if (input._currencyBound) {
      return;
    }
    input._currencyBound = true;

    var allowEmpty = input.getAttribute("data-currency-allow-empty") === "1";
    var initial = String(input.value || "").trim();
    var cents = parseToCents(initial);
    var dirty = initial !== "";

    renderCurrencyInput(input, cents, dirty);

    input.addEventListener("keydown", function (e) {
      if (e.ctrlKey || e.metaKey || e.altKey) {
        return;
      }

      if (e.key >= "0" && e.key <= "9") {
        e.preventDefault();
        cents = Math.min(MAX_CENTS, cents * 10 + parseInt(e.key, 10));
        dirty = true;
        renderCurrencyInput(input, cents, dirty);
        return;
      }

      if (e.key === "Backspace") {
        e.preventDefault();
        cents = Math.floor(cents / 10);
        dirty = !(allowEmpty && cents === 0);
        renderCurrencyInput(input, cents, dirty);
        return;
      }

      if (e.key === "Delete" || e.key === "Clear") {
        e.preventDefault();
        cents = 0;
        dirty = !allowEmpty;
        renderCurrencyInput(input, cents, dirty);
        return;
      }

      // Block other printable keys (letters, symbols, decimal point — digits only).
      if (e.key.length === 1) {
        e.preventDefault();
      }
    });

    input.addEventListener("paste", function (e) {
      e.preventDefault();
      var text = (e.clipboardData || window.clipboardData).getData("text");
      cents = parseToCents(text);
      dirty = !(allowEmpty && cents === 0 && String(text).trim() === "");
      renderCurrencyInput(input, cents, dirty);
    });

    input.addEventListener("focus", function () {
      // Keep caret at end so calculator typing feels natural on mobile.
      var len = input.value.length;
      try {
        input.setSelectionRange(len, len);
      } catch (err) {
        // Some input types reject setSelectionRange; ignore.
      }
    });

    var form = input.closest("form");
    if (form && !form._currencySubmitBound) {
      form._currencySubmitBound = true;
      form.addEventListener("submit", function () {
        form.querySelectorAll("[data-currency-mask]").forEach(function (field) {
          var fieldAllowEmpty = field.getAttribute("data-currency-allow-empty") === "1";
          var fieldCents = typeof field._currencyCents === "number" ? field._currencyCents : parseToCents(field.value);
          var fieldDirty = !!field._currencyDirty;

          if (fieldAllowEmpty && !fieldDirty && fieldCents === 0) {
            field.value = "";
            return;
          }

          field.value = decimalString(fieldCents);
        });
      });
    }
  }

  function initCurrencyMasks() {
    document.querySelectorAll("[data-currency-mask]").forEach(bindCurrencyInput);
  }

  window.AdminCurrency = {
    init: initCurrencyMasks,
    setValue: function (input, decimalValue) {
      if (!input) {
        return;
      }
      bindCurrencyInput(input);
      var cents = parseToCents(decimalValue);
      var allowEmpty = input.getAttribute("data-currency-allow-empty") === "1";
      var dirty = !(allowEmpty && (decimalValue === null || decimalValue === "" || cents === 0));
      renderCurrencyInput(input, cents, dirty);
    },
    getValue: function (input) {
      if (!input) {
        return "";
      }
      var cents = typeof input._currencyCents === "number" ? input._currencyCents : parseToCents(input.value);
      return decimalString(cents);
    },
  };

  function initModals() {
    var openModal = null;

    function open(modal) {
      if (!modal) {
        return;
      }

      close();
      openModal = modal;
      modal.classList.add("is-open");
      document.body.style.overflow = "hidden";

      var firstField = modal.querySelector("input:not([type='hidden']), select, textarea, button:not([data-modal-close])");
      if (firstField) {
        firstField.focus();
      }
    }

    function close() {
      if (!openModal) {
        return;
      }

      openModal.classList.remove("is-open");
      document.body.style.overflow = "";
      openModal = null;
    }

    document.querySelectorAll("[data-modal-open]").forEach(function (trigger) {
      trigger.addEventListener("click", function () {
        open(document.getElementById(trigger.getAttribute("data-modal-open")));
      });
    });

    document.querySelectorAll("[data-modal]").forEach(function (modal) {
      modal.querySelectorAll("[data-modal-close]").forEach(function (el) {
        el.addEventListener("click", close);
      });
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && openModal) {
        close();
      }
    });

    var preload = document.querySelector("[data-modal-open-on-load]");
    if (preload) {
      open(preload);
    }
  }

  function nightsBetween(start, end) {
    if (!start || !end) {
      return 0;
    }

    var from = new Date(start + "T00:00:00");
    var to = new Date(end + "T00:00:00");

    if (isNaN(from.getTime()) || isNaN(to.getTime())) {
      return 0;
    }

    var diff = Math.round((to - from) / 86400000);

    if (diff > 0) {
      return diff;
    }

    return diff === 0 ? 1 : 0;
  }

  function initAssignmentPricingForm() {
    var form = document.getElementById("assignment-form");

    if (!form) {
      return;
    }

    var longTerm = form.querySelector("[data-long-term]");
    var roomSelect = form.querySelector("[data-rooms]");
    var shortTermPricing = form.querySelector("[data-short-term-pricing]");
    var monthlyGroup = form.querySelector("[data-monthly-rent-group]");
    var periodGroup = form.querySelector("[data-period-rent-group]");
    var dailyGroup = form.querySelector("[data-daily-rent-group]");
    var monthlyInput = form.querySelector("[data-monthly-rent]");
    var periodInput = form.querySelector("[data-period-rent]");
    var dailyInput = form.querySelector("[data-daily-rent]");
    var endDateInput = form.querySelector("#end_date");
    var startDateInput = form.querySelector("#start_date");
    var pricingModes = form.querySelectorAll("[data-pricing-mode]");
    var longTermHelp = form.querySelector("[data-long-term-rent-help]");
    var shortTermHelp = form.querySelector("[data-short-term-rent-help]");
    var rentEffectiveGroup = form.querySelector("[data-rent-effective-group]");
    var rentEffectiveInput = form.querySelector("#rent_effective_on");
    var originalMonthlyRent = parseFloat(form.getAttribute("data-original-monthly-rent") || "NaN");
    var dailyPreview = form.querySelector("[data-daily-rent-preview]");
    var guestSelect = form.querySelector("[data-guest-select]");
    var airbnbNameGroup = form.querySelector("[data-airbnb-name-group]");
    var airbnbNameInput = form.querySelector("[data-airbnb-guest-name]");
    var regularGuestHelp = form.querySelector("[data-regular-guest-help]");
    var currencyGroup = form.querySelector("[data-amount-currency-group]");
    var currencyRadios = form.querySelectorAll("[data-amount-currency]");
    var currencyLabels = form.querySelectorAll("[data-currency-label]");
    var usdPreview = form.querySelector("[data-usd-conversion-preview]");
    var usdCadRate = parseFloat(form.getAttribute("data-usd-cad-rate") || "1.38") || 1.38;

    function startDateValue() {
      if (startDateInput && startDateInput.value) {
        return startDateInput.value;
      }

      return form.getAttribute("data-start-date") || "";
    }

    function selectedRoomRent() {
      if (!roomSelect) {
        return "";
      }

      var option = roomSelect.options[roomSelect.selectedIndex];

      return option ? option.getAttribute("data-rent") : "";
    }

    function syncMonthlyDefault() {
      if (!monthlyInput || !roomSelect) {
        return;
      }

      var current = window.AdminCurrency
        ? window.AdminCurrency.getValue(monthlyInput)
        : monthlyInput.value;

      if (!current || current === "0.00") {
        if (window.AdminCurrency) {
          window.AdminCurrency.setValue(monthlyInput, selectedRoomRent());
        } else {
          monthlyInput.value = selectedRoomRent();
        }
      }
    }

    function selectedPricingMode() {
      var checked = form.querySelector("[data-pricing-mode]:checked");

      return checked ? checked.value : "monthly";
    }

    function isAirbnb() {
      return !!(guestSelect && guestSelect.value === "airbnb");
    }

    function selectedCurrency() {
      if (!isAirbnb()) {
        return "CAD";
      }

      var checked = form.querySelector("[data-amount-currency]:checked");

      return checked ? checked.value : "CAD";
    }

    function amountValue(input) {
      if (!input) {
        return 0;
      }

      if (window.AdminCurrency) {
        return parseFloat(window.AdminCurrency.getValue(input) || "0");
      }

      return parseFloat(input.value || "0");
    }

    function toCad(amount) {
      if (selectedCurrency() !== "USD" || !amount) {
        return amount;
      }

      return Math.round(amount * usdCadRate * 100) / 100;
    }

    function quotedAmount() {
      var mode = selectedPricingMode();

      if (mode === "daily") {
        return amountValue(dailyInput);
      }

      if (mode === "whole_period") {
        return amountValue(periodInput);
      }

      return amountValue(monthlyInput);
    }

    function updateCurrencyUi() {
      var currency = selectedCurrency();

      currencyLabels.forEach(function (el) {
        el.textContent = currency;
      });

      if (!usdPreview) {
        return;
      }

      if (!isAirbnb() || currency !== "USD") {
        usdPreview.textContent = "";
        return;
      }

      var quoted = quotedAmount();

      if (!quoted) {
        usdPreview.textContent = "USD is converted to CAD at " + usdCadRate.toFixed(4) + ".";
        return;
      }

      usdPreview.textContent =
        "USD $" +
        quoted.toFixed(2) +
        " → CAD $" +
        toCad(quoted).toFixed(2) +
        " (rate " +
        usdCadRate.toFixed(4) +
        ")";
    }

    function setRequired(input, on) {
      if (!input) {
        return;
      }

      if (on) {
        input.setAttribute("required", "required");
      } else {
        input.removeAttribute("required");
      }
    }

    function updateDailyPreview() {
      if (!dailyPreview) {
        return;
      }

      var nights = nightsBetween(startDateValue(), endDateInput ? endDateInput.value : "");
      var rate = amountValue(dailyInput);

      if (!nights || !rate) {
        dailyPreview.textContent = "";
        return;
      }

      var currency = selectedCurrency();
      var total = Math.round(nights * rate * 100) / 100;
      var text =
        nights +
        " " +
        (nights === 1 ? "night" : "nights") +
        " × $" +
        rate.toFixed(2) +
        " " +
        currency +
        " = $" +
        total.toFixed(2) +
        " " +
        currency;

      if (currency === "USD") {
        text += " → CAD $" + toCad(total).toFixed(2);
      }

      dailyPreview.textContent = text;
    }

    function refreshAirbnb() {
      var airbnb = isAirbnb();

      if (airbnbNameGroup) {
        airbnbNameGroup.hidden = !airbnb;
      }

      if (regularGuestHelp) {
        regularGuestHelp.hidden = airbnb;
      }

      if (currencyGroup) {
        currencyGroup.hidden = !airbnb;
      }

      currencyRadios.forEach(function (el) {
        el.disabled = !airbnb;
        if (!airbnb && el.value === "CAD") {
          el.checked = true;
        }
      });

      setRequired(airbnbNameInput, airbnb);
      updateCurrencyUi();
    }

    function refresh() {
      var isLongTerm = !!(longTerm && longTerm.checked);

      if (shortTermPricing) {
        shortTermPricing.hidden = isLongTerm;
      }

      if (longTermHelp) {
        longTermHelp.hidden = !isLongTerm;
      }

      if (shortTermHelp) {
        shortTermHelp.hidden = isLongTerm;
      }

      if (isLongTerm) {
        setRequired(endDateInput, false);
        if (monthlyGroup) {
          monthlyGroup.hidden = false;
        }
        setRequired(monthlyInput, false);
        setRequired(periodInput, false);
        setRequired(dailyInput, false);
        syncMonthlyDefault();
        refreshAirbnb();
        refreshRentEffective();
        return;
      }

      setRequired(endDateInput, true);
      syncMonthlyDefault();

      var mode = selectedPricingMode();

      if (monthlyGroup) {
        monthlyGroup.hidden = mode !== "monthly";
      }

      if (periodGroup) {
        periodGroup.hidden = mode !== "whole_period";
      }

      if (dailyGroup) {
        dailyGroup.hidden = mode !== "daily";
      }

      setRequired(monthlyInput, mode === "monthly");
      setRequired(periodInput, mode === "whole_period");
      setRequired(dailyInput, mode === "daily");
      updateDailyPreview();
      refreshAirbnb();
      refreshRentEffective();
    }

    function monthlyRentChanged() {
      if (isNaN(originalMonthlyRent) || !monthlyInput) {
        return false;
      }

      var current = amountValue(monthlyInput);

      return Math.round(current * 100) !== Math.round(originalMonthlyRent * 100);
    }

    function refreshRentEffective() {
      if (!rentEffectiveGroup) {
        return;
      }

      var monthlyVisible = !monthlyGroup || !monthlyGroup.hidden;
      var show = monthlyVisible && monthlyRentChanged();

      rentEffectiveGroup.hidden = !show;
      setRequired(rentEffectiveInput, show);
    }

    if (guestSelect) {
      guestSelect.addEventListener("change", function () {
        if (isAirbnb() && longTerm && longTerm.checked) {
          longTerm.checked = false;
        }

        refresh();
      });
    }

    currencyRadios.forEach(function (el) {
      el.addEventListener("change", function () {
        updateDailyPreview();
        updateCurrencyUi();
      });
    });

    if (monthlyInput) {
      monthlyInput.addEventListener("input", function () {
        updateCurrencyUi();
        refreshRentEffective();
      });
      monthlyInput.addEventListener("blur", function () {
        updateCurrencyUi();
        refreshRentEffective();
      });
    }

    if (periodInput) {
      periodInput.addEventListener("input", updateCurrencyUi);
      periodInput.addEventListener("blur", updateCurrencyUi);
    }

    if (longTerm) {
      longTerm.addEventListener("change", refresh);
    }

    if (roomSelect) {
      roomSelect.addEventListener("change", function () {
        if (monthlyInput) {
          if (window.AdminCurrency) {
            window.AdminCurrency.setValue(monthlyInput, selectedRoomRent());
          } else {
            monthlyInput.value = selectedRoomRent();
          }
        }

        refresh();
      });
    }

    pricingModes.forEach(function (el) {
      el.addEventListener("change", refresh);
    });

    if (startDateInput) {
      startDateInput.addEventListener("change", updateDailyPreview);
    }

    if (endDateInput) {
      endDateInput.addEventListener("change", updateDailyPreview);
    }

    if (dailyInput) {
      dailyInput.addEventListener("input", function () {
        updateDailyPreview();
        updateCurrencyUi();
      });
      dailyInput.addEventListener("blur", function () {
        updateDailyPreview();
        updateCurrencyUi();
      });
    }

    refresh();
  }

  function initDetailsClose() {
    document.querySelectorAll("[data-details-close]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var details = btn.closest("details");

        if (details) {
          details.open = false;
        }
      });
    });
  }

  function initConfirmForms() {
    document.querySelectorAll("[data-confirm]").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        var message = form.getAttribute("data-confirm");
        if (message && !confirm(message)) {
          e.preventDefault();
        }
      });
    });
  }

  function initExpenseFormToggles() {
    document.querySelectorAll("[data-toggle-expense-fields]").forEach(function (select) {
      var form = select.closest("form");
      if (!form) return;

      var paidDateGroup = form.querySelector("[id$='_paid_date_group']");
      var paymentMethodGroup = form.querySelector("[id$='_payment_method_group']");

      function toggle() {
        var isPaid = select.value === "paid";
        if (paidDateGroup) paidDateGroup.style.display = isPaid ? "" : "none";
        if (paymentMethodGroup) paymentMethodGroup.style.display = isPaid ? "" : "none";
      }

      select.addEventListener("change", toggle);
      toggle();
    });

    document.querySelectorAll("[data-toggle-owner-cost]").forEach(function (checkbox) {
      var form = checkbox.closest("form");
      if (!form) return;

      var ownerContributionGroup = form.querySelector("[id$='_owner_contribution_group']");

      function toggle() {
        if (ownerContributionGroup) {
          ownerContributionGroup.style.display = checkbox.checked ? "" : "none";
        }
      }

      checkbox.addEventListener("change", toggle);
      toggle();
    });
  }

  function closeInfoTips(except) {
    document.querySelectorAll("[data-info-tip]").forEach(function (root) {
      if (except && root === except) {
        return;
      }

      var button = root.querySelector("[data-info-tip-button]");
      var panel = root.querySelector("[data-info-tip-panel]");

      if (button) {
        button.setAttribute("aria-expanded", "false");
      }

      if (panel) {
        panel.hidden = true;
      }
    });
  }

  function initInfoTips() {
    document.querySelectorAll("[data-info-tip]").forEach(function (root) {
      var button = root.querySelector("[data-info-tip-button]");
      var panel = root.querySelector("[data-info-tip-panel]");

      if (!button || !panel) {
        return;
      }

      button.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();

        var open = button.getAttribute("aria-expanded") === "true";
        closeInfoTips(root);

        button.setAttribute("aria-expanded", open ? "false" : "true");
        panel.hidden = open;
      });

      panel.addEventListener("click", function (event) {
        event.stopPropagation();
      });
    });

    document.addEventListener("click", function () {
      closeInfoTips();
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        closeInfoTips();
      }
    });
  }

  function initPendingAcceptanceToggle() {
    document.querySelectorAll("[data-pending-acceptance]").forEach(function (button) {
      var form = button.closest("form");

      if (!form) {
        return;
      }

      var method = form.querySelector("[name='payment_method']");

      if (!method) {
        return;
      }

      function refresh() {
        button.disabled = method.value !== "etransfer";
      }

      method.addEventListener("change", refresh);
      refresh();
    });
  }

  function initCopyTargets() {
    document.querySelectorAll("[data-copy-target]").forEach(function (button) {
      button.addEventListener("click", function () {
        var targetId = button.getAttribute("data-copy-target");
        var input = targetId ? document.getElementById(targetId) : null;

        if (!input) {
          return;
        }

        var text = input.value || "";
        if (!text) {
          return;
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(function () {
            button.textContent = "Copiado";
            window.setTimeout(function () {
              button.textContent = "Copiar";
            }, 2000);
          });
          return;
        }

        input.select();
        document.execCommand("copy");
      });
    });
  }

  function initSharePrint() {
    document.querySelectorAll("[data-share-print]").forEach(function (button) {
      button.addEventListener("click", function () {
        window.print();
      });
    });
  }

  function initVariableAmountToggle() {
    var checkbox = document.querySelector("[data-variable-amount]");
    var group = document.querySelector("[data-fixed-amount-group]");

    if (!checkbox || !group) {
      return;
    }

    function refresh() {
      group.hidden = checkbox.checked;
    }

    checkbox.addEventListener("change", refresh);
    refresh();
  }

  document.addEventListener("DOMContentLoaded", function () {
    initThemeToggle();
    initSidebarToggle();
    initPasswordToggles();
    initCurrencyMasks();
    initModals();
    initAssignmentPricingForm();
    initDetailsClose();
    initConfirmForms();
    initExpenseFormToggles();
    initVariableAmountToggle();
    initCopyTargets();
    initSharePrint();
    initInfoTips();
    initPendingAcceptanceToggle();
  });
})();

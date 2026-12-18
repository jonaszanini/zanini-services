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

  function initBookStudio() {
    initBookStudioPricing();

    var studio = document.querySelector("[data-bs-studio]");
    if (!studio) {
      return;
    }

    var csrfToken = studio.getAttribute("data-bs-csrf") || "";
    var bookCode = studio.getAttribute("data-bs-book-code") || "";
    var uploadUrlTemplate = studio.getAttribute("data-bs-upload-url-template") || "";
    var totalPages = 32;
    var pages = [];

    try {
      pages = JSON.parse(studio.getAttribute("data-bs-flipbook-pages") || "[]");
      if (Array.isArray(pages) && pages.length > 0) {
        totalPages = pages.length;
      }
    } catch (err) {
      pages = [];
    }

    var SECTION_LABELS = {
      front_matter: "Front Matter",
      story_illustration: "Full-Bleed Illustration",
      story_text: "Text Page + Vignettes",
      back_matter: "Back Matter",
    };

    function getPageByNumber(pageNumber) {
      for (var i = 0; i < pages.length; i++) {
        if (Number(pages[i].page_number) === Number(pageNumber)) {
          return pages[i];
        }
      }
      return null;
    }

    function copyTextWithFallback(text, onDone) {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(onDone, function () {
          fallbackCopy(text);
          onDone();
        });
        return;
      }
      fallbackCopy(text);
      onDone();
    }

    function fallbackCopy(text) {
      var ta = document.createElement("textarea");
      ta.value = text;
      ta.setAttribute("readonly", "readonly");
      ta.style.position = "fixed";
      ta.style.opacity = "0";
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand("copy");
      } catch (e) {
        // Ignore copy failure
      }
      document.body.removeChild(ta);
    }

    function extractPageNumberFromFilename(filename) {
      var stem = String(filename || "").replace(/\.[^/.]+$/, "");
      var m = stem.match(/(?:^|[^a-zA-Z0-9])(?:page|pg|pag|p)[-_ \t]*0*(\d{1,3})(?:$|[^0-9])/i);
      if (m) {
        var n1 = parseInt(m[1], 10);
        return n1 >= 1 && n1 <= totalPages ? n1 : null;
      }
      var mPure = stem.match(/^0*(\d{1,3})$/);
      if (mPure) {
        var n2 = parseInt(mPure[1], 10);
        return n2 >= 1 && n2 <= totalPages ? n2 : null;
      }
      var stripped = stem.replace(/^[A-Za-z]\d{2}[-_ \t]+/, "");
      var mLead = stripped.match(/^0*(\d{1,3})(?:$|[^0-9])/);
      if (mLead) {
        var n3 = parseInt(mLead[1], 10);
        return n3 >= 1 && n3 <= totalPages ? n3 : null;
      }
      return null;
    }

    function refreshStudioStats() {
      var cards = studio.querySelectorAll("[data-bs-page-card]");
      var uploaded = 0;
      var printReady = 0;
      var needsUpscale = 0;

      cards.forEach(function (card) {
        if (card.getAttribute("data-bs-has-image") === "1") {
          uploaded++;
        }
        if (card.getAttribute("data-bs-print-ready") === "1") {
          printReady++;
        }
        if (card.getAttribute("data-bs-needs-upscale") === "1") {
          needsUpscale++;
        }
      });

      var uploadedEl = studio.querySelector("[data-bs-uploaded-count]");
      var readyEl = studio.querySelector("[data-bs-print-ready-count]");
      var barEl = studio.querySelector("[data-bs-progress-bar]");
      var fillEl = studio.querySelector("[data-bs-progress-fill]");
      var upscaleAllForm = studio.querySelector("[data-bs-upscale-all-form]");
      var upscaleAllCount = studio.querySelector("[data-bs-upscale-all-count]");
      var pct = totalPages > 0 ? Math.min(100, Math.round((uploaded / totalPages) * 100)) : 0;

      if (uploadedEl) uploadedEl.textContent = String(uploaded);
      if (readyEl) readyEl.textContent = String(printReady);
      if (upscaleAllCount) upscaleAllCount.textContent = String(needsUpscale);
      if (upscaleAllForm) upscaleAllForm.hidden = needsUpscale === 0;
      if (barEl) barEl.setAttribute("aria-valuenow", String(pct));
      if (fillEl) {
        fillEl.style.width = pct + "%";
        fillEl.classList.toggle("is-complete", printReady === totalPages && totalPages > 0);
      }
    }

    function renderPaperPreview(container, pageObj, isFlipbook) {
      container.innerHTML = "";
      var paper = document.createElement("div");
      paper.className = isFlipbook ? "bs-flipbook__paper" : "bs-page-preview__paper";

      var top = document.createElement("div");
      top.className = isFlipbook ? "bs-flipbook__paper-badge" : "bs-page-preview__paper-top";
      top.textContent = "Page " + pageObj.page_number + " · " + (pageObj.section_label || SECTION_LABELS[pageObj.section_type] || "");
      paper.appendChild(top);

      if (isFlipbook) {
        var body = document.createElement("div");
        body.className = "bs-flipbook__paper-body";

        var title = document.createElement("h3");
        title.className = "bs-flipbook__paper-title";
        title.textContent = pageObj.page_title || "";
        body.appendChild(title);

        var text = document.createElement("p");
        text.className = "bs-flipbook__paper-text";
        text.textContent = pageObj.page_text || "";
        body.appendChild(text);

        var uploadBtn = document.createElement("button");
        uploadBtn.type = "button";
        uploadBtn.className = "admin-btn admin-btn--sm bs-flipbook__paper-upload";
        uploadBtn.textContent = "+ Upload Image";
        uploadBtn.setAttribute("data-bs-flipbook-upload-page", String(pageObj.page_number));
        body.appendChild(uploadBtn);

        paper.appendChild(body);
      } else {
        var cardTitle = document.createElement("div");
        cardTitle.className = "bs-page-preview__paper-title";
        cardTitle.textContent = pageObj.page_title || "";
        paper.appendChild(cardTitle);

        var cardText = document.createElement("div");
        cardText.className = "bs-page-preview__paper-text";
        var rawText = pageObj.page_text || "";
        cardText.textContent = rawText.length > 160 ? rawText.slice(0, 157) + "..." : rawText;
        paper.appendChild(cardText);
      }

      if (pageObj.show_page_number) {
        var num = document.createElement("div");
        num.className = isFlipbook ? "bs-flipbook__paper-num" : "bs-page-preview__paper-num";
        num.textContent = String(pageObj.page_number);
        paper.appendChild(num);
      } else if (isFlipbook) {
        var spacer = document.createElement("div");
        spacer.className = "bs-flipbook__paper-num";
        paper.appendChild(spacer);
      }

      container.appendChild(paper);
    }

    function updateCardImageState(pageNumber, pageData) {
      var card = studio.querySelector('[data-bs-page-card="' + pageNumber + '"]');
      var pageObj = getPageByNumber(pageNumber);

      if (pageObj) {
        pageObj.image_url = pageData.image_url || null;
        pageObj.image_width = pageData.image_width ? Number(pageData.image_width) : null;
        pageObj.image_height = pageData.image_height ? Number(pageData.image_height) : null;
        pageObj.file_size_mb = pageData.file_size_mb !== null && pageData.file_size_mb !== undefined ? Number(pageData.file_size_mb) : null;
        pageObj.is_print_ready = Boolean(pageData.is_print_ready);
      }

      if (!card) {
        return;
      }

      var hasImg = Boolean(pageData.image_url);
      var isReady = Boolean(pageData.is_print_ready);
      var needsUpscale = Boolean(
        hasImg &&
          (pageData.needs_upscale !== undefined
            ? pageData.needs_upscale
            : Number(pageData.image_width || 0) < 2625 || Number(pageData.image_height || 0) < 2625)
      );
      card.setAttribute("data-bs-has-image", hasImg ? "1" : "0");
      card.setAttribute("data-bs-print-ready", isReady ? "1" : "0");
      card.setAttribute("data-bs-needs-upscale", needsUpscale ? "1" : "0");

      var previewEl = card.querySelector("[data-bs-page-preview]");
      if (previewEl) {
        if (hasImg) {
          previewEl.innerHTML = "";
          var img = document.createElement("img");
          img.src = pageData.image_url;
          img.alt = bookCode + " Page " + pageNumber + " illustration";
          img.className = "bs-page-preview__img";
          img.setAttribute("data-bs-lightbox-open", String(pageNumber));
          img.title = "Clique para ampliar";
          previewEl.appendChild(img);

          var zoomBtn = document.createElement("button");
          zoomBtn.type = "button";
          zoomBtn.className = "bs-page-preview__zoom-btn";
          zoomBtn.setAttribute("data-bs-lightbox-open", String(pageNumber));
          zoomBtn.title = "Ampliar imagem";
          zoomBtn.setAttribute("aria-label", "Ampliar imagem da Página " + pageNumber);
          zoomBtn.textContent = "\uD83D\uDD0D Ampliar";
          previewEl.appendChild(zoomBtn);
        } else if (pageObj) {
          renderPaperPreview(previewEl, pageObj, false);
        }
      }

      var dpiWrap = card.querySelector("[data-bs-dpi-badge]");
      if (dpiWrap) {
        dpiWrap.innerHTML = "";
        var badge = document.createElement("div");
        if (isReady) {
          badge.className = "bs-dpi-badge bs-dpi-badge--ok";
          badge.textContent = "\u2713 Print Ready (300 DPI)";
        } else if (hasImg) {
          badge.className = "bs-dpi-badge bs-dpi-badge--warn";
          badge.textContent = "\u26A0 Low Res (Upscale before Lulu)";
        } else {
          badge.className = "bs-dpi-badge bs-dpi-badge--empty";
          badge.textContent = "No Image Uploaded (Target: 2625\u00D72625px)";
        }
        dpiWrap.appendChild(badge);

        if (hasImg && pageData.image_width && pageData.image_height) {
          var meta = document.createElement("div");
          meta.className = "bs-dpi-meta";
          var mb = Number(pageData.file_size_mb || 0).toFixed(2);
          meta.textContent = pageData.image_width + "\u00D7" + pageData.image_height + "px \u2022 " + mb + " MB";
          dpiWrap.appendChild(meta);
        }
      }

      var uploadBtnText = card.querySelector("[data-bs-upload-btn-text]");
      if (uploadBtnText) {
        uploadBtnText.textContent = hasImg ? "Replace Image" : "Upload Image";
      }

      var deleteForm = card.querySelector("[data-bs-page-delete-form]");
      if (deleteForm) {
        deleteForm.hidden = !hasImg;
      }

      var upscaleForm = card.querySelector("[data-bs-page-upscale-form]");
      if (upscaleForm) {
        upscaleForm.hidden = !needsUpscale;
      }

      var jumpPill = studio.querySelector('[data-bs-jump-pill="' + pageNumber + '"]');
      if (jumpPill) {
        jumpPill.classList.toggle("is-ready", isReady);
        jumpPill.classList.toggle("is-low", hasImg && !isReady);
        jumpPill.classList.toggle("is-empty", !hasImg);
      }

      refreshStudioStats();
    }

    // 1. Book jumper
    var bookJumper = studio.querySelector("[data-bs-book-jump]");
    if (bookJumper) {
      bookJumper.addEventListener("change", function () {
        if (bookJumper.value) {
          window.location.assign(bookJumper.value);
        }
      });
    }

    // 2. Page section & status filters + Spread/List View Toggle
    var activeFilter = "all";
    var filterPills = studio.querySelectorAll("[data-bs-page-filters] [data-bs-filter]");
    var filterCountEl = studio.querySelector("[data-bs-filter-count]");
    var pagesListEl = studio.querySelector("[data-bs-pages-list]");
    var insertDividers = studio.querySelectorAll("[data-bs-insert-divider]");
    var viewModeBtns = studio.querySelectorAll("[data-bs-view-toggle] [data-bs-view-mode]");

    function setStudioViewMode(mode) {
      var isSpread = mode === "spread";
      if (pagesListEl) {
        pagesListEl.classList.toggle("is-spread-view", isSpread);
      }
      viewModeBtns.forEach(function (btn) {
        var active = btn.getAttribute("data-bs-view-mode") === (isSpread ? "spread" : "list");
        btn.classList.toggle("is-active", active);
        btn.setAttribute("aria-pressed", active ? "true" : "false");
      });
      try {
        localStorage.setItem("bs_studio_view_mode", isSpread ? "spread" : "list");
      } catch (err) {
        // Ignore storage errors
      }
    }

    if (viewModeBtns.length) {
      var savedMode = "list";
      try {
        savedMode = localStorage.getItem("bs_studio_view_mode") || "list";
      } catch (err) {
        savedMode = "list";
      }
      setStudioViewMode(savedMode);

      viewModeBtns.forEach(function (btn) {
        btn.addEventListener("click", function () {
          setStudioViewMode(btn.getAttribute("data-bs-view-mode") || "list");
        });
      });
    }

    function applyPageFilter() {
      var cards = studio.querySelectorAll("[data-bs-page-card]");
      var visible = 0;

      cards.forEach(function (card) {
        var section = card.getAttribute("data-bs-section") || "";
        var hasImage = card.getAttribute("data-bs-has-image") === "1";
        var printReady = card.getAttribute("data-bs-print-ready") === "1";
        var show = true;

        if (activeFilter === "front_matter") {
          show = section === "front_matter";
        } else if (activeFilter === "story") {
          show = section === "story_illustration" || section === "story_text";
        } else if (activeFilter === "back_matter") {
          show = section === "back_matter";
        } else if (activeFilter === "missing") {
          show = !hasImage;
        } else if (activeFilter === "low_res") {
          show = hasImage && !printReady;
        }

        card.hidden = !show;
        if (show) {
          visible++;
        }
      });

      var isFiltered = activeFilter !== "all";
      if (pagesListEl) {
        pagesListEl.classList.toggle("is-filtered", isFiltered);
      }
      insertDividers.forEach(function (divider) {
        divider.hidden = isFiltered;
      });

      if (filterCountEl) {
        filterCountEl.textContent = "Showing " + visible + " of " + cards.length + " pages";
      }
    }

    filterPills.forEach(function (pill) {
      pill.addEventListener("click", function () {
        activeFilter = pill.getAttribute("data-bs-filter") || "all";
        filterPills.forEach(function (p) {
          p.classList.toggle("is-active", p === pill);
        });
        applyPageFilter();
      });
    });

    // 2b. Sticky Page-Jump Quick Navigation Bar
    var jumpPills = studio.querySelectorAll("[data-bs-jump-pill]");
    var scrollTopBtn = studio.querySelector("[data-bs-scroll-top]");

    function setActiveJumpPill(pageNumber, scrollPillIntoView) {
      jumpPills.forEach(function (pill) {
        var isMatch = pill.getAttribute("data-bs-jump-pill") === String(pageNumber);
        pill.classList.toggle("is-active", isMatch);
        if (isMatch && scrollPillIntoView && pill.scrollIntoView) {
          pill.scrollIntoView({ behavior: "auto", block: "nearest", inline: "nearest" });
        }
      });
    }

    if (scrollTopBtn) {
      scrollTopBtn.addEventListener("click", function () {
        window.scrollTo({ top: 0, behavior: "smooth" });
      });
    }

    jumpPills.forEach(function (pill) {
      pill.addEventListener("click", function (e) {
        var pNum = pill.getAttribute("data-bs-jump-pill");
        var target = pNum ? document.getElementById("bs-page-" + pNum) : null;
        if (!target) {
          return;
        }
        e.preventDefault();

        if (target.hidden && activeFilter !== "all") {
          activeFilter = "all";
          filterPills.forEach(function (fp) {
            fp.classList.toggle("is-active", fp.getAttribute("data-bs-filter") === "all");
          });
          applyPageFilter();
        }

        setActiveJumpPill(pNum, false);
        target.scrollIntoView({ behavior: "smooth", block: "start" });
      });
    });

    if ("IntersectionObserver" in window && jumpPills.length) {
      var pageObserver = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              var num = entry.target.getAttribute("data-bs-page-card");
              if (num) {
                setActiveJumpPill(num, true);
              }
            }
          });
        },
        { rootMargin: "-140px 0px -65% 0px", threshold: 0 }
      );

      studio.querySelectorAll("[data-bs-page-card]").forEach(function (card) {
        pageObserver.observe(card);
      });
    }

    // 3. Copy Full Image Prompt
    studio.querySelectorAll("[data-bs-copy-prompt]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var pageNumber = parseInt(btn.getAttribute("data-bs-page-number") || "0", 10);
        var card = studio.querySelector('[data-bs-page-card="' + pageNumber + '"]');
        if (!card) {
          return;
        }

        var titleField = card.querySelector('[data-bs-field="page_title"]');
        var textField = card.querySelector('[data-bs-field="page_text"]');
        var promptField = card.querySelector('[data-bs-field="illustration_prompt"]');
        var showNumField = card.querySelector('[data-bs-field="show_page_number"]');

        var pageTitle = titleField ? titleField.value : "";
        var pageText = textField ? textField.value : "";
        var illPrompt = promptField ? promptField.value : "";
        var includeNum = showNumField ? showNumField.checked : pageNumber >= 7;

        var rule = includeNum
          ? 'Include small, discreet centered page number "' + pageNumber + '" at the bottom margin in Roboto Medium font.'
          : "Do NOT display any page number on this front-matter page.";

        var fullPrompt =
          "Create another image.\n" +
          pageTitle +
          "\n\nText:\n\"" +
          pageText +
          "\"\n\nPage Number Rule:\n" +
          rule +
          "\n\nIllustration:\n" +
          illPrompt;

        var originalHtml = btn.innerHTML;
        copyTextWithFallback(fullPrompt, function () {
          btn.textContent = "\u2713 Prompt Copied!";
          window.setTimeout(function () {
            btn.innerHTML = originalHtml;
          }, 2000);
        });
      });
    });

    // 4. Inline Page AJAX Save
    studio.querySelectorAll("[data-bs-page-form]").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        e.preventDefault();

        var card = form.closest("[data-bs-page-card]");
        var pageNumber = card ? parseInt(card.getAttribute("data-bs-page-card") || "0", 10) : 0;
        var saveBtn = form.querySelector("[data-bs-save-btn]");
        var statusEl = form.querySelector("[data-bs-save-status]");

        if (saveBtn) saveBtn.disabled = true;
        if (statusEl) {
          statusEl.className = "bs-save-status";
          statusEl.textContent = "Saving...";
        }

        fetch(form.action, {
          method: "POST",
          headers: {
            Accept: "application/json",
            "X-CSRF-TOKEN": csrfToken,
          },
          body: new FormData(form),
        })
          .then(function (resp) {
            return resp.json().then(function (data) {
              return { ok: resp.ok, data: data };
            });
          })
          .then(function (res) {
            if (!res.ok) {
              throw new Error((res.data && res.data.message) || "Save failed");
            }

            var titleInput = form.querySelector('[data-bs-field="page_title"]');
            var sectionSelect = form.querySelector('[data-bs-field="section_type"]');
            var textInput = form.querySelector('[data-bs-field="page_text"]');
            var promptInput = form.querySelector('[data-bs-field="illustration_prompt"]');
            var showNumInput = form.querySelector('[data-bs-field="show_page_number"]');

            var newTitle = titleInput ? titleInput.value : "";
            var newSection = sectionSelect ? sectionSelect.value : "";
            var newText = textInput ? textInput.value : "";
            var newPrompt = promptInput ? promptInput.value : "";
            var newShowNum = showNumInput ? showNumInput.checked : pageNumber >= 7;

            if (card) {
              card.setAttribute("data-bs-section", newSection);
              var titleBadge = card.querySelector("[data-bs-card-title]");
              var secBadge = card.querySelector("[data-bs-section-badge]");
              if (titleBadge) titleBadge.textContent = newTitle;
              if (secBadge) secBadge.textContent = SECTION_LABELS[newSection] || newSection;

              if (card.getAttribute("data-bs-has-image") !== "1") {
                var previewEl = card.querySelector("[data-bs-page-preview]");
                var tempObj = {
                  page_number: pageNumber,
                  section_type: newSection,
                  section_label: SECTION_LABELS[newSection] || newSection,
                  page_title: newTitle,
                  page_text: newText,
                  show_page_number: newShowNum,
                };
                if (previewEl) renderPaperPreview(previewEl, tempObj, false);
              }
            }

            var pageObj = getPageByNumber(pageNumber);
            if (pageObj) {
              pageObj.page_title = newTitle;
              pageObj.section_type = newSection;
              pageObj.section_label = SECTION_LABELS[newSection] || newSection;
              pageObj.page_text = newText;
              pageObj.illustration_prompt = newPrompt;
              pageObj.show_page_number = newShowNum;
            }

            if (statusEl) {
              statusEl.className = "bs-save-status is-saved";
              statusEl.textContent = "Saved!";
              window.setTimeout(function () {
                if (statusEl.textContent === "Saved!") {
                  statusEl.textContent = "";
                }
              }, 2500);
            }
          })
          .catch(function (err) {
            if (statusEl) {
              statusEl.className = "bs-save-status is-error";
              statusEl.textContent = err.message || "Error saving changes";
            }
          })
          .finally(function () {
            if (saveBtn) saveBtn.disabled = false;
          });
      });
    });

    // 5. Individual Page Image Upload & Delete
    function uploadSinglePageFile(pageNumber, file, feedbackEl, onComplete) {
      var url = uploadUrlTemplate.replace("__PAGE__", String(pageNumber));
      var formData = new FormData();
      formData.append("image", file);
      if (csrfToken) {
        formData.append("_token", csrfToken);
      }

      if (feedbackEl) {
        feedbackEl.className = "bs-upload-feedback";
        feedbackEl.textContent = "Uploading image...";
      }

      return fetch(url, {
        method: "POST",
        headers: {
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        body: formData,
      })
        .then(function (resp) {
          return resp.json().then(function (data) {
            return { ok: resp.ok, data: data };
          });
        })
        .then(function (res) {
          if (!res.ok) {
            var msg = (res.data && res.data.message) || "Upload failed";
            if (res.data && res.data.errors && res.data.errors.image) {
              msg = res.data.errors.image[0] || msg;
            }
            throw new Error(msg);
          }

          var pageData = res.data.page || res.data.data || res.data;
          if (pageData && pageData.image_url) {
            updateCardImageState(pageNumber, pageData);
            if (feedbackEl) {
              feedbackEl.className = "bs-upload-feedback is-success";
              feedbackEl.textContent = "Uploaded!";
            }
            if (onComplete) onComplete(pageData);
          } else {
            window.location.reload();
          }
          return pageData;
        })
        .catch(function (err) {
          if (feedbackEl) {
            feedbackEl.className = "bs-upload-feedback is-error";
            feedbackEl.textContent = err.message || "Upload failed";
          }
          throw err;
        });
    }

    studio.querySelectorAll("[data-bs-page-upload-form]").forEach(function (form) {
      var fileInput = form.querySelector("[data-bs-page-file-input]");
      var feedbackEl = form.querySelector("[data-bs-upload-feedback]");
      var card = form.closest("[data-bs-page-card]");
      var pageNumber = card ? parseInt(card.getAttribute("data-bs-page-card") || "0", 10) : 0;

      if (!fileInput || !pageNumber) {
        return;
      }

      fileInput.addEventListener("change", function () {
        if (!fileInput.files || !fileInput.files.length) {
          return;
        }
        var file = fileInput.files[0];
        uploadSinglePageFile(pageNumber, file, feedbackEl).catch(function () {
          // Error message already displayed in feedbackEl
        });
      });
    });

    studio.querySelectorAll("[data-bs-page-delete-form]").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        if (e.defaultPrevented) {
          return;
        }
        e.preventDefault();

        var card = form.closest("[data-bs-page-card]");
        var pageNumber = card ? parseInt(card.getAttribute("data-bs-page-card") || "0", 10) : 0;
        var btn = form.querySelector("[data-bs-delete-image-btn]");
        if (btn) btn.disabled = true;

        fetch(form.action, {
          method: "POST",
          headers: {
            Accept: "application/json",
            "X-CSRF-TOKEN": csrfToken,
          },
          body: new FormData(form),
        })
          .then(function (resp) {
            if (!resp.ok) {
              throw new Error("Delete failed");
            }
            return resp.json().catch(function () {
              return {};
            });
          })
          .then(function () {
            updateCardImageState(pageNumber, {
              image_url: null,
              image_width: null,
              image_height: null,
              file_size_mb: null,
              is_print_ready: false,
            });
          })
          .catch(function () {
            window.location.reload();
          })
          .finally(function () {
            if (btn) btn.disabled = false;
          });
      });
    });

    // 5b. Individual & Batch Auto-Upscale to Lulu 2625x2625
    studio.querySelectorAll("[data-bs-page-upscale-form]").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        e.preventDefault();

        var card = form.closest("[data-bs-page-card]");
        var pageNumber = card ? parseInt(card.getAttribute("data-bs-page-card") || "0", 10) : 0;
        var btn = form.querySelector("[data-bs-upscale-btn]");
        var feedbackEl = card ? card.querySelector("[data-bs-upload-feedback]") : null;
        var origText = btn ? btn.textContent : "";

        if (btn) {
          btn.disabled = true;
          btn.textContent = "Otimizando...";
        }
        if (feedbackEl) {
          feedbackEl.className = "bs-upload-feedback";
          feedbackEl.textContent = "Otimizando para 2625\u00D72625px...";
        }

        fetch(form.action, {
          method: "POST",
          headers: {
            Accept: "application/json",
            "X-CSRF-TOKEN": csrfToken,
          },
          body: new FormData(form),
        })
          .then(function (resp) {
            return resp.json().then(function (data) {
              return { ok: resp.ok, data: data };
            });
          })
          .then(function (res) {
            if (!res.ok || !res.data || !res.data.page) {
              throw new Error((res.data && res.data.message) || "Upscale failed");
            }
            updateCardImageState(pageNumber, res.data.page);
            if (feedbackEl) {
              feedbackEl.className = "bs-upload-feedback is-success";
              feedbackEl.textContent = "\u2713 Upscaled to 2625\u00D72625px!";
            }
          })
          .catch(function (err) {
            if (feedbackEl) {
              feedbackEl.className = "bs-upload-feedback is-error";
              feedbackEl.textContent = err.message || "Upscale failed";
            }
          })
          .finally(function () {
            if (btn) {
              btn.disabled = false;
              btn.textContent = origText;
            }
          });
      });
    });

    var upscaleAllForm = studio.querySelector("[data-bs-upscale-all-form]");
    if (upscaleAllForm) {
      upscaleAllForm.addEventListener("submit", function (e) {
        if (e.defaultPrevented) {
          return;
        }
        var btn = upscaleAllForm.querySelector("[data-bs-upscale-all-btn]");
        if (btn) {
          if (btn.disabled) {
            e.preventDefault();
            return;
          }
          btn.disabled = true;
          btn.textContent = "Otimizando imagens...";
        }
      });
    }

    // 6. JSON Import Modal
    var jsonForm = document.querySelector("[data-bs-json-form]");
    if (jsonForm) {
      var jsonInput = jsonForm.querySelector("[data-bs-json-input]");
      var jsonError = jsonForm.querySelector("[data-bs-json-error]");
      var jsonValid = jsonForm.querySelector("[data-bs-json-valid]");
      var loadJsonBtn = jsonForm.querySelector("[data-bs-load-json]");
      var formatJsonBtn = jsonForm.querySelector("[data-bs-format-json]");

      function validateJsonField(prettyFormat) {
        if (!jsonInput) return false;
        if (jsonError) {
          jsonError.hidden = true;
          jsonError.textContent = "";
        }
        if (jsonValid) {
          jsonValid.hidden = true;
          jsonValid.textContent = "";
        }

        var raw = jsonInput.value.trim();
        if (!raw) {
          if (jsonError) {
            jsonError.textContent = "Please paste a JSON payload first.";
            jsonError.hidden = false;
          }
          return false;
        }

        try {
          var parsed = JSON.parse(raw);
          if (!parsed || typeof parsed !== "object" || !Array.isArray(parsed.pages) || parsed.pages.length === 0) {
            throw new Error('JSON must contain a non-empty "pages" array.');
          }
          if (parsed.book_code && String(parsed.book_code).toUpperCase() !== bookCode.toUpperCase()) {
            throw new Error('JSON "book_code" (' + parsed.book_code + ') does not match current book (' + bookCode + ").");
          }
          if (prettyFormat) {
            jsonInput.value = JSON.stringify(parsed, null, 2);
          }
          if (jsonValid) {
            jsonValid.textContent = "\u2713 Valid JSON (" + parsed.pages.length + " pages ready to upsert).";
            jsonValid.hidden = false;
          }
          return true;
        } catch (err) {
          if (jsonError) {
            jsonError.textContent = "Invalid JSON: " + err.message;
            jsonError.hidden = false;
          }
          return false;
        }
      }

      if (loadJsonBtn && jsonInput) {
        loadJsonBtn.addEventListener("click", function () {
          jsonInput.value = loadJsonBtn.getAttribute("data-bs-load-json") || "";
          validateJsonField(true);
        });
      }

      if (formatJsonBtn) {
        formatJsonBtn.addEventListener("click", function () {
          validateJsonField(true);
        });
      }

      jsonForm.addEventListener("submit", function (e) {
        if (!validateJsonField(false)) {
          e.preventDefault();
        }
      });
    }

    // 7. Batch Upload Drag & Drop + Sequential Upload
    var batchForm = document.querySelector("[data-bs-batch-form]");
    if (batchForm) {
      var dropzone = batchForm.querySelector("[data-bs-dropzone]");
      var batchInput = batchForm.querySelector("[data-bs-batch-input]");
      var previewList = batchForm.querySelector("[data-bs-batch-preview]");
      var progressWrap = batchForm.querySelector("[data-bs-batch-progress]");
      var progressLabel = batchForm.querySelector("[data-bs-batch-progress-label]");
      var progressPct = batchForm.querySelector("[data-bs-batch-progress-pct]");
      var progressFill = batchForm.querySelector("[data-bs-batch-progress-fill]");
      var startAjaxBtn = batchForm.querySelector("[data-bs-batch-ajax-start]");
      var batchQueue = [];

      function renderBatchFiles(fileList) {
        batchQueue = [];
        if (!previewList) return;
        previewList.innerHTML = "";

        var files = Array.prototype.slice.call(fileList || []).slice(0, 32);
        if (!files.length) {
          previewList.hidden = true;
          if (startAjaxBtn) startAjaxBtn.disabled = true;
          return;
        }

        var matchedCount = 0;
        files.forEach(function (file, idx) {
          var pageNum = extractPageNumberFromFilename(file.name);
          var sizeMb = file.size / 1048576;
          var tooLarge = sizeMb > 25;
          var isMatched = pageNum !== null && !tooLarge;

          var item = document.createElement("div");
          item.className = "bs-batch-item";
          item.setAttribute("data-bs-batch-idx", String(idx));

          var nameEl = document.createElement("span");
          nameEl.className = "bs-batch-item__name";
          nameEl.textContent = file.name;
          item.appendChild(nameEl);

          var metaEl = document.createElement("span");
          metaEl.className = "bs-batch-item__meta";

          var sizeSpan = document.createElement("span");
          sizeSpan.textContent = sizeMb.toFixed(2) + " MB";
          metaEl.appendChild(sizeSpan);

          var statusSpan = document.createElement("span");
          statusSpan.className = "bs-batch-item__status";
          statusSpan.setAttribute("data-bs-batch-item-status", String(idx));

          if (tooLarge) {
            statusSpan.classList.add("bs-batch-item__status--error");
            statusSpan.textContent = "\u2717 Exceeds 25 MB";
          } else if (pageNum === null) {
            statusSpan.classList.add("bs-batch-item__status--warn");
            statusSpan.textContent = "\u26A0 Unmatched filename";
          } else {
            statusSpan.classList.add("bs-batch-item__status--ok");
            statusSpan.textContent = "\u2192 Page " + pageNum;
            matchedCount++;
          }

          metaEl.appendChild(statusSpan);
          item.appendChild(metaEl);
          previewList.appendChild(item);

          batchQueue.push({
            idx: idx,
            file: file,
            pageNumber: pageNum,
            valid: isMatched,
            statusEl: statusSpan,
          });
        });

        previewList.hidden = false;
        if (startAjaxBtn) {
          startAjaxBtn.disabled = matchedCount === 0;
        }
      }

      if (batchInput) {
        batchInput.addEventListener("change", function () {
          renderBatchFiles(batchInput.files);
        });
      }

      if (dropzone && batchInput) {
        ["dragenter", "dragover"].forEach(function (evtName) {
          dropzone.addEventListener(evtName, function (e) {
            e.preventDefault();
            dropzone.classList.add("is-dragover");
          });
        });

        ["dragleave", "drop"].forEach(function (evtName) {
          dropzone.addEventListener(evtName, function (e) {
            e.preventDefault();
            dropzone.classList.remove("is-dragover");
          });
        });

        dropzone.addEventListener("drop", function (e) {
          if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
            try {
              batchInput.files = e.dataTransfer.files;
            } catch (err) {
              // Ignore readonly FileList assignment in older browsers; queue still works
            }
            renderBatchFiles(e.dataTransfer.files);
          }
        });
      }

      if (startAjaxBtn) {
        startAjaxBtn.addEventListener("click", function () {
          var items = batchQueue.filter(function (entry) {
            return entry.valid;
          });
          if (!items.length) {
            return;
          }

          startAjaxBtn.disabled = true;
          if (progressWrap) progressWrap.hidden = false;

          var completed = 0;
          var failed = 0;

          function updateBar() {
            var pct = Math.round((completed / items.length) * 100);
            if (progressLabel) {
              progressLabel.textContent = "Uploading " + completed + " / " + items.length + "...";
            }
            if (progressPct) progressPct.textContent = pct + "%";
            if (progressFill) progressFill.style.width = pct + "%";
          }

          function next(index) {
            if (index >= items.length) {
              if (progressLabel) {
                progressLabel.textContent =
                  failed === 0
                    ? "Completed " + items.length + " / " + items.length + " uploads!"
                    : "Finished with " + (items.length - failed) + " uploaded, " + failed + " failed.";
              }
              if (progressFill) {
                progressFill.classList.toggle("is-complete", failed === 0);
              }
              startAjaxBtn.disabled = false;
              return;
            }

            var entry = items[index];
            entry.statusEl.className = "bs-batch-item__status";
            entry.statusEl.textContent = "Uploading to Page " + entry.pageNumber + "...";

            uploadSinglePageFile(entry.pageNumber, entry.file, null)
              .then(function () {
                entry.statusEl.className = "bs-batch-item__status bs-batch-item__status--ok";
                entry.statusEl.textContent = "\u2713 Page " + entry.pageNumber + " saved";
              })
              .catch(function (err) {
                failed++;
                entry.statusEl.className = "bs-batch-item__status bs-batch-item__status--error";
                entry.statusEl.textContent = "\u2717 " + (err.message || "Error");
              })
              .finally(function () {
                completed++;
                updateBar();
                next(index + 1);
              });
          }

          updateBar();
          next(0);
        });
      }
    }

    // 8. Flipbook Emulator
    var flipModal = document.querySelector("[data-bs-flipbook-modal]");
    var flipDialog = flipModal ? flipModal.querySelector("[data-bs-flipbook-dialog]") : null;
    var flipLeft = flipModal ? flipModal.querySelector("[data-bs-flipbook-left]") : null;
    var flipRight = flipModal ? flipModal.querySelector("[data-bs-flipbook-right]") : null;
    var flipIndicator = flipModal ? flipModal.querySelector("[data-bs-flipbook-indicator]") : null;
    var flipJump = flipModal ? flipModal.querySelector("[data-bs-flipbook-jump]") : null;
    var flipPrev = flipModal ? flipModal.querySelector("[data-bs-flipbook-prev]") : null;
    var flipNext = flipModal ? flipModal.querySelector("[data-bs-flipbook-next]") : null;
    var flipFullscreen = flipModal ? flipModal.querySelector("[data-bs-flipbook-fullscreen]") : null;
    var currentSpread = 0;
    var totalSpreads = totalPages <= 1 ? 1 : 1 + Math.ceil((totalPages - 1) / 2);

    function spreadPages(spreadIndex) {
      if (spreadIndex === 0) {
        return { left: null, right: totalPages >= 1 ? 1 : null };
      }
      var leftNum = spreadIndex * 2;
      var rightNum = leftNum + 1;
      return {
        left: leftNum <= totalPages ? leftNum : null,
        right: rightNum <= totalPages ? rightNum : null,
      };
    }

    function renderFlipSlot(slotEl, pageNumber, sideLabel) {
      if (!slotEl) return;
      slotEl.innerHTML = "";

      if (pageNumber === null) {
        var cover = document.createElement("div");
        cover.className = "bs-flipbook__cover-back";
        var strong = document.createElement("strong");
        strong.textContent = sideLabel;
        var span = document.createElement("span");
        span.textContent = bookCode + " · 8.5\" \u00D7 8.5\" Square Edition";
        cover.appendChild(strong);
        cover.appendChild(span);
        slotEl.appendChild(cover);
        return;
      }

      var pageObj = getPageByNumber(pageNumber);
      if (!pageObj) return;

      var wrap = document.createElement("div");
      wrap.className = "bs-flipbook__page";

      var tag = document.createElement("span");
      tag.className = "bs-flipbook__page-tag";
      tag.textContent = "p. " + pageObj.page_number;
      wrap.appendChild(tag);

      if (pageObj.image_url) {
        var overlay = document.createElement("div");
        overlay.className = "bs-flipbook__page-overlay";
        overlay.appendChild(tag);

        var replaceBtn = document.createElement("button");
        replaceBtn.type = "button";
        replaceBtn.className = "bs-flipbook__replace-btn";
        replaceBtn.textContent = "Replace Image";
        replaceBtn.title = "Replace image for Page " + pageObj.page_number;
        replaceBtn.setAttribute("data-bs-flipbook-upload-page", String(pageObj.page_number));
        overlay.appendChild(replaceBtn);

        wrap.appendChild(overlay);

        var img = document.createElement("img");
        img.src = pageObj.image_url;
        img.alt = "Page " + pageObj.page_number;
        img.className = "bs-flipbook__page-img";
        wrap.appendChild(img);
      } else {
        renderPaperPreview(wrap, pageObj, true);
        wrap.insertBefore(tag, wrap.firstChild);
      }

      slotEl.appendChild(wrap);
    }

    function renderSpread(spreadIndex) {
      currentSpread = Math.max(0, Math.min(totalSpreads - 1, spreadIndex));
      var pair = spreadPages(currentSpread);

      renderFlipSlot(flipLeft, pair.left, "Front Cover Outside");
      renderFlipSlot(flipRight, pair.right, "Back Cover Outside");

      if (flipIndicator) {
        var label = "Spread " + (currentSpread + 1) + " of " + totalSpreads + " · ";
        if (pair.left === null) {
          label += "Page 1 (Title / Cover)";
        } else if (pair.right === null) {
          label += "Page " + pair.left + " (Back Matter)";
        } else {
          label += "Pages " + pair.left + "\u2013" + pair.right;
        }
        flipIndicator.textContent = label;
      }

      if (flipJump) {
        var jumpTarget = pair.right !== null && pair.left === null ? pair.right : pair.left;
        if (jumpTarget) {
          flipJump.value = String(jumpTarget);
        }
      }

      if (flipPrev) flipPrev.disabled = currentSpread === 0;
      if (flipNext) flipNext.disabled = currentSpread >= totalSpreads - 1;
    }

    function syncFullscreenButton() {
      if (!flipFullscreen || !flipDialog) return;
      var active = Boolean(document.fullscreenElement === flipDialog || flipDialog.classList.contains("is-fullscreen"));
      flipFullscreen.textContent = active ? "\u2715 Exit Fullscreen" : "\u26F6 Fullscreen Preview";
      flipFullscreen.setAttribute("aria-pressed", active ? "true" : "false");
    }

    function openFlipbook() {
      if (!flipModal) return;
      flipModal.classList.add("is-open");
      flipModal.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";
      syncFullscreenButton();
      renderSpread(currentSpread);
    }

    function closeFlipbook() {
      if (!flipModal) return;
      if (document.fullscreenElement && document.exitFullscreen) {
        document.exitFullscreen().catch(function () {});
      }
      if (flipDialog) {
        flipDialog.classList.remove("is-fullscreen");
      }
      syncFullscreenButton();
      flipModal.classList.remove("is-open");
      flipModal.setAttribute("aria-hidden", "true");
      document.body.style.overflow = "";
    }

    studio.querySelectorAll("[data-bs-flipbook-open]").forEach(function (btn) {
      btn.addEventListener("click", openFlipbook);
    });

    if (flipModal) {
      flipModal.querySelectorAll("[data-bs-flipbook-close]").forEach(function (btn) {
        btn.addEventListener("click", closeFlipbook);
      });

      if (flipPrev) {
        flipPrev.addEventListener("click", function () {
          renderSpread(currentSpread - 1);
        });
      }

      if (flipNext) {
        flipNext.addEventListener("click", function () {
          renderSpread(currentSpread + 1);
        });
      }

      if (flipJump) {
        flipJump.addEventListener("change", function () {
          var pNum = parseInt(flipJump.value || "1", 10);
          var targetSpread = pNum <= 1 ? 0 : Math.floor(pNum / 2);
          renderSpread(targetSpread);
        });
      }

      if (flipFullscreen && flipDialog) {
        flipFullscreen.addEventListener("click", function () {
          if (document.fullscreenElement) {
            document.exitFullscreen()
              .then(syncFullscreenButton)
              .catch(function () {
                flipDialog.classList.remove("is-fullscreen");
                syncFullscreenButton();
              });
            return;
          }
          if (flipDialog.classList.contains("is-fullscreen")) {
            flipDialog.classList.remove("is-fullscreen");
            syncFullscreenButton();
            return;
          }
          if (flipDialog.requestFullscreen) {
            flipDialog.requestFullscreen()
              .then(syncFullscreenButton)
              .catch(function () {
                flipDialog.classList.toggle("is-fullscreen");
                syncFullscreenButton();
              });
          } else {
            flipDialog.classList.toggle("is-fullscreen");
            syncFullscreenButton();
          }
        });

        document.addEventListener("fullscreenchange", function () {
          if (!document.fullscreenElement) {
            flipDialog.classList.remove("is-fullscreen");
          }
          syncFullscreenButton();
        });
      }

      // Quick + Upload Image inside Flipbook
      flipModal.addEventListener("click", function (e) {
        var trigger = e.target.closest("[data-bs-flipbook-upload-page]");
        if (!trigger) return;
        var pNum = parseInt(trigger.getAttribute("data-bs-flipbook-upload-page") || "0", 10);
        if (!pNum) return;

        var picker = document.createElement("input");
        picker.type = "file";
        picker.accept = "image/png,image/jpeg,image/webp";
        picker.addEventListener("change", function () {
          if (!picker.files || !picker.files.length) return;
          var origLabel = trigger.textContent;
          trigger.disabled = true;
          trigger.textContent = "Uploading...";
          uploadSinglePageFile(pNum, picker.files[0], null, function () {
            renderSpread(currentSpread);
          }).catch(function () {
            trigger.disabled = false;
            trigger.textContent = origLabel;
          });
        });
        picker.click();
      });

      document.addEventListener("keydown", function (e) {
        if (!flipModal.classList.contains("is-open")) {
          return;
        }
        var tag = document.activeElement ? document.activeElement.tagName : "";
        if (e.key === "Escape") {
          closeFlipbook();
        } else if (e.key === "ArrowLeft" && tag !== "SELECT" && tag !== "INPUT" && tag !== "TEXTAREA") {
          e.preventDefault();
          renderSpread(currentSpread - 1);
        } else if (e.key === "ArrowRight" && tag !== "SELECT" && tag !== "INPUT" && tag !== "TEXTAREA") {
          e.preventDefault();
          renderSpread(currentSpread + 1);
        }
      });
    }

    // 9. Image Zoom Lightbox Modal
    var lightboxModal = document.querySelector("[data-bs-lightbox-modal]");
    if (lightboxModal) {
      var lbImg = lightboxModal.querySelector("[data-bs-lightbox-img]");
      var lbTitle = lightboxModal.querySelector("[data-bs-lightbox-title]");
      var lbPagePill = lightboxModal.querySelector("[data-bs-lightbox-page-pill]");
      var lbMeta = lightboxModal.querySelector("[data-bs-lightbox-meta]");
      var lbCounter = lightboxModal.querySelector("[data-bs-lightbox-counter]");
      var lbPrevBtns = lightboxModal.querySelectorAll("[data-bs-lightbox-prev]");
      var lbNextBtns = lightboxModal.querySelectorAll("[data-bs-lightbox-next]");
      var lbCloseBtns = lightboxModal.querySelectorAll("[data-bs-lightbox-close]");
      var lbReplaceBtn = lightboxModal.querySelector("[data-bs-lightbox-replace]");
      var currentLightboxPage = null;

      var getPagesWithImages = function () {
        var list = [];
        for (var i = 0; i < pages.length; i++) {
          if (pages[i] && pages[i].image_url) {
            list.push(pages[i]);
          }
        }
        list.sort(function (a, b) {
          return Number(a.page_number) - Number(b.page_number);
        });
        return list;
      };

      var renderLightboxPage = function (pageNumber) {
        var imagePages = getPagesWithImages();
        if (!imagePages.length) {
          closeLightbox();
          return;
        }

        var idx = -1;
        for (var i = 0; i < imagePages.length; i++) {
          if (Number(imagePages[i].page_number) === Number(pageNumber)) {
            idx = i;
            break;
          }
        }
        if (idx === -1) {
          idx = 0;
        }

        var page = imagePages[idx];
        currentLightboxPage = Number(page.page_number);

        if (lbImg) {
          lbImg.src = page.image_url;
          lbImg.alt = bookCode + " Page " + currentLightboxPage + " illustration";
        }
        if (lbPagePill) {
          lbPagePill.textContent = "Page " + currentLightboxPage;
        }
        if (lbTitle) {
          lbTitle.textContent = page.page_title || ("Page " + currentLightboxPage);
        }
        if (lbMeta) {
          var dims = page.image_width && page.image_height
            ? page.image_width + "\u00d7" + page.image_height + "px"
            : "Dimensões pendentes";
          var size = page.file_size_mb !== null && page.file_size_mb !== undefined
            ? " \u2022 " + Number(page.file_size_mb).toFixed(2) + " MB"
            : "";
          var dpiStatus = page.is_print_ready ? "Print Ready (300 DPI)" : "Low Res";
          lbMeta.textContent = dims + size + " \u2022 " + dpiStatus;
        }
        if (lbCounter) {
          lbCounter.textContent = (idx + 1) + " de " + imagePages.length + " imagens (P\u00e1g. " + currentLightboxPage + ")";
        }

        var disablePrev = idx <= 0;
        var disableNext = idx >= imagePages.length - 1;
        lbPrevBtns.forEach(function (btn) {
          btn.disabled = disablePrev;
        });
        lbNextBtns.forEach(function (btn) {
          btn.disabled = disableNext;
        });
      };

      var openLightbox = function (pageNumber) {
        var targetPage = getPageByNumber(pageNumber);
        if (!targetPage || !targetPage.image_url) {
          return;
        }
        renderLightboxPage(pageNumber);
        lightboxModal.classList.add("is-open");
        lightboxModal.setAttribute("aria-hidden", "false");
        document.body.classList.add("admin-modal-open");
      };

      var closeLightbox = function () {
        lightboxModal.classList.remove("is-open");
        lightboxModal.setAttribute("aria-hidden", "true");
        currentLightboxPage = null;
        if (!document.querySelector(".admin-modal.is-open") && (!flipModal || !flipModal.classList.contains("is-open"))) {
          document.body.classList.remove("admin-modal-open");
        }
      };

      var stepLightbox = function (delta) {
        var imagePages = getPagesWithImages();
        if (!imagePages.length) {
          return;
        }
        var currentIdx = 0;
        for (var i = 0; i < imagePages.length; i++) {
          if (Number(imagePages[i].page_number) === Number(currentLightboxPage)) {
            currentIdx = i;
            break;
          }
        }
        var targetIdx = currentIdx + delta;
        if (targetIdx < 0 || targetIdx >= imagePages.length) {
          return;
        }
        renderLightboxPage(imagePages[targetIdx].page_number);
      };

      studio.addEventListener("click", function (e) {
        var trigger = e.target.closest("[data-bs-lightbox-open]");
        if (!trigger) {
          return;
        }
        var pNum = parseInt(trigger.getAttribute("data-bs-lightbox-open") || "0", 10);
        if (!pNum) {
          return;
        }
        e.preventDefault();
        openLightbox(pNum);
      });

      lbPrevBtns.forEach(function (btn) {
        btn.addEventListener("click", function () {
          stepLightbox(-1);
        });
      });

      lbNextBtns.forEach(function (btn) {
        btn.addEventListener("click", function () {
          stepLightbox(1);
        });
      });

      lbCloseBtns.forEach(function (btn) {
        btn.addEventListener("click", closeLightbox);
      });

      if (lbReplaceBtn) {
        lbReplaceBtn.addEventListener("click", function () {
          if (!currentLightboxPage) {
            return;
          }
          var pNum = currentLightboxPage;
          var picker = document.createElement("input");
          picker.type = "file";
          picker.accept = "image/png,image/jpeg,image/webp";
          picker.addEventListener("change", function () {
            if (!picker.files || !picker.files.length) {
              return;
            }
            var origLabel = lbReplaceBtn.textContent;
            lbReplaceBtn.disabled = true;
            lbReplaceBtn.textContent = "Uploading...";
            uploadSinglePageFile(pNum, picker.files[0], null, function () {
              lbReplaceBtn.disabled = false;
              lbReplaceBtn.textContent = origLabel;
              renderLightboxPage(pNum);
            }).catch(function () {
              lbReplaceBtn.disabled = false;
              lbReplaceBtn.textContent = origLabel;
            });
          });
          picker.click();
        });
      }

      document.addEventListener("keydown", function (e) {
        if (!lightboxModal.classList.contains("is-open")) {
          return;
        }
        var tag = document.activeElement ? document.activeElement.tagName : "";
        if (e.key === "Escape") {
          e.preventDefault();
          closeLightbox();
        } else if (e.key === "ArrowLeft" && tag !== "SELECT" && tag !== "INPUT" && tag !== "TEXTAREA") {
          e.preventDefault();
          stepLightbox(-1);
        } else if (e.key === "ArrowRight" && tag !== "SELECT" && tag !== "INPUT" && tag !== "TEXTAREA") {
          e.preventDefault();
          stepLightbox(1);
        }
      });
    }
  }

  function initBookStudioPricing() {
    var calc = document.querySelector("[data-bs-pricing-calc]");
    if (!calc) {
      return;
    }

    var colorCost = parseFloat(calc.getAttribute("data-bs-color-cost") || "4.00") || 4.0;
    var bwCost = parseFloat(calc.getAttribute("data-bs-bw-cost") || "2.15") || 2.15;

    var priceInput = calc.querySelector("[data-bs-calc-price]");
    var shippingInput = calc.querySelector("[data-bs-calc-shipping]");
    var colorInput = calc.querySelector("[data-bs-calc-color]");
    var bwInput = calc.querySelector("[data-bs-calc-bw]");
    var feePctInput = calc.querySelector("[data-bs-calc-fee-pct]");
    var feeFixedInput = calc.querySelector("[data-bs-calc-fee-fixed]");

    var outRevenue = calc.querySelector("[data-bs-out-revenue]");
    var outPrint = calc.querySelector("[data-bs-out-print]");
    var outFees = calc.querySelector("[data-bs-out-fees]");
    var outShipping = calc.querySelector("[data-bs-out-shipping]");
    var outProfit = calc.querySelector("[data-bs-out-profit]");
    var outMargin = calc.querySelector("[data-bs-out-margin]");

    function numVal(input) {
      var v = input ? parseFloat(input.value) : 0;
      return isNaN(v) ? 0 : Math.max(0, v);
    }

    function recalc() {
      var price = numVal(priceInput);
      var shipping = numVal(shippingInput);
      var colorQty = Math.round(numVal(colorInput));
      var bwQty = Math.round(numVal(bwInput));
      var feePct = numVal(feePctInput);
      var feeFixed = numVal(feeFixedInput);

      var printCost = colorQty * colorCost + bwQty * bwCost;
      var fees = price > 0 ? price * (feePct / 100) + feeFixed : 0;
      var profit = price - printCost - fees - shipping;
      var margin = price > 0 ? (profit / price) * 100 : 0;

      if (outRevenue) outRevenue.textContent = "$" + price.toFixed(2);
      if (outPrint) outPrint.textContent = "$" + printCost.toFixed(2);
      if (outFees) outFees.textContent = "$" + fees.toFixed(2);
      if (outShipping) outShipping.textContent = "$" + shipping.toFixed(2);
      if (outProfit) {
        outProfit.textContent = (profit < 0 ? "-$" : "$") + Math.abs(profit).toFixed(2);
        outProfit.classList.toggle("admin-stat__value--positive", profit >= 0);
        outProfit.classList.toggle("admin-stat__value--negative", profit < 0);
      }
      if (outMargin) outMargin.textContent = margin.toFixed(1) + "%";
    }

    [priceInput, shippingInput, colorInput, bwInput, feePctInput, feeFixedInput].forEach(function (input) {
      if (input) {
        input.addEventListener("input", recalc);
      }
    });

    document.querySelectorAll("[data-bs-calc-preset]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        if (priceInput) priceInput.value = btn.getAttribute("data-bs-preset-price") || "14.99";
        if (colorInput) colorInput.value = btn.getAttribute("data-bs-preset-color") || "1";
        if (bwInput) bwInput.value = btn.getAttribute("data-bs-preset-bw") || "0";

        document.querySelectorAll(".bs-calc-presets [data-bs-calc-preset]").forEach(function (p) {
          p.classList.toggle("is-active", p === btn);
        });

        recalc();
      });
    });

    recalc();
  }

  function initBookStudioPipeline() {
    var pipe = document.querySelector("[data-bs-pipeline]");
    if (!pipe) {
      return;
    }

    var csrfToken = pipe.getAttribute("data-bs-csrf") || "";

    function copySnippet(text, btn) {
      var orig = btn.textContent;
      function finish() {
        btn.textContent = "\u2713 Copiado!";
        window.setTimeout(function () {
          btn.textContent = orig;
        }, 1800);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(finish, function () {
          fallbackCopySnippet(text);
          finish();
        });
        return;
      }
      fallbackCopySnippet(text);
      finish();
    }

    function fallbackCopySnippet(text) {
      var ta = document.createElement("textarea");
      ta.value = text;
      ta.setAttribute("readonly", "readonly");
      ta.style.position = "fixed";
      ta.style.opacity = "0";
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand("copy");
      } catch (err) {
        // Ignore copy error
      }
      document.body.removeChild(ta);
    }

    // 1. Pipeline switcher
    var jump = pipe.querySelector("[data-bs-pipeline-jump]");
    if (jump) {
      jump.addEventListener("change", function () {
        if (jump.value) {
          window.location.assign(jump.value);
        }
      });
    }

    // 2. New Pipeline modal scope toggle
    var scopeSelect = document.querySelector("[data-bs-new-pipe-scope]");
    var bundleGroup = document.querySelector("[data-bs-new-pipe-bundle-group]");
    var singleGroup = document.querySelector("[data-bs-new-pipe-single-group]");
    if (scopeSelect && bundleGroup && singleGroup) {
      function syncNewPipeScope() {
        var isSingle = scopeSelect.value === "book";
        bundleGroup.hidden = isSingle;
        singleGroup.hidden = !isSingle;
      }
      scopeSelect.addEventListener("change", syncNewPipeScope);
      syncNewPipeScope();
    }

    // 3. Stage tab switcher
    var stageTabs = pipe.querySelectorAll("[data-bs-stage-tab]");
    var stagePanels = pipe.querySelectorAll("[data-bs-stage-panel]");

    function activateStage(stageNum) {
      stageTabs.forEach(function (tab) {
        var active = tab.getAttribute("data-bs-stage-tab") === String(stageNum);
        tab.classList.toggle("is-active", active);
        tab.setAttribute("aria-pressed", active ? "true" : "false");
      });
      stagePanels.forEach(function (panel) {
        panel.hidden = panel.getAttribute("data-bs-stage-panel") !== String(stageNum);
      });
      pipe.querySelectorAll("[data-bs-pipe-redirect-stage]").forEach(function (inp) {
        inp.value = String(stageNum);
      });
      if (window.history && window.history.replaceState) {
        try {
          var url = new URL(window.location.href);
          url.searchParams.set("stage", String(stageNum));
          window.history.replaceState({}, "", url.toString());
        } catch (err) {
          // Ignore URL update failures
        }
      }
    }

    stageTabs.forEach(function (tab) {
      tab.addEventListener("click", function () {
        var targetStage = tab.getAttribute("data-bs-stage-tab");
        if (targetStage) {
          activateStage(targetStage);
        }
      });
    });

    // 4. Interactive Checklist Persistence (AJAX + summary update)
    function applyPipelineSummary(summary) {
      if (!summary) return;
      var pctEl = pipe.querySelector("[data-bs-pipe-overall-pct]");
      var pctBarEl = pipe.querySelector("[data-bs-pipe-overall-pct-bar]");
      var completedEl = pipe.querySelector("[data-bs-pipe-completed-count]");
      var totalEl = pipe.querySelector("[data-bs-pipe-total-count]");
      var stageLabelEl = pipe.querySelector("[data-bs-pipe-current-stage-label]");
      var barEl = pipe.querySelector("[data-bs-pipe-progress-bar]");
      var fillEl = pipe.querySelector("[data-bs-pipe-progress-fill]");

      if (pctEl) pctEl.textContent = summary.overall_percent + "%";
      if (pctBarEl) pctBarEl.textContent = summary.overall_percent + "%";
      if (completedEl) completedEl.textContent = String(summary.completed_items);
      if (totalEl) totalEl.textContent = String(summary.total_items);
      if (stageLabelEl && summary.current_stage_label) stageLabelEl.textContent = summary.current_stage_label;
      if (barEl) barEl.setAttribute("aria-valuenow", String(summary.overall_percent));
      if (fillEl) {
        fillEl.style.width = summary.overall_percent + "%";
        fillEl.classList.toggle("is-complete", summary.overall_percent === 100);
      }

      if (summary.stages) {
        Object.keys(summary.stages).forEach(function (key) {
          var st = summary.stages[key];
          var tab = pipe.querySelector('[data-bs-stage-tab="' + st.number + '"]');
          var countEl = pipe.querySelector('[data-bs-stage-tab-count="' + st.number + '"]');
          if (countEl) countEl.textContent = st.completed + "/" + st.total;
          if (tab) tab.classList.toggle("is-complete", Boolean(st.is_complete));
        });
      }
    }

    function submitChecklistForm(form) {
      var statusEl = form.querySelector("[data-bs-pipe-save-status]");
      var badgeEl = form.querySelector("[data-bs-pipe-item-badge]");
      var dateEl = form.querySelector("[data-bs-pipe-item-date]");
      var saveBtn = form.querySelector("[data-bs-pipe-save-btn]");

      if (saveBtn) saveBtn.disabled = true;
      if (statusEl) {
        statusEl.className = "bs-save-status";
        statusEl.textContent = "Salvando...";
      }

      return fetch(form.action, {
        method: "POST",
        headers: {
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        body: new FormData(form),
      })
        .then(function (resp) {
          return resp.json().then(function (data) {
            return { ok: resp.ok, data: data };
          });
        })
        .then(function (res) {
          if (!res.ok || !res.data || !res.data.item) {
            throw new Error((res.data && res.data.message) || "Falha ao salvar");
          }
          var item = res.data.item;
          form.classList.toggle("is-done", Boolean(item.is_completed));
          if (badgeEl) {
            badgeEl.textContent = item.is_completed ? "Conclu\u00EDdo" : "Pendente";
            badgeEl.className = "admin-badge " + (item.is_completed ? "admin-badge--active" : "admin-badge--archived");
          }
          if (dateEl) {
            dateEl.textContent = item.is_completed && item.completed_at_formatted ? "em " + item.completed_at_formatted : "";
          }
          applyPipelineSummary(res.data.summary);

          if (statusEl) {
            statusEl.className = "bs-save-status is-saved";
            statusEl.textContent = "Salvo!";
            window.setTimeout(function () {
              if (statusEl.textContent === "Salvo!") statusEl.textContent = "";
            }, 2200);
          }
        })
        .catch(function (err) {
          if (statusEl) {
            statusEl.className = "bs-save-status is-error";
            statusEl.textContent = err.message || "Erro ao salvar";
          }
        })
        .finally(function () {
          if (saveBtn) saveBtn.disabled = false;
        });
    }

    pipe.querySelectorAll("[data-bs-pipe-item]").forEach(function (form) {
      var checkbox = form.querySelector("[data-bs-pipe-checkbox]");
      if (checkbox) {
        checkbox.addEventListener("change", function () {
          submitChecklistForm(form);
        });
      }
      form.addEventListener("submit", function (e) {
        e.preventDefault();
        submitChecklistForm(form);
      });
    });

    // 5. Copyable hooks / keywords
    pipe.querySelectorAll("[data-bs-copy-text]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        copySnippet(btn.getAttribute("data-bs-copy-text") || "", btn);
      });
    });

    // 6. Interactive CAD$ Margin Calculator (Stage 4)
    var pricingForm = pipe.querySelector("[data-bs-pipe-pricing-form]");
    if (pricingForm) {
      var stripePctInput = pricingForm.querySelector("[data-bs-pipe-stripe-pct]");
      var stripeFixedInput = pricingForm.querySelector("[data-bs-pipe-stripe-fixed]");

      function formatCadPt(val) {
        return "CAD$ " + val.toFixed(2).replace(".", ",");
      }

      function recalcCadPricing() {
        var stripePct = parseFloat(stripePctInput ? stripePctInput.value : "2.9") || 0;
        var stripeFixed = parseFloat(stripeFixedInput ? stripeFixedInput.value : "0.30") || 0;

        pricingForm.querySelectorAll("[data-bs-pipe-tier]").forEach(function (tierBox) {
          var tierKey = tierBox.getAttribute("data-bs-pipe-tier");
          var costInput = tierBox.querySelector('[data-bs-pipe-tier-cost="' + tierKey + '"]');
          var unitCost = parseFloat(costInput ? costInput.value : "0") || 0;
          var p1Input = tierBox.querySelector('[data-bs-pipe-price="' + tierKey + '-1"]');
          var baseUnitPrice = parseFloat(p1Input ? p1Input.value : "0") || 0;

          [1, 2, 3].forEach(function (qty) {
            var row = tierBox.querySelector('[data-bs-pipe-row="' + tierKey + "-" + qty + '"]');
            if (!row) return;
            var priceInput = row.querySelector('[data-bs-pipe-price="' + tierKey + "-" + qty + '"]');
            var price = parseFloat(priceInput ? priceInput.value : "0") || 0;
            var perBook = qty > 0 ? price / qty : 0;
            var savings = qty > 1 && baseUnitPrice > 0 ? Math.max(0, Math.round((1 - perBook / baseUnitPrice) * 100)) : 0;
            var printTotal = Math.round(unitCost * qty * 100) / 100;
            var stripeFee = Math.round((price * (stripePct / 100) + stripeFixed) * 100) / 100;
            var netProfit = Math.round((price - printTotal - stripeFee) * 100) / 100;

            var perBookEl = row.querySelector("[data-bs-pipe-per-book]");
            var savingsEl = row.querySelector("[data-bs-pipe-savings]");
            var printTotalEl = row.querySelector("[data-bs-pipe-print-total]");
            var stripeEl = row.querySelector("[data-bs-pipe-stripe-fee]");
            var netEl = row.querySelector("[data-bs-pipe-net-profit]");

            if (perBookEl) perBookEl.textContent = formatCadPt(perBook);
            if (savingsEl) savingsEl.textContent = qty === 1 ? "\u2014" : savings + "% economia";
            if (printTotalEl) printTotalEl.textContent = formatCadPt(printTotal);
            if (stripeEl) stripeEl.textContent = formatCadPt(stripeFee);
            if (netEl) {
              netEl.textContent = (netProfit < 0 ? "-" : "") + formatCadPt(Math.abs(netProfit));
              netEl.classList.toggle("bs-pipe-profit-pos", netProfit >= 0);
              netEl.classList.toggle("bs-pipe-profit-neg", netProfit < 0);
            }
          });
        });
      }

      pricingForm.querySelectorAll('input[type="number"]').forEach(function (inp) {
        inp.addEventListener("input", recalcCadPricing);
      });
      recalcCadPricing();
    }

    // 7. Live 60-day launch phases preview (Stage 5)
    var launchDateInput = pipe.querySelector("[data-bs-pipe-launch-date]");
    if (launchDateInput) {
      function addDaysIso(iso, delta) {
        var parts = iso.split("-");
        if (parts.length !== 3) return null;
        var dt = new Date(Date.UTC(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10)));
        dt.setUTCDate(dt.getUTCDate() + delta);
        var d = String(dt.getUTCDate()).padStart(2, "0");
        var m = String(dt.getUTCMonth() + 1).padStart(2, "0");
        var y = dt.getUTCFullYear();
        return d + "/" + m + "/" + y;
      }

      launchDateInput.addEventListener("change", function () {
        var val = launchDateInput.value;
        if (!val) return;
        var p1El = pipe.querySelector('[data-bs-pipe-phase-dates="phase_1"]');
        var p2El = pipe.querySelector('[data-bs-pipe-phase-dates="phase_2"]');
        var p3El = pipe.querySelector('[data-bs-pipe-phase-dates="phase_3"]');
        if (p1El) p1El.textContent = addDaysIso(val, -21) + " \u2192 " + addDaysIso(val, -1);
        if (p2El) p2El.textContent = addDaysIso(val, 0) + " \u2192 " + addDaysIso(val, 8);
        if (p3El) p3El.textContent = addDaysIso(val, 9) + " \u2192 " + addDaysIso(val, 38);
      });
    }

    // 8. Partner Outreach filter pills (Stage 6)
    var partnerPills = pipe.querySelectorAll("[data-bs-pipe-partner-filters] [data-bs-partner-filter]");
    var partnerRows = pipe.querySelectorAll("[data-bs-partner-row]");
    partnerPills.forEach(function (pill) {
      pill.addEventListener("click", function () {
        var filter = pill.getAttribute("data-bs-partner-filter") || "all";
        partnerPills.forEach(function (p) {
          p.classList.toggle("is-active", p === pill);
        });
        partnerRows.forEach(function (row) {
          row.hidden = filter !== "all" && row.getAttribute("data-bs-partner-row") !== filter;
        });
      });
    });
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
    initBookStudio();
    initBookStudioPipeline();
  });
})();

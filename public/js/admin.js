(function () {
  "use strict";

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

  document.addEventListener("DOMContentLoaded", function () {
    initSidebarToggle();
    initPasswordToggles();
    initCurrencyMasks();
    initModals();
  });
})();

(function () {
  var header = document.getElementById("header");
  var mobileNav = document.getElementById("mobile-nav");
  var menuToggle = document.querySelector("[data-menu-toggle]");
  var overlay = document.querySelector("[data-overlay]");
  var catalogToggle = document.querySelector("[data-catalog-toggle]");
  var catalogMega = document.querySelector("[data-catalog-mega]");
  var finder = document.querySelector("[data-finder]");
  var filtersToggle = document.querySelector("[data-filters-toggle]");
  var filtersPanel = document.querySelector("[data-filters-panel]");
  var catalogNavRequest = 0;
  var makes = (window.osTheme && window.osTheme.makes) || {};
  var vehicleKey = "os.vehicle";

  function bindCatalogSectionSwitch(container, rootSelector, paneSelector, rootAttr, paneAttr) {
    function activate(termId) {
      container.querySelectorAll(rootSelector).forEach(function (root) {
        root.classList.toggle("is-active", root.getAttribute(rootAttr) === String(termId));
      });
      container.querySelectorAll(paneSelector).forEach(function (pane) {
        var active = pane.getAttribute(paneAttr) === String(termId);
        pane.classList.toggle("is-active", active);
        pane.hidden = !active;
      });
    }

    container.querySelectorAll(rootSelector).forEach(function (root) {
      root.addEventListener("click", function (event) {
        if (root.classList.contains("is-active")) return;
        event.preventDefault();
        activate(root.getAttribute(rootAttr));
      });
    });

    return activate;
  }

  function readVehicle() {
    try {
      var raw = window.localStorage.getItem(vehicleKey);
      if (raw) return JSON.parse(raw);
    } catch (error) {}
    var match = document.cookie.match(/(?:^|; )os_vehicle=([^;]*)/);
    if (!match) return null;
    try {
      return JSON.parse(decodeURIComponent(match[1]));
    } catch (error) {
      return null;
    }
  }

  function writeVehicle(vehicle) {
    if (!vehicle || !vehicle.make) return;
    window.localStorage.setItem(vehicleKey, JSON.stringify(vehicle));
    document.cookie = "os_vehicle=" + encodeURIComponent(JSON.stringify(vehicle)) + ";path=/;max-age=31536000;SameSite=Lax";
  }

  function clearVehicleStorage() {
    try {
      window.localStorage.removeItem(vehicleKey);
    } catch (error) {}
    document.cookie = "os_vehicle=;path=/;max-age=0;expires=Thu, 01 Jan 1970 00:00:00 GMT;SameSite=Lax";
  }

  function vehicleQueryKeys() {
    return ["fit", "make", "model", "make_name", "model_name", "generation", "vehicle_id", "vehicle_year", "year", "engine", "volume", "transmission"];
  }

  function stripVehicleParams(href) {
    var url = new URL(href, window.location.origin);
    vehicleQueryKeys().forEach(function (key) {
      url.searchParams.delete(key);
    });
    return url.toString();
  }

  function fitmentEnabled() {
    return !window.osTheme || osTheme.fitmentEnabled !== false;
  }

  function withVehicleParams(href) {
    var url = new URL(stripVehicleParams(href), window.location.origin);
    if (!fitmentEnabled()) return url.toString();
    var vehicle = readVehicle();
    if (!vehicle || !vehicle.make) return url.toString();
    url.searchParams.set("fit", "1");
    url.searchParams.set("make", vehicle.make_slug || vehicle.make);
    if (vehicle.model_slug || vehicle.model) url.searchParams.set("model", vehicle.model_slug || vehicle.model);
    if (vehicle.make_name) url.searchParams.set("make_name", vehicle.make_name);
    if (vehicle.model_name) url.searchParams.set("model_name", vehicle.model_name);
    if (vehicle.generation) url.searchParams.set("generation", vehicle.generation);
    if (vehicle.vehicle_id) url.searchParams.set("vehicle_id", vehicle.vehicle_id);
    if (vehicle.year) url.searchParams.set("vehicle_year", vehicle.year);
    if (vehicle.engine) url.searchParams.set("engine", vehicle.engine);
    if (vehicle.volume) url.searchParams.set("volume", vehicle.volume);
    if (vehicle.transmission) url.searchParams.set("transmission", vehicle.transmission);
    return url.toString();
  }

  function vehicleCatalogUrl(vehicle) {
    var shop = (window.osTheme && osTheme.shopUrl) || "/shop/";
    if (!vehicle || !vehicle.make) return shop;
    var params = new URLSearchParams();
    params.set("fit", "1");
    params.set("make", vehicle.make_slug || vehicle.make);
    if (vehicle.model_slug || vehicle.model) params.set("model", vehicle.model_slug || vehicle.model);
    if (vehicle.make_name) params.set("make_name", vehicle.make_name);
    if (vehicle.model_name) params.set("model_name", vehicle.model_name);
    if (vehicle.generation) params.set("generation", vehicle.generation);
    if (vehicle.vehicle_id) params.set("vehicle_id", vehicle.vehicle_id);
    if (vehicle.year) params.set("vehicle_year", vehicle.year);
    if (vehicle.engine) params.set("engine", vehicle.engine);
    if (vehicle.volume) params.set("volume", vehicle.volume);
    if (vehicle.transmission) params.set("transmission", vehicle.transmission);
    return shop + (shop.indexOf("?") >= 0 ? "&" : "?") + params.toString();
  }

  function vehicleFromQuery() {
    var params = new URLSearchParams(window.location.search);
    var make = params.get("make") || params.get("make_name") || "";
    var model = params.get("model") || params.get("model_name") || "";
    if (!make) return null;
    return {
      make: params.get("make") || make,
      model: params.get("model") || model,
      make_slug: params.get("make") || "",
      model_slug: params.get("model") || "",
      make_name: params.get("make_name") || "",
      model_name: params.get("model_name") || "",
      generation: params.get("generation") || "",
      vehicle_id: params.get("vehicle_id") || "",
      year: params.get("vehicle_year") || params.get("year") || "",
      engine: params.get("engine") || "",
      volume: params.get("volume") || "",
      transmission: params.get("transmission") || ""
    };
  }

  function decodeFitmentSlug(value) {
    var raw = String(value || "");
    try {
      raw = decodeURIComponent(raw);
    } catch (error) {}
    return raw;
  }

  function normalizeFitmentModel(value) {
    var slug = decodeFitmentSlug(value).toLowerCase().replace(/[+_]/g, "-").replace(/\s+/g, "-");
    slug = slug.replace(/-?(серия|серии|series)$/i, "");
    return slug.replace(/-+$/g, "");
  }

  function normalizeFitmentKey(make, model) {
    return decodeFitmentSlug(make).toLowerCase() + ":" + normalizeFitmentModel(model);
  }

  function parseFitmentYear(value) {
    var year = parseInt(String(value || ""), 10);
    return year > 0 ? year : 0;
  }

  function fitmentYearInRow(row, year) {
    year = parseFitmentYear(year);
    if (!year) return true;
    var start = parseFitmentYear(row && row.year_start);
    var end = parseFitmentYear(row && row.year_end);
    if (start && year < start) return false;
    if (end && year > end) return false;
    return true;
  }

  function fitmentModelsMatch(vehicle, row) {
    var rowModel = normalizeFitmentModel(row && row.model);
    var vehicleModels = [
      vehicle.model_slug,
      vehicle.model,
      vehicle.model_name
    ];
    for (var i = 0; i < vehicleModels.length; i++) {
      if (vehicleModels[i] && normalizeFitmentModel(vehicleModels[i]) === rowModel) return true;
    }
    return false;
  }

  function fitmentRowMatchesVehicle(row, vehicle) {
    var vehicleId = parseInt(vehicle.vehicle_id || "0", 10) || 0;
    var rowId = parseInt((row && row.vehicle_id) || "0", 10) || 0;
    if (vehicleId && rowId) {
      if (vehicleId !== rowId) return false;
    } else {
      var make = decodeFitmentSlug(vehicle.make_slug || vehicle.make).toLowerCase();
      var rowMake = decodeFitmentSlug(row && row.make).toLowerCase();
      if (!make || !rowMake || make !== rowMake) return false;
      if ((vehicle.model || vehicle.model_slug || vehicle.model_name) && !fitmentModelsMatch(vehicle, row)) return false;
      var generation = String(vehicle.generation || "");
      var rowGeneration = String((row && row.generation) || "");
      if (generation && rowGeneration && generation !== rowGeneration) return false;
    }
    return fitmentYearInRow(row, vehicle.year);
  }

  function fitmentEnginePairsMatch(left, right) {
    var leftType = String((left && (left.engine || left.type)) || "");
    var rightType = String((right && (right.engine || right.type)) || "");
    var leftVolume = String((left && left.volume) || "");
    var rightVolume = String((right && right.volume) || "");
    if (leftType && rightType && leftType !== rightType) return false;
    if (leftVolume && rightVolume && leftVolume !== rightVolume) return false;
    return true;
  }

  function fitmentParamsMatch(vehicle, row) {
    var vehicleEngines = [];
    if (vehicle.engine || vehicle.volume) {
      vehicleEngines.push({
        engine: vehicle.engine || "",
        volume: vehicle.volume || ""
      });
    }
    var rowEngines = row && Array.isArray(row.engines) ? row.engines : [];
    if (vehicleEngines.length && rowEngines.length) {
      var engineMatch = vehicleEngines.some(function (left) {
        return rowEngines.some(function (right) {
          return fitmentEnginePairsMatch(left, right);
        });
      });
      if (!engineMatch) return false;
    }
    var vehicleGears = vehicle.transmission ? [String(vehicle.transmission)] : [];
    var rowGears = row && Array.isArray(row.transmissions) ? row.transmissions.map(String) : [];
    if (vehicleGears.length && rowGears.length) {
      var gearMatch = vehicleGears.some(function (gear) {
        return rowGears.indexOf(gear) !== -1;
      });
      if (!gearMatch) return false;
    }
    return true;
  }

  function productFitsVehicle(box, vehicle) {
    var rows = [];
    try {
      rows = JSON.parse(box.getAttribute("data-fitment-rows") || "[]");
    } catch (error) {
      rows = [];
    }
    if (!Array.isArray(rows) || !rows.length) return false;
    return rows.some(function (row) {
      return fitmentRowMatchesVehicle(row, vehicle) && fitmentParamsMatch(vehicle, row);
    });
  }

  function vehicleLabel(vehicle) {
    if (!vehicle || !vehicle.make) {
      return (window.osTheme && osTheme.fitEmptyTitle) || "Автомобиль не выбран";
    }
    var make = makes[vehicle.make];
    var model = make && make.models && vehicle.model ? make.models[vehicle.model] : null;
    var label = vehicle.make_name || (make && make.name) || vehicle.make;
    if (vehicle.model || vehicle.model_name) {
      label += " " + (vehicle.model_name || (model && model.name) || vehicle.model);
    }
    if (vehicle.generation) label += " " + vehicle.generation;
    if (vehicle.year) label += ", " + vehicle.year;
    var engineBits = [];
    if (vehicle.engine) engineBits.push(vehicle.engine);
    if (vehicle.volume) engineBits.push(vehicle.volume);
    if (engineBits.length) label += " · " + engineBits.join(" ");
    if (vehicle.transmission) label += " · " + vehicle.transmission;
    return label;
  }

  function paintCurrentCar() {
    var node = document.querySelector("[data-current-car]");
    if (node) node.textContent = vehicleLabel(readVehicle());
  }

  function paintPickerCurrent() {
    var box = document.querySelector("[data-vehicle-current]");
    if (!box) return;
    var vehicle = readVehicle();
    var label = box.querySelector("[data-vehicle-current-label]");
    var catalog = box.querySelector("[data-vehicle-catalog]");
    if (!vehicle || !vehicle.make) {
      box.hidden = true;
      return;
    }
    box.hidden = false;
    if (label) {
      var template = (window.osTheme && osTheme.fitCurrent) || "Сейчас выбрано: %s";
      label.textContent = template.replace("%s", vehicleLabel(vehicle));
    }
    if (catalog) catalog.setAttribute("href", vehicleCatalogUrl(vehicle));
  }

  function paintStockCar() {
    var box = document.querySelector("[data-stock-car]");
    if (!box) return;
    var vehicle = readVehicle();
    var label = box.querySelector("[data-stock-car-label]");
    var action = box.querySelector("[data-stock-car-action]");
    var reset = box.querySelector("[data-vehicle-reset]");
    var hasVehicle = !!(vehicle && vehicle.make);
    if (label) label.textContent = vehicleLabel(vehicle);
    if (action) action.textContent = hasVehicle
      ? ((window.osTheme && osTheme.fitChange) || "Сменить авто")
      : ((window.osTheme && osTheme.fitEmptyAction) || "Выбрать авто");
    if (reset) reset.hidden = !hasVehicle;
  }

  function paintVehicleUi() {
    paintCurrentCar();
    paintProductFit();
    paintPickerCurrent();
    paintStockCar();
  }

  function paintProductFit() {
    var box = document.querySelector("[data-product-fit]");
    if (!box) return;
    var vehicle = readVehicle();
    var title = box.querySelector("[data-product-fit-title]");
    var status = box.querySelector("[data-product-fit-status]");
    var text = box.querySelector("[data-product-fit-text]");
    var action = box.querySelector("[data-product-fit-action]");
    var reset = box.querySelector("[data-product-fit-reset]");
    box.classList.remove("is-ok", "is-miss");
    if (!vehicle || !vehicle.make) {
      if (title) title.textContent = (window.osTheme && osTheme.fitEmptyTitle) || "Автомобиль не выбран";
      if (status) {
        status.textContent = "";
        status.hidden = true;
      }
      if (text) text.textContent = (window.osTheme && osTheme.fitEmptyText) || "Выберите машину, чтобы сразу увидеть, встанет ли деталь.";
      if (action) action.textContent = (window.osTheme && osTheme.fitEmptyAction) || "Выбрать авто";
      if (reset) reset.hidden = true;
      return;
    }
    var fits = productFitsVehicle(box, vehicle);
    box.classList.toggle("is-ok", fits);
    box.classList.toggle("is-miss", !fits);
    if (title) title.textContent = vehicleLabel(vehicle);
    if (status) {
      status.hidden = false;
      status.textContent = fits
        ? ((window.osTheme && osTheme.fitOkStatus) || "Подходит")
        : ((window.osTheme && osTheme.fitMissStatus) || "Не подходит");
    }
    if (text) {
      text.textContent = fits
        ? ((window.osTheme && osTheme.fitOkText) || "Выбранная машина есть в применяемости этой детали.")
        : ((window.osTheme && osTheme.fitMissText) || "Выбранной машины нет в применяемости этой детали.");
    }
    if (action) action.textContent = (window.osTheme && osTheme.fitChange) || "Сменить авто";
    if (reset) reset.hidden = false;
  }

  function paintCartCount(count) {
    var countNode = document.querySelector("[data-cart-count]");
    if (!countNode) return;
    countNode.textContent = String(count);
    var cartBtn = countNode.closest("a");
    if (!cartBtn) return;
    cartBtn.classList.remove("is-bump");
    void cartBtn.offsetWidth;
    cartBtn.classList.add("is-bump");
    window.setTimeout(function () { cartBtn.classList.remove("is-bump"); }, 260);
  }

  function escapeCartLabel(label) {
    return String(label || "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function cartControlInnerHtml(quantity, label, canBuy, max) {
    quantity = parseInt(quantity, 10) || 0;
    max = parseInt(max, 10) || 0;
    if (quantity < 1) {
      return '<button class="btn btn--small" type="button" data-cart-add' + (canBuy ? "" : " disabled") + ">" + escapeCartLabel(label) + "</button>";
    }
    var minusLabel = quantity === 1 ? "Удалить из корзины" : "Уменьшить количество";
    var minusIcon = quantity === 1
      ? '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V5h6v2"></path><path d="M7 7l1 13h8l1-13"></path></svg>'
      : '<span aria-hidden="true">−</span>';
    var plusOff = max > 0 && quantity >= max ? " disabled" : "";
    return '<div class="cart-qty__stepper">' +
      '<button class="cart-qty__btn" type="button" data-cart-minus aria-label="' + minusLabel + '">' + minusIcon + "</button>" +
      '<span class="cart-qty__value" data-cart-qty>' + String(quantity) + "</span>" +
      '<button class="cart-qty__btn" type="button" data-cart-plus aria-label="Увеличить количество"' + plusOff + '><span aria-hidden="true">+</span></button>' +
      "</div>";
  }

  var cartQtyByProduct = {};

  function paintCartControls(productId, quantity, max) {
    cartQtyByProduct[String(productId)] = parseInt(quantity, 10) || 0;
    document.querySelectorAll('[data-cart-control][data-product-id="' + String(productId) + '"]').forEach(function (control) {
      if (typeof max === "number") control.setAttribute("data-max", String(max));
      control.innerHTML = cartControlInnerHtml(
        quantity,
        control.getAttribute("data-label") || "В корзину",
        control.getAttribute("data-can-buy") === "1",
        control.getAttribute("data-max")
      );
    });
  }

  function cartUpdate(productId, quantity, mode) {
    if (!productId || !window.osTheme || !osTheme.ajaxUrl || !osTheme.cartNonce) {
      return Promise.reject(new Error("cart"));
    }
    var body = new URLSearchParams();
    body.set("action", "os_cart_update");
    body.set("nonce", osTheme.cartNonce);
    body.set("product_id", String(productId));
    body.set("quantity", String(quantity));
    body.set("mode", mode || "add");
    return fetch(osTheme.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: body.toString()
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data || !data.success || !data.data) throw new Error("cart");
        paintCartCount(data.data.cart_count || 0);
        paintCartControls(productId, data.data.quantity || 0, data.data.max);
        return data.data;
      });
  }

  function addProductToCart(productId, quantity, button, note, extra) {
    if (!productId || !window.osTheme) return Promise.reject(new Error("cart"));
    if (button) button.disabled = true;
    var request;
    if (extra && extra.variation_id && osTheme.wcAjaxUrl) {
      var body = new URLSearchParams();
      body.set("product_id", String(productId));
      body.set("quantity", String(quantity || 1));
      Object.keys(extra).forEach(function (key) {
        if (extra[key] !== undefined && extra[key] !== null && extra[key] !== "") {
          body.set(key, String(extra[key]));
        }
      });
      request = fetch(osTheme.wcAjaxUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
        body: body.toString()
      }).then(function (response) { return response.json(); });
    } else {
      request = cartUpdate(productId, quantity || 1, "add");
    }
    return request
      .then(function (data) {
        if (!data || data.error) throw new Error("cart");
        if (data.fragments) {
          var countNode = document.querySelector("[data-cart-count]");
          if (data.fragments["span.cart-btn__count"] && countNode) {
            countNode.outerHTML = data.fragments["span.cart-btn__count"];
          } else if (countNode) {
            countNode.textContent = String((parseInt(countNode.textContent, 10) || 0) + (parseInt(quantity, 10) || 1));
          }
        }
        if (data.fragments) {
          var cartCount = document.querySelector("[data-cart-count]");
          var cartBtn = cartCount ? cartCount.closest("a") : null;
          if (cartBtn) {
            cartBtn.classList.remove("is-bump");
            void cartBtn.offsetWidth;
            cartBtn.classList.add("is-bump");
            window.setTimeout(function () { cartBtn.classList.remove("is-bump"); }, 260);
          }
        }
        if (note) {
          note.hidden = false;
          note.classList.remove("is-error");
          note.textContent = osTheme.cartAdded || "Товар добавлен в корзину";
          window.requestAnimationFrame(function () {
            note.classList.add("is-visible");
          });
        }
        return data;
      })
      .catch(function (error) {
        if (note) {
          note.hidden = false;
          note.classList.add("is-error");
          note.textContent = osTheme.cartError || "Не удалось добавить товар в корзину";
          window.requestAnimationFrame(function () {
            note.classList.add("is-visible");
          });
        }
        throw error;
      })
      .finally(function () {
        if (!button) return;
        if (button.hasAttribute("data-can-buy")) {
          button.disabled = button.getAttribute("data-can-buy") !== "1";
          return;
        }
        button.disabled = false;
      });
  }

  var menuAnimTimer = 0;
  var menuAnimFrame = 0;

  function setMenu(open) {
    if (!mobileNav || !menuToggle) return;
    window.clearTimeout(menuAnimTimer);
    window.cancelAnimationFrame(menuAnimFrame);
    menuToggle.setAttribute("aria-expanded", String(open));
    document.body.classList.toggle("is-menu", open);
    document.body.style.overflow = open ? "hidden" : "";
    if (open) {
      mobileNav.hidden = false;
      if (overlay) overlay.hidden = false;
      menuAnimFrame = window.requestAnimationFrame(function () {
        mobileNav.classList.add("is-open");
        if (overlay) overlay.classList.add("is-open");
      });
      return;
    }
    mobileNav.classList.remove("is-open");
    if (overlay) overlay.classList.remove("is-open");
    menuAnimTimer = window.setTimeout(function () {
      if (!mobileNav.classList.contains("is-open")) {
        mobileNav.hidden = true;
        if (overlay) overlay.hidden = true;
      }
    }, 300);
  }

  var catalogAnimTimer = 0;
  var catalogAnimFrame = 0;

  function isCatalogOpen() {
    return catalogToggle && catalogToggle.getAttribute("aria-expanded") === "true";
  }

  function setCatalog(open) {
    if (!catalogMega || !catalogToggle) return;
    window.clearTimeout(catalogAnimTimer);
    window.cancelAnimationFrame(catalogAnimFrame);
    catalogToggle.setAttribute("aria-expanded", String(open));
    if (open) {
      catalogMega.hidden = false;
      catalogAnimFrame = window.requestAnimationFrame(function () {
        catalogMega.classList.add("is-open");
      });
      return;
    }
    catalogMega.classList.remove("is-open");
    catalogAnimTimer = window.setTimeout(function () {
      if (!catalogMega.classList.contains("is-open")) {
        catalogMega.hidden = true;
      }
    }, 300);
  }

  if (menuToggle) {
    menuToggle.addEventListener("click", function () {
      setMenu(mobileNav.hidden);
    });
  }

  if (overlay) {
    overlay.addEventListener("click", function () {
      setMenu(false);
      setCatalog(false);
    });
  }

  if (catalogToggle) {
    catalogToggle.addEventListener("click", function () {
      setCatalog(!isCatalogOpen());
    });
  }

  var headerCatalog = catalogMega && catalogMega.querySelector("[data-header-catalog]");
  if (headerCatalog) {
    var megaSearch = headerCatalog.querySelector("[data-catalog-mega-search]");
    var megaSplit = headerCatalog.querySelector("[data-catalog-mega-split]");
    var megaEmpty = headerCatalog.querySelector("[data-catalog-mega-empty]");
    var megaRoots = headerCatalog.querySelectorAll("[data-catalog-mega-root]");
    var defaultRootId = "";
    megaRoots.forEach(function (root) {
      if (!defaultRootId && root.classList.contains("is-active")) {
        defaultRootId = root.getAttribute("data-catalog-mega-root") || "";
      }
    });

    function activateMegaRoot(termId) {
      headerCatalog.querySelectorAll("[data-catalog-mega-root]").forEach(function (root) {
        root.classList.toggle("is-active", root.getAttribute("data-catalog-mega-root") === String(termId));
      });
      headerCatalog.querySelectorAll("[data-catalog-mega-pane]").forEach(function (pane) {
        var active = pane.getAttribute("data-catalog-mega-pane") === String(termId);
        pane.classList.toggle("is-active", active);
        pane.hidden = !active;
      });
    }

    headerCatalog.querySelectorAll("[data-catalog-mega-root]").forEach(function (root) {
      root.addEventListener("mouseenter", function () {
        activateMegaRoot(root.getAttribute("data-catalog-mega-root"));
      });
      root.addEventListener("focus", function () {
        activateMegaRoot(root.getAttribute("data-catalog-mega-root"));
      });
    });

    function megaItemMatches(node, query) {
      return ((node.getAttribute("data-search") || "").indexOf(query) !== -1);
    }

    function filterMegaPane(pane, query, rootMatches) {
      var visible = 0;
      pane.querySelectorAll("[data-catalog-mega-sub]").forEach(function (item) {
        var selfMatch = rootMatches || megaItemMatches(item, query);
        var childMatch = false;
        item.querySelectorAll("[data-catalog-mega-sub]").forEach(function (child) {
          if (megaItemMatches(child, query)) childMatch = true;
        });
        var show = selfMatch || childMatch;
        item.hidden = !show;
        if (show) visible += 1;
      });
      return visible;
    }

    function filterMegaSearch() {
      var query = (megaSearch.value || "").trim().toLowerCase();
      var searching = query !== "";
      var visibleRoots = 0;
      var firstVisibleId = "";

      megaRoots.forEach(function (root) {
        var termId = root.getAttribute("data-catalog-mega-root");
        var pane = headerCatalog.querySelector('[data-catalog-mega-pane="' + termId + '"]');
        var rootMatches = !searching || megaItemMatches(root, query);
        var paneVisible = pane ? filterMegaPane(pane, query, rootMatches || !searching) : 0;
        var show = !searching || rootMatches || paneVisible > 0;
        root.hidden = !show;
        if (show) {
          visibleRoots += 1;
          if (!firstVisibleId) firstVisibleId = termId;
        }
      });

      headerCatalog.classList.toggle("is-searching", searching);
      if (megaSplit) megaSplit.hidden = searching && visibleRoots === 0;
      if (megaEmpty) megaEmpty.hidden = !searching || visibleRoots > 0;

      if (!searching) {
        headerCatalog.querySelectorAll("[data-catalog-mega-sub]").forEach(function (item) {
          item.hidden = false;
        });
        if (defaultRootId) activateMegaRoot(defaultRootId);
        return;
      }

      if (firstVisibleId) activateMegaRoot(firstVisibleId);
    }

    if (megaSearch) {
      megaSearch.addEventListener("input", filterMegaSearch);
      megaSearch.addEventListener("keydown", function (event) {
        if (event.key !== "Enter") return;
        event.preventDefault();
        var first = headerCatalog.querySelector(".catalog-mega__pane.is-active [data-catalog-mega-sub]:not([hidden]) a, [data-catalog-mega-root]:not([hidden])");
        if (first) window.location.href = first.href;
      });
    }
  }

  function bindNestedCatalogClicks(root) {
    if (!root) return;
    root.querySelectorAll(".has-children > a").forEach(function (link) {
      link.addEventListener("click", function (event) {
        var item = link.parentElement;
        if (!item) return;
        if (item.classList.contains("is-open")) return;
        event.preventDefault();
        var group = item.parentElement;
        if (group) {
          group.querySelectorAll(":scope > .has-children.is-open").forEach(function (openItem) {
            if (openItem !== item) openItem.classList.remove("is-open");
          });
        }
        item.classList.add("is-open");
      });
    });
  }

  bindNestedCatalogClicks(mobileNav);

  if (mobileNav) {
    mobileNav.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function (event) {
        if (event.defaultPrevented) return;
        setMenu(false);
      });
    });
  }

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") {
      setMenu(false);
      setCatalog(false);
    }
  });

  document.addEventListener("click", function (event) {
    if (!isCatalogOpen()) return;
    if (catalogToggle && catalogToggle.contains(event.target)) return;
    if (catalogMega && catalogMega.contains(event.target)) return;
    setCatalog(false);
  });

  // Фильтр оригинал/аналог на выдаче выключен флагом os_catalog_origin_filter_enabled.
  var filtersOverlay = document.querySelector("[data-filters-overlay]");
  var filtersClose = document.querySelector("[data-filters-close]");
  var brandSearch = document.querySelector("[data-brand-search]");
  var brandList = document.querySelector("[data-brand-list]");
  var brandMore = document.querySelector("[data-brand-more]");
  var mobileFilters = window.matchMedia("(max-width: 979px)");

  function setBrandsExpanded(expanded) {
    if (!brandList) return;
    brandList.classList.toggle("is-expanded", expanded);
    if (!brandMore) return;
    brandMore.setAttribute("aria-expanded", String(expanded));
    brandMore.textContent = expanded ? "Свернуть" : "Показать все";
  }

  function setFiltersOpen(open) {
    if (!filtersPanel) return;
    filtersPanel.classList.toggle("is-open", open);
    filtersToggle && filtersToggle.setAttribute("aria-expanded", String(open));
    document.body.classList.toggle("filters-open", open && mobileFilters.matches);
    if (filtersOverlay) {
      if (open && mobileFilters.matches) filtersOverlay.removeAttribute("hidden");
      else filtersOverlay.setAttribute("hidden", "");
    }
  }

  function bindCatalogChrome() {
    filtersToggle = document.querySelector("[data-filters-toggle]");
    filtersPanel = document.querySelector("[data-filters-panel]");
    filtersOverlay = document.querySelector("[data-filters-overlay]");
    filtersClose = document.querySelector("[data-filters-close]");
    brandSearch = document.querySelector("[data-brand-search]");
    brandList = document.querySelector("[data-brand-list]");
    brandMore = document.querySelector("[data-brand-more]");

    if (filtersToggle && filtersPanel) {
      filtersToggle.addEventListener("click", function () {
        setFiltersOpen(!filtersPanel.classList.contains("is-open"));
      });
    }
    if (filtersClose) {
      filtersClose.addEventListener("click", function () {
        setFiltersOpen(false);
      });
    }
    if (filtersOverlay) {
      filtersOverlay.addEventListener("click", function () {
        setFiltersOpen(false);
      });
    }
    if (brandMore && brandList) {
      brandMore.addEventListener("click", function () {
        setBrandsExpanded(!brandList.classList.contains("is-expanded"));
      });
    }
    document.querySelectorAll("[data-spec-more]").forEach(function (button) {
      var list = button.parentElement ? button.parentElement.querySelector("[data-spec-list]") : null;
      if (!list) return;
      button.addEventListener("click", function () {
        var expanded = !list.classList.contains("is-expanded");
        list.classList.toggle("is-expanded", expanded);
        button.setAttribute("aria-expanded", String(expanded));
        button.textContent = expanded ? "Свернуть" : "Показать все";
      });
    });
    if (brandSearch) {
      brandSearch.addEventListener("input", function () {
        var query = brandSearch.value.trim().toLowerCase();
        if (brandList) brandList.classList.toggle("is-searching", query !== "");
        document.querySelectorAll("[data-brand-name]").forEach(function (item) {
          var name = item.getAttribute("data-brand-name") || "";
          item.hidden = query !== "" && name.indexOf(query) === -1;
        });
      });
    }
    if (filtersPanel) {
      filtersPanel.addEventListener("submit", function (event) {
        if (!document.querySelector("[data-catalog-results]")) {
          filtersPanel.querySelectorAll("input").forEach(function (input) {
            if ((input.type === "radio" || input.type === "checkbox" || input.type === "number" || input.type === "search") && !input.value) {
              input.disabled = true;
            }
            if (input.type === "radio" && input.checked && !input.value) {
              input.disabled = true;
            }
          });
          return;
        }
        event.preventDefault();
        navigateCatalog(catalogFilterUrl(filtersPanel), true);
      });
    }
  }

  bindCatalogChrome();
  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") setFiltersOpen(false);
  });
  mobileFilters.addEventListener("change", function () {
    if (!mobileFilters.matches) setFiltersOpen(false);
  });

  var catNavScrollKey = "os.catNavScroll";

  function saveCatNavScroll() {
    var list = document.querySelector(".cat-tree__list--root");
    try {
      window.sessionStorage.setItem(
        catNavScrollKey,
        JSON.stringify({
          pageY: window.scrollY,
          listY: list ? list.scrollTop : 0
        })
      );
    } catch (error) {}
  }

  document.querySelectorAll("[data-cat-tree]").forEach(function (tree) {
    var search = tree.querySelector("[data-cat-tree-search]");
    var empty = tree.querySelector("[data-cat-tree-empty]");

    function setBranchOpen(item, open) {
      var toggle = item.querySelector(":scope > .cat-tree__row [data-cat-tree-toggle]");
      var children = item.querySelector(":scope > [data-cat-tree-children]");
      if (!toggle || !children) return;
      item.classList.toggle("is-open", open);
      toggle.setAttribute("aria-expanded", String(open));
      if (open) children.removeAttribute("hidden");
      else children.setAttribute("hidden", "");
    }

    function isTreeItemVisible(item) {
      var node = item;
      while (node && tree.contains(node)) {
        if (node.hidden) return false;
        var list = node.parentElement;
        if (list && list.hasAttribute("data-cat-tree-children") && list.hasAttribute("hidden")) return false;
        node = list ? list.closest("[data-cat-tree-item]") : null;
      }
      return true;
    }

    function updatePathHighlight() {
      tree.querySelectorAll("[data-cat-tree-item]").forEach(function (item) {
        var link = item.querySelector(":scope > .cat-tree__row .cat-tree__link");
        if (!link) return;
        var visible = isTreeItemVisible(item);
        var isCurrent = item.hasAttribute("data-cat-current");
        var isAncestor = item.hasAttribute("data-cat-ancestor");
        link.classList.toggle("is-active", isCurrent && visible);
        link.classList.toggle("is-ancestor", isAncestor && visible);
        if (isCurrent && visible) link.setAttribute("aria-current", "page");
        else link.removeAttribute("aria-current");
      });
    }

    tree.querySelectorAll("[data-cat-tree-toggle]").forEach(function (toggle) {
      toggle.addEventListener("click", function () {
        var item = toggle.closest("[data-cat-tree-item]");
        if (!item) return;
        setBranchOpen(item, toggle.getAttribute("aria-expanded") !== "true");
        updatePathHighlight();
      });
    });

    function itemMatches(item, query) {
      var name = item.getAttribute("data-cat-name") || "";
      var selfMatch = query === "" || name.indexOf(query) !== -1;
      var childMatch = false;
      item.querySelectorAll(":scope > [data-cat-tree-children] > [data-cat-tree-item]").forEach(function (child) {
        if (itemMatches(child, query)) childMatch = true;
      });
      var visible = selfMatch || childMatch;
      item.hidden = !visible;
      if (query !== "" && childMatch) setBranchOpen(item, true);
      return visible;
    }

    if (search) {
      search.addEventListener("input", function () {
        var query = search.value.trim().toLowerCase();
        var shown = 0;
        tree.querySelectorAll(".cat-tree__list--root > [data-cat-tree-item]").forEach(function (item) {
          if (itemMatches(item, query)) shown += 1;
        });
        if (empty) empty.hidden = shown !== 0;
        updatePathHighlight();
      });
    }

    tree.osSyncCategory = function (href) {
      var target = null;
      var targetPath = "";
      try { targetPath = new URL(href, window.location.origin).pathname.replace(/\/$/, ""); } catch (error) { targetPath = href; }
      tree.querySelectorAll(".cat-tree__link").forEach(function (link) {
        var linkPath = "";
        try { linkPath = new URL(link.href, window.location.origin).pathname.replace(/\/$/, ""); } catch (error) { linkPath = link.href; }
        if (!target && linkPath === targetPath) target = link;
      });
      if (!target) return false;

      var currentItem = target.closest("[data-cat-tree-item]");
      tree.querySelectorAll("[data-cat-tree-item]").forEach(function (item) {
        item.removeAttribute("data-cat-current");
        item.removeAttribute("data-cat-ancestor");
      });
      if (currentItem) currentItem.setAttribute("data-cat-current", "");

      var parentList = currentItem ? currentItem.parentElement : null;
      var ancestor = parentList ? parentList.closest("[data-cat-tree-item]") : null;
      while (ancestor && tree.contains(ancestor)) {
        ancestor.setAttribute("data-cat-ancestor", "");
        setBranchOpen(ancestor, true);
        parentList = ancestor.parentElement;
        ancestor = parentList ? parentList.closest("[data-cat-tree-item]") : null;
      }

      updatePathHighlight();
      return true;
    };

    tree.querySelectorAll(".cat-tree__link").forEach(function (link) {
      link.addEventListener("click", function (event) {
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (!document.querySelector("[data-catalog-results]")) {
          saveCatNavScroll();
          return;
        }
        event.preventDefault();
        navigateCatalog(link.href, true);
      });
    });

    updatePathHighlight();
  });

  var catNav = document.querySelector("[data-cat-nav]");
  var catNavToggle = document.querySelector("[data-cat-nav-toggle]");
  var catNavMore = document.querySelector("[data-cat-nav-more]");
  var catNavExpandKey = "os.catNavExpanded";

  function readCatNavExpanded() {
    try {
      return window.localStorage.getItem(catNavExpandKey) === "1";
    } catch (error) {
      return false;
    }
  }

  function revealCurrentCat() {
    if (!catNav || catNav.classList.contains("is-expanded")) return;
    var list = catNav.querySelector(".cat-tree__list--root");
    var current = catNav.querySelector(".cat-tree__link.is-active");
    if (!list || !current) return;
    var listRect = list.getBoundingClientRect();
    var currentRect = current.getBoundingClientRect();
    if (currentRect.top < listRect.top) {
      list.scrollTop -= listRect.top - currentRect.top;
    } else if (currentRect.bottom > listRect.bottom) {
      list.scrollTop += currentRect.bottom - listRect.bottom;
    }
  }

  function fitCollapsedCatNav() {
    if (!catNav) return;
    if (catNav.classList.contains("is-expanded")) {
      catNav.style.maxHeight = "";
      return;
    }
    catNav.style.maxHeight = "390px";
  }

  function setCatNavExpanded(expanded) {
    if (!catNav) return;
    catNav.classList.toggle("is-expanded", expanded);
    document.documentElement.classList.toggle("os-cat-nav-expanded", expanded);
    if (catNavToggle) {
      catNavToggle.setAttribute("aria-expanded", String(expanded));
      catNavToggle.setAttribute("aria-label", expanded ? "Свернуть рубрики" : "Развернуть рубрики на всю ширину");
    }
    if (catNavMore) catNavMore.hidden = !expanded;
    try {
      window.localStorage.setItem(catNavExpandKey, expanded ? "1" : "0");
    } catch (error) {}
    fitCollapsedCatNav();
    if (!expanded) revealCurrentCat();
  }

  if (catNavToggle || catNavMore) {
    setCatNavExpanded(readCatNavExpanded());
    if (catNavToggle) {
      catNavToggle.addEventListener("click", function () {
        setCatNavExpanded(!catNav.classList.contains("is-expanded"));
      });
    }
    if (catNavMore) {
      catNavMore.addEventListener("click", function () {
        setCatNavExpanded(false);
      });
    }
  } else {
    fitCollapsedCatNav();
    revealCurrentCat();
  }
  window.addEventListener("resize", fitCollapsedCatNav);

  function sameCatalogUrl(left, right) {
    try {
      var a = new URL(left, window.location.origin);
      var b = new URL(right, window.location.origin);
      return a.pathname === b.pathname && a.search === b.search;
    } catch (error) {
      return left === right;
    }
  }

  function replaceCatalogNode(selector, nextDoc) {
    var current = document.querySelector(selector);
    var next = nextDoc.querySelector(selector);
    if (!current || !next) return false;
    current.replaceWith(document.importNode(next, true));
    return true;
  }

  function syncCatalogTree(nextDoc, href) {
    var tree = document.querySelector("[data-cat-tree]");
    if (tree && typeof tree.osSyncCategory === "function") {
      var nextCurrent = nextDoc.querySelector("[data-cat-tree] [data-cat-current] .cat-tree__link");
      tree.osSyncCategory(nextCurrent ? nextCurrent.href : href);
    }
    syncCatalogCounts(nextDoc);
  }

  function syncCatalogCounts(nextDoc) {
    var nextCounts = {};
    nextDoc.querySelectorAll("[data-cat-count]").forEach(function (node) {
      nextCounts[node.getAttribute("data-cat-count")] = node.textContent;
    });
    document.querySelectorAll("[data-cat-count]").forEach(function (node) {
      var termId = node.getAttribute("data-cat-count");
      if (Object.prototype.hasOwnProperty.call(nextCounts, termId)) {
        node.textContent = nextCounts[termId];
      }
    });
  }

  function catalogFilterUrl(form) {
    var action = form.getAttribute("action") || window.location.href;
    var url = new URL(action, window.location.origin);
    var params = new URLSearchParams();
    new FormData(form).forEach(function (value, key) {
      if (String(value) !== "") params.append(key, value);
    });
    url.search = params.toString();
    return url.toString();
  }

  function navigateCatalog(href, push) {
    var results = document.querySelector("[data-catalog-results]");
    href = withVehicleParams(href);
    if (!results) {
      window.location.href = href;
      return;
    }
    if (push && sameCatalogUrl(href, window.location.href)) return;

    var requestId = ++catalogNavRequest;
    var pageY = window.scrollY;
    var list = document.querySelector(".cat-tree__list--root");
    var listY = list ? list.scrollTop : 0;
    results.setAttribute("aria-busy", "true");

    window.fetch(href, {
      credentials: "same-origin",
      redirect: "follow",
      headers: { "X-Requested-With": "os-catalog" }
    }).then(function (response) {
      if (requestId !== catalogNavRequest) return null;
      if (!response.ok || response.redirected) {
        window.location.href = response.redirected ? response.url : href;
        return null;
      }
      return response.text();
    }).then(function (html) {
      if (!html || requestId !== catalogNavRequest) return;
      var nextDoc = new DOMParser().parseFromString(html, "text/html");
      if (!nextDoc.querySelector("[data-catalog-results]")) {
        window.location.href = href;
        return;
      }

      replaceCatalogNode("[data-catalog-crumbs]", nextDoc);
      replaceCatalogNode("[data-catalog-head]", nextDoc);
      replaceCatalogNode("[data-catalog-side]", nextDoc);
      replaceCatalogNode("[data-catalog-results]", nextDoc);
      syncCatalogTree(nextDoc, href);
      revealCurrentCat();
      if (nextDoc.title) document.title = nextDoc.title;
      bindCatalogChrome();
      bindAddCartButtons(document.querySelector("[data-catalog-results]"));
      enhanceAllSelects(document.querySelector("[data-catalog-side]"));
      enhanceAllSelects(document.querySelector("[data-catalog-results]"));
      paintVehicleUi();

      if (push) history.pushState({ osCatalog: true }, "", href);
      window.scrollTo(0, pageY);
      list = document.querySelector(".cat-tree__list--root");
      if (list) list.scrollTop = listY;
    }).catch(function () {
      if (requestId !== catalogNavRequest) return;
      window.location.href = href;
    });
  }

  if (document.querySelector("[data-catalog-results]")) {
    history.replaceState({ osCatalog: true }, "", window.location.href);
    window.addEventListener("popstate", function () {
      if (!document.querySelector("[data-catalog-results]")) {
        window.location.reload();
        return;
      }
      navigateCatalog(window.location.href, false);
    });
    document.addEventListener("click", function (event) {
      if (event.defaultPrevented || event.button !== 0) return;
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      var link = event.target.closest("a");
      if (!link) return;
      var isPager = !!link.closest(".woocommerce-pagination");
      var isChip = link.hasAttribute("data-catalog-chip");
      var isReset = link.classList.contains("filters-reset") || (!!link.closest("[data-filters-panel]") && link.classList.contains("btn--ghost"));
      if (!isPager && !isChip && !isReset) return;
      event.preventDefault();
      navigateCatalog(link.href, true);
    });
    document.addEventListener("change", function (event) {
      var select = event.target.closest("[data-catalog-sort]");
      if (!select || !document.querySelector("[data-catalog-results]")) return;
      navigateCatalog(select.value, true);
    });
  }

  function fillSelect(select, items, placeholder) {
    if (!select) return;
    var html = '<option value="">' + placeholder + "</option>";
    items.forEach(function (item) {
      html += '<option value="' + String(item.id).replace(/"/g, "&quot;") + '">' + String(item.name).replace(/</g, "&lt;") + "</option>";
    });
    select.innerHTML = html;
    select.disabled = !items.length;
    if (typeof select._osSelectRefresh === "function") select._osSelectRefresh();
  }

  function pickerRequest(payload) {
    if (!window.osTheme || !osTheme.ajaxUrl) return Promise.resolve(null);
    var body = new URLSearchParams();
    body.set("action", "os_picker_options");
    body.set("nonce", osTheme.pickerNonce || "");
    Object.keys(payload).forEach(function (key) {
      body.set(key, payload[key] == null ? "" : String(payload[key]));
    });
    return fetch(osTheme.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: body.toString()
    }).then(function (response) { return response.json(); });
  }

  function bindVehicleForm(root) {
    if (!root) return;
    var makeNode = root.querySelector("[data-make]");
    var modelNode = root.querySelector("[data-model]");
    var generationNode = root.querySelector("[data-generation]");
    var yearNode = root.querySelector("[data-year]");
    var engineNode = root.querySelector("[data-engine]");
    var volumeNode = root.querySelector("[data-volume]");
    var transmissionNode = root.querySelector("[data-transmission]");
    var vehicleIdNode = root.querySelector("[data-vehicle-id]");
    if (!makeNode || !modelNode || !generationNode || !yearNode) return;

    var generations = [];

    function resetFrom(level) {
      if (level <= 1) fillSelect(modelNode, [], "Модель");
      if (level <= 2) {
        generations = [];
        fillSelect(generationNode, [], "Поколение");
        if (vehicleIdNode) vehicleIdNode.value = "";
      }
      if (level <= 3) fillSelect(yearNode, [], "Год");
      if (level <= 4) {
        fillSelect(engineNode, [], "Все двигатели");
        fillSelect(volumeNode, [], "Все объёмы");
        fillSelect(transmissionNode, [], "Все коробки");
        if (engineNode) engineNode.disabled = true;
        if (volumeNode) volumeNode.disabled = true;
        if (transmissionNode) transmissionNode.disabled = true;
      }
    }

    function selectedGeneration() {
      return generations.filter(function (item) {
        return item.generation === generationNode.value;
      })[0] || null;
    }

    function setSelectValue(select, value) {
      if (!select || !value) return false;
      var wanted = String(value);
      for (var i = 0; i < select.options.length; i++) {
        var option = select.options[i];
        if (option.value === wanted || option.getAttribute("data-slug") === wanted) {
          select.selectedIndex = i;
          return true;
        }
      }
      return false;
    }

    function loadModels() {
      if (!makeNode.value) {
        resetFrom(1);
        return Promise.resolve();
      }
      return pickerRequest({ type: "models", brand: makeNode.value }).then(function (payload) {
        var models = payload && payload.success ? payload.data : [];
        fillSelect(modelNode, models.map(function (item) {
          return { id: item.name || item, name: item.name || item };
        }), "Модель");
        Array.prototype.forEach.call(modelNode.options, function (option, index) {
          if (!option.value) return;
          var item = models[index - 1];
          option.setAttribute("data-slug", item && item.slug ? item.slug : option.value);
        });
      });
    }

    function loadGenerations() {
      if (!makeNode.value || !modelNode.value) {
        resetFrom(2);
        return Promise.resolve();
      }
      return pickerRequest({ type: "generations", brand: makeNode.value, model: modelNode.value }).then(function (payload) {
        generations = payload && payload.success ? payload.data : [];
        fillSelect(generationNode, generations.map(function (item) {
          return { id: item.generation, name: item.generation };
        }), "Поколение");
      });
    }

    function loadYears() {
      var current = selectedGeneration();
      if (vehicleIdNode) vehicleIdNode.value = current ? String(current.id) : "";
      if (!current) {
        resetFrom(3);
        return Promise.resolve();
      }
      return pickerRequest({
        type: "years",
        brand: makeNode.value,
        model: modelNode.value,
        generation: generationNode.value,
        vehicle_id: current.id
      }).then(function (payload) {
        var years = payload && payload.success ? payload.data : [];
        fillSelect(yearNode, years.map(function (item) { return { id: item, name: item }; }), "Год");
      });
    }

    function loadParams() {
      if (!makeNode.value || !modelNode.value || !generationNode.value || !yearNode.value) {
        resetFrom(4);
        return Promise.resolve();
      }
      return pickerRequest({
        type: "params",
        brand: makeNode.value,
        model: modelNode.value,
        generation: generationNode.value,
        vehicle_id: vehicleIdNode ? vehicleIdNode.value : "",
        year: yearNode.value
      }).then(function (payload) {
        var data = payload && payload.success ? payload.data : {};
        fillSelect(engineNode, (data.engines || []).map(function (item) { return { id: item, name: item }; }), "Все двигатели");
        fillSelect(volumeNode, (data.volumes || []).map(function (item) { return { id: item, name: item }; }), "Все объёмы");
        fillSelect(transmissionNode, (data.transmissions || []).map(function (item) { return { id: item, name: item }; }), "Все коробки");
        if (engineNode) engineNode.disabled = false;
        if (volumeNode) volumeNode.disabled = false;
        if (transmissionNode) transmissionNode.disabled = false;
      });
    }

    var restoreSeq = 0;

    function resetForm() {
      restoreSeq += 1;
      makeNode.value = "";
      resetFrom(1);
    }

    function restoreForm(vehicle) {
      if (!vehicle || (!vehicle.make_name && !vehicle.make)) return Promise.resolve();
      var seq = ++restoreSeq;
      resetFrom(1);
      if (!setSelectValue(makeNode, vehicle.make_name || vehicle.make) && vehicle.make) {
        setSelectValue(makeNode, vehicle.make);
      }
      if (!makeNode.value) return Promise.resolve();
      return loadModels().then(function () {
        if (seq !== restoreSeq) return;
        if (!setSelectValue(modelNode, vehicle.model_name || vehicle.model) && vehicle.model) {
          setSelectValue(modelNode, vehicle.model);
        }
        if (!modelNode.value) return;
        return loadGenerations().then(function () {
          if (seq !== restoreSeq) return;
          setSelectValue(generationNode, vehicle.generation);
          if (!generationNode.value) return;
          return loadYears().then(function () {
            if (seq !== restoreSeq) return;
            setSelectValue(yearNode, vehicle.year);
            if (!yearNode.value) return;
            return loadParams().then(function () {
              if (seq !== restoreSeq) return;
              setSelectValue(engineNode, vehicle.engine);
              setSelectValue(volumeNode, vehicle.volume);
              setSelectValue(transmissionNode, vehicle.transmission);
            });
          });
        });
      });
    }

    root._osVehicleForm = {
      reset: resetForm,
      restore: restoreForm
    };

    makeNode.addEventListener("change", function () {
      resetFrom(1);
      loadModels();
    });

    modelNode.addEventListener("change", function () {
      resetFrom(2);
      loadGenerations();
    });

    generationNode.addEventListener("change", function () {
      resetFrom(3);
      loadYears();
    });

    yearNode.addEventListener("change", function () {
      resetFrom(4);
      loadParams();
    });
  }

  var catalogTree = document.querySelector("[data-catalog-tree]");
  if (catalogTree) {
    catalogTree.classList.add("is-ready");

    var activateCatalogRoot = bindCatalogSectionSwitch(
      catalogTree,
      "[data-catalog-root]",
      "[data-catalog-panel]",
      "data-catalog-root",
      "data-catalog-panel"
    );

    function isCatalogDesktop() {
      return window.matchMedia("(min-width: 901px)").matches;
    }

    function setCatalogRootExpanded(termId, open) {
      catalogTree.querySelectorAll("[data-catalog-toggle-root]").forEach(function (toggle) {
        var active = toggle.getAttribute("data-catalog-toggle-root") === String(termId);
        toggle.setAttribute("aria-expanded", String(open && active));
      });
    }

    var catalogSearch = catalogTree.querySelector("[data-catalog-page-search]");
    var catalogSplit = catalogTree.querySelector("[data-catalog-page-split]");
    var catalogEmpty = catalogTree.querySelector("[data-catalog-page-empty]");
    var catalogRoots = catalogTree.querySelectorAll("[data-catalog-root]");
    var defaultCatalogRootId = "";
    catalogRoots.forEach(function (root) {
      if (!defaultCatalogRootId && root.classList.contains("is-active")) {
        defaultCatalogRootId = root.getAttribute("data-catalog-root") || "";
      }
    });

    function catalogItemMatches(node, query) {
      return ((node.getAttribute("data-search") || "").indexOf(query) !== -1);
    }

    function filterCatalogPane(pane, query, rootMatches) {
      var visible = 0;
      pane.querySelectorAll("[data-catalog-page-sub]").forEach(function (item) {
        var selfMatch = rootMatches || catalogItemMatches(item, query);
        var childMatch = false;
        item.querySelectorAll("[data-catalog-page-sub]").forEach(function (child) {
          if (catalogItemMatches(child, query)) childMatch = true;
        });
        var show = selfMatch || childMatch;
        item.hidden = !show;
        if (show) visible += 1;
      });
      return visible;
    }

    function filterCatalogSearch() {
      if (!catalogSearch) return;
      var query = (catalogSearch.value || "").trim().toLowerCase();
      var searching = query !== "";
      var visibleRoots = 0;
      var firstVisibleId = "";

      catalogRoots.forEach(function (root) {
        var termId = root.getAttribute("data-catalog-root");
        var pane = catalogTree.querySelector('[data-catalog-panel="' + termId + '"]');
        var rootMatches = !searching || catalogItemMatches(root, query);
        var paneVisible = pane ? filterCatalogPane(pane, query, rootMatches || !searching) : 0;
        var show = !searching || rootMatches || paneVisible > 0;
        root.hidden = !show;
        if (show) {
          visibleRoots += 1;
          if (!firstVisibleId) firstVisibleId = termId;
        }
      });

      catalogTree.classList.toggle("is-searching", searching);
      if (catalogSplit) catalogSplit.hidden = searching && visibleRoots === 0;
      if (catalogEmpty) catalogEmpty.hidden = !searching || visibleRoots > 0;

      if (!searching) {
        catalogTree.querySelectorAll("[data-catalog-page-sub]").forEach(function (item) {
          item.hidden = false;
        });
        if (defaultCatalogRootId) activateCatalogRoot(defaultCatalogRootId);
        return;
      }

      if (firstVisibleId) activateCatalogRoot(firstVisibleId);
    }

    if (catalogSearch) {
      catalogSearch.addEventListener("input", filterCatalogSearch);
      catalogSearch.addEventListener("keydown", function (event) {
        if (event.key !== "Enter") return;
        event.preventDefault();
        var first = catalogTree.querySelector(".catalog-browse__pane.is-active [data-catalog-page-sub]:not([hidden]) a, [data-catalog-root]:not([hidden])");
        if (first) window.location.href = first.href;
      });
    }

    catalogTree.querySelectorAll("[data-catalog-toggle-root]").forEach(function (toggle) {
      toggle.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        if (isCatalogDesktop()) return;
        var termId = toggle.getAttribute("data-catalog-toggle-root");
        var alreadyOpen = catalogTree.classList.contains("is-mobile-open")
          && toggle.getAttribute("aria-expanded") === "true";
        if (alreadyOpen) {
          catalogTree.classList.remove("is-mobile-open");
          setCatalogRootExpanded(termId, false);
          return;
        }
        activateCatalogRoot(termId);
        catalogTree.classList.add("is-mobile-open");
        setCatalogRootExpanded(termId, true);
        var panel = catalogTree.querySelector('[data-catalog-panel="' + termId + '"]');
        if (panel) panel.scrollIntoView({ block: "nearest" });
      });
    });

    catalogTree.querySelectorAll(".catalog-tree__toggle").forEach(function (toggle) {
      toggle.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        var item = toggle.closest(".catalog-tree__item");
        if (!item) return;
        var open = !item.classList.contains("is-open");
        if (item.parentElement) {
          item.parentElement.querySelectorAll(":scope > .catalog-tree__item.is-open").forEach(function (openItem) {
            if (openItem !== item) {
              openItem.classList.remove("is-open");
              var otherToggle = openItem.querySelector(":scope > .catalog-tree__row .catalog-tree__toggle");
              if (otherToggle) otherToggle.setAttribute("aria-expanded", "false");
            }
          });
        }
        item.classList.toggle("is-open", open);
        toggle.setAttribute("aria-expanded", String(open));
        if (open) scheduleCatalogFlyout(item);
      });
    });

    function catalogFlyoutOf(item) {
      if (!item) return null;
      for (var i = 0; i < item.children.length; i += 1) {
        if (item.children[i].classList.contains("catalog-tree--flyout")) return item.children[i];
      }
      return null;
    }

    function placeCatalogFlyout(item) {
      var flyout = catalogFlyoutOf(item);
      if (!flyout) return;
      flyout.classList.remove("is-flip");
      flyout.style.left = "";
      flyout.style.right = "";
      flyout.style.top = "";
      if (!window.matchMedia("(min-width: 901px)").matches) return;

      var pad = 12;
      var rect = flyout.getBoundingClientRect();
      if (!rect.width) return;

      if (rect.right > window.innerWidth - pad) {
        flyout.classList.add("is-flip");
        rect = flyout.getBoundingClientRect();
      }

      var shiftX = 0;
      if (rect.right > window.innerWidth - pad) {
        shiftX = window.innerWidth - pad - rect.right;
      }
      if (rect.left + shiftX < pad) {
        shiftX = pad - rect.left;
      }
      if (shiftX) {
        var parentRect = item.getBoundingClientRect();
        flyout.style.left = rect.left + shiftX - parentRect.left + "px";
        flyout.style.right = "auto";
      }

      rect = flyout.getBoundingClientRect();
      if (rect.bottom > window.innerHeight - pad) {
        flyout.style.top = Math.min(0, window.innerHeight - pad - rect.bottom) + "px";
      }
    }

    function scheduleCatalogFlyout(item) {
      var tries = 0;
      function run() {
        var flyout = catalogFlyoutOf(item);
        if (flyout && !flyout.getBoundingClientRect().width && tries < 8) {
          tries += 1;
          window.requestAnimationFrame(run);
          return;
        }
        placeCatalogFlyout(item);
      }
      window.requestAnimationFrame(run);
    }

    catalogTree.querySelectorAll(".catalog-tree__item.has-children").forEach(function (item) {
      item.addEventListener("mouseenter", function () {
        scheduleCatalogFlyout(item);
      });
      item.addEventListener("focusin", function () {
        scheduleCatalogFlyout(item);
      });
    });

    window.addEventListener("resize", function () {
      catalogTree.querySelectorAll(".catalog-tree__item.has-children").forEach(placeCatalogFlyout);
    });
  }

  var gallery = document.querySelector("[data-product-gallery]");
  var lightbox = document.querySelector("[data-gallery-lightbox]");
  var lightboxImage = lightbox ? lightbox.querySelector("[data-lightbox-image]") : null;
  var lightboxPrev = lightbox ? lightbox.querySelector("[data-lightbox-prev]") : null;
  var lightboxNext = lightbox ? lightbox.querySelector("[data-lightbox-next]") : null;
  var lightboxClose = lightbox ? lightbox.querySelector("[data-lightbox-close]") : null;
  var galleryItems = [];
  var galleryIndex = 0;
  var lightboxOpen = false;
  var lastFocus = null;
  var lightboxAnimTimer = 0;
  var imageFadeTimers = typeof WeakMap === "function" ? new WeakMap() : null;

  function fadeImage(img, src, alt) {
    if (!img) return;
    var nextSrc = src || "";
    var currentSrc = img.getAttribute("src") || "";
    if (currentSrc === nextSrc) {
      if (alt) img.alt = alt;
      img.classList.remove("is-fading");
      return;
    }
    img.classList.add("is-fading");
    var apply = function () {
      img.src = nextSrc;
      if (alt) img.alt = alt;
      img.classList.remove("is-fading");
    };
    if (imageFadeTimers) {
      window.clearTimeout(imageFadeTimers.get(img));
      imageFadeTimers.set(img, window.setTimeout(apply, 180));
      return;
    }
    window.setTimeout(apply, 180);
  }

  function readGalleryItems() {
    if (!gallery) return [];
    var thumbs = gallery.querySelectorAll("[data-gallery-thumb]");
    if (thumbs.length) {
      return Array.prototype.map.call(thumbs, function (thumb) {
        return {
          full: thumb.getAttribute("data-full") || "",
          thumb: thumb.getAttribute("data-thumb") || thumb.getAttribute("data-full") || "",
          alt: thumb.getAttribute("data-alt") || ""
        };
      });
    }
    var main = gallery.querySelector("[data-gallery-main]");
    if (!main) return [];
    return [{
      full: main.getAttribute("src") || "",
      thumb: main.getAttribute("src") || "",
      alt: main.getAttribute("alt") || ""
    }];
  }

  function renderGallery(items, index) {
    if (!gallery || !items || !items.length) return;
    galleryItems = items;
    galleryIndex = Math.max(0, Math.min(index || 0, items.length - 1));
    var current = galleryItems[galleryIndex];
    var main = gallery.querySelector("[data-gallery-main]");
    if (main) {
      fadeImage(main, current.full, current.alt || main.alt);
    }
    var thumbsWrap = gallery.querySelector("[data-gallery-thumbs]");
    if (items.length < 2) {
      if (thumbsWrap) thumbsWrap.remove();
    } else {
      if (!thumbsWrap) {
        thumbsWrap = document.createElement("div");
        thumbsWrap.className = "sku-gallery__thumbs";
        thumbsWrap.setAttribute("role", "list");
        thumbsWrap.setAttribute("data-gallery-thumbs", "");
        gallery.appendChild(thumbsWrap);
      }
      thumbsWrap.innerHTML = "";
      items.forEach(function (item, itemIndex) {
        var button = document.createElement("button");
        button.className = "sku-gallery__thumb" + (itemIndex === galleryIndex ? " is-active" : "");
        button.type = "button";
        button.setAttribute("data-gallery-thumb", "");
        button.setAttribute("data-gallery-index", String(itemIndex));
        button.setAttribute("data-full", item.full);
        button.setAttribute("data-thumb", item.thumb || item.full);
        button.setAttribute("data-alt", item.alt || "");
        button.setAttribute("aria-label", "Фото " + (itemIndex + 1));
        var img = document.createElement("img");
        img.className = "sku-gallery__thumb-img";
        img.src = item.thumb || item.full;
        img.alt = "";
        button.appendChild(img);
        thumbsWrap.appendChild(button);
      });
    }
    if (lightboxOpen) paintLightbox();
  }

  function paintLightbox() {
    if (!lightbox || !lightboxImage || !galleryItems.length) return;
    var current = galleryItems[galleryIndex] || galleryItems[0];
    fadeImage(lightboxImage, current.full, current.alt || "");
    var many = galleryItems.length > 1;
    if (lightboxPrev) lightboxPrev.hidden = !many;
    if (lightboxNext) lightboxNext.hidden = !many;
  }

  function openLightbox(index) {
    if (!lightbox || !galleryItems.length) return;
    galleryIndex = Math.max(0, Math.min(index || 0, galleryItems.length - 1));
    lastFocus = document.activeElement;
    window.clearTimeout(lightboxAnimTimer);
    lightbox.hidden = false;
    lightboxOpen = true;
    document.body.classList.add("is-lightbox-open");
    paintLightbox();
    window.requestAnimationFrame(function () {
      lightbox.classList.add("is-open");
    });
    if (lightboxClose) lightboxClose.focus();
  }

  function closeLightbox() {
    if (!lightbox || !lightboxOpen) return;
    lightbox.classList.remove("is-open");
    lightboxOpen = false;
    document.body.classList.remove("is-lightbox-open");
    lightboxAnimTimer = window.setTimeout(function () {
      if (!lightboxOpen) lightbox.hidden = true;
    }, 260);
    if (lastFocus && typeof lastFocus.focus === "function") lastFocus.focus();
  }

  function stepLightbox(delta) {
    if (!galleryItems.length) return;
    galleryIndex = (galleryIndex + delta + galleryItems.length) % galleryItems.length;
    renderGallery(galleryItems, galleryIndex);
    paintLightbox();
  }

  if (gallery) {
    galleryItems = readGalleryItems();
    gallery.addEventListener("click", function (event) {
      var thumb = event.target.closest("[data-gallery-thumb]");
      if (thumb && gallery.contains(thumb)) {
        var thumbIndex = parseInt(thumb.getAttribute("data-gallery-index") || "0", 10);
        renderGallery(galleryItems, thumbIndex);
        return;
      }
      if (event.target.closest("[data-gallery-open]")) {
        openLightbox(galleryIndex);
      }
    });
  }

  if (lightbox) {
    lightbox.addEventListener("click", function (event) {
      if (event.target === lightbox) closeLightbox();
    });
    if (lightboxClose) lightboxClose.addEventListener("click", closeLightbox);
    if (lightboxPrev) lightboxPrev.addEventListener("click", function () { stepLightbox(-1); });
    if (lightboxNext) lightboxNext.addEventListener("click", function () { stepLightbox(1); });
    document.addEventListener("keydown", function (event) {
      if (!lightboxOpen) return;
      if (event.key === "Escape") closeLightbox();
      if (event.key === "ArrowLeft") stepLightbox(-1);
      if (event.key === "ArrowRight") stepLightbox(1);
    });
  }

  var cartForm = document.querySelector("[data-add-to-cart]");
  if (cartForm) {
    cartForm.addEventListener("submit", function (event) {
      event.preventDefault();
      var button = cartForm.querySelector("button[type='submit']");
      var note = cartForm.querySelector("[data-cart-note]");
      var productId = cartForm.querySelector("[name='product_id']");
      var quantity = cartForm.querySelector("[name='quantity']");
      var extra = {};
      var addId = productId ? productId.value : "";
      if (cartForm.hasAttribute("data-variable-cart")) {
        var variationId = cartForm.querySelector("[data-variation-id]");
        if (!variationId || !variationId.value) {
          if (note) {
            note.hidden = false;
            note.classList.add("is-error");
            note.textContent = "Выберите вариант товара";
          }
          return;
        }
        addId = variationId.value;
        extra.variation_id = variationId.value;
        cartForm.querySelectorAll("[data-variation-input]").forEach(function (input) {
          extra[input.name] = input.value;
        });
      }
      addProductToCart(addId, quantity ? quantity.value : "1", button, note, extra).catch(function () {});
    });
  }

  var variationRoot = document.querySelector("[data-product-variations]");
  if (variationRoot) {
    var variationJson = variationRoot.querySelector("[data-variation-json]");
    var variations = [];
    try {
      variations = variationJson ? JSON.parse(variationJson.textContent || "[]") : [];
    } catch (error) {
      variations = [];
    }
    var selected = {};
    var cartFormVar = document.querySelector("[data-variable-cart]");
    var buyControl = cartFormVar ? cartFormVar.querySelector("[data-cart-control]") : null;
    var buyButton = cartFormVar ? cartFormVar.querySelector("button[type='submit']") : null;
    var defaultGallery = galleryItems.slice();
    var defaultPriceNode = document.querySelector("[data-product-price]");
    var defaultPriceHtml = defaultPriceNode ? defaultPriceNode.innerHTML : "";

    function attributeMatch(variation, chosen) {
      return Object.keys(chosen).every(function (key) {
        var value = variation.attributes ? variation.attributes[key] : "";
        return !value || value === chosen[key];
      });
    }

    function findVariation() {
      var keys = Object.keys(selected);
      if (!keys.length) return null;
      var needed = variationRoot.querySelectorAll("[data-variation-attr]");
      var attrNames = {};
      needed.forEach(function (button) {
        attrNames[button.getAttribute("data-variation-attr")] = true;
      });
      if (Object.keys(attrNames).some(function (name) { return !selected[name]; })) return null;
      return variations.find(function (variation) {
        return attributeMatch(variation, selected);
      }) || null;
    }

    function paintChoiceState() {
      variationRoot.querySelectorAll("[data-variation-group]").forEach(function (group) {
        var name = group.getAttribute("data-variation-group");
        group.classList.toggle("is-needed", !selected[name]);
      });
    }

    function paintBuyButton(variation) {
      if (buyControl) {
        if (!variation) {
          buyControl.setAttribute("data-product-id", "");
          buyControl.setAttribute("data-can-buy", "0");
          buyControl.setAttribute("data-max", "0");
          buyControl.innerHTML = '<button class="btn is-need-choice" type="button" disabled data-can-buy="0">Выберите вариант</button>';
          return;
        }
        var canBuy = !!(variation.is_purchasable && variation.is_in_stock && variation.has_price);
        var variationId = String(variation.variation_id);
        var qty = Object.prototype.hasOwnProperty.call(cartQtyByProduct, variationId)
          ? cartQtyByProduct[variationId]
          : (parseInt(variation.cart_qty, 10) || 0);
        buyControl.setAttribute("data-product-id", variationId);
        buyControl.setAttribute("data-can-buy", canBuy ? "1" : "0");
        buyControl.setAttribute("data-max", String(variation.cart_max || 0));
        buyControl.innerHTML = cartControlInnerHtml(qty, "В корзину", canBuy, variation.cart_max || 0);
        return;
      }
      if (!buyButton) return;
      if (!variation) {
        buyButton.disabled = true;
        buyButton.setAttribute("data-can-buy", "0");
        buyButton.classList.add("is-need-choice");
        buyButton.textContent = "Выберите вариант";
        return;
      }
      var canBuyFallback = !!(variation.is_purchasable && variation.is_in_stock && variation.has_price);
      buyButton.disabled = !canBuyFallback;
      buyButton.setAttribute("data-can-buy", canBuyFallback ? "1" : "0");
      buyButton.classList.remove("is-need-choice");
      buyButton.textContent = "В корзину";
    }

    function paintVariation(variation) {
      var skuNodes = document.querySelectorAll("[data-product-sku], [data-product-sku-copy]");
      var stockNodes = document.querySelectorAll("[data-product-stock], [data-product-stock-badge]");
      var etaNode = document.querySelector("[data-product-eta]");
      var priceNode = document.querySelector("[data-product-price]");
      var brandNode = document.querySelector("[data-product-brand]");
      var variationInput = cartFormVar ? cartFormVar.querySelector("[data-variation-id]") : null;
      var defaultBrand = brandNode ? brandNode.getAttribute("data-default-brand") || brandNode.textContent : "";
      paintChoiceState();
      paintAnalogs(variation && variation.volume ? variation.volume : "");
      if (!variation) {
        if (variationInput) variationInput.value = "";
        paintBuyButton(null);
        stockNodes.forEach(function (node) {
          node.textContent = "Выберите вариант";
          node.classList.remove("is-wait");
        });
        if (etaNode) etaNode.textContent = "цена и наличие после выбора";
        if (brandNode && defaultBrand) brandNode.textContent = defaultBrand;
        if (priceNode && defaultPriceHtml) priceNode.innerHTML = defaultPriceHtml;
        if (defaultGallery.length) renderGallery(defaultGallery, 0);
        return;
      }
      skuNodes.forEach(function (node) {
        node.textContent = variation.sku || node.textContent;
      });
      if (brandNode && variation.brand) brandNode.textContent = variation.brand;
      stockNodes.forEach(function (node) {
        node.textContent = variation.stock_label || (variation.is_in_stock ? "В наличии" : "Под заказ");
        node.classList.toggle("is-wait", !variation.is_in_stock);
      });
      if (etaNode) etaNode.textContent = variation.has_price ? (variation.is_in_stock ? "сегодня со склада" : "поставка 2–3 дня") : "";
      if (priceNode && variation.price_html) priceNode.innerHTML = variation.price_html;
      if (variationInput) variationInput.value = String(variation.variation_id);
      if (cartFormVar) {
        Object.keys(selected).forEach(function (name) {
          var input = cartFormVar.querySelector('[data-variation-input="' + name + '"]');
          if (input) input.value = selected[name];
        });
      }
      paintBuyButton(variation);
      if (variation.gallery && variation.gallery.length) {
        renderGallery(variation.gallery, 0);
      } else if (variation.image && variation.image.full) {
        renderGallery([{
          full: variation.image.full,
          thumb: variation.image.thumb || variation.image.full,
          alt: variation.image.alt || ""
        }], 0);
      }
    }

    variationRoot.querySelectorAll("[data-variation-attr]").forEach(function (button) {
      button.addEventListener("click", function () {
        var name = button.getAttribute("data-variation-attr");
        var value = button.getAttribute("data-variation-value");
        selected[name] = value;
        variationRoot.querySelectorAll('[data-variation-attr="' + name + '"]').forEach(function (item) {
          item.classList.toggle("is-active", item === button);
        });
        paintVariation(findVariation());
      });
    });

    paintVariation(null);
  }

  function paintAnalogs(volume) {
    var rows = document.querySelectorAll("[data-analog]");
    if (!rows.length) return;
    rows.forEach(function (row) {
      var rowVolume = row.getAttribute("data-analog-volume") || "";
      var show = !volume || !rowVolume || rowVolume === volume;
      row.hidden = !show;
    });
  }

  function bindAddCartButtons(scope) {
    (scope || document).querySelectorAll("[data-add-cart]").forEach(function (button) {
      if (button.getAttribute("data-cart-bound") === "1") return;
      button.setAttribute("data-cart-bound", "1");
      button.addEventListener("click", function () {
        addProductToCart(button.getAttribute("data-add-cart"), 1, button, null).catch(function () {});
      });
    });
    bindCartControls();
  }

  function bindCartControls() {
    if (document.documentElement.getAttribute("data-cart-controls-bound") === "1") return;
    document.documentElement.setAttribute("data-cart-controls-bound", "1");
    document.addEventListener("click", function (event) {
      var addButton = event.target.closest("[data-cart-add]");
      var minusButton = event.target.closest("[data-cart-minus]");
      var plusButton = event.target.closest("[data-cart-plus]");
      var control = event.target.closest("[data-cart-control]");
      if (!control || (!addButton && !minusButton && !plusButton)) return;
      var productId = control.getAttribute("data-product-id");
      var current = parseInt((control.querySelector("[data-cart-qty]") || {}).textContent, 10) || 0;
      if (addButton) {
        var note = control.closest(".sku-cart") ? control.closest(".sku-cart").querySelector("[data-cart-note]") : null;
        addProductToCart(productId, 1, addButton, note).catch(function () {});
        return;
      }
      var next = plusButton ? current + 1 : current - 1;
      control.querySelectorAll("button").forEach(function (button) { button.disabled = true; });
      cartUpdate(productId, next, "set").catch(function () {
        paintCartControls(productId, current, control.getAttribute("data-max"));
      });
    });
  }

  bindAddCartButtons(document);

  var groupedAdd = document.querySelector("[data-grouped-add]");
  if (groupedAdd) {
    groupedAdd.addEventListener("click", function () {
      var note = document.querySelector("[data-grouped-add]") && document.querySelector("[data-grouped-add]").parentNode.querySelector("[data-cart-note]");
      var ids = [];
      document.querySelectorAll("[data-grouped-child]").forEach(function (row) {
        if (row.getAttribute("data-can-buy") === "1") ids.push(row.getAttribute("data-grouped-child"));
      });
      if (!ids.length) return;
      groupedAdd.disabled = true;
      ids.reduce(function (chain, id) {
        return chain.then(function () {
          return addProductToCart(id, 1, null, null);
        });
      }, Promise.resolve())
        .then(function () {
          if (!note) return;
          note.hidden = false;
          note.classList.remove("is-error");
          note.textContent = osTheme.cartAdded || "Товар добавлен в корзину";
          window.requestAnimationFrame(function () {
            note.classList.add("is-visible");
          });
        })
        .catch(function () {
          if (!note) return;
          note.hidden = false;
          note.classList.add("is-error");
          note.textContent = osTheme.cartError || "Не удалось добавить товар в корзину";
          window.requestAnimationFrame(function () {
            note.classList.add("is-visible");
          });
        })
        .finally(function () {
          groupedAdd.disabled = false;
        });
    });
  }

  function paintWishlistCount(count) {
    var node = document.querySelector("[data-wishlist-count]");
    if (node) node.textContent = String(count);
    var summary = document.querySelector("[data-wishlist-summary]");
    if (!summary) return;
    var limit = (window.osTheme && osTheme.wishlistLimit) || 50;
    if (count > 0) {
      var template = (osTheme && osTheme.wishlistSummary) || "%1$d из %2$d товаров";
      summary.textContent = template.replace("%1$d", String(count)).replace("%2$d", String(limit));
    } else {
      summary.textContent = (osTheme && osTheme.wishlistEmptySummary) || ("Можно сохранить до " + limit + " товаров.");
    }
  }

  function showWishlistNotice(message) {
    var toast = document.querySelector("[data-wishlist-toast]");
    if (!toast) {
      toast = document.createElement("div");
      toast.className = "wishlist-toast";
      toast.setAttribute("data-wishlist-toast", "");
      toast.setAttribute("role", "status");
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.hidden = false;
    window.clearTimeout(showWishlistNotice.timer);
    showWishlistNotice.timer = window.setTimeout(function () {
      toast.hidden = true;
    }, 4200);
  }

  function wishlistErrorMessage(data) {
    if (data && data.data && data.data.message) return data.data.message;
    return (window.osTheme && osTheme.wishlistLimitMessage) || "Не удалось обновить избранное";
  }

  function toggleWishlist(productId) {
    var body = new URLSearchParams();
    body.set("action", "os_wishlist_toggle");
    body.set("nonce", osTheme.wishlistNonce || "");
    body.set("product_id", productId || "");
    return fetch(osTheme.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: body.toString()
    }).then(function (response) { return response.json(); });
  }

  document.addEventListener("click", function (event) {
    var wishButton = event.target.closest("[data-wishlist]");
    if (!wishButton) return;
    if (!window.osTheme || !osTheme.ajaxUrl) return;
    wishButton.disabled = true;
    toggleWishlist(wishButton.getAttribute("data-product-id") || "")
      .then(function (data) {
        if (!data || !data.success) {
          showWishlistNotice(wishlistErrorMessage(data));
          throw new Error("wishlist");
        }
        var on = !!(data.data && data.data.inWishlist);
        var onLabel = wishButton.getAttribute("data-wishlist-on") || "В избранном";
        var offLabel = wishButton.getAttribute("data-wishlist-off") || "Добавить в избранное";
        wishButton.classList.toggle("is-active", on);
        wishButton.setAttribute("aria-pressed", String(on));
        wishButton.textContent = wishButton.hasAttribute("data-wishlist-on")
          ? (on ? onLabel : offLabel)
          : ((data.data && data.data.label) || (on ? onLabel : offLabel));
        paintWishlistCount((data.data && data.data.count) || 0);
        wishButton.classList.remove("is-switching");
        void wishButton.offsetWidth;
        wishButton.classList.add("is-switching");
        window.setTimeout(function () { wishButton.classList.remove("is-switching"); }, 260);
      })
      .catch(function () {})
      .finally(function () {
        wishButton.disabled = false;
      });
  });

  document.querySelectorAll("[data-wishlist-remove]").forEach(function (button) {
    button.addEventListener("click", function () {
      if (!window.osTheme || !osTheme.ajaxUrl) return;
      button.disabled = true;
      toggleWishlist(button.getAttribute("data-product-id") || "")
        .then(function (data) {
          if (!data || !data.success) {
            showWishlistNotice(wishlistErrorMessage(data));
            throw new Error("wishlist");
          }
          var row = button.closest("[data-wishlist-row]");
          if (row) row.remove();
          var list = document.querySelector("[data-wishlist-list]");
          var empty = document.querySelector("[data-wishlist-empty]");
          var count = (data.data && data.data.count) || 0;
          paintWishlistCount(count);
          if (list && !list.querySelector("[data-wishlist-row]")) {
            list.hidden = true;
            if (empty) empty.hidden = false;
          }
        })
        .catch(function () {
          button.disabled = false;
        });
    });
  });

  document.querySelectorAll("[data-fitment-block]").forEach(function (block) {
    var body = block.querySelector("[data-product-cars]");
    var button = block.querySelector("[data-fitment-toggle]");
    var status = block.querySelector("[data-fitment-status]");
    var makeSelect = block.querySelector("[data-fitment-make]");
    var modelSelect = block.querySelector("[data-fitment-model]");
    var previewLimit = 8;
    var ajaxLimit = 50;
    var models = {};
    try {
      models = JSON.parse(block.getAttribute("data-fitment-models") || "{}") || {};
    } catch (error) {
      models = {};
    }
    if (!body) return;

    function currentMake() {
      return makeSelect ? makeSelect.value : "";
    }

    function currentModel() {
      return modelSelect ? modelSelect.value : "";
    }

    function shownCount() {
      return body.querySelectorAll("tr").length;
    }

    function paintStatus(shown, total) {
      block.setAttribute("data-fitment-shown", String(shown));
      block.setAttribute("data-fitment-total", String(total));
      if (status) status.textContent = "Показано " + shown + " из " + total;
      if (!button) return;
      if (shown >= total) {
        button.hidden = shown <= previewLimit;
        button.textContent = "Свернуть";
        button.setAttribute("aria-expanded", "true");
        return;
      }
      button.hidden = false;
      button.setAttribute("aria-expanded", shown > previewLimit ? "true" : "false");
      var remain = total - shown;
      button.textContent = shown <= previewLimit && remain <= ajaxLimit
        ? "Показать все (" + total + ")"
        : "Показать ещё";
    }

    function fillModels(make) {
      if (!modelSelect) return;
      var options = make && models[make] ? models[make] : {};
      modelSelect.innerHTML = "";
      var empty = document.createElement("option");
      empty.value = "";
      empty.textContent = "Все модели";
      modelSelect.appendChild(empty);
      Object.keys(options).forEach(function (slug) {
        var option = document.createElement("option");
        option.value = slug;
        option.textContent = options[slug];
        modelSelect.appendChild(option);
      });
      modelSelect.disabled = !make;
      modelSelect.value = "";
      if (typeof modelSelect._osSelectRefresh === "function") modelSelect._osSelectRefresh();
    }

    function requestFitment(offset, limit, replace) {
      if (!window.osTheme || !osTheme.ajaxUrl) return Promise.reject(new Error("fitment"));
      var payload = new URLSearchParams();
      payload.set("action", "os_product_fitment");
      payload.set("nonce", osTheme.fitmentNonce || "");
      payload.set("product_id", block.getAttribute("data-product-id") || "");
      payload.set("offset", String(offset));
      payload.set("limit", String(limit));
      payload.set("make", currentMake());
      payload.set("model", currentModel());
      if (button) button.disabled = true;
      return fetch(osTheme.ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
        body: payload.toString()
      })
        .then(function (response) { return response.json(); })
        .then(function (data) {
          if (!data || !data.success || !data.data) throw new Error("fitment");
          if (replace) body.innerHTML = data.data.html || "";
          else body.insertAdjacentHTML("beforeend", data.data.html || "");
          paintStatus(Number(data.data.shown) || shownCount(), Number(data.data.total) || 0);
        })
        .finally(function () {
          if (button) button.disabled = false;
        });
    }

    if (makeSelect) {
      makeSelect.addEventListener("change", function () {
        fillModels(currentMake());
        requestFitment(0, previewLimit, true);
      });
    }
    if (modelSelect) {
      modelSelect.addEventListener("change", function () {
        requestFitment(0, previewLimit, true);
      });
    }
    if (button) {
      button.addEventListener("click", function () {
        var total = Number(block.getAttribute("data-fitment-total") || "0");
        var shown = shownCount();
        if (shown >= total && shown > previewLimit) {
          requestFitment(0, previewLimit, true);
          return;
        }
        var remain = Math.max(0, total - shown);
        var limit = shown <= previewLimit && remain <= ajaxLimit ? remain : Math.min(ajaxLimit, remain);
        requestFitment(shown, limit, false);
      });
    }
  });

  document.querySelectorAll("[data-related-section]").forEach(function (block) {
    var grid = block.querySelector("[data-related-grid]");
    var button = block.querySelector("[data-analog-toggle]");
    var status = block.querySelector("[data-analog-status]");
    var ajaxLimit = 24;
    if (!grid || !button) return;

    function shownCount() {
      return grid.querySelectorAll("[data-analog]").length;
    }

    function paintStatus(shown, total) {
      block.setAttribute("data-analog-shown", String(shown));
      block.setAttribute("data-analog-total", String(total));
      if (status) status.textContent = "Показано " + shown + " из " + total;
      button.hidden = shown >= total;
    }

    button.addEventListener("click", function () {
      if (!window.osTheme || !osTheme.ajaxUrl) return;
      var shown = shownCount();
      var total = Number(block.getAttribute("data-analog-total") || "0");
      var limit = Math.min(ajaxLimit, Math.max(0, total - shown));
      if (!limit) return;
      var payload = new URLSearchParams();
      payload.set("action", "os_product_crosses");
      payload.set("nonce", osTheme.analogNonce || "");
      payload.set("product_id", block.getAttribute("data-product-id") || "");
      payload.set("offset", String(shown));
      payload.set("limit", String(limit));
      button.disabled = true;
      fetch(osTheme.ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
        body: payload.toString()
      })
        .then(function (response) { return response.json(); })
        .then(function (data) {
          if (!data || !data.success || !data.data) throw new Error("analogs");
          grid.insertAdjacentHTML("beforeend", data.data.html || "");
          bindAddCartButtons(grid);
          paintAnalogs("");
          paintStatus(Number(data.data.shown) || shownCount(), Number(data.data.total) || total);
        })
        .finally(function () {
          button.disabled = false;
        });
    });
  });

  function eachVehicleForm(callback) {
    document.querySelectorAll("[data-finder]").forEach(function (finderRoot) {
      if (finderRoot._osVehicleForm) callback(finderRoot._osVehicleForm);
    });
  }

  function resetVehicleForms() {
    eachVehicleForm(function (formApi) {
      formApi.reset();
    });
  }

  function restoreVehicleForms() {
    var vehicle = readVehicle();
    if (!vehicle || !vehicle.make) return;
    eachVehicleForm(function (formApi) {
      formApi.restore(vehicle);
    });
  }

  function clearSelectedVehicle() {
    clearVehicleStorage();
    resetVehicleForms();
    paintVehicleUi();
  }

  function resetSelectedVehicle() {
    clearSelectedVehicle();
    if (typeof closeVehiclePicker === "function") closeVehiclePicker();
    if (!document.querySelector("[data-catalog-results]")) return;
    navigateCatalog(stripVehicleParams(window.location.href), true);
  }

  if (fitmentEnabled()) {
    var queryVehicle = vehicleFromQuery();
    if (queryVehicle) writeVehicle(queryVehicle);
    var bootVehicle = readVehicle();
    if (bootVehicle && bootVehicle.make) writeVehicle(bootVehicle);
    paintVehicleUi();
  }

  document.querySelectorAll("[data-finder] form[data-finder-car], [data-finder-car]").forEach(function (form) {
    if (!(form instanceof HTMLFormElement)) return;
    form.addEventListener("submit", function (event) {
      var makeNode = form.querySelector("[data-make]");
      var modelNode = form.querySelector("[data-model]");
      var generationNode = form.querySelector("[data-generation]");
      var yearNode = form.querySelector("[data-year]");
      var engineNode = form.querySelector("[data-engine]");
      var volumeNode = form.querySelector("[data-volume]");
      var transmissionNode = form.querySelector("[data-transmission]");
      var vehicleIdNode = form.querySelector("[data-vehicle-id]");
      if (!makeNode || !makeNode.value) return;
      var makeOption = makeNode.options[makeNode.selectedIndex];
      var modelOption = modelNode && modelNode.value ? modelNode.options[modelNode.selectedIndex] : null;
      writeVehicle({
        make: (makeOption && makeOption.getAttribute("data-slug")) || makeNode.value,
        model: modelNode && modelNode.value ? ((modelOption && modelOption.getAttribute("data-slug")) || modelNode.value) : "",
        make_slug: (makeOption && makeOption.getAttribute("data-slug")) || makeNode.value,
        model_slug: modelNode && modelNode.value ? ((modelOption && modelOption.getAttribute("data-slug")) || modelNode.value) : "",
        make_name: makeNode.value,
        model_name: modelNode && modelNode.value ? modelNode.value : "",
        generation: generationNode ? generationNode.value : "",
        vehicle_id: vehicleIdNode ? vehicleIdNode.value : "",
        year: yearNode ? yearNode.value : "",
        engine: engineNode ? engineNode.value : "",
        volume: volumeNode ? volumeNode.value : "",
        transmission: transmissionNode ? transmissionNode.value : ""
      });
      if (form.closest("[data-vehicle-picker]")) {
        event.preventDefault();
        closeVehiclePicker();
        if (document.querySelector("[data-catalog-results]")) {
          navigateCatalog(window.location.href, true);
        } else {
          paintVehicleUi();
        }
      }
    });
  });

  document.querySelectorAll("[data-finder]").forEach(function (finderRoot) {
    bindVehicleForm(finderRoot);
  });
  restoreVehicleForms();

  function vehiclePickerRoot() {
    return document.querySelector("[data-vehicle-picker]");
  }

  function openVehiclePicker() {
    var picker = vehiclePickerRoot();
    if (!picker) return;
    picker.hidden = false;
    document.body.classList.add("vehicle-picker-open");
    restoreVehicleForms();
    var makeNode = picker.querySelector("[data-make]");
    if (makeNode) makeNode.focus();
  }

  function closeVehiclePicker() {
    var picker = vehiclePickerRoot();
    if (!picker) return;
    closeSelectPanels();
    picker.hidden = true;
    document.body.classList.remove("vehicle-picker-open");
  }

  document.addEventListener("click", function (event) {
    if (event.target.closest("[data-vehicle-picker-open]")) {
      event.preventDefault();
      openVehiclePicker();
      return;
    }
    if (event.target.closest("[data-vehicle-picker-close]")) {
      closeVehiclePicker();
      return;
    }
    var button = event.target.closest("[data-vehicle-reset]");
    if (!button) return;
    resetSelectedVehicle();
  });

  document.addEventListener("keydown", function (event) {
    if (event.key !== "Escape") return;
    if (document.querySelector(".os-select.is-open")) {
      closeSelectPanels();
      return;
    }
    closeVehiclePicker();
  });

  window.addEventListener("resize", repositionOpenSelectPanels);
  document.addEventListener("scroll", repositionOpenSelectPanels, true);

  if (document.querySelector("[data-catalog-results]") && bootVehicle && bootVehicle.make && !queryVehicle) {
    navigateCatalog(window.location.href, true);
  }

  document.querySelectorAll("form.header-search, form.search-panel, form[data-finder-sku]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      var input = form.querySelector('input[name="s"]');
      var resetUrl = form.getAttribute("data-search-reset");
      if (!input || input.value.trim() || !resetUrl) return;
      event.preventDefault();
      window.location.href = resetUrl;
    });
  });

  if (finder) {

    finder.querySelectorAll("[data-finder-tab]").forEach(function (button) {
      button.addEventListener("click", function () {
        finder.querySelectorAll("[data-finder-tab]").forEach(function (item) {
          item.classList.toggle("is-active", item === button);
        });
        var car = finder.querySelector("[data-finder-car]");
        var sku = finder.querySelector("[data-finder-sku]");
        var vin = finder.querySelector("[data-finder-vin]");
        if (car) car.hidden = button.getAttribute("data-finder-tab") !== "car";
        if (sku) sku.hidden = button.getAttribute("data-finder-tab") !== "sku";
        if (vin) vin.hidden = button.getAttribute("data-finder-tab") !== "vin";
      });
    });
  }

  function optionLabel(option) {
    return (option && option.textContent ? option.textContent : "").trim();
  }

  function selectPanelOf(wrap) {
    return wrap && (wrap._osSelectPanel || wrap.querySelector(".os-select__panel"));
  }

  function shouldPortalSelectPanel(wrap) {
    return !!(wrap && wrap.closest(".vehicle-picker"));
  }

  function restoreSelectPanel(wrap, panel) {
    if (!wrap || !panel) return;
    panel.classList.remove("is-portaled");
    panel.style.top = "";
    panel.style.bottom = "";
    panel.style.left = "";
    panel.style.width = "";
    panel.style.right = "";
    panel.style.zIndex = "";
    if (panel.parentNode !== wrap) wrap.appendChild(panel);
  }

  function placeSelectPanel(wrap, panel) {
    var rect = wrap.getBoundingClientRect();
    var gap = 6;
    var maxHeight = Math.min(280, window.innerHeight - 16);
    var spaceBelow = window.innerHeight - rect.bottom - gap;
    var spaceAbove = rect.top - gap;
    var openUp = spaceBelow < 180 && spaceAbove > spaceBelow;
    panel.style.position = "fixed";
    panel.style.left = Math.max(8, rect.left) + "px";
    panel.style.width = Math.min(rect.width, window.innerWidth - 16) + "px";
    panel.style.right = "auto";
    panel.style.zIndex = "120";
    if (openUp) {
      panel.style.top = "auto";
      panel.style.bottom = window.innerHeight - rect.top + gap + "px";
    } else {
      panel.style.bottom = "auto";
      panel.style.top = rect.bottom + gap + "px";
    }
    var list = panel.querySelector(".os-select__list");
    if (list) list.style.maxHeight = Math.max(120, maxHeight - 48) + "px";
  }

  function portalSelectPanel(wrap, panel) {
    if (!shouldPortalSelectPanel(wrap)) {
      restoreSelectPanel(wrap, panel);
      return;
    }
    if (panel.parentNode !== document.body) document.body.appendChild(panel);
    panel.classList.add("is-portaled");
    placeSelectPanel(wrap, panel);
  }

  function repositionOpenSelectPanels() {
    document.querySelectorAll(".os-select.is-open").forEach(function (wrap) {
      var panel = selectPanelOf(wrap);
      if (panel && !panel.hidden && panel.classList.contains("is-portaled")) {
        placeSelectPanel(wrap, panel);
      }
    });
  }

  function closeSelectPanels(except) {
    document.querySelectorAll(".os-select.is-open").forEach(function (wrap) {
      if (wrap === except) return;
      wrap.classList.remove("is-open");
      var panel = selectPanelOf(wrap);
      if (!panel) return;
      panel.hidden = true;
      restoreSelectPanel(wrap, panel);
    });
  }

  function enhanceSelect(select) {
    if (!select || select.dataset.osSelect === "1" || select.multiple || select.size > 1) return;
    if (select.closest("#wpadminbar") || select.closest(".os-select__panel")) return;
    if (select.hasAttribute("data-os-native-select")) return;

    select.dataset.osSelect = "1";
    var wrap = document.createElement("div");
    wrap.className = "os-select";
    select.parentNode.insertBefore(wrap, select);
    wrap.appendChild(select);

    var panel = document.createElement("div");
    panel.className = "os-select__panel";
    panel.hidden = true;
    panel.innerHTML = '<input class="os-select__search" type="search" placeholder="Поиск" autocomplete="off" aria-label="Поиск по списку"><ul class="os-select__list" role="listbox"></ul>';
    wrap.appendChild(panel);
    wrap._osSelectPanel = panel;

    var search = panel.querySelector(".os-select__search");
    var list = panel.querySelector(".os-select__list");
    var activeIndex = -1;

    function visibleOptions() {
      return Array.prototype.slice.call(list.querySelectorAll(".os-select__option"));
    }

    function paintActive() {
      visibleOptions().forEach(function (item, index) {
        item.classList.toggle("is-active", index === activeIndex);
      });
    }

    function renderList() {
      var query = (search.value || "").trim().toLowerCase();
      list.innerHTML = "";
      var shown = 0;
      Array.prototype.forEach.call(select.options, function (option, index) {
        var label = optionLabel(option);
        if (query && label.toLowerCase().indexOf(query) === -1) return;
        var item = document.createElement("li");
        item.className = "os-select__option";
        item.setAttribute("role", "option");
        item.setAttribute("data-index", String(index));
        item.textContent = label;
        if (option.selected) item.classList.add("is-selected");
        if (option.disabled) item.setAttribute("aria-disabled", "true");
        list.appendChild(item);
        shown += 1;
      });
      if (!shown) {
        var empty = document.createElement("li");
        empty.className = "os-select__empty";
        empty.textContent = "Ничего не найдено";
        list.appendChild(empty);
      }
      activeIndex = shown ? 0 : -1;
      paintActive();
    }

    function closePanel() {
      wrap.classList.remove("is-open");
      panel.hidden = true;
      search.value = "";
      restoreSelectPanel(wrap, panel);
    }

    function openPanel() {
      if (select.disabled) return;
      closeSelectPanels(wrap);
      wrap.classList.add("is-open");
      panel.hidden = false;
      search.value = "";
      renderList();
      portalSelectPanel(wrap, panel);
      search.focus();
    }

    function chooseIndex(index) {
      var option = select.options[index];
      if (!option || option.disabled) return;
      select.selectedIndex = index;
      select.dispatchEvent(new Event("change", { bubbles: true }));
      closePanel();
      select.focus();
    }

    select._osSelectRefresh = function () {
      wrap.classList.toggle("is-disabled", select.disabled);
      if (select.disabled) closePanel();
      else if (!panel.hidden) renderList();
    };

    wrap.addEventListener("mousedown", function (event) {
      if (event.target.closest(".os-select__panel")) return;
      if (select.disabled) return;
      event.preventDefault();
      if (panel.hidden) openPanel();
      else closePanel();
    });

    select.addEventListener("keydown", function (event) {
      if (select.disabled) return;
      if (event.key === "ArrowDown" || event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        openPanel();
      }
    });

    search.addEventListener("input", renderList);
    search.addEventListener("keydown", function (event) {
      var items = visibleOptions();
      if (event.key === "Escape") {
        event.preventDefault();
        closePanel();
        select.focus();
        return;
      }
      if (event.key === "ArrowDown") {
        event.preventDefault();
        if (!items.length) return;
        activeIndex = Math.min(items.length - 1, activeIndex + 1);
        paintActive();
        items[activeIndex].scrollIntoView({ block: "nearest" });
        return;
      }
      if (event.key === "ArrowUp") {
        event.preventDefault();
        if (!items.length) return;
        activeIndex = Math.max(0, activeIndex - 1);
        paintActive();
        items[activeIndex].scrollIntoView({ block: "nearest" });
        return;
      }
      if (event.key === "Enter") {
        event.preventDefault();
        if (activeIndex < 0 || !items[activeIndex]) return;
        chooseIndex(Number(items[activeIndex].getAttribute("data-index")));
      }
    });

    list.addEventListener("mousedown", function (event) {
      var item = event.target.closest(".os-select__option");
      if (!item) return;
      event.preventDefault();
      chooseIndex(Number(item.getAttribute("data-index")));
    });

    select._osSelectRefresh();
  }

  function enhanceAllSelects(root) {
    (root || document).querySelectorAll("select").forEach(enhanceSelect);
  }

  enhanceAllSelects(document);

  document.addEventListener("mousedown", function (event) {
    if (event.target.closest(".os-select") || event.target.closest(".os-select__panel")) return;
    closeSelectPanels();
  });

  var cartScrollKey = "osCartScroll";

  function rememberCartScroll() {
    try {
      if ("scrollRestoration" in history) history.scrollRestoration = "manual";
      sessionStorage.setItem(cartScrollKey, String(window.pageYOffset || 0));
    } catch (error) {}
  }

  function readCartScroll() {
    try {
      var raw = sessionStorage.getItem(cartScrollKey);
      if (raw === null) return null;
      var top = parseInt(raw, 10);
      return isNaN(top) ? null : top;
    } catch (error) {
      return null;
    }
  }

  function restoreCartScroll() {
    var top = readCartScroll();
    if (top === null) return;
    window.scrollTo(0, top);
  }

  function clearCartScroll() {
    try {
      sessionStorage.removeItem(cartScrollKey);
    } catch (error) {}
  }

  var cartPageRequest = 0;
  var cartToastsReady = false;

  function cartBoard() {
    return document.querySelector(".cart-board");
  }

  function replaceCartBoard(html) {
    var nextDoc = new DOMParser().parseFromString(html, "text/html");
    var nextBoard = nextDoc.querySelector(".cart-board");
    var board = cartBoard();
    if (!nextBoard || !board) return false;
    board.innerHTML = nextBoard.innerHTML;
    var nextCount = nextDoc.querySelector("[data-cart-count]");
    if (nextCount) paintCartCount(parseInt(nextCount.textContent, 10) || 0);
    syncCartSelection();
    initCartToasts();
    return true;
  }

  function finishCartRefresh(board, pageY) {
    if (board) board.removeAttribute("aria-busy");
    window.scrollTo(0, pageY);
  }

  function fallbackCartSubmit(form) {
    rememberCartScroll();
    HTMLFormElement.prototype.submit.call(form);
  }

  function refreshCartHtml(url, options) {
    var board = cartBoard();
    if (!board) {
      window.location.href = url;
      return;
    }
    var requestId = ++cartPageRequest;
    var pageY = window.scrollY;
    board.setAttribute("aria-busy", "true");
    fetch(url, options).then(function (response) {
      if (requestId !== cartPageRequest) return null;
      if (!response.ok) throw new Error("cart");
      return response.text();
    }).then(function (html) {
      if (!html || requestId !== cartPageRequest) return;
      if (!replaceCartBoard(html)) {
        window.location.href = url;
        return;
      }
      finishCartRefresh(cartBoard(), pageY);
    }).catch(function () {
      if (requestId !== cartPageRequest) return;
      window.location.href = url;
    });
  }

  function refreshCartPage(form, submitter) {
    var board = cartBoard();
    if (!board || !form) {
      fallbackCartSubmit(form);
      return;
    }
    var updateButton = form.querySelector('[name="update_cart"]');
    if (updateButton) updateButton.disabled = false;
    var data = new FormData(form);
    if (submitter && submitter.name) data.set(submitter.name, submitter.value);
    if (form.classList.contains("woocommerce-cart-form") && !data.has("update_cart")) {
      data.set("update_cart", "1");
    }
    var requestId = ++cartPageRequest;
    var pageY = window.scrollY;
    var action = form.getAttribute("action") || window.location.href;
    board.setAttribute("aria-busy", "true");
    fetch(action, {
      method: "POST",
      credentials: "same-origin",
      redirect: "follow",
      headers: { "X-Requested-With": "os-cart" },
      body: data
    }).then(function (response) {
      if (requestId !== cartPageRequest) return null;
      if (!response.ok) throw new Error("cart");
      return response.text();
    }).then(function (html) {
      if (!html || requestId !== cartPageRequest) return;
      if (!replaceCartBoard(html)) {
        fallbackCartSubmit(form);
        return;
      }
      finishCartRefresh(cartBoard(), pageY);
    }).catch(function () {
      if (requestId !== cartPageRequest) return;
      fallbackCartSubmit(form);
    });
  }

  function submitCartPageForm(form) {
    refreshCartPage(form);
  }

  if (document.body.classList.contains("woocommerce-cart")) {
    restoreCartScroll();
    if (window.jQuery) window.jQuery.scroll_to_notices = function () {};
    document.addEventListener("submit", function (event) {
      if (!event.target.matches(".woocommerce-cart-form, .cart-order__coupon")) return;
      event.preventDefault();
      refreshCartPage(event.target, event.submitter);
    });
    document.addEventListener("click", function (event) {
      if (event.defaultPrevented || event.button !== 0) return;
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      var couponLink = event.target.closest("a.woocommerce-remove-coupon");
      var pagerLink = event.target.closest(".cart-pagination a");
      var link = couponLink || pagerLink;
      if (!link) return;
      event.preventDefault();
      refreshCartHtml(link.href, {
        credentials: "same-origin",
        redirect: "follow",
        headers: { "X-Requested-With": "os-cart" }
      });
    });
  }

  document.addEventListener("click", function (event) {
    var minusButton = event.target.closest("[data-cart-page-minus]");
    var plusButton = event.target.closest("[data-cart-page-plus]");
    if (!minusButton && !plusButton) return;
    var wrap = event.target.closest("[data-cart-page-qty]");
    var form = event.target.closest(".woocommerce-cart-form");
    var input = wrap && wrap.querySelector("input");
    if (!wrap || !form || !input) return;
    var current = parseInt(input.value, 10) || 0;
    var min = input.min === "" ? 0 : parseInt(input.min, 10);
    var max = input.max === "" ? 0 : parseInt(input.max, 10);
    var next = plusButton ? current + 1 : current - 1;
    if (next < min) next = min;
    if (max > 0 && next > max) next = max;
    if (next === current) return;
    input.value = String(next);
    submitCartPageForm(form);
  });

  document.addEventListener("change", function (event) {
    var input = event.target.closest("[data-cart-page-qty] input");
    var form = event.target.closest(".woocommerce-cart-form");
    if (input && form) {
      submitCartPageForm(form);
      return;
    }
    if (event.target.matches("[data-cart-select]")) {
      syncCartSelection(event.target.closest(".woocommerce-cart-form"));
    }
  });

  function cartPageForm() {
    return document.querySelector(".woocommerce-cart-form");
  }

  function selectedCartInputs(form) {
    return Array.prototype.slice.call((form || cartPageForm() || document).querySelectorAll("[data-cart-select]:checked"));
  }

  function syncCartSelection(form) {
    form = form || cartPageForm();
    if (!form) return;
    var items = form.querySelectorAll("[data-cart-select]");
    var checked = form.querySelectorAll("[data-cart-select]:checked");
    var selectAll = form.querySelector("[data-cart-select-all]");
    var deleteButton = form.querySelector("[data-cart-delete-selected]");
    if (selectAll) {
      selectAll.checked = items.length > 0 && checked.length === items.length;
      selectAll.indeterminate = checked.length > 0 && checked.length < items.length;
    }
    if (deleteButton) deleteButton.disabled = checked.length === 0;
  }

  function removeCartRows(form, keys) {
    if (!form || !keys.length) return;
    keys.forEach(function (key) {
      var row = form.querySelector('[data-cart-key="' + key + '"]');
      var input = row && row.querySelector("[data-cart-page-qty] input");
      if (input) input.value = "0";
    });
    submitCartPageForm(form);
  }

  document.addEventListener("click", function (event) {
    var form = event.target.closest(".woocommerce-cart-form");
    if (!form) return;
    if (event.target.closest("[data-cart-delete-selected]")) {
      removeCartRows(form, selectedCartInputs(form).map(function (input) { return input.value; }));
      return;
    }
    var removeButton = event.target.closest("[data-cart-remove]");
    if (!removeButton) return;
    var row = removeButton.closest("[data-cart-key]");
    if (row) removeCartRows(form, [row.getAttribute("data-cart-key")]);
  });

  document.addEventListener("change", function (event) {
    if (!event.target.matches("[data-cart-select-all]")) return;
    var form = event.target.closest(".woocommerce-cart-form");
    if (!form) return;
    form.querySelectorAll("[data-cart-select]").forEach(function (input) {
      input.checked = event.target.checked;
    });
    syncCartSelection(form);
  });

  syncCartSelection();

  function dismissCartToast(notice) {
    if (!notice || notice.classList.contains("is-leaving")) return;
    notice.classList.add("is-leaving");
    window.setTimeout(function () {
      var wrapper = notice.parentElement;
      notice.remove();
      if (wrapper && !wrapper.children.length) wrapper.remove();
    }, 220);
  }

  function placeCartToasts() {
    var wrapper = document.querySelector(".cart-board .woocommerce-notices-wrapper");
    var header = document.getElementById("header");
    if (!wrapper || !header) return;
    wrapper.style.top = Math.round(header.getBoundingClientRect().bottom + 12) + "px";
  }

  function initCartToasts() {
    if (!document.body.classList.contains("woocommerce-cart")) return;
    placeCartToasts();
    if (!cartToastsReady) {
      window.addEventListener("resize", placeCartToasts);
      cartToastsReady = true;
    }
    document.querySelectorAll(".woocommerce-notices-wrapper .woocommerce-message, .woocommerce-notices-wrapper .woocommerce-error, .woocommerce-notices-wrapper .woocommerce-info").forEach(function (notice) {
      if (notice.querySelector("[data-cart-toast-close]")) return;
      notice.classList.add("cart-toast");
      notice.focus = function () {
        HTMLElement.prototype.focus.call(notice, { preventScroll: true });
      };
      notice.addEventListener("focus", function () {
        window.setTimeout(function () {
          notice.blur();
          restoreCartScroll();
        }, 0);
      });
      if (document.activeElement === notice) notice.blur();
      var close = document.createElement("button");
      close.type = "button";
      close.className = "cart-toast__close";
      close.setAttribute("data-cart-toast-close", "");
      close.setAttribute("aria-label", "Закрыть");
      close.textContent = "×";
      notice.appendChild(close);
      if (notice.classList.contains("woocommerce-message") || notice.classList.contains("woocommerce-info")) {
        window.setTimeout(function () {
          dismissCartToast(notice);
        }, 6000);
      }
    });
  }

  document.addEventListener("click", function (event) {
    var close = event.target.closest("[data-cart-toast-close]");
    if (!close) return;
    dismissCartToast(close.closest(".cart-toast"));
  });

  initCartToasts();
  if (document.body.classList.contains("woocommerce-cart") && readCartScroll() !== null) {
    restoreCartScroll();
    window.addEventListener("load", restoreCartScroll);
    window.setTimeout(function () {
      restoreCartScroll();
      clearCartScroll();
    }, 650);
  }

  function quickCheckoutRoot() {
    return document.querySelector("[data-quick-checkout]");
  }

  function openQuickCheckout() {
    var root = quickCheckoutRoot();
    if (!root) return;
    root.hidden = false;
    document.body.classList.add("quick-checkout-open");
    var nameInput = root.querySelector('[name="name"]');
    var phoneInput = root.querySelector('[name="phone"]');
    var focusNode = nameInput && !nameInput.value ? nameInput : phoneInput;
    if (focusNode) focusNode.focus();
  }

  function closeQuickCheckout() {
    var root = quickCheckoutRoot();
    if (!root) return;
    root.hidden = true;
    document.body.classList.remove("quick-checkout-open");
  }

  function setQuickCheckoutError(message) {
    var errorNode = document.querySelector("[data-quick-checkout-error]");
    if (!errorNode) return;
    errorNode.hidden = !message;
    errorNode.textContent = message || "";
  }

  document.addEventListener("click", function (event) {
    if (event.target.closest("[data-quick-checkout-open]")) {
      event.preventDefault();
      openQuickCheckout();
      return;
    }
    if (event.target.closest("[data-quick-checkout-close]")) {
      closeQuickCheckout();
    }
  });

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") closeQuickCheckout();
  });

  document.addEventListener("submit", function (event) {
    var form = event.target.closest("[data-quick-checkout-form]");
    if (!form) return;
    event.preventDefault();
    if (!window.osTheme || !osTheme.ajaxUrl || !osTheme.quickCheckoutNonce) return;

    var name = (form.querySelector('[name="name"]') || {}).value || "";
    var phone = (form.querySelector('[name="phone"]') || {}).value || "";
    var submit = form.querySelector('[type="submit"]');
    name = String(name).trim();
    phone = String(phone).trim();

    if (!name) {
      setQuickCheckoutError("Укажите имя.");
      return;
    }
    if (phone.replace(/\D+/g, "").length < 7) {
      setQuickCheckoutError("Укажите телефон.");
      return;
    }

    setQuickCheckoutError("");
    if (submit) submit.disabled = true;

    var body = new URLSearchParams();
    body.set("action", "os_quick_checkout");
    body.set("nonce", osTheme.quickCheckoutNonce);
    body.set("name", name);
    body.set("phone", phone);

    fetch(osTheme.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: body.toString()
    }).then(function (response) {
      return response.json();
    }).then(function (payload) {
      if (payload && payload.success && payload.data && payload.data.redirect) {
        window.location.href = payload.data.redirect;
        return;
      }
      var message = payload && payload.data && payload.data.message ? payload.data.message : "Не удалось оформить заказ.";
      setQuickCheckoutError(message);
      if (submit) submit.disabled = false;
    }).catch(function () {
      setQuickCheckoutError("Не удалось оформить заказ.");
      if (submit) submit.disabled = false;
    });
  });

  if (window.osTheme && osTheme.quickCheckout && osTheme.quickCheckoutOpen) {
    openQuickCheckout();
  }
})();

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
  var makes = (window.osTheme && window.osTheme.makes) || {};
  var vehicleKey = "os.vehicle";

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
    if (!vehicle || !vehicle.make || !vehicle.model) return;
    window.localStorage.setItem(vehicleKey, JSON.stringify(vehicle));
    document.cookie = "os_vehicle=" + encodeURIComponent(JSON.stringify(vehicle)) + ";path=/;max-age=31536000;SameSite=Lax";
  }

  function clearVehicleStorage() {
    try {
      window.localStorage.removeItem(vehicleKey);
    } catch (error) {}
    document.cookie = "os_vehicle=;path=/;max-age=0;expires=Thu, 01 Jan 1970 00:00:00 GMT;SameSite=Lax";
  }

  function vehicleCatalogUrl(vehicle) {
    var shop = (window.osTheme && osTheme.shopUrl) || "/shop/";
    if (!vehicle || !vehicle.make || !vehicle.model) return shop;
    var params = new URLSearchParams();
    params.set("fit", "1");
    params.set("make", vehicle.make_slug || vehicle.make);
    params.set("model", vehicle.model_slug || vehicle.model);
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
      if (!make || !rowMake || make !== rowMake || !fitmentModelsMatch(vehicle, row)) return false;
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
    if (!vehicle || !vehicle.make || !vehicle.model) {
      return (window.osTheme && osTheme.fitEmptyTitle) || "Автомобиль не выбран";
    }
    var make = makes[vehicle.make];
    var model = make && make.models ? make.models[vehicle.model] : null;
    var label = (vehicle.make_name || (make && make.name) || vehicle.make) + " " + (vehicle.model_name || (model && model.name) || vehicle.model);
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
    if (!vehicle || !vehicle.make || !vehicle.model) {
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
    var hasVehicle = !!(vehicle && vehicle.make && vehicle.model);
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
    if (!vehicle || !vehicle.make || !vehicle.model) {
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

  function addProductToCart(productId, quantity, button, note, extra) {
    if (!productId || !window.osTheme || !osTheme.wcAjaxUrl) return Promise.reject(new Error("cart"));
    if (button) button.disabled = true;
    var body = new URLSearchParams();
    body.set("product_id", String(productId));
    body.set("quantity", String(quantity || 1));
    if (extra) {
      Object.keys(extra).forEach(function (key) {
        if (extra[key] !== undefined && extra[key] !== null && extra[key] !== "") {
          body.set(key, String(extra[key]));
        }
      });
    }
    return fetch(osTheme.wcAjaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: body.toString()
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data || data.error) throw new Error("cart");
        var countNode = document.querySelector("[data-cart-count]");
        if (data.fragments && data.fragments["span.cart-btn__count"] && countNode) {
          countNode.outerHTML = data.fragments["span.cart-btn__count"];
        } else if (countNode) {
          countNode.textContent = String((parseInt(countNode.textContent, 10) || 0) + (parseInt(quantity, 10) || 1));
        }
        var cartCount = document.querySelector("[data-cart-count]");
        var cartBtn = cartCount ? cartCount.closest("a") : null;
        if (cartBtn) {
          cartBtn.classList.remove("is-bump");
          void cartBtn.offsetWidth;
          cartBtn.classList.add("is-bump");
          window.setTimeout(function () { cartBtn.classList.remove("is-bump"); }, 260);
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

  if (filtersToggle && filtersPanel) {
    filtersToggle.addEventListener("click", function () {
      var open = filtersPanel.hasAttribute("hidden");
      if (open) {
        filtersPanel.removeAttribute("hidden");
      } else {
        filtersPanel.setAttribute("hidden", "");
      }
      filtersToggle.setAttribute("aria-expanded", String(open));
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

    function activateCatalogRoot(termId) {
      catalogTree.querySelectorAll("[data-catalog-root]").forEach(function (root) {
        var active = root.getAttribute("data-catalog-root") === String(termId);
        root.classList.toggle("is-active", active);
      });
      catalogTree.querySelectorAll("[data-catalog-panel]").forEach(function (panel) {
        panel.classList.toggle("is-active", panel.getAttribute("data-catalog-panel") === String(termId));
      });
    }

    function isCatalogDesktop() {
      return window.matchMedia("(min-width: 901px)").matches;
    }

    function setCatalogRootExpanded(termId, open) {
      catalogTree.querySelectorAll("[data-catalog-toggle-root]").forEach(function (toggle) {
        var active = toggle.getAttribute("data-catalog-toggle-root") === String(termId);
        toggle.setAttribute("aria-expanded", String(open && active));
      });
    }

    catalogTree.querySelectorAll("[data-catalog-root]").forEach(function (root) {
      root.addEventListener("mouseenter", function () {
        if (!isCatalogDesktop()) return;
        activateCatalogRoot(root.getAttribute("data-catalog-root"));
      });
      root.addEventListener("focus", function () {
        activateCatalogRoot(root.getAttribute("data-catalog-root"));
      });
    });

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
      if (!buyButton) return;
      if (!variation) {
        buyButton.disabled = true;
        buyButton.setAttribute("data-can-buy", "0");
        buyButton.classList.add("is-need-choice");
        buyButton.textContent = "Выберите вариант";
        return;
      }
      var canBuy = !!(variation.is_purchasable && variation.is_in_stock);
      buyButton.disabled = !canBuy;
      buyButton.setAttribute("data-can-buy", canBuy ? "1" : "0");
      buyButton.classList.remove("is-need-choice");
      buyButton.textContent = "Добавить в корзину";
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
      if (etaNode) etaNode.textContent = variation.is_in_stock ? "сегодня со склада" : "поставка 2–3 дня";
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

  var wishButton = document.querySelector("[data-wishlist]");
  if (wishButton) {
    wishButton.addEventListener("click", function () {
      if (!window.osTheme || !osTheme.ajaxUrl) return;
      wishButton.disabled = true;
      var body = new URLSearchParams();
      body.set("action", "os_wishlist_toggle");
      body.set("nonce", osTheme.wishlistNonce || "");
      body.set("product_id", wishButton.getAttribute("data-product-id") || "");
      fetch(osTheme.ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
        body: body.toString()
      })
        .then(function (response) { return response.json(); })
        .then(function (data) {
          if (!data || !data.success) throw new Error("wishlist");
          var on = !!(data.data && data.data.inWishlist);
          wishButton.classList.toggle("is-active", on);
          wishButton.setAttribute("aria-pressed", String(on));
          wishButton.textContent = (data.data && data.data.label) || (on ? "В избранном" : "Добавить в избранное");
          wishButton.classList.remove("is-switching");
          void wishButton.offsetWidth;
          wishButton.classList.add("is-switching");
          window.setTimeout(function () { wishButton.classList.remove("is-switching"); }, 260);
        })
        .finally(function () {
          wishButton.disabled = false;
        });
    });
  }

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
      payload.set("action", "os_product_analogs");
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
    if (!vehicle || !vehicle.make || !vehicle.model) return;
    eachVehicleForm(function (formApi) {
      formApi.restore(vehicle);
    });
  }

  function clearSelectedVehicle() {
    clearVehicleStorage();
    resetVehicleForms();
    paintVehicleUi();
  }

  var bootVehicle = readVehicle();
  if (bootVehicle && bootVehicle.make && bootVehicle.model) writeVehicle(bootVehicle);
  paintVehicleUi();

  document.querySelectorAll("[data-finder] form[data-finder-car], [data-finder-car]").forEach(function (form) {
    if (!(form instanceof HTMLFormElement)) return;
    form.addEventListener("submit", function () {
      var makeNode = form.querySelector("[data-make]");
      var modelNode = form.querySelector("[data-model]");
      var generationNode = form.querySelector("[data-generation]");
      var yearNode = form.querySelector("[data-year]");
      var engineNode = form.querySelector("[data-engine]");
      var volumeNode = form.querySelector("[data-volume]");
      var transmissionNode = form.querySelector("[data-transmission]");
      var vehicleIdNode = form.querySelector("[data-vehicle-id]");
      if (!makeNode || !modelNode || !makeNode.value || !modelNode.value) return;
      var makeOption = makeNode.options[makeNode.selectedIndex];
      var modelOption = modelNode.options[modelNode.selectedIndex];
      writeVehicle({
        make: (makeOption && makeOption.getAttribute("data-slug")) || makeNode.value,
        model: (modelOption && modelOption.getAttribute("data-slug")) || modelNode.value,
        make_slug: (makeOption && makeOption.getAttribute("data-slug")) || makeNode.value,
        model_slug: (modelOption && modelOption.getAttribute("data-slug")) || modelNode.value,
        make_name: makeNode.value,
        model_name: modelNode.value,
        generation: generationNode ? generationNode.value : "",
        vehicle_id: vehicleIdNode ? vehicleIdNode.value : "",
        year: yearNode ? yearNode.value : "",
        engine: engineNode ? engineNode.value : "",
        volume: volumeNode ? volumeNode.value : "",
        transmission: transmissionNode ? transmissionNode.value : ""
      });
    });
  });

  document.querySelectorAll("[data-finder]").forEach(function (finderRoot) {
    bindVehicleForm(finderRoot);
  });
  restoreVehicleForms();

  document.querySelectorAll("[data-vehicle-reset]").forEach(function (button) {
    button.addEventListener("click", function () {
      clearSelectedVehicle();
    });
  });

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

  function closeSelectPanels(except) {
    document.querySelectorAll(".os-select.is-open").forEach(function (wrap) {
      if (wrap === except) return;
      wrap.classList.remove("is-open");
      var panel = wrap.querySelector(".os-select__panel");
      if (panel) panel.hidden = true;
    });
  }

  function enhanceSelect(select) {
    if (!select || select.dataset.osSelect === "1" || select.multiple || select.size > 1) return;
    if (select.closest("#wpadminbar") || select.closest(".os-select__panel")) return;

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
    }

    function openPanel() {
      if (select.disabled) return;
      closeSelectPanels(wrap);
      wrap.classList.add("is-open");
      panel.hidden = false;
      search.value = "";
      renderList();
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
    if (event.target.closest(".os-select")) return;
    closeSelectPanels();
  });
})();

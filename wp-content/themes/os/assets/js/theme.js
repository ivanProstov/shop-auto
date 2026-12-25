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

  function setMenu(open) {
    if (!mobileNav || !menuToggle) return;
    mobileNav.hidden = !open;
    menuToggle.setAttribute("aria-expanded", String(open));
    document.body.classList.toggle("is-menu", open);
    if (overlay) overlay.hidden = !open;
    document.body.style.overflow = open ? "hidden" : "";
  }

  var catalogAnimTimer = 0;

  function isCatalogOpen() {
    return catalogToggle && catalogToggle.getAttribute("aria-expanded") === "true";
  }

  function setCatalog(open) {
    if (!catalogMega || !catalogToggle) return;
    window.clearTimeout(catalogAnimTimer);
    catalogToggle.setAttribute("aria-expanded", String(open));
    if (open) {
      catalogMega.hidden = false;
      window.requestAnimationFrame(function () {
        catalogMega.classList.add("is-open");
      });
      return;
    }
    catalogMega.classList.remove("is-open");
    catalogAnimTimer = window.setTimeout(function () {
      if (!catalogMega.classList.contains("is-open")) {
        catalogMega.hidden = true;
      }
    }, 180);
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
      html += '<option value="' + item.id + '">' + item.name + "</option>";
    });
    select.innerHTML = html;
  }

  function bindVehicleForm(root) {
    if (!root) return;
    var makeNode = root.querySelector("[data-make]");
    var modelNode = root.querySelector("[data-model]");
    var yearNode = root.querySelector("[data-year]");
    var engineNode = root.querySelector("[data-engine]");
    if (!makeNode || !modelNode || !yearNode || !engineNode) return;

    var makeItems = Object.keys(makes).map(function (id) {
      return { id: id, name: makes[id].name };
    });
    fillSelect(makeNode, makeItems, "Марка");
    fillSelect(modelNode, [], "Модель");
    fillSelect(yearNode, [], "Год");
    fillSelect(engineNode, [], "Двигатель");

    makeNode.addEventListener("change", function () {
      var make = makes[makeNode.value];
      var models = make
        ? Object.keys(make.models).map(function (id) {
            return { id: id, name: make.models[id].name };
          })
        : [];
      fillSelect(modelNode, models, "Модель");
      fillSelect(yearNode, [], "Год");
      fillSelect(engineNode, [], "Двигатель");
    });

    modelNode.addEventListener("change", function () {
      var make = makes[makeNode.value];
      var model = make && make.models[modelNode.value];
      var years = model
        ? model.years.map(function (year) {
            return { id: String(year), name: String(year) };
          })
        : [];
      var engines = model
        ? model.engines.map(function (engine) {
            return { id: engine, name: engine };
          })
        : [];
      fillSelect(yearNode, years, "Год");
      fillSelect(engineNode, engines, "Двигатель");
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
  if (gallery) {
    var mainImage = gallery.querySelector("[data-gallery-main]");
    gallery.querySelectorAll("[data-gallery-thumb]").forEach(function (thumb) {
      thumb.addEventListener("click", function () {
        if (!mainImage) return;
        mainImage.src = thumb.getAttribute("data-full") || mainImage.src;
        mainImage.alt = thumb.getAttribute("data-alt") || mainImage.alt;
        gallery.querySelectorAll("[data-gallery-thumb]").forEach(function (item) {
          item.classList.toggle("is-active", item === thumb);
        });
      });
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
      if (!productId || !window.osTheme || !osTheme.wcAjaxUrl) return;
      if (button) button.disabled = true;
      var body = new URLSearchParams();
      body.set("product_id", productId.value);
      body.set("quantity", quantity ? quantity.value : "1");
      fetch(osTheme.wcAjaxUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
        body: body.toString()
      })
        .then(function (response) { return response.json(); })
        .then(function (data) {
          if (!data || data.error) {
            throw new Error("cart");
          }
          var countNode = document.querySelector("[data-cart-count]");
          if (data.fragments && data.fragments["span.cart-btn__count"] && countNode) {
            countNode.outerHTML = data.fragments["span.cart-btn__count"];
          } else if (countNode) {
            countNode.textContent = String((parseInt(countNode.textContent, 10) || 0) + (parseInt(quantity && quantity.value, 10) || 1));
          }
          if (note) {
            note.hidden = false;
            note.classList.remove("is-error");
            note.textContent = osTheme.cartAdded || "Товар добавлен в корзину";
          }
        })
        .catch(function () {
          if (note) {
            note.hidden = false;
            note.classList.add("is-error");
            note.textContent = osTheme.cartError || "Не удалось добавить товар в корзину";
          }
        })
        .finally(function () {
          if (button) button.disabled = false;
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
        })
        .finally(function () {
          wishButton.disabled = false;
        });
    });
  }

  if (finder) {
    bindVehicleForm(finder);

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
})();

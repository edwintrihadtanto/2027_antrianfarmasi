(function (global) {
  "use strict";

  var iconPaths = {
    warning: [
      { tag: "path", attributes: { d: "M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2h16a1.4 1.4 0 0 0 1.2-2L12 3Z" } },
      { tag: "path", attributes: { d: "M12 9v4m0 3h.01" } }
    ],
    error: [
      { tag: "circle", attributes: { cx: "12", cy: "12", r: "9" } },
      { tag: "path", attributes: { d: "m9 9 6 6m0-6-6 6" } }
    ],
    success: [
      { tag: "circle", attributes: { cx: "12", cy: "12", r: "9" } },
      { tag: "path", attributes: { d: "m8 12 2.5 2.5L16 9" } }
    ],
    info: [
      { tag: "circle", attributes: { cx: "12", cy: "12", r: "9" } },
      { tag: "path", attributes: { d: "M12 11v5m0-8h.01" } }
    ]
  };

  function resolveTarget(target) {
    var element = typeof target === "string" ? document.querySelector(target) : target;
    if (!element || typeof element.replaceChildren !== "function") {
      throw new TypeError("Target notice harus berupa elemen atau selector yang valid.");
    }
    return element;
  }

  global.showGlobalNotice = function (target, options) {
    var element = resolveTarget(target);
    var settings = options || {};
    var type = settings.type || "info";
    if (!Object.prototype.hasOwnProperty.call(iconPaths, type)) {
      throw new TypeError("Jenis notice tidak didukung.");
    }

    var notice = document.createElement("div");
    notice.className = "global-notice global-notice--" + type;
    notice.setAttribute("role", type === "warning" || type === "error" ? "alert" : "status");
    notice.setAttribute("aria-live", type === "warning" || type === "error" ? "assertive" : "polite");
    notice.setAttribute("aria-atomic", "true");

    var icon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    icon.setAttribute("class", "global-notice__icon");
    icon.setAttribute("viewBox", "0 0 24 24");
    icon.setAttribute("aria-hidden", "true");
    iconPaths[type].forEach(function (item) {
      var shape = document.createElementNS("http://www.w3.org/2000/svg", item.tag);
      Object.keys(item.attributes).forEach(function (attribute) {
        shape.setAttribute(attribute, item.attributes[attribute]);
      });
      icon.appendChild(shape);
    });

    var content = document.createElement("div");
    content.className = "global-notice__content";
    if (settings.title) {
      var title = document.createElement("strong");
      title.className = "global-notice__title";
      title.textContent = String(settings.title);
      content.appendChild(title);
    }
    if (settings.message) {
      var message = document.createElement("span");
      message.className = "global-notice__message";
      message.textContent = String(settings.message);
      content.appendChild(message);
    }

    notice.appendChild(icon);
    notice.appendChild(content);
    element.replaceChildren(notice);
    element.hidden = false;
    return notice;
  };

  global.clearGlobalNotice = function (target) {
    var element = resolveTarget(target);
    element.replaceChildren();
    element.hidden = true;
  };
})(window);

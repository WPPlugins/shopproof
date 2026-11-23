/* Shopproof placement check (admin only). Built from packages/widgets; do not edit by hand. GPL-2.0-or-later. */
(() => {
  // src/placement.mjs
  var WITHDRAW_WORDS = /\b(widerruf|widerrufen|withdraw|withdrawal|renoncer|rétractation|retractation|recedere|recesso|herroep|herroepen|ontbinden)\b/i;
  var MIN_CONTRAST = 4.5;
  var MAX_ELEMENTS = 4e3;
  function norm(text) {
    return String(text || "").replace(/\s+/g, " ").trim().toLowerCase();
  }
  function isOurs(el2) {
    return !!el2.closest(
      ".shopproof-withdraw-link, shopproof-withdraw-link, shopproof-withdrawal-form, .shopproof-withdrawal-form, .shopproof-withdrawal"
    );
  }
  var ADMIN_ONLY = "#wpadminbar, #coming-soon-footer-banner";
  function areaOf(el2) {
    if (el2.closest(
      ".shopproof-account-link, .woocommerce-MyAccount-content, .woocommerce-order-details, .woocommerce-order"
    ))
      return "account";
    if (el2.closest(".shopproof-footer-link")) return "footer";
    const marks = [];
    for (let n = el2.parentElement; n; n = n.parentElement) {
      const tag = n.tagName.toLowerCase();
      const role = (n.getAttribute("role") || "").toLowerCase();
      const marker = `${n.id || ""} ${typeof n.className === "string" ? n.className : ""}`.toLowerCase();
      if (tag === "footer" || role === "contentinfo" || /(^|[\s_-])footer/.test(marker))
        return "footer";
      if (tag === "header" || tag === "nav" || role === "banner" || role === "navigation" || /(^|[\s_-])(header|menu|navigation)([\s_-]|$)/.test(marker))
        marks.push("header");
      else if (tag === "main" || role === "main") marks.push("main");
    }
    return marks[0] || "other";
  }
  function matchesHref(a, paths) {
    const href = a.getAttribute("href");
    if (!href || !paths.length) return false;
    try {
      const url = new URL(href, a.ownerDocument.baseURI);
      const path = url.pathname.replace(/\/+$/, "") || "/";
      return paths.some((p) => path === p || path.endsWith(p));
    } catch {
      return false;
    }
  }
  var A11Y_WORDS = /barrierefrei|accessibilit|accessibilité|accessibilità|toegankelijk/;
  var A11Y_PATH = /barrierefrei|accessib|toegankelijk/;
  function isA11yLink(a) {
    if (A11Y_WORDS.test(nameOf(a))) return true;
    try {
      return A11Y_PATH.test(
        new URL(a.getAttribute("href"), a.ownerDocument.baseURI).pathname.toLowerCase()
      );
    } catch {
      return false;
    }
  }
  function nameOf(el2) {
    return norm(el2.textContent || el2.getAttribute("aria-label") || el2.getAttribute("title") || "");
  }
  function looksLikeWithdrawal(text, labels) {
    return labels.includes(text) || text.length <= 60 && WITHDRAW_WORDS.test(text);
  }
  function hiddenByStyle(el2, win) {
    for (let n = el2; n && n.nodeType === 1; n = n.parentElement) {
      if (n.hidden) return true;
      const s = win.getComputedStyle(n);
      if (s.display === "none" || s.visibility === "hidden" || s.visibility === "collapse")
        return true;
      if (Number.parseFloat(s.opacity) === 0) return true;
    }
    return false;
  }
  function rectOf(el2) {
    const r = el2.getBoundingClientRect();
    return { top: r.top, left: r.left, width: r.width, height: r.height };
  }
  function floatingRoot(el2, win) {
    for (let n = el2; n && n.nodeType === 1; n = n.parentElement) {
      const p = win.getComputedStyle(n).position;
      if (p === "fixed" || p === "sticky") return n;
    }
    return null;
  }
  function isFixed(el2, win) {
    const root2 = floatingRoot(el2, win);
    return !!root2 && win.getComputedStyle(root2).position === "fixed";
  }
  function describe(el2) {
    if (!el2) return "";
    const tag = el2.tagName.toLowerCase();
    const id = el2.id ? `#${el2.id}` : "";
    const cls = !id && typeof el2.className === "string" && el2.className.trim() ? `.${el2.className.trim().split(/\s+/)[0]}` : "";
    const text = String(el2.textContent || "").replace(/\s+/g, " ").trim().slice(0, 40);
    return `${tag}${id}${cls}${text ? ` "${text}"` : ""}`;
  }
  function luminance([r, g, b]) {
    const ch = (v) => {
      const c = v / 255;
      return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    };
    return 0.2126 * ch(r) + 0.7152 * ch(g) + 0.0722 * ch(b);
  }
  function parseColor(value) {
    const m = /rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:\s*[,/]\s*([\d.]+%?))?\s*\)/i.exec(
      String(value || "")
    );
    if (!m) return null;
    let a = m[4] === void 0 ? 1 : Number.parseFloat(m[4]);
    if (m[4] && m[4].endsWith("%")) a /= 100;
    return [Number(m[1]), Number(m[2]), Number(m[3]), a];
  }
  function contrastRatio(fg, bg) {
    const a = luminance(fg);
    const b = luminance(bg);
    const ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
    return Math.round(ratio * 10) / 10;
  }
  function linkContrast(el2, win) {
    const fg = parseColor(win.getComputedStyle(el2).color);
    if (!fg) return null;
    let bg = null;
    for (let n = el2; n && n.nodeType === 1; n = n.parentElement) {
      const s = win.getComputedStyle(n);
      if (s.backgroundImage && s.backgroundImage !== "none") return null;
      const c = parseColor(s.backgroundColor);
      if (c && c[3] > 0) {
        if (c[3] < 1) return null;
        bg = c;
        break;
      }
    }
    bg = bg || [255, 255, 255, 1];
    const mixed = fg.slice(0, 3).map((v, i) => v * fg[3] + bg[i] * (1 - fg[3]));
    return contrastRatio(mixed, bg);
  }
  function coveredBy(el2, rect, doc) {
    if (typeof doc.elementFromPoint !== "function") return null;
    const x = rect.left + rect.width / 2;
    const y = rect.top + rect.height / 2;
    const view = doc.defaultView;
    if (x < 0 || y < 0 || x > view.innerWidth || y > view.innerHeight) return null;
    const top = doc.elementFromPoint(x, y);
    if (!top || top === el2 || el2.contains(top) || top.contains(el2) || top.closest(ADMIN_ONLY))
      return null;
    return top;
  }
  function inspectPlacement(doc, { paths = [], labels = [], scroll = true } = {}) {
    const win = doc.defaultView;
    const known = [...new Set(labels.map(norm).filter(Boolean))];
    const links = [];
    const candidates = [
      ...doc.querySelectorAll("a[href], button, [role='button'], [role='link']")
    ].slice(0, MAX_ELEMENTS);
    for (const el2 of candidates) {
      const ours = el2.matches(".shopproof-withdraw-link") || isOurs(el2) && el2.matches("a");
      const text = nameOf(el2);
      const toPage = el2.matches("a[href]") && matchesHref(el2, paths);
      if (!ours && !toPage && !looksLikeWithdrawal(text, known)) continue;
      if (!ours && isOurs(el2)) continue;
      if (el2.closest(ADMIN_ONLY)) continue;
      const hidden = hiddenByStyle(el2, win);
      let rect = rectOf(el2);
      const visible = !hidden && rect.width > 0 && rect.height > 0;
      let cover = null;
      if (visible) {
        if (scroll && typeof el2.scrollIntoView === "function") {
          el2.scrollIntoView({ block: "center", inline: "nearest" });
          rect = rectOf(el2);
        }
        const top = coveredBy(el2, rect, doc);
        cover = top ? floatingRoot(top, win) || top : null;
      }
      links.push({
        element: el2,
        ours,
        toPage,
        text,
        label: known.includes(text),
        area: areaOf(el2),
        visible,
        covered: !!cover,
        coveredBy: cover ? describe(cover) : "",
        contrast: visible ? linkContrast(el2, win) : null,
        floating: isFixed(el2, win)
      });
    }
    const floating = [];
    const viewW = win.innerWidth || doc.documentElement.clientWidth || 0;
    const viewH = win.innerHeight || doc.documentElement.clientHeight || 0;
    let count = 0;
    for (const el2 of doc.body ? doc.body.querySelectorAll("*") : []) {
      if ((count += 1) > MAX_ELEMENTS) break;
      const s = win.getComputedStyle(el2);
      if (s.position !== "fixed") continue;
      if (el2.closest(ADMIN_ONLY)) continue;
      if (el2.parentElement && floatingRoot(el2.parentElement, win)) continue;
      if (hiddenByStyle(el2, win)) continue;
      const r = rectOf(el2);
      if (r.width < 8 || r.height < 8) continue;
      if (r.width >= viewW * 0.9 || r.height >= viewH * 0.9) continue;
      const text = norm(el2.textContent).slice(0, 80);
      floating.push({
        element: el2,
        text,
        withdrawal: looksLikeWithdrawal(text, known) || [...el2.querySelectorAll("a, button")].some((a) => looksLikeWithdrawal(nameOf(a), known)),
        ours: isOurs(el2),
        coversContent: coversContent(el2, r, doc),
        rect: r,
        description: describe(el2)
      });
    }
    const a11y = [];
    for (const a of [...doc.querySelectorAll("a[href]")].slice(0, MAX_ELEMENTS)) {
      if (a.closest(ADMIN_ONLY) || !isA11yLink(a)) continue;
      const r = rectOf(a);
      a11y.push({ area: areaOf(a), visible: !hiddenByStyle(a, win) && r.width > 0 && r.height > 0 });
    }
    return { links, floating, a11y, width: viewW };
  }
  function coversContent(el2, r, doc) {
    if (typeof doc.elementsFromPoint !== "function") return false;
    const points = [
      [r.left + r.width / 2, r.top + r.height / 2],
      [r.left + 4, r.top + 4],
      [r.left + r.width - 4, r.top + r.height - 4]
    ];
    for (const [x, y] of points) {
      const under = doc.elementsFromPoint(x, y).filter((n) => n !== el2 && !el2.contains(n) && !n.contains(el2));
      if (under.some((n) => n !== doc.body && n !== doc.documentElement && contentLike(n)))
        return true;
    }
    return false;
  }
  function contentLike(n) {
    if (/^(img|picture|video|svg|input|select|textarea|button|a|table|td|th)$/i.test(n.tagName))
      return true;
    for (const c of n.childNodes) if (c.nodeType === 3 && c.textContent.trim()) return true;
    return false;
  }
  function placementChecks(result, { expectLink = true } = {}) {
    const ours = result.links.filter((l) => l.ours || l.toPage);
    const others = result.links.filter((l) => !l.ours && !l.toPage);
    const shown = ours.filter((l) => l.visible);
    const checks = [];
    checks.push({
      id: "found",
      status: ours.length ? "pass" : expectLink ? "fail" : "skip",
      areas: [...new Set(ours.map((l) => l.area))]
    });
    if (ours.length) {
      checks.push({
        id: "visible",
        status: shown.length ? "pass" : "warn",
        areas: [...new Set(ours.filter((l) => !l.visible).map((l) => l.area))]
      });
      const covered = shown.filter((l) => l.covered);
      checks.push({
        id: "clear",
        status: !shown.length ? "skip" : covered.length === shown.length ? "fail" : covered.length ? "warn" : "pass",
        by: covered.map((l) => l.coveredBy)
      });
      const measured = shown.filter((l) => l.contrast !== null);
      const low = measured.filter((l) => l.contrast < MIN_CONTRAST);
      checks.push({
        id: "contrast",
        status: !measured.length ? "skip" : low.length ? "warn" : "pass",
        value: measured.length ? Math.min(...measured.map((l) => l.contrast)) : null
      });
    }
    const floatingOverContent = result.floating.filter((f) => f.coversContent && !f.ours);
    const rivalFloating = result.floating.filter((f) => f.withdrawal && !f.ours);
    checks.push({
      id: "floating",
      status: floatingOverContent.length ? "warn" : "pass",
      items: floatingOverContent.map((f) => f.description)
    });
    checks.push({
      id: "others",
      status: rivalFloating.length || others.some((l) => l.visible) ? "warn" : "pass",
      items: [
        ...rivalFloating.map((f) => f.description),
        ...others.filter((l) => l.visible && !l.floating).map((l) => describe(l.element))
      ]
    });
    const a11y = result.a11y || [];
    checks.push({
      id: "a11y",
      status: a11y.length ? "pass" : "info",
      areas: [...new Set(a11y.map((l) => l.area))]
    });
    return checks;
  }
  var MARK_STYLE_ID = "shopproof-placement-marks";
  function markPlacement(doc, result) {
    clearMarks(doc);
    const style = doc.createElement("style");
    style.id = MARK_STYLE_ID;
    style.textContent = "[data-shopproof-mark=link]{outline:3px solid #0b6bcb!important;outline-offset:3px!important;box-shadow:0 0 0 6px rgba(11,107,203,.25)!important}[data-shopproof-mark=float],[data-shopproof-mark=other]{outline:3px dashed #b3261e!important;outline-offset:2px!important}";
    (doc.head || doc.documentElement).appendChild(style);
    for (const l of result.links)
      if (l.ours || l.toPage) l.element.setAttribute("data-shopproof-mark", "link");
    for (const l of result.links)
      if (!l.ours && !l.toPage && l.visible) l.element.setAttribute("data-shopproof-mark", "other");
    for (const f of result.floating)
      if (f.coversContent && !f.ours) f.element.setAttribute("data-shopproof-mark", "float");
  }
  function clearMarks(doc) {
    doc.getElementById(MARK_STYLE_ID)?.remove();
    for (const el2 of doc.querySelectorAll("[data-shopproof-mark]"))
      el2.removeAttribute("data-shopproof-mark");
  }
  var PLACEMENT_TEXT = {
    "area.footer": "in the footer",
    "area.header": "in the header or menu",
    "area.main": "in the page content",
    "area.account": "in the account area",
    "area.other": "on the page",
    "found.pass": "Withdrawal link found {areas}.",
    "found.fail": "No withdrawal link on this page. Shoppers must be able to find it on every page, for example in the footer.",
    "found.skip": "No withdrawal link on this page, which is fine here.",
    "visible.pass": "Shoppers see it without opening anything.",
    "visible.warn": "At this width the link is hidden {areas}, for example inside a closed menu. Make sure it is also visible somewhere, such as the footer.",
    "clear.pass": "Nothing covers the link.",
    "clear.warn": "Something covers one of the links: {items}.",
    "clear.fail": "Something covers the link: {items}. Shoppers cannot reach it.",
    "contrast.pass": "Text contrast {value}:1 (WCAG 2.2 AA asks for 4.5:1).",
    "contrast.warn": "Text contrast is only {value}:1, and WCAG 2.2 AA asks for 4.5:1. Choose a darker or lighter link colour in your theme settings.",
    "contrast.skip": "Contrast not measured: an image or gradient sits behind the text.",
    "floating.pass": "Nothing floats over your theme's content.",
    "floating.warn": "Floating elements cover your theme's content: {items}. Shopproof never does this; they come from your theme or another app.",
    "others.pass": "No second withdrawal button found.",
    "others.warn": "Another withdrawal button was found: {items}. Shoppers should see only one; turn the other app's button off.",
    "a11y.pass": "Link to accessibility information found {areas}.",
    "a11y.info": "No link to accessibility information on this page. Most shops need an accessibility statement since 28 June 2025, usually linked in the footer; very small businesses are exempt."
  };
  function fill(template, vars) {
    return String(template || "").replace(/\{(\w+)\}/g, (m, k) => k in vars ? String(vars[k]) : m);
  }
  function list(words, and) {
    if (words.length < 2) return words.join("");
    return `${words.slice(0, -1).join(", ")} ${and} ${words[words.length - 1]}`;
  }
  function placementMessages(checks, text = PLACEMENT_TEXT) {
    const and = text.and || "and";
    return checks.map((c) => {
      const areas = list(
        (c.areas || []).map((a) => text[`area.${a}`] || a),
        and
      );
      const items = (c.items || c.by || []).slice(0, 3).join("; ");
      const value = c.value === null || c.value === void 0 ? "" : String(c.value);
      return {
        id: c.id,
        status: c.status,
        message: fill(text[`${c.id}.${c.status}`], { areas, items, value })
      };
    });
  }

  // src/placement-runner.mjs
  var WIDTHS = { desktop: { width: 1280, height: 800 }, phone: { width: 390, height: 844 } };
  var settle = (win, ms) => new Promise((r) => win.setTimeout(r, ms));
  function loaded(frame, timeoutMs) {
    return new Promise((resolve) => {
      const done = (ok) => {
        frame.removeEventListener("load", onLoad);
        clearTimeout(timer);
        resolve(ok);
      };
      const onLoad = () => done(true);
      const timer = setTimeout(() => done(false), timeoutMs);
      frame.addEventListener("load", onLoad);
    });
  }
  function frameDocument(frame) {
    try {
      const doc = frame.contentDocument;
      if (!doc || !doc.body || doc.location.href === "about:blank" && !doc.body.firstChild)
        return null;
      return doc;
    } catch {
      return null;
    }
  }
  function sizeFrame(frame, width) {
    const { width: w, height: h } = WIDTHS[width];
    frame.style.width = `${w}px`;
    frame.style.height = `${h}px`;
  }
  function pageStatus(checks) {
    if (checks.some((c) => c.status === "fail")) return "fail";
    if (checks.some((c) => c.status === "warn")) return "warn";
    return "pass";
  }
  function createRunner({
    stage,
    pages,
    load,
    labels = [],
    paths = [],
    onUpdate,
    onNavigate = null,
    text = PLACEMENT_TEXT,
    sandbox = null,
    title = "Preview of your shop",
    loadTimeoutMs = 2e4,
    settleMs = 600
  }) {
    const doc = stage.ownerDocument;
    const win = doc.defaultView;
    const state = {
      width: "desktop",
      current: pages[0]?.key || "",
      sweeping: false,
      pages: pages.map((p) => ({ ...p, status: "waiting", desktop: null, phone: null })),
      preview: { status: "loading", messages: [], path: "" }
    };
    const emit = () => onUpdate({
      ...state,
      pages: state.pages.map((p) => ({ ...p })),
      preview: { ...state.preview }
    });
    const make = (offscreen) => {
      const f = doc.createElement("iframe");
      if (sandbox !== null) f.setAttribute("sandbox", sandbox);
      f.setAttribute("referrerpolicy", "same-origin");
      if (offscreen) {
        f.setAttribute("aria-hidden", "true");
        f.setAttribute("tabindex", "-1");
        f.title = "";
        f.style.cssText = "position:absolute;left:-20000px;top:0;border:0;visibility:visible;pointer-events:none";
        doc.body.appendChild(f);
      } else {
        f.title = title;
        f.className = "shopproof-placement__frame";
        f.style.border = "0";
        stage.appendChild(f);
      }
      return f;
    };
    const preview = make(false);
    const sweeper = make(true);
    let destroyed = false;
    let previewToken = 0;
    let currentPage = null;
    const run = (d, page) => {
      const result = inspectPlacement(d, { paths, labels });
      const checks = placementChecks(result, { expectLink: page?.expectLink !== false });
      return {
        result,
        checks,
        messages: placementMessages(checks, text),
        status: pageStatus(checks)
      };
    };
    async function inspectPreview() {
      const d = frameDocument(preview);
      if (!d) {
        state.preview = { status: "blocked", messages: [], path: "" };
        emit();
        return;
      }
      await settle(win, settleMs);
      if (destroyed) return;
      clearMarks(d);
      const out = run(d, currentPage);
      markPlacement(d, out.result);
      if (onNavigate && !d.shopproofClicks) {
        d.shopproofClicks = true;
        d.addEventListener("click", (event) => {
          const a = event.target instanceof d.defaultView.Element ? event.target.closest("a[href]") : null;
          event.preventDefault();
          if (a) onNavigate(a.href);
        });
      }
      const first = out.result.links.find((l) => (l.ours || l.toPage) && l.visible);
      first?.element.scrollIntoView({ block: "center" });
      state.preview = { status: out.status, messages: out.messages, path: d.location.pathname || "" };
      emit();
    }
    preview.addEventListener("load", () => {
      if (!destroyed) inspectPreview();
    });
    async function show(keyOrPage) {
      const page = typeof keyOrPage === "string" ? state.pages.find((p) => p.key === keyOrPage) : keyOrPage;
      if (!page) return;
      state.current = page.key;
      currentPage = page;
      state.preview = { status: "loading", messages: [], path: "" };
      emit();
      previewToken += 1;
      sizeFrame(preview, state.width);
      try {
        await load(preview, page);
      } catch (err) {
        state.preview = {
          status: "error",
          messages: [],
          path: "",
          error: err && err.message ? err.message : ""
        };
        emit();
      }
    }
    async function setWidth(width) {
      if (!WIDTHS[width]) return;
      state.width = width;
      sizeFrame(preview, width);
      const token = previewToken;
      await settle(win, 50);
      if (token === previewToken) await inspectPreview();
    }
    async function sweep() {
      state.sweeping = true;
      for (const p of state.pages) p.status = "waiting";
      emit();
      for (const p of state.pages) {
        if (destroyed) return;
        p.status = "checking";
        emit();
        sizeFrame(sweeper, "desktop");
        const done = loaded(sweeper, loadTimeoutMs);
        try {
          await load(sweeper, p);
        } catch {
          p.status = "error";
          emit();
          continue;
        }
        const d = await done ? frameDocument(sweeper) : null;
        if (!d) {
          p.status = "blocked";
          emit();
          continue;
        }
        await settle(win, settleMs);
        p.desktop = summarise(run(d, p));
        sizeFrame(sweeper, "phone");
        await settle(win, 150);
        p.phone = summarise(run(d, p));
        p.status = worst(p.desktop.status, p.phone.status);
        emit();
      }
      state.sweeping = false;
      emit();
    }
    function destroy() {
      destroyed = true;
      preview.remove();
      sweeper.remove();
    }
    sizeFrame(preview, state.width);
    return { show, setWidth, sweep, destroy, frame: preview, state };
  }
  var RANK = { pass: 0, warn: 1, fail: 2 };
  function worst(a, b) {
    return RANK[a] >= RANK[b] ? a : b;
  }
  function summarise(out) {
    const found = out.checks.find((c) => c.id === "found");
    return { status: out.status, areas: found?.areas || [], messages: out.messages };
  }

  // src/entries/placement-admin.mjs
  var ICON = { pass: "\u2713", warn: "!", fail: "\u2715", skip: "\u2013", info: "i" };
  function el(doc, tag, cls, text) {
    const n = doc.createElement(tag);
    if (cls) n.className = cls;
    if (text !== void 0) n.textContent = text;
    return n;
  }
  function messageList(doc, messages, ui) {
    const ul = el(doc, "ul", "shopproof-placement__checks");
    for (const m of messages) {
      const li = el(doc, "li", `shopproof-placement__check is-${m.status}`);
      const icon = el(doc, "span", "shopproof-placement__icon", ICON[m.status] || "");
      icon.setAttribute("aria-hidden", "true");
      const sr = el(doc, "span", "screen-reader-text", `${ui[m.status] || m.status}: `);
      li.append(icon, sr, doc.createTextNode(m.message));
      ul.appendChild(li);
    }
    return ul;
  }
  function start(root2, config2) {
    const doc = root2.ownerDocument;
    const ui = config2.ui || {};
    const stage = root2.querySelector(".shopproof-placement__stage");
    const select = root2.querySelector(".shopproof-placement__page");
    const results = root2.querySelector(".shopproof-placement__results");
    const overview = root2.querySelector(".shopproof-placement__overview");
    const status = root2.querySelector(".shopproof-placement__status");
    const again = root2.querySelector(".shopproof-placement__again");
    const widths = root2.querySelectorAll("input[name='shopproof-placement-width']");
    const open = root2.querySelector(".shopproof-placement__open");
    const fit = () => {
      const frame = stage.querySelector("iframe");
      if (!frame) return;
      const w = Number.parseInt(frame.style.width, 10) || 1280;
      const h = Number.parseInt(frame.style.height, 10) || 800;
      const scale = Math.min(1, stage.clientWidth / w);
      frame.style.transform = `scale(${scale})`;
      frame.style.transformOrigin = "0 0";
      stage.style.height = `${Math.ceil(h * scale)}px`;
    };
    const render = (state) => {
      const pageLabel = (key) => state.pages.find((p) => p.key === key)?.label || key;
      results.replaceChildren();
      if (state.preview.status === "loading") {
        results.appendChild(el(doc, "p", "", ui.loading));
      } else if (state.preview.status === "blocked") {
        results.appendChild(el(doc, "p", "shopproof-placement__blocked", ui.blocked));
      } else {
        results.appendChild(messageList(doc, state.preview.messages, ui));
      }
      const current = state.pages.find((p) => p.key === state.current);
      if (open && current) open.href = current.url;
      overview.replaceChildren();
      const table = el(doc, "table", "widefat striped shopproof-placement__table");
      const head = el(doc, "tr");
      for (const h of [ui.page, ui.desktop, ui.phone]) {
        const th = el(doc, "th", "", h);
        th.scope = "col";
        head.appendChild(th);
      }
      const thead = el(doc, "thead");
      thead.appendChild(head);
      const tbody = el(doc, "tbody");
      for (const p of state.pages) {
        const tr = el(doc, "tr");
        const name = el(doc, "td");
        const btn = el(doc, "button", "button-link", p.label);
        btn.type = "button";
        btn.addEventListener("click", () => {
          select.value = p.key;
          runner.show(p.key);
        });
        name.appendChild(btn);
        tr.appendChild(name);
        for (const width of ["desktop", "phone"]) {
          const td = el(doc, "td");
          const r = p[width];
          if (!r) {
            td.textContent = p.status === "checking" ? ui.checking : p.status === "blocked" ? ui.blockedShort : p.status === "error" ? ui.error : "";
          } else {
            const where = r.areas.map((a) => config2.text[`area.${a}`] || a).join(", ");
            td.className = `is-${r.status}`;
            td.title = r.messages.filter((m) => m.status === "warn" || m.status === "fail").map((m) => m.message).join("\n");
            const icon = el(doc, "span", "shopproof-placement__icon", ICON[r.status]);
            icon.setAttribute("aria-hidden", "true");
            td.append(
              icon,
              el(doc, "span", "screen-reader-text", `${ui[r.status]}: `),
              doc.createTextNode(where || (p.expectLink === false ? ui.notNeeded : ui.missing))
            );
          }
          tr.appendChild(td);
        }
        tbody.appendChild(tr);
      }
      table.append(thead, tbody);
      overview.appendChild(table);
      status.textContent = state.sweeping ? ui.sweeping : ui.swept;
      again.disabled = state.sweeping;
      fit();
    };
    const runner = createRunner({
      stage,
      pages: config2.pages,
      labels: config2.labels,
      paths: config2.paths,
      text: config2.text,
      title: ui.frameTitle,
      load: (frame, page) => {
        frame.src = page.url;
      },
      onUpdate: render
    });
    const report = () => {
      const save = config2.save;
      if (!save || !save.url || typeof fetch !== "function" || runner.state.sweeping) return;
      const counts = { pass: 0, warn: 0, fail: 0, skipped: 0 };
      for (const p of runner.state.pages) {
        if (p.status === "pass" || p.status === "warn" || p.status === "fail") counts[p.status] += 1;
        else counts.skipped += 1;
      }
      const body = new URLSearchParams({ action: save.action, _ajax_nonce: save.nonce });
      for (const [k, v] of Object.entries(counts)) body.set(k, String(v));
      fetch(save.url, { method: "POST", body, credentials: "same-origin" }).catch(() => {
      });
    };
    const sweep = () => runner.sweep().then(report);
    select.addEventListener("change", () => runner.show(select.value));
    for (const r of widths) {
      r.addEventListener("change", () => {
        if (r.checked) runner.setWidth(r.value).then(fit);
      });
    }
    again.addEventListener("click", () => {
      sweep();
      runner.show(select.value);
    });
    doc.defaultView.addEventListener("resize", fit);
    runner.show(select.value || config2.pages[0].key);
    sweep();
  }
  var root = document.getElementById("shopproof-placement");
  var config = window.shopproofPlacement;
  if (root && config && Array.isArray(config.pages) && config.pages.length) start(root, config);
})();

/*
 * Blätteransicht des Spieltagsmagazins (templates/gameday/viewer.html.twig).
 * Ohne JavaScript und in der Backend-Vorschau stehen die Seiten untereinander.
 */
import { PageFlip } from "page-flip";

const CANVAS_WIDTH = 720;
const CANVAS_HEIGHT = 1280;

const stage = document.querySelector("[data-gd-stage]");
const source = document.querySelector("[data-gd-pages]");
const pages = [...source.querySelectorAll(".gd-page")];

const setScale = (element, scale) => element.style.setProperty("--gd-scale", String(scale));

function initList() {
  const fit = () => setScale(source, Math.min(1, (stage.clientWidth - 24) / CANVAS_WIDTH));
  window.addEventListener("resize", fit);
  fit();
}

function initBook() {
  // StPageFlip setzt eigene Stile auf die Seiten; deshalb arbeitet es auf Kopien.
  const originals = pages.map((page) => page.cloneNode(true));
  const bar = document.querySelector("[data-gd-bar]");
  const counter = bar.querySelector("[data-gd-counter]");
  const prev = bar.querySelector("[data-gd-prev]");
  const next = bar.querySelector("[data-gd-next]");
  const overview = document.querySelector("[data-gd-overview-panel]");
  const grid = overview.querySelector("[data-gd-overview-grid]");
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  let flip = null;
  let host = null;
  let current = Math.min(originals.length, Math.max(1, Number(location.hash.slice(1)) || 1)) - 1;
  let size = "";

  const update = () => {
    const double = flip.getOrientation() === "landscape";
    // Doppelseite: die Titelseite steht allein, danach folgen Paare (2–3, 4–5, …)
    const second = double && current > 0 && current + 1 < originals.length ? `–${current + 2}` : "";
    counter.textContent = `${current + 1}${second} / ${originals.length}`;
    // Titel- und Rückseite stehen allein in einer Buchhälfte: in die Mitte schieben
    const alone = double && !second;
    host.style.transform = alone ? `translateX(${current === 0 ? -25 : 25}%)` : "";
    prev.disabled = current === 0;
    next.disabled = current + (second ? 2 : 1) >= originals.length;
  };

  const build = () => {
    const bounds = stage.getBoundingClientRect();
    const ratio = CANVAS_WIDTH / CANVAS_HEIGHT;
    // Doppelseite nur, wenn zwei Seiten in voller Höhe nebeneinander passen
    const double = bounds.width >= 2 * bounds.height * ratio * 0.9;
    const width = Math.floor(Math.min(bounds.height * ratio, bounds.width / (double ? 2 : 1)));
    const height = Math.floor(width / ratio);
    const key = `${width}:${double}`;

    if (width <= 0 || key === size) {
      return;
    }
    size = key;

    // destroy() entfernt das Element samt Seiten
    flip?.destroy();
    host?.remove();

    host = document.createElement("div");
    host.className = "gd-flip";
    host.style.width = `${double ? width * 2 : width}px`;
    setScale(host, width / CANVAS_WIDTH);
    const book = document.createElement("div");
    host.appendChild(book);
    stage.appendChild(host);

    const copies = originals.map((page) => page.cloneNode(true));
    copies.forEach((page) => book.appendChild(page));

    flip = new PageFlip(book, {
      width,
      height,
      size: "fixed",
      showCover: true,
      usePortrait: true,
      useMouseEvents: true,
      mobileScrollSupport: false,
      maxShadowOpacity: 0.4,
      flippingTime: reducedMotion ? 1 : 700,
      startPage: current,
    });
    flip.loadFromHTML(copies);
    flip.on("flip", (event) => {
      current = event.data;
      history.replaceState(null, "", `#${current + 1}`);
      update();
    });
    update();
  };

  const closeOverview = () => {
    overview.hidden = true;
    bar.querySelector("[data-gd-overview]").focus();
  };

  const openOverview = () => {
    if (!grid.children.length) {
      originals.forEach((page, index) => {
        const button = document.createElement("button");
        button.type = "button";
        button.setAttribute("aria-label", `Seite ${index + 1}`);
        const copy = page.cloneNode(true);
        copy.inert = true;
        button.appendChild(copy);
        button.addEventListener("click", () => {
          flip.turnToPage(index);
          // turnToPage meldet die Spreadseite; der Zähler folgt ihr
          current = flip.getCurrentPageIndex();
          history.replaceState(null, "", `#${current + 1}`);
          update();
          closeOverview();
        });
        grid.appendChild(button);
      });
    }
    [...grid.children].forEach((button, index) => button.setAttribute("aria-current", String(index === current)));
    overview.hidden = false;
    grid.children[current].focus();
  };

  prev.addEventListener("click", () => flip.flipPrev());
  next.addEventListener("click", () => flip.flipNext());
  bar.querySelector("[data-gd-overview]").addEventListener("click", openOverview);
  overview.querySelector("[data-gd-overview-close]").addEventListener("click", closeOverview);

  document.addEventListener("keydown", (event) => {
    if (!overview.hidden) {
      if (event.key === "Escape") closeOverview();
      return;
    }
    if (event.key === "ArrowRight" || event.key === "PageDown") flip.flipNext();
    else if (event.key === "ArrowLeft" || event.key === "PageUp") flip.flipPrev();
    else if (event.key === "Home") flip.flip(0);
    else if (event.key === "End") flip.flip(originals.length - 1);
  });

  let timer;
  window.addEventListener("resize", () => {
    clearTimeout(timer);
    timer = setTimeout(build, 200);
  });

  bar.hidden = false;
  stage.classList.add("is-ready");
  build();
}

if (pages.length) {
  if (stage.dataset.mode === "book") {
    initBook();
  } else {
    initList();
  }
}

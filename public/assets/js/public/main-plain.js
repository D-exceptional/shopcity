import { isLoggedIn } from "../../js/shared/core/index.js";
import { extractAmount, updateCartPage } from "../../js/shared/utils/index.js";
import { displayMessage } from "../../js/shared/ui/index.js";
import PushClient from "../../js/shared/push/PushClient.js";

// Helpers, your own mini-jQuery
const $ = (sel) => document.querySelector(sel);
const $$ = (sel) => document.querySelectorAll(sel);

// No IIFE needed, modules get their own scope and strict mode automatic

// ----- Active nav -----
const urlContent = window.location.pathname.split("/")[1]?.toLowerCase() ?? "";
const isHome = urlContent === "";
const activePage = isHome ? $(".nav-home") : $(`.nav-${urlContent}`);

$$(".nav-item").forEach(el => el.classList.remove("active"));
activePage?.classList.add("active");
if ($(".nav-home")) $(".nav-home").style.display = isHome ? "none" : "block";

// ----- Push -----
PushClient.bootstrap("customer");

const bell = $(".notification-bell");
if (bell) bell.style.display = isLoggedIn ? "flex" : "none";

let pushBusy = false;
bell?.addEventListener("click", async () => {
  if (!PushClient.initialized) {
    displayMessage("Initializing notifications, please try again shortly.", "info");
    return;
  }
  if (pushBusy) return;
  pushBusy = true;

  try {
    const state = await PushClient.state();

    if (state === "blocked") {
      displayMessage("Notifications are blocked in your browser settings. Please enable them manually to continue.", "warning");
    } else if (state === "unsubscribed") {
      if (!isLoggedIn) {
        displayMessage("Please log in to enable notifications.", "info");
      } else {
        await PushClient.subscribe();
      }
    } else if (state === "subscribed") {
      if (confirm("Are you sure to disable notifications?")) {
        await PushClient.unsubscribe();
      }
    }
  } finally {
    pushBusy = false;
  }
});

// ----- Spinner -----
setTimeout(() => $("#spinner")?.classList.remove("show"), 1);

// ----- WOW -----
new WOW().init();

// ----- Sticky navbar + back to top, one scroll listener instead of two -----
const backToTop = $(".back-to-top");

window.addEventListener("scroll", () => {
  const y = window.scrollY;
  $(".nav-bar")?.classList.toggle("sticky-top", y > 45);
  $(".nav-bar")?.classList.toggle("shadow-sm", y > 45);
  if (backToTop) backToTop.style.display = y > 300 ? "block" : "none";
}, { passive: true });

backToTop?.addEventListener("click", (e) => {
  e.preventDefault();
  window.scrollTo({ top: 0, behavior: "smooth" });
});

// ----- Carousels: OwlCarousel need jQuery, replace with Swiper for true plain JS -----
// new Swiper(".header-carousel", { loop: true, autoplay: true, navigation: {...} });

// ----- Quantity: event delegation, one listener for all rows -----
function recalcRow(row, qty) {
  const itemPrice = extractAmount(row.querySelector(".item-price").textContent);
  row.querySelector(".item-total").textContent =
    `₦ ${Math.round(qty * itemPrice).toLocaleString()}`;
  updateCartPage();
}

document.addEventListener("click", (e) => {
  const button = e.target.closest(".quantity button");
  if (!button) return;

  const row = button.closest("tr.cart-item");
  const input = button.closest(".quantity").querySelector("input");
  const oldValue = parseFloat(input.value) || 1;
  const newVal = button.classList.contains("btn-plus")
    ? oldValue + 1
    : Math.max(1, oldValue - 1);

  input.value = newVal;
  recalcRow(row, newVal);
});

document.addEventListener("input", (e) => {
  if (!e.target.matches(".quantity input")) return;

  const input = e.target;
  input.value = input.value.replace(/[^0-9]/g, "");

  if (!input.value.trim()) {
    displayMessage("Enter a valid number", "info");
    return;
  }

  const row = input.closest("tr.cart-item");
  if (row) recalcRow(row, parseInt(input.value, 10));
});

// ----- Policy documents -----
document.addEventListener("click", (e) => {
  const btn = e.target.closest(".btn-doc");
  if (!btn) return;

  const file = btn.dataset.doc;
  const url = `/assets/docs/${file}`;
  const ext = file.split(".").pop().toLowerCase();
  const overlay = $(".overlay");

  overlay.querySelectorAll("iframe, img").forEach(el => el.remove());

  if (["pdf", "doc", "docx", "xls", "xlsx", "ppt", "pptx"].includes(ext)) {
    const iframe = document.createElement("iframe");
    iframe.src = `https://docs.google.com/gview?url=${encodeURIComponent(url)}&embedded=true`;
    iframe.style.cssText = "width:100%;height:100%;border:none";
    overlay.appendChild(iframe);
  } else if (["jpg", "jpeg", "png", "gif", "webp"].includes(ext)) {
    const img = document.createElement("img");
    img.src = url;
    img.style.cssText = "width:100%;height:100%;object-fit:contain";
    overlay.appendChild(img);
  } else {
    alert("Unsupported file type");
    return;
  }

  overlay.style.display = "flex";
});

$(".close-overlay")?.addEventListener("click", () => {
  const overlay = $(".overlay");
  overlay.style.display = "none";
  overlay.querySelectorAll("iframe, img").forEach(el => el.remove());
});
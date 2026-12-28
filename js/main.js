/* Storefront script. All data (STORE) comes from the database through inc/footer.php */
const $ = (s, el = document) => el.querySelector(s);
const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const rs = n => "₹" + Math.round(n).toLocaleString("en-IN");
const PRODUCTS = STORE.products, CATS = STORE.cats;
const find = id => PRODUCTS.find(p => p.id === id);
const catOf = p => CATS.find(c => c.slug === p.cat);
const VARIANTS = new Map(PRODUCTS.flatMap(p => p.variants.map(v => [v.id, { ...v, p }])));
const closeup = p => p.images.find(i => i.close);
const mainImg = p => (p.images.find(i => !i.close) || p.images[0]).src;
const firstStock = p => p.variants.find(v => v.stock) || p.variants[0];
const params = new URLSearchParams(location.search);
const page = document.body.dataset.page;

/* ---------- cart ---------- */
let cart = [];
try {
  const s = JSON.parse(localStorage.getItem("kamal-cart2"));
  if (Array.isArray(s)) cart = s.filter(l => l && VARIANTS.get(l.v)?.stock && l.q > 0);
  ["kamal-cart", "kamal-accounts", "kamal-user"].forEach(k => localStorage.removeItem(k)); // from the first version
} catch (e) { /* storage blocked: the cart lasts for this page only */ }
const total = () => cart.reduce((t, l) => t + VARIANTS.get(l.v).price * l.q, 0);
function saveCart() {
  try { localStorage.setItem("kamal-cart2", JSON.stringify(cart)); } catch (e) {}
  drawCart();
}
function addToCart(v, q = 1) {
  const line = cart.find(l => l.v === v), it = VARIANTS.get(v);
  if (line) line.q = Math.min(999, line.q + q); else cart.push({ v, q });
  saveCart();
  toast(`${it.p.name}, ${it.size} added to cart`);
}
let toastTimer;
function toast(text) {
  const t = $(".toast");
  t.textContent = text;
  t.classList.add("on");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove("on"), 2200);
}
const lineHtml = (l, i) => {
  const v = VARIANTS.get(l.v), n = esc(v.p.name);
  return `<li><img src="${esc(mainImg(v.p))}" alt=""><div><b>${n}</b><small>${esc(v.size)} pack, ${rs(v.price)}</small>
    <div class="qty"><button type="button" data-line="${i}" data-d="-1" aria-label="One less ${n}">−</button><output>${l.q}</output><button type="button" data-line="${i}" data-d="1" aria-label="One more ${n}">+</button></div></div>
    <div class="end"><span>${rs(v.price * l.q)}</span><button type="button" class="rm" data-line="${i}" data-d="0" aria-label="Remove ${n}">Remove</button></div></li>`;
};
function drawCart() {
  $("#cart-count").textContent = cart.reduce((t, l) => t + l.q, 0);
  const none = '<div class="none"><b>Your cart is empty</b><p>Add packs from any page and they will show here.</p><a class="btn" href="products.php">Browse products</a></div>';
  $("#cart-body").innerHTML = cart.length ? `<ul class="lines">${cart.map(lineHtml).join("")}</ul>
    <footer><div class="sum"><span>Total</span><span>${rs(total())}</span></div><a class="btn full" href="checkout.php">Checkout</a></footer>` : none;
  if (page === "checkout") {
    $("#sum-list").innerHTML = cart.length ? `<ul class="lines">${cart.map(lineHtml).join("")}</ul><div class="sum"><span>Total</span><span>${rs(total())}</span></div>` : none;
    $("#cart-json").value = JSON.stringify(cart);
    $("#place").disabled = !cart.length;
  }
}
document.addEventListener("click", e => {
  const b = e.target.closest("[data-line]");
  if (!b) return;
  const i = +b.dataset.line, d = +b.dataset.d, box = b.closest("dialog, aside");
  cart[i].q = d ? Math.min(999, cart[i].q + d) : 0;
  if (cart[i].q < 1) cart.splice(i, 1);
  saveCart();
  ($(`[data-line="${i}"][data-d="${d}"]`, box) || $("a, button", box))?.focus();
});
const drawer = $("dialog.cart");
$("#open-cart").onclick = () => drawer.showModal();
$("#close-cart").onclick = () => drawer.close();
drawer.addEventListener("click", e => { if (e.target === drawer) drawer.close(); });
drawCart();
$("#checkout")?.addEventListener("submit", () => { $("#place").disabled = true; });
addEventListener("pageshow", () => { if ($("#place")) $("#place").disabled = !cart.length; });

/* ---------- product cards ---------- */
const card = p => {
  const v = firstStock(p), c = closeup(p), url = "product.php?id=" + encodeURIComponent(p.id);
  const tint = CATS.indexOf(catOf(p)) % 4;
  return `<article class="card tint${tint}" data-id="${esc(p.id)}">
  <a class="pic" href="${url}" tabindex="-1" aria-hidden="true">${c ? `<i style="background-image:url('${esc(encodeURI(c.src))}')"></i>` : ""}<img src="${esc(mainImg(p))}" alt="" loading="lazy"></a>
  <div class="body"><small class="tag">${esc(catOf(p).name)}</small><h3><a href="${url}">${esc(p.name)}</a></h3><div class="hi" lang="hi">${esc(p.hindi)}</div>
    <div class="buy"><select aria-label="Pack size for ${esc(p.name)}">${p.variants.map(x => `<option value="${x.id}"${x === v ? " selected" : ""}${x.stock ? "" : " disabled"}>${esc(x.size)}${x.stock ? "" : " (out of stock)"}</option>`).join("")}</select>
      <div class="row"><span class="price">${rs(v.price)}</span><button class="btn" aria-label="Add ${esc(p.name)} to cart"${v.stock ? "" : " disabled"}>${v.stock ? "Add" : "Sold out"}</button></div></div></div></article>`;
};
document.addEventListener("change", e => {
  const c = e.target.closest(".card");
  if (c) $(".price", c).textContent = rs(VARIANTS.get(+e.target.value).price);
});
document.addEventListener("click", e => {
  const c = e.target.closest(".card .btn")?.closest(".card");
  if (c) addToCart(+$("select", c).value);
});
document.querySelectorAll("[data-products]").forEach(el => {
  el.innerHTML = el.dataset.products.split(" ").map(find).filter(Boolean).map(card).join("");
});
const sizesIn = list => [...new Map(list.flatMap(p => p.variants).map(v => [v.size, v.kg])).entries()].sort((a, b) => a[1] - b[1]);

/* ---------- sliding rows ---------- */
document.querySelectorAll("[data-slide]").forEach(b => b.onclick = () => {
  const r = $(b.dataset.slide), step = (r.firstElementChild.offsetWidth + 18) * +b.dataset.dir;
  r.scrollBy({ left: step });
});
if ($("#review-row") && $("#review-row").scrollWidth <= $("#review-row").clientWidth + 2) $(".rev-arrows").hidden = true;

/* ---------- home ---------- */
if (page === "home") {
  const inCat = c => PRODUCTS.filter(p => p.cat === c.slug);
  $("#cats").innerHTML = CATS.map(c => { const n = inCat(c).length; return `
    <a class="cat ${c.image.includes("banner-") ? "fit" : ""}" href="products.php?cat=${esc(c.slug)}"><div class="pic">${c.image ? `<img src="${esc(c.image)}" alt="">` : ""}</div>
    <div><h3>${esc(c.name)}</h3><span><span lang="hi">${esc(c.hindi)}</span>${c.hindi ? ", " : ""}${n} ${n === 1 ? "product" : "products"}</span></div></a>`; }).join("");
  const t = $("#size-table");
  if (t) t.innerHTML = CATS.filter(c => inCat(c).length).map(c => `<tr><th scope="row">${esc(c.name)}</th><td>${sizesIn(inCat(c)).map(([s, k]) => `<span class="${k >= 10 ? "big" : ""}">${esc(s)}</span>`).join("")}</td></tr>`).join("");
  const s = $(".slides");
  $(".next")?.addEventListener("click", () => s.scrollLeft + s.clientWidth >= s.scrollWidth - 5 ? s.scrollTo({ left: 0 }) : s.scrollBy({ left: s.clientWidth }));
  $(".prev")?.addEventListener("click", () => s.scrollLeft < 5 ? s.scrollTo({ left: s.scrollWidth }) : s.scrollBy({ left: -s.clientWidth }));
}

/* ---------- product listing ---------- */
if (page === "products") {
  const form = $("#filters"), sort = $("#sort"), q = (params.get("q") || "").trim(), cat = params.get("cat");
  if (matchMedia("(max-width:760px)").matches) $("#filter-box").open = false;
  const box = (name, v, label, n, on) => `<label><input type="checkbox" name="${name}" value="${esc(v)}"${on ? " checked" : ""}>${esc(label)}<span>${n}</span></label>`;
  $("#f-cat").insertAdjacentHTML("beforeend", CATS.map(c => box("cat", c.slug, c.name, PRODUCTS.filter(p => p.cat === c.slug).length, c.slug === cat)).join(""));
  $("#f-size").insertAdjacentHTML("beforeend", sizesIn(PRODUCTS).map(([s]) => box("size", s, s, PRODUCTS.filter(p => p.variants.some(v => v.size === s)).length)).join(""));
  // spellings customers commonly type
  const alias = { daal: "dal", modha: "moth", chuwla: "chawla", chuwala: "chawla", udad: "urad", sof: "saunf", sauf: "saunf", rai: "rayi", cumin: "jeera", mustard: "sarso", sarson: "sarso", chickpea: "kabuli", kabli: "kabuli", toor: "arhar", tur: "arhar", lentil: "masoor", sooji: "suji", vadi: "badi", fennel: "saunf" };
  const words = q.toLowerCase().split(/\s+/).filter(Boolean).map(w => alias[w] || w), low = p => firstStock(p).price;
  const draw = () => {
    const f = new FormData(form), cs = f.getAll("cat"), ss = f.getAll("size");
    const list = PRODUCTS.filter(p => (!cs.length || cs.includes(p.cat)) && (!ss.length || p.variants.some(v => ss.includes(v.size))) &&
      words.every(w => `${p.name} ${p.hindi} ${catOf(p).name}`.toLowerCase().includes(w)));
    if (sort.value === "low") list.sort((a, b) => low(a) - low(b));
    if (sort.value === "high") list.sort((a, b) => low(b) - low(a));
    if (sort.value === "name") list.sort((a, b) => a.name.localeCompare(b.name));
    $("#title").textContent = q ? `Results for “${q}”` : cs.length === 1 ? CATS.find(c => c.slug === cs[0]).name : "All Products";
    $("#count").textContent = list.length + (list.length === 1 ? " product" : " products");
    $("#list").innerHTML = list.map(card).join("");
    $("#none").hidden = list.length > 0;
  };
  form.onchange = sort.onchange = draw;
  draw();
}

/* ---------- product detail ---------- */
if (page === "product" && $("#detail")) {
  const p = find(params.get("id"));
  if (!p) $("#detail").innerHTML = '<div class="empty gap"><b>This product has no pack sizes yet</b><p>Please check again later.</p></div>';
  else {
    const c = catOf(p), first = firstStock(p);
    let qty = 1;
    $("#detail").innerHTML = `
    <div><div class="crumb"><a href="index.php">Home</a> / <a href="products.php?cat=${esc(p.cat)}">${esc(c.name)}</a> / ${esc(p.name)}</div>
      <div class="stage"><img src="" alt=""></div>
      ${p.images.length > 1 ? `<div class="thumbs">${p.images.map((im, i) => `<button class="${im.close ? "g" : ""}" data-i="${i}" aria-label="Photo ${i + 1}"><img src="${esc(im.src)}" alt=""></button>`).join("")}</div>` : ""}</div>
    <div><h1>${esc(p.name)}</h1><div class="hi" lang="hi">${esc(p.hindi)}</div>
      <div class="big" id="pd-price"></div><div class="per" id="pd-per"></div><p class="about">${esc(p.about)}</p>
      <fieldset><legend>Pack size</legend><div class="opts">${p.variants.map(v => `<label><input type="radio" name="size" value="${v.id}"${v === first ? " checked" : ""}${v.stock ? "" : " disabled"}><span>${esc(v.size)}<small>${v.stock ? rs(v.price) : "Out of stock"}</small></span></label>`).join("")}</div></fieldset>
      <div class="act"><div class="qty"><button data-q="-1" aria-label="Decrease quantity">−</button><output id="pd-q" aria-live="polite">1</output><button data-q="1" aria-label="Increase quantity">+</button></div><button class="btn" id="pd-add"${first.stock ? "" : " disabled"}>${first.stock ? "Add to cart" : "Out of stock"}</button></div>
      <table class="facts"><tr><th scope="row">Category</th><td>${esc(c.name)}</td></tr><tr><th scope="row">Available packs</th><td>${p.variants.map(v => esc(v.size)).join(", ")}</td></tr><tr><th scope="row">Storage</th><td>Keep in a cool, dry place. Use an airtight jar once opened.</td></tr></table></div>`;
    const photo = i => {
      const im = p.images[i];
      $(".stage").classList.toggle("grain", im.close);
      $(".stage img").src = im.src;
      $(".stage img").alt = im.close ? `Close-up of ${p.name}` : `Kamal ${p.name}`;
      document.querySelectorAll(".thumbs button").forEach((t, k) => t.setAttribute("aria-pressed", k === i));
    };
    const picked = () => VARIANTS.get(+($("#detail input:checked")?.value || first.id));
    const show = () => {
      const v = picked();
      $("#pd-price").textContent = rs(v.price);
      $("#pd-per").textContent = v.kg ? `${rs(v.price / v.kg)} per kg` : "";
      $("#pd-q").textContent = qty;
    };
    $("#detail").addEventListener("change", show);
    $("#detail").addEventListener("click", e => {
      const b = e.target.closest("button");
      if (!b) return;
      if (b.dataset.q) { qty = Math.min(999, Math.max(1, qty + +b.dataset.q)); show(); }
      if (b.dataset.i) photo(+b.dataset.i);
      if (b.id === "pd-add") addToCart(picked().id, qty);
    });
    photo(0); show();
    $("#related").innerHTML = PRODUCTS.filter(x => x.cat === p.cat && x !== p).slice(0, 4).map(card).join("");
  }
}

/* ---------- login page tabs ---------- */
document.querySelectorAll("[data-tab]").forEach(b => b.onclick = () => {
  document.querySelectorAll("[data-tab]").forEach(t => {
    t.setAttribute("aria-pressed", t === b);
    $("#tab-" + t.dataset.tab).hidden = t !== b;
  });
});

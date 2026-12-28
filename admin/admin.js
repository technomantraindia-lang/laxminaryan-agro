document.addEventListener("submit", e => {
  const m = e.target.dataset.confirm;
  if (m && !confirm(m)) e.preventDefault();
});
const menu = document.getElementById("menu"), burger = document.getElementById("burger");
burger.onclick = () => burger.setAttribute("aria-expanded", menu.classList.toggle("open"));
document.addEventListener("click", e => {
  if (menu.classList.contains("open") && !menu.contains(e.target) && e.target !== burger) { menu.classList.remove("open"); burger.setAttribute("aria-expanded", false); }
  if (e.target.matches("[data-drop]")) e.target.closest(".vrow").remove();
});
const add = document.getElementById("addvar");
let n = 1000;
if (add) add.onclick = () => {
  const box = document.getElementById("vars");
  box.insertAdjacentHTML("beforeend", document.getElementById("vtpl").innerHTML.replaceAll("__", n++));
  box.lastElementChild.querySelector("input[type=number]").focus();
};
document.querySelectorAll("[data-preview]").forEach(i => i.onchange = () => {
  const box = document.querySelector(i.dataset.preview);
  box.replaceChildren(...[...i.files].map(f => {
    const d = document.createElement("div"), img = new Image(), s = document.createElement("small");
    img.src = URL.createObjectURL(f); img.alt = ""; s.textContent = f.name;
    d.append(img, s);
    return d;
  }));
});

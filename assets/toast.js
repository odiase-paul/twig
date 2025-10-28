(function () {
  function show(msg, type) {
    const d = document.createElement("div");
    d.className = "toast " + (type || "info");
    d.textContent = msg;
    document.body.appendChild(d);
    setTimeout(() => d.classList.add("visible"), 10);
    setTimeout(() => {
      d.classList.remove("visible");
      setTimeout(() => d.remove(), 300);
    }, 3000);
  }
  window.showToast = show;
  const p = new URLSearchParams(location.search);
  if (p.get("created")) show("Account created — please log in", "success");
  if (p.get("updated")) show("Saved", "success");
  if (p.get("deleted")) show("Deleted", "success");
})();

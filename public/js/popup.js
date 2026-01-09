(function () {
  const popup = document.getElementById("popup");
  const frame = document.getElementById("popupFrame");

  function openPopup(url) {
    if (!url) {
      console.warn("Thiếu data-link");
      return;
    }
    frame.src = url;
    popup.classList.remove("hidden");
    popup.setAttribute("aria-hidden", "false");
  }
  function closePopup() {
    popup.classList.add("hidden");
    popup.setAttribute("aria-hidden", "true");
    frame.src = "about:blank";
    location.reload(); // reload sau khi đóng
  }

  document.addEventListener("click", function (e) {
    const a = e.target.closest(".btn-edit, .btn-del, [data-close]");
    if (!a) return;

    if (a.hasAttribute("data-close")) {
      e.preventDefault();
      closePopup();
      return;
    }

    if (a.classList.contains("btn-edit") || a.classList.contains("btn-del")) {
      e.preventDefault();
      const url = a.getAttribute("data-link");
      openPopup(url);
    }
  });

  window.addEventListener("message", function (ev) {
    if (ev.data === "closePopup") closePopup();
  });
})();

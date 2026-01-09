/* main.js
   UI chung cho toàn hệ thống quản lý BTL
*/
console.log("main.js loaded from", window.location.pathname);

document.addEventListener("DOMContentLoaded", () => {
  // =======================
  // 1) Sidebar toggle (CHỈ 1 CƠ CHẾ)
  // =======================
  const sidebar = document.querySelector(".sidebar");
  const toggleBtn = document.getElementById("sidebarToggle");

  if (sidebar && toggleBtn) {
    const applyCollapsed = (collapsed) => {
      sidebar.classList.toggle("is-collapsed", collapsed);
      document.body.classList.toggle("sidebar-collapsed", collapsed);
    };

    // Load trạng thái đã lưu
    const saved = localStorage.getItem("sidebar_collapsed") === "1";
    applyCollapsed(saved);

    toggleBtn.addEventListener("click", () => {
      const collapsed = !sidebar.classList.contains("is-collapsed");
      applyCollapsed(collapsed);
      localStorage.setItem("sidebar_collapsed", collapsed ? "1" : "0");
    });
  }

  // =======================
  // 2) Active sidebar item (dựa theo .nav-item)
  // =======================
  const currentPath = window.location.pathname.replace(/\/+$/, "");

  document.querySelectorAll(".nav-item").forEach((link) => {
    const href = link.getAttribute("href");
    if (!href) return;

    let linkPath = href.split("?")[0];

    try {
      linkPath = new URL(href, window.location.origin).pathname.replace(/\/+$/, "");
    } catch (_) {
      // bỏ qua
    }

    const isActive =
      currentPath === linkPath ||
      currentPath.endsWith(linkPath) ||
      (linkPath !== "/" && currentPath.includes(linkPath));

    link.classList.toggle("active", !!isActive);
  });

  // =======================
  // 3) Hiệu ứng btn-chip (UI-only)
  // =======================
  document.querySelectorAll(".btn-chip").forEach((btn) => {
    btn.addEventListener("mousedown", () => {
      const group = btn.parentElement;
      if (!group) return;
      group.querySelectorAll(".btn-chip").forEach((b) => b.classList.remove("active"));
      btn.classList.add("active");
    });
  });

  // =======================
  // 4) Search box: trim trước khi submit
  // =======================
  document.querySelectorAll(".input-search").forEach((wrapper) => {
    const form = wrapper.closest("form") || wrapper;
    const input = wrapper.querySelector(
      "input[name='q'], input[type='search'], input[type='text']"
    );
    const submitBtn = wrapper.querySelector("button[type='submit']");

    if (!form || !input) return;

    input.addEventListener("focus", () => wrapper.classList.add("focus"));
    input.addEventListener("blur", () => wrapper.classList.remove("focus"));

    const trimInput = () => (input.value = input.value.trim());

    input.addEventListener("keydown", (e) => {
      if (e.key === "Enter") trimInput();
    });

    if (submitBtn) {
      submitBtn.addEventListener("click", () => trimInput());
    }

    // Nếu user submit form bằng cách khác
    form.addEventListener("submit", () => trimInput());
  });

  // =======================
  // 5) Scroll to top
  // =======================
  const scrollBtn = document.createElement("button");
  scrollBtn.type = "button";
  scrollBtn.textContent = "↑";
  scrollBtn.className = "scroll-top-btn";
  document.body.appendChild(scrollBtn);

  scrollBtn.addEventListener("click", () =>
    window.scrollTo({ top: 0, behavior: "smooth" })
  );

  const onScroll = () => {
    scrollBtn.style.display = window.scrollY > 300 ? "block" : "none";
  };
  window.addEventListener("scroll", onScroll);
  onScroll();

  // =======================
  // 6) Tooltip cho sidebar item (dựa vào title)
  // =======================
  const makeTip = (text) => {
    const tip = document.createElement("div");
    tip.className = "tooltip";
    tip.innerText = text;
    document.body.appendChild(tip);
    return tip;
  };

  document.querySelectorAll(".nav-item[title]").forEach((item) => {
    let tip = null;

    item.addEventListener("mouseenter", () => {
      const title = item.getAttribute("title");
      if (!title) return;

      tip = makeTip(title);

      const rect = item.getBoundingClientRect();
      // đặt tạm, sau đó chỉnh theo chiều cao thật của tip
      tip.style.left = `${rect.right + 8}px`;
      tip.style.top = `${rect.top + rect.height / 2}px`;

      // reflow để lấy offsetHeight
      const h = tip.offsetHeight || 0;
      tip.style.top = `${rect.top + rect.height / 2 - h / 2}px`;
    });

    item.addEventListener("mouseleave", () => {
      if (tip) {
        tip.remove();
        tip = null;
      }
    });
  });
});

// =======================
// 7) Avatar menu: đóng/mở khi click
// =======================
document.addEventListener("click", (e) => {
  const menu = document.querySelector(".avatar-menu");
  if (!menu) return;

  const btn = menu.querySelector(".avatar-btn");
  const panel = menu.querySelector(".menu");
  if (!btn || !panel) return;

  if (btn.contains(e.target)) {
    panel.classList.toggle("open");
  } else {
    panel.classList.remove("open");
  }
});

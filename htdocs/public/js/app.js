/* Các tương tác giao diện không thay thế kiểm tra quyền ở PHP. */
const menuButton = document.querySelector(".menu-button");
const scrim = document.querySelector(".nav-scrim");
function setMenu(open) {
  menuButton?.setAttribute("aria-expanded", String(open));
  document.querySelector(".sidebar")?.classList.toggle("is-open", open);
  if (scrim) scrim.hidden = !open;
}
menuButton?.addEventListener("click", () =>
  setMenu(menuButton.getAttribute("aria-expanded") !== "true"),
);
scrim?.addEventListener("click", () => setMenu(false));
document.addEventListener("keydown", (event) => {
  if (
    event.key === "Escape" &&
    menuButton?.getAttribute("aria-expanded") === "true"
  ) {
    setMenu(false);
    menuButton.focus();
  }
});

/* Dialog native tự quản lý focus, Escape và thứ tự Tab. */
function clearEditParam() {
  if (window.location.search.includes("edit=")) {
    const url = new URL(window.location.href);
    url.searchParams.delete("edit");
    window.history.replaceState({}, "", url.pathname + (url.search ? url.search : ""));
  }
}
document.querySelectorAll("[data-open-dialog]").forEach((button) => {
  button.addEventListener("click", () => {
    const dialogId = button.dataset.openDialog;
    const dialog = document.getElementById(dialogId);
    if (!dialog) return;
    if (dialogId === "employee-dialog-new") {
      const form = dialog.querySelector("form");
      if (form) {
        form.reset();//hộp thoại thêm mới nên sẽ xoá sạch
        form.querySelectorAll("select").forEach((sel) => {
          const firstOpt = sel.options[0];
          if (firstOpt && firstOpt.disabled) sel.selectedIndex = 0;
        });
      }
      clearEditParam();
    }
    dialog.showModal();
  });
});
document.querySelectorAll("[data-close-dialog]").forEach((button) => {
  button.addEventListener("click", () => {
    button.closest("dialog")?.close();
    clearEditParam();
  });
});
document
  .querySelectorAll("dialog[data-auto-open]")
  .forEach((dialog) => dialog.showModal());
document.querySelectorAll(".form-dialog").forEach((dialog) => {
  dialog.addEventListener("close", clearEditParam);
  dialog.addEventListener("click", (event) => {
    if (event.target !== dialog) return;
    const box = dialog.getBoundingClientRect();
    if (
      event.clientX < box.left ||
      event.clientX > box.right ||
      event.clientY < box.top ||
      event.clientY > box.bottom
    ) {
      dialog.close();
      clearEditParam();
    }
  });
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") clearEditParam();
});

/* Giữ xác nhận trên mọi thao tác xóa, hủy và chốt lương. */
document.querySelectorAll("[data-confirm]").forEach((button) => {
  button.addEventListener("click", (event) => {
    if (!window.confirm(button.dataset.confirm)) event.preventDefault();
  });
});
document
  .querySelector(".print-button")
  ?.addEventListener("click", () => window.print());

document
  .querySelector(".password-toggle")
  ?.addEventListener("click", function () {
    const field = document.getElementById(this.getAttribute("aria-controls"));
    const show = field.type === "password";
    field.type = show ? "text" : "password";
    this.textContent = show ? "Ẩn" : "Hiện";
    this.setAttribute("aria-label", show ? "Ẩn mật khẩu" : "Hiện mật khẩu");
  });

/* Minh họa công vào/ra trên landing, không gọi API hoặc ghi database. */
const demo = document.getElementById("demo-check");
if (demo) {
  let state = 0;
  demo.addEventListener("click", () => {
    state = (state + 1) % 3;
    document.getElementById("demo-in").textContent = state
      ? "08:00"
      : "Chưa ghi nhận";
    document.getElementById("demo-out").textContent =
      state === 2 ? "17:00" : "Chưa ghi nhận";
    document.getElementById("demo-clock").textContent =
      state === 2 ? "17:00" : "08:00";
    demo.textContent = [
      "Thử chấm công vào",
      "Thử chấm công ra",
      "Trải nghiệm lại",
    ][state];
    document.getElementById("demo-message").textContent = [
      "Minh họa tương tác, không ghi dữ liệu thực.",
      "Đã ghi nhận giờ vào. Hãy thử kết thúc ca.",
      "Đã đủ 8 giờ: 1 ngày công được ghi nhận.",
    ][state];
  });
}
const typeSelect = document.querySelector('select[name="type"]');
if (typeSelect) {
  const update = () => {
    document.querySelector(".correction-fields").hidden =
      typeSelect.value !== "correction";
  };
  typeSelect.addEventListener("change", update);
  update();
}
if (
  !matchMedia("(prefers-reduced-motion: reduce)").matches &&
  document.body.classList.contains("landing")
) {
  const observer = new IntersectionObserver(
    (entries) =>
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("arrived");
          observer.unobserve(entry.target);
        }
      }),
    { threshold: 0.1 },
  );
  document
    .querySelectorAll(
      ".hero-heading > *, .hero-image-wrap, .section-heading > *, .solution-list article, .product-stage, .process-grid article, .faq > div, .faq details, .location-grid > *",
    )
    .forEach((element) => observer.observe(element));
}

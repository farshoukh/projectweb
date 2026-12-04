const menuToggle = document.querySelector(".menu-toggle");
const navLinks = document.querySelector(".nav-links");

// Click the three horizontal lines: show or hide the links
menuToggle?.addEventListener("click", () => {
  navLinks.classList.toggle("open");
});

// Click a link: close the menu
document.querySelectorAll(".nav-links a").forEach((link) => {
  link.addEventListener("click", () => {
    navLinks.classList.remove("open");
  });
});

const adminSidebar = document.querySelector(".admin-sidebar");
const adminMenuToggle = adminSidebar?.querySelector(".admin-menu-toggle");

if (adminMenuToggle) {
  adminSidebar.classList.add("admin-menu-closed");
  adminMenuToggle.hidden = false;

  adminMenuToggle.addEventListener("click", function () {
    const closed = adminSidebar.classList.toggle("admin-menu-closed");
    adminMenuToggle.title = closed ? "Open navigation" : "Close navigation";
  });
}

const contactForm = document.getElementById("contact-form");
const formNotice = document.getElementById("form-notice");

contactForm?.addEventListener("submit", (event) => {
  event.preventDefault();
  formNotice.textContent =
    "Thanks! This is a demo form and your message has not been sent.";
});

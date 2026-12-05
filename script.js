// Collapse the navigation only when JavaScript can open it.
const menuToggle = document.querySelector(".menu-toggle");
const siteHeader = menuToggle?.closest(".site-header");
const navLinks = siteHeader?.querySelector(".nav-links");

if (menuToggle && navLinks) {
  siteHeader.classList.add("has-menu-toggle");
  menuToggle.hidden = false;

  menuToggle.addEventListener("click", () => {
    navLinks.classList.toggle("open");
  });

  navLinks.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
      navLinks.classList.remove("open");
    });
  });
}

const adminSidebar = document.querySelector(".admin-sidebar");
const adminMenuToggle = adminSidebar?.querySelector(".admin-menu-toggle");

// Reveal the admin toggle when JavaScript can open and close the sidebar.
if (adminMenuToggle) {
  adminSidebar.classList.add("admin-menu-closed");
  adminMenuToggle.hidden = false;

  adminMenuToggle.addEventListener("click", function () {
    const closed = adminSidebar.classList.toggle("admin-menu-closed");
    adminMenuToggle.title = closed ? "Open navigation" : "Close navigation";
  });
}


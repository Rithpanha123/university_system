/* Theme (light / dark) toggle — the choice is remembered in localStorage.
   Both switches (navbar icon + sidebar footer) share the same state. */
(function () {
    const buttons = Array.from(document.querySelectorAll("#themeToggle, #themeToggleTop"));
    if (!buttons.length || window.__themeBound) return;
    window.__themeBound = true;

    const root = document.documentElement;

    function sync() {
        const dark = root.classList.contains("dark");
        buttons.forEach(function (btn) {
            btn.classList.toggle("is-on", dark);
            btn.setAttribute("aria-pressed", String(dark));
            const icon = btn.querySelector("i");
            if (icon) icon.className = dark ? "fas fa-sun" : "fas fa-moon";
        });
    }

    buttons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            const dark = !root.classList.contains("dark");
            root.classList.toggle("dark", dark);
            try { localStorage.setItem("theme", dark ? "dark" : "light"); } catch (e) {}
            sync();
        });
    });

    sync();
})();

(function () {

    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("overlay");
    const hamburger = document.getElementById("hamburger");
    if (!sidebar) return;

    const menuItems = sidebar.querySelectorAll(".menu-item");
    const isMobile = () => window.innerWidth <= 900;

    /* Replay menu animation */
    function replayMenuStagger() {
        menuItems.forEach(item => item.classList.remove("menu-item-replay"));
        void sidebar.offsetWidth;
        menuItems.forEach(item => item.classList.add("menu-item-replay"));
    }

    /* Dropdown helpers */
    function setDropdown(dropdown, open) {
        dropdown.classList.toggle("open", open);
        const toggle = dropdown.closest(".nav-dropdown").querySelector(".nav-toggle");
        toggle.classList.toggle("active", open);
        toggle.setAttribute("aria-expanded", String(open));
    }

    function closeDropdowns(exceptId) {
        sidebar.querySelectorAll(".dropdown-content.open").forEach(dropdown => {
            if (dropdown.id !== exceptId) setDropdown(dropdown, false);
        });
    }

    /* Close every package except the one that holds "keep" */
    function closePackages(keep) {
        sidebar.querySelectorAll(".nav-package[open]").forEach(pkg => {
            if (!pkg.contains(keep)) pkg.open = false;
        });
    }

    /* Sidebar */
    function openSidebar() {
        sidebar.classList.add("open");
        overlay?.classList.add("open");
        hamburger?.setAttribute("aria-expanded", "true");
        if (isMobile()) replayMenuStagger();
    }

    function closeSidebar() {
        sidebar.classList.remove("open");
        overlay?.classList.remove("open");
        hamburger?.setAttribute("aria-expanded", "false");
        if (isMobile()) closeDropdowns();
    }

    hamburger?.addEventListener("click", () => {
        sidebar.classList.contains("open") ? closeSidebar() : openSidebar();
    });

    overlay?.addEventListener("click", closeSidebar);

    window.addEventListener("resize", () => {
        if (!isMobile()) closeSidebar();
    });

    /* Restore the open dropdown, and open the package around it */
    const savedId = localStorage.getItem("openDropdown");
    const saved = savedId ? document.getElementById(savedId) : null;

    if (saved) {
        setDropdown(saved, true);
        const pkg = saved.closest(".nav-package");
        if (pkg) pkg.open = true;
        closePackages(saved);
    }

    /* Dropdown toggle */
    sidebar.querySelectorAll(".nav-toggle").forEach(toggle => {
        toggle.addEventListener("click", function (e) {
            e.preventDefault();

            const dropdown = document.getElementById(this.dataset.target);
            if (!dropdown) return;

            const open = !dropdown.classList.contains("open");
            closeDropdowns(dropdown.id);
            setDropdown(dropdown, open);
            if (open) closePackages(dropdown);

            if (open) {
                localStorage.setItem("openDropdown", dropdown.id);
            } else {
                localStorage.removeItem("openDropdown");
            }
        });
    });

    /* Opening a package closes the other packages and dropdowns */
    sidebar.querySelectorAll(".nav-package > summary").forEach(summary => {
        summary.addEventListener("click", function () {
            const pkg = this.parentElement;
            if (pkg.open) return; // it is closing now

            closePackages(pkg);
            closeDropdowns();
            localStorage.removeItem("openDropdown");
        });
    });

    /* Click outside the sidebar menus
       (clicking a package title must not close anything) */
    document.addEventListener("click", function (e) {
        if (e.target.closest(".nav-dropdown, .nav-package")) return;

        closeDropdowns();
        localStorage.removeItem("openDropdown");
    });

    /* Remember the dropdown before navigating */
    sidebar.querySelectorAll(".dropdown-item").forEach(item => {
        item.addEventListener("click", function () {
            const dropdown = this.closest(".dropdown-content");
            if (dropdown) localStorage.setItem("openDropdown", dropdown.id);
        });
    });

})();
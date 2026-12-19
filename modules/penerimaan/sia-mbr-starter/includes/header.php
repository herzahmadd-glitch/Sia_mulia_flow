<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';
$role = $role ?? 'Staff Pendapatan';
$roleSafe = htmlspecialchars($role, ENT_QUOTES, 'UTF-8');
?>

<style>
/* HEADER INTERAKTIF SIA MBR */

.topbar {
    position: relative;
    z-index: 1000;
}

.topbar-user {
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-action {
    position: relative;
}

.icon-button {
    width: 40px;
    height: 40px;
    border: 0;
    border-radius: 50%;
    background: rgba(255,255,255,.13);
    color: white;
    display: grid;
    place-items: center;
    cursor: pointer;
    position: relative;
    transition: .2s;
}

.icon-button:hover {
    background: rgba(255,255,255,.25);
}

.notification-dot {
    position: absolute;
    width: 8px;
    height: 8px;
    right: 5px;
    top: 5px;
    border-radius: 50%;
    background: #e9c65a;
}

.profile-trigger {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 4px 8px;
    border: 0;
    background: transparent;
    color: white;
    cursor: pointer;
    border-radius: 10px;
    text-align: left;
}

.profile-trigger:hover {
    background: rgba(255,255,255,.12);
}

.user-avatar {
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: #e7f3f2;
    color: #075b59;
    font-weight: 800;
    font-size: 13px;
}

.user-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.user-info strong {
    font-size: 12px;
}

.user-info small {
    font-size: 10px;
    opacity: .75;
}

.user-chevron {
    font-size: 16px;
    transition: transform .2s;
}

.profile-trigger[aria-expanded="true"] .user-chevron {
    transform: rotate(180deg);
}

/* DROPDOWN */

.header-dropdown {
    position: absolute;
    top: calc(100% + 12px);
    right: 0;
    width: 330px;
    max-width: calc(100vw - 25px);
    background: white;
    color: #294541;
    border: 1px solid #deebe8;
    border-radius: 13px;
    box-shadow: 0 12px 35px rgba(0,0,0,.17);
    display: none;
    overflow: hidden;
    z-index: 2000;
}

.header-dropdown.open {
    display: block;
    animation: dropdownShow .18s ease;
}

@keyframes dropdownShow {
    from {
        opacity: 0;
        transform: translateY(-6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dropdown-heading {
    padding: 16px 18px;
    border-bottom: 1px solid #edf2f1;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.dropdown-heading strong {
    color: #075b59;
    font-size: 14px;
}

.dropdown-heading button {
    border: 0;
    background: transparent;
    color: #778984;
    font-size: 20px;
    cursor: pointer;
}

.notification-body {
    padding: 27px 18px;
    text-align: center;
}

.notification-icon {
    font-size: 30px;
    color: #0d8983;
    margin-bottom: 10px;
}

.notification-body strong {
    display: block;
    font-size: 13px;
    color: #31534e;
    margin-bottom: 7px;
}

.notification-body p {
    color: #879590;
    font-size: 11px;
    line-height: 1.6;
    margin: 0;
}

/* PROFILE DROPDOWN */

.profile-dropdown {
    width: 245px;
}

.profile-summary {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 16px;
    background: #f0f8f6;
}

.profile-summary strong {
    color: #075b59;
    font-size: 12px;
}

.profile-summary small {
    display: block;
    color: #84938e;
    font-size: 10px;
    margin-top: 4px;
}

.profile-menu-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px 16px;
    border: 0;
    background: white;
    color: #405b56;
    font-family: inherit;
    font-size: 12px;
    text-align: left;
    cursor: pointer;
}

.profile-menu-item:hover {
    background: #f0f8f6;
    color: #08766f;
}

.profile-menu-item.logout {
    color: #bc4c48;
    border-top: 1px solid #edf2f1;
}

.dropdown-divider {
    height: 1px;
    background: #edf2f1;
}

/* MODAL PROFIL */

.profile-modal {
    position: fixed;
    inset: 0;
    background: rgba(12,39,36,.48);
    z-index: 5000;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.profile-modal[hidden] {
    display: none !important;
}

.profile-modal-card {
    width: 100%;
    max-width: 390px;
    background: white;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 15px 40px rgba(0,0,0,.2);
}

.profile-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.profile-modal-header h3 {
    color: #075b59;
    font-size: 17px;
    margin: 0;
}

.profile-modal-header button {
    border: 0;
    background: transparent;
    font-size: 23px;
    color: #718582;
    cursor: pointer;
}

.modal-avatar {
    width: 65px;
    height: 65px;
    display: grid;
    place-items: center;
    margin: 0 auto 12px;
    border-radius: 50%;
    background: #e5f3ef;
    color: #075b59;
    font-size: 20px;
    font-weight: 800;
}

.modal-profile-name {
    text-align: center;
    color: #075b59;
    font-weight: 750;
    font-size: 15px;
}

.modal-profile-status {
    text-align: center;
    color: #83918e;
    font-size: 11px;
    margin-top: 5px;
    margin-bottom: 20px;
}

.profile-detail {
    padding: 12px;
    border-radius: 8px;
    background: #f3f8f7;
    margin-bottom: 10px;
}

.profile-detail span {
    display: block;
    color: #81918d;
    font-size: 10px;
    margin-bottom: 5px;
}

.profile-detail strong {
    color: #34534e;
    font-size: 12px;
}

.modal-close {
    width: 100%;
    padding: 12px;
    margin-top: 12px;
    border: 0;
    border-radius: 8px;
    background: #0d8983;
    color: white;
    font-weight: 700;
    cursor: pointer;
}

.modal-close:hover {
    background: #08736e;
}

@media(max-width: 600px) {
    .user-info {
        display: none;
    }

    .topbar-user {
        gap: 6px;
    }

    .header-dropdown {
        right: -8px;
    }
}
</style>

<header class="topbar">

    <div class="topbar-left">

        <button
            class="mobile-menu-button"
            type="button"
            aria-label="Buka menu"
            id="mobileMenuButton"
        >
            ☰
        </button>

        <span class="topbar-context">
            Sistem Informasi Akuntansi · Siklus Pendapatan
        </span>

    </div>

    <div class="topbar-user">

        <!-- NOTIFIKASI -->
        <div class="header-action">

            <button
                class="icon-button"
                type="button"
                id="notificationButton"
                aria-label="Notifikasi"
                aria-expanded="false"
                aria-controls="notificationDropdown"
            >

                <svg
                    width="19"
                    height="19"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                    <path d="M10 21h4"/>
                </svg>

                <span class="notification-dot"></span>

            </button>

            <div
                class="header-dropdown"
                id="notificationDropdown"
                role="region"
                aria-label="Panel notifikasi"
            >

                <div class="dropdown-heading">

                    <strong>Notifikasi</strong>

                    <button
                        type="button"
                        id="closeNotifications"
                        aria-label="Tutup notifikasi"
                    >
                        ×
                    </button>

                </div>

                <div class="notification-body">

                    <div class="notification-icon">♧</div>

                    <strong>Belum ada notifikasi baru</strong>

                    <p>
                        Pemberitahuan aktivitas penjualan, pembayaran,
                        dan persetujuan akan ditampilkan di sini setelah
                        sistem notifikasi terhubung dengan database.
                    </p>

                </div>

            </div>

        </div>

        <!-- PROFIL PENGGUNA -->
        <div class="header-action">

            <button
                type="button"
                class="profile-trigger"
                id="profileButton"
                aria-expanded="false"
                aria-controls="profileDropdown"
            >

                <div class="user-avatar">SP</div>

                <div class="user-info">

                    <strong><?= $roleSafe ?></strong>

                    <small>Mode tampilan sementara</small>

                </div>

                <span class="user-chevron">⌄</span>

            </button>

            <div
                class="header-dropdown profile-dropdown"
                id="profileDropdown"
                role="menu"
            >

                <div class="profile-summary">

                    <div class="user-avatar">SP</div>

                    <div>
                        <strong><?= $roleSafe ?></strong>
                        <small>Pengguna SIA MBR</small>
                    </div>

                </div>

                <button
                    type="button"
                    class="profile-menu-item"
                    id="openProfile"
                    role="menuitem"
                >
                    <span>♙</span>
                    Profil Saya
                </button>

                <button
                    type="button"
                    class="profile-menu-item"
                    id="openAccountInfo"
                    role="menuitem"
                >
                    <span>ⓘ</span>
                    Informasi Akun
                </button>

                <div class="dropdown-divider"></div>

                <button
                    type="button"
                    class="profile-menu-item logout"
                    id="logoutButton"
                    role="menuitem"
                >
                    <span>⇥</span>
                    Keluar
                </button>

            </div>

        </div>

    </div>

</header>

<!-- MODAL PROFIL -->
<div
    class="profile-modal"
    id="profileModal"
    hidden
>
    <div class="profile-modal-card">

        <div class="profile-modal-header">

            <h3 id="modalTitle">Profil Saya</h3>

            <button
                type="button"
                id="closeProfileModal"
                aria-label="Tutup"
            >
                ×
            </button>

        </div>

        <div class="modal-avatar">SP</div>

        <div class="modal-profile-name">
            <?= $roleSafe ?>
        </div>

        <div class="modal-profile-status">
            Mode tampilan sementara
        </div>

        <div class="profile-detail">
            <span>Nama Peran</span>
            <strong><?= $roleSafe ?></strong>
        </div>

        <div class="profile-detail">
            <span>Aplikasi</span>
            <strong>Sistem Informasi Akuntansi MBR</strong>
        </div>

        <div class="profile-detail">
            <span>Status Login</span>
            <strong>Belum terhubung dengan autentikasi</strong>
        </div>

        <button
            type="button"
            class="modal-close"
            id="finishProfileModal"
        >
            Tutup
        </button>

    </div>
</div>

<script>
(function () {

    const notificationButton =
        document.getElementById('notificationButton');

    const notificationDropdown =
        document.getElementById('notificationDropdown');

    const profileButton =
        document.getElementById('profileButton');

    const profileDropdown =
        document.getElementById('profileDropdown');

    const profileModal =
        document.getElementById('profileModal');

    const closeNotifications =
        document.getElementById('closeNotifications');

    const closeProfileModal =
        document.getElementById('closeProfileModal');

    const finishProfileModal =
        document.getElementById('finishProfileModal');

    const openProfile =
        document.getElementById('openProfile');

    const openAccountInfo =
        document.getElementById('openAccountInfo');

    const logoutButton =
        document.getElementById('logoutButton');

    const modalTitle =
        document.getElementById('modalTitle');

    const mobileMenuButton =
        document.getElementById('mobileMenuButton');

    function closeDropdowns() {
        notificationDropdown.classList.remove('open');
        profileDropdown.classList.remove('open');

        notificationButton.setAttribute('aria-expanded', 'false');
        profileButton.setAttribute('aria-expanded', 'false');
    }

    notificationButton.addEventListener('click', function (event) {
        event.stopPropagation();

        const willOpen =
            !notificationDropdown.classList.contains('open');

        closeDropdowns();

        if (willOpen) {
            notificationDropdown.classList.add('open');
            notificationButton.setAttribute('aria-expanded', 'true');
        }
    });

    profileButton.addEventListener('click', function (event) {
        event.stopPropagation();

        const willOpen =
            !profileDropdown.classList.contains('open');

        closeDropdowns();

        if (willOpen) {
            profileDropdown.classList.add('open');
            profileButton.setAttribute('aria-expanded', 'true');
        }
    });

    closeNotifications.addEventListener('click', function () {
        closeDropdowns();
    });

    // BUKA MODAL PROFIL
    openProfile.addEventListener('click', function () {
        closeDropdowns();
        modalTitle.textContent = 'Profil Saya';
        profileModal.hidden = false;
    });

    // BUKA INFORMASI AKUN
    openAccountInfo.addEventListener('click', function () {
        closeDropdowns();
        modalTitle.textContent = 'Informasi Akun';
        profileModal.hidden = false;
    });

    // TUTUP MODAL
    function closeModal() {
        profileModal.hidden = true;
    }

    closeProfileModal.addEventListener('click', closeModal);
    finishProfileModal.addEventListener('click', closeModal);

    profileModal.addEventListener('click', function (event) {
        if (event.target === profileModal) {
            closeModal();
        }
    });

    // KELUAR: sementara menampilkan informasi karena login belum terhubung
    logoutButton.addEventListener('click', function () {
        closeDropdowns();

        alert(
            'Fitur logout belum terhubung dengan sistem autentikasi. ' +
            'Silakan integrasikan modul login terlebih dahulu.'
        );
    });

    // TUTUP DROPDOWN JIKA KLIK DI LUAR
    document.addEventListener('click', function (event) {

        if (
            !event.target.closest('#notificationDropdown') &&
            !event.target.closest('#notificationButton') &&
            !event.target.closest('#profileDropdown') &&
            !event.target.closest('#profileButton')
        ) {
            closeDropdowns();
        }
    });

    // TUTUP DENGAN TOMBOL ESCAPE
    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeDropdowns();
            closeModal();
        }

    });

    // TOMBOL MENU MOBILE
    if (mobileMenuButton) {
        mobileMenuButton.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    }

})();
</script>
<script>
/* Warm up internal pages before the user clicks, without delaying the current page. */
(function () {
    const warmed = new Set();
    const maxWarmups = 10;

    function warmLink(event) {
        const link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
        if (!link || link.hasAttribute('download') || link.target === '_blank') return;
        if (link.dataset.noPrefetch !== undefined) return;

        const raw = link.getAttribute('href') || '';
        if (!raw || raw[0] === '#' || /^(mailto:|tel:|javascript:)/i.test(raw) || /logout|signout/i.test(raw)) return;

        let url;
        try { url = new URL(link.href, window.location.href); } catch (_) { return; }
        if (url.origin !== window.location.origin || url.href === window.location.href) return;
        if (warmed.has(url.href) || warmed.size >= maxWarmups) return;

        warmed.add(url.href);
        fetch(url.href, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'force-cache',
            priority: 'low'
        }).then(function (response) {
            if (response.ok) return response.arrayBuffer();
            throw new Error('Prefetch skipped');
        }).catch(function () {
            warmed.delete(url.href);
        });
    }

    document.addEventListener('pointerover', warmLink, { passive: true });
    document.addEventListener('pointerdown', warmLink, { passive: true });
    document.addEventListener('touchstart', warmLink, { passive: true });
    document.addEventListener('focusin', warmLink);
})();
</script>

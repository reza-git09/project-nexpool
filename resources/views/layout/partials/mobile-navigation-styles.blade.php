        .sidebar-toggle {
            display: none;
            align-items: center;
            justify-content: center;
            flex: 0 0 42px;
            width: 42px;
            height: 42px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #fff;
            color: #172033;
            font-size: 21px;
            cursor: pointer;
        }

        .sidebar-backdrop {
            display: none;
        }

        @media (max-width: 800px) {
            body.sidebar-open {
                overflow: hidden;
            }

            body.mobile-nav-ready .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                width: min(280px, calc(100vw - 56px));
                height: 100vh;
                height: 100dvh;
                padding: 20px 16px 14px;
                transform: translateX(-100%);
                visibility: hidden;
                transition: transform .25s ease, visibility .25s ease;
                z-index: 1100;
            }

            body.sidebar-open .sidebar {
                transform: translateX(0);
                visibility: visible;
            }

            body.mobile-nav-ready .sidebar .logo h2,
            body.mobile-nav-ready .sidebar .logo p,
            body.mobile-nav-ready .sidebar .menu-title,
            body.mobile-nav-ready .sidebar .menu a span,
            body.mobile-nav-ready .sidebar .logout span {
                display: initial;
            }

            body.mobile-nav-ready .sidebar .logo {
                padding: 6px 10px 28px;
            }

            body.mobile-nav-ready .sidebar .menu a,
            body.mobile-nav-ready .sidebar .logout a {
                justify-content: flex-start;
                padding: 12px 13px;
            }

            .sidebar-backdrop:not([hidden]) {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 1050;
                width: 100%;
                border: 0;
                background: rgba(15, 23, 42, .58);
                cursor: default;
            }

            .main {
                min-width: 0;
                margin-left: 0 !important;
            }

            .header {
                min-height: 68px;
                height: auto;
                padding: 12px 16px;
                gap: 12px;
            }

            .sidebar-toggle {
                display: inline-flex;
            }

            .header-left {
                min-width: 0;
                flex: 1 1 auto;
            }

            .header-left h3 {
                overflow-wrap: anywhere;
                font-size: 16px;
            }

            .header-left p {
                line-height: 1.4;
            }

            .user-info,
            .pool-user-info {
                display: none !important;
            }

            .content {
                width: 100%;
                min-width: 0;
                padding: 16px;
            }

            .content img,
            .content video,
            .content canvas {
                max-width: 100%;
            }

            .content input,
            .content select,
            .content textarea,
            .content button {
                max-width: 100%;
            }

            .content table {
                max-width: 100%;
            }

            .content form {
                max-width: 100%;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .sidebar {
                transition: none;
            }
        }

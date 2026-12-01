/*
 * dsSidebar: ds::sidebar's two states, on its root.
 *
 *   collapsed       the rail is icons only. Children read it (nav-item and
 *                   sub-nav's collapsedWhen, the switchers' compactWhen);
 *                   the sidebar's own toggle changes it. Never true while
 *                   the sidebar is a drawer: a drawer has room for labels.
 *   dsSidebarOpen   the drawer is open (below `drawerBelow` only).
 *
 * Which of the two it is comes from the CSS, not a second copy of the
 * breakpoint: the root is position: fixed exactly when it is a drawer, so a
 * host that redefines `lg` moves both together.
 *
 * The menu button lives in the host's header, outside this scope, so any
 * element with aria-controls naming the panel opens it; its aria-expanded is
 * kept here. A link chosen in the drawer closes it. The cookie, when named,
 * is written on every toggle and read by the server, so a collapsed rail is
 * drawn collapsed on the next page's first paint. The dialog's trap, Escape,
 * focus and scroll lock are the modal layer's, in the view.
 */
export function sidebar(Alpine) {
    Alpine.data('dsSidebar', (options = {}) => {
        let wanted = !!options.collapsed;
        let off = null;

        return {
            collapsed: wanted,
            dsSidebarOpen: false,

            init() {
                const root = this.$el;
                const panel = root.querySelector('[data-ds-sidebar-panel]');
                const controls = `[aria-controls="${CSS.escape(panel.id)}"]`;
                const asDrawer = () => getComputedStyle(root).position === 'fixed';
                const fit = () => {
                    const drawer = asDrawer();
                    if (!drawer && this.dsSidebarOpen) this.dsSidebarOpen = false;
                    this.collapsed = wanted && !drawer;
                };
                const expanded = (open) => document.querySelectorAll(controls).forEach((button) => {
                    if (!panel.contains(button)) button.setAttribute('aria-expanded', open ? 'true' : 'false');
                });

                const onClick = (event) => {
                    const target = event.target instanceof Element ? event.target : null;
                    if (!target) return;
                    const opener = target.closest(controls);
                    if (opener && !panel.contains(opener)) {
                        event.preventDefault();
                        this.dsSidebarOpen = !this.dsSidebarOpen;
                    } else if (target.closest('[data-ds-sidebar-collapse]') && panel.contains(target)) {
                        wanted = !wanted;
                        this.collapsed = wanted;
                        if (options.cookie) {
                            document.cookie = `${encodeURIComponent(options.cookie)}=${wanted ? 'collapsed' : 'expanded'}; path=/; max-age=31536000; samesite=lax`;
                        }
                    } else if (this.dsSidebarOpen && root.contains(target) && target.closest('[data-ds-sidebar-close]')) {
                        this.dsSidebarOpen = false;
                    } else if (this.dsSidebarOpen && panel.contains(target) && target.closest('a[href]')) {
                        this.dsSidebarOpen = false;
                    }
                };
                let frame = 0;
                const onResize = () => {
                    cancelAnimationFrame(frame);
                    frame = requestAnimationFrame(fit);
                };

                document.addEventListener('click', onClick);
                addEventListener('resize', onResize, { passive: true });
                this.$watch('dsSidebarOpen', expanded);
                expanded(false);
                fit();

                off = () => {
                    document.removeEventListener('click', onClick);
                    removeEventListener('resize', onResize);
                    cancelAnimationFrame(frame);
                };
            },

            destroy() {
                off?.();
            },
        };
    });
}

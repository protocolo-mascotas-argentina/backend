<nav
    x-data="petNav()"
    x-cloak
    x-show="items.length > 1"
    class="post-nav z-20 -mx-3 border-y border-base-300 bg-base-200/90 px-3 py-2 backdrop-blur lg:sticky lg:-mx-6 lg:px-6"
>
    {{-- `flex flex-wrap` overrides daisyUI's single-row tab grid so the index never scrolls sideways. --}}
    <div class="dui-tabs dui-tabs-boxed dui-tabs-sm flex flex-wrap gap-1 bg-base-100 p-1">
        <template x-for="item in items" :key="item.id">
            <a
                :href="'#' + item.id"
                @click.prevent="go(item.id)"
                :class="active === item.id ? 'dui-tab-active' : 'text-base-content/70'"
                class="dui-tab h-auto min-h-0 py-1.5 text-xs font-semibold"
                x-text="item.label"
            ></a>
        </template>
    </div>
</nav>

@push('scripts')
<script @cspNonce>
    function petNav() {
        return {
            items: [],
            active: null,
            init() {
                this.items = Array.from(document.querySelectorAll('[data-nav]')).map((el) => {
                    if (!el.id) {
                        el.id = 'sec-' + Math.random().toString(36).slice(2);
                    }
                    return { id: el.id, label: el.dataset.nav };
                });

                if (this.items.length) {
                    this.active = this.items[0].id;
                }

                const observer = new IntersectionObserver(
                    (entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                this.active = entry.target.id;
                            }
                        });
                    },
                    { rootMargin: '-40% 0px -55% 0px' }
                );

                this.items.forEach((item) => {
                    const el = document.getElementById(item.id);
                    if (el) {
                        observer.observe(el);
                    }
                });

                this.measure();
                window.addEventListener('resize', () => this.measure());
                if (window.ResizeObserver) {
                    const resize = new ResizeObserver(() => this.measure());
                    resize.observe(this.$el);
                    const header = document.querySelector('header');
                    if (header) {
                        resize.observe(header);
                    }
                }
            },
            /**
             * The index wraps, so its height depends on how many sections the viewer can see.
             * Publish both heights as CSS variables instead of hardcoding a clearance.
             */
            measure() {
                const header = document.querySelector('header');
                const headerHeight = header ? header.offsetHeight : 64;
                const isSticky = window.getComputedStyle(this.$el).position === 'sticky';
                const offset = headerHeight + (isSticky ? this.$el.offsetHeight : 0) + 8;

                document.documentElement.style.setProperty('--post-header-h', headerHeight + 'px');
                document.documentElement.style.setProperty('--post-nav-offset', offset + 'px');
            },
            go(id) {
                const el = document.getElementById(id);
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                this.active = id;
            },
        };
    }
</script>
@endpush

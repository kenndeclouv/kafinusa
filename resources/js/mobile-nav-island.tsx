import React, { useEffect, useState } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import { LiquidGlassTabBar, type LiquidGlassTab } from '@/components/lightswind/liquid-glass-tab-bar';

interface NavItemConfig {
    value: string;
    kind: 'link' | 'button';
    label: string;
    icon: string;
    href?: string;
    open?: string;
    close?: string;
}

interface NavPayload {
    active: string;
    items: NavItemConfig[];
}

function NavIcon({ name }: { name: string }) {
    switch (name) {
        case 'home':
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M11.47 3.841a.75.75 0 0 1 1.06 0l8.69 8.69a.75.75 0 1 0 1.06-1.061l-8.689-8.69a2.25 2.25 0 0 0-3.182 0l-8.69 8.69a.75.75 0 1 0 1.061 1.06l8.69-8.689Z" />
                    <path d="m12 5.432 8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 0 1-.75-.75v-4.5a.75.75 0 0 0-.75-.75h-3a.75.75 0 0 0-.75.75V21a.75.75 0 0 1-.75.75H5.625a1.875 1.875 0 0 1-1.875-1.875v-6.198a2.29 2.29 0 0 0 .091-.086L12 5.432Z" />
                </svg>
            );
        case 'book-open':
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M11.25 4.533A9.707 9.707 0 0 0 6 3a9.735 9.735 0 0 0-3.25.555.75.75 0 0 0-.5.707v14.25a.75.75 0 0 0 1 .707A8.237 8.237 0 0 1 6 18.75c1.995 0 3.823.707 5.25 1.886V4.533ZM12.75 20.636A8.214 8.214 0 0 1 18 18.75c.966 0 1.89.166 2.75.47a.75.75 0 0 0 1-.708V4.262a.75.75 0 0 0-.5-.707A9.735 9.735 0 0 0 18 3a9.707 9.707 0 0 0-5.25 1.533v16.103Z" />
                </svg>
            );
        case 'clipboard-document-list':
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fillRule="evenodd" d="M7.502 6h7.128A3.375 3.375 0 0 1 18 9.375v9.375a3 3 0 0 0 3-3V6.108c0-1.505-1.125-2.811-2.664-2.94a48.972 48.972 0 0 0-.673-.05A3 3 0 0 0 15 1.5h-1.5a3 3 0 0 0-2.663 1.618c-.225.015-.45.032-.673.05C8.662 3.295 7.554 4.542 7.502 6ZM13.5 3A1.5 1.5 0 0 0 12 4.5h4.5A1.5 1.5 0 0 0 15 3h-1.5Z" clipRule="evenodd" />
                    <path fillRule="evenodd" d="M3 9.375C3 8.339 3.84 7.5 4.875 7.5h9.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-9.75A1.875 1.875 0 0 1 3 20.625V9.375ZM6 12a.75.75 0 0 1 .75-.75h.008a.75.75 0 0 1 .75.75v.008a.75.75 0 0 1-.75.75H6.75a.75.75 0 0 1-.75-.75V12Zm2.25 0a.75.75 0 0 1 .75-.75h3.75a.75.75 0 0 1 0 1.5H9a.75.75 0 0 1-.75-.75ZM6 15a.75.75 0 0 1 .75-.75h.008a.75.75 0 0 1 .75.75v.008a.75.75 0 0 1-.75.75H6.75a.75.75 0 0 1-.75-.75V15Zm2.25 0a.75.75 0 0 1 .75-.75h3.75a.75.75 0 0 1 0 1.5H9a.75.75 0 0 1-.75-.75ZM6 18a.75.75 0 0 1 .75-.75h.008a.75.75 0 0 1 .75.75v.008a.75.75 0 0 1-.75.75H6.75a.75.75 0 0 1-.75-.75V18Zm2.25 0a.75.75 0 0 1 .75-.75h3.75a.75.75 0 0 1 0 1.5H9a.75.75 0 0 1-.75-.75Z" clipRule="evenodd" />
                </svg>
            );
        case 'circle-stack':
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M21 6.375c0 2.692-4.03 4.875-9 4.875S3 9.067 3 6.375 7.03 1.5 12 1.5s9 2.183 9 4.875Z" />
                    <path d="M12 12.75c2.685 0 5.19-.586 7.078-1.609a8.283 8.283 0 0 0 1.897-1.384c.016.121.025.244.025.368C21 12.817 16.97 15 12 15s-9-2.183-9-4.875c0-.124.009-.247.025-.368a8.285 8.285 0 0 0 1.897 1.384C6.809 12.164 9.315 12.75 12 12.75Z" />
                    <path d="M12 16.5c2.685 0 5.19-.586 7.078-1.609a8.282 8.282 0 0 0 1.897-1.384c.016.121.025.244.025.368 0 2.692-4.03 4.875-9 4.875s-9-2.183-9-4.875c0-.124.009-.247.025-.368a8.284 8.284 0 0 0 1.897 1.384C6.809 15.914 9.315 16.5 12 16.5Z" />
                    <path d="M12 20.25c2.685 0 5.19-.586 7.078-1.609a8.282 8.282 0 0 0 1.897-1.384c.016.121.025.244.025.368 0 2.692-4.03 4.875-9 4.875s-9-2.183-9-4.875c0-.124.009-.247.025-.368a8.284 8.284 0 0 0 1.897 1.384C6.809 19.664 9.315 20.25 12 20.25Z" />
                </svg>
            );
        default:
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fillRule="evenodd" d="M4.5 12a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Zm6 0a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Zm6 0a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Z" clipRule="evenodd" />
                </svg>
            );
    }
}

function readPayload(): NavPayload | null {
    const stateEl = document.getElementById('mobile-nav-state');
    if (!stateEl) return null;
    try {
        return JSON.parse(stateEl.dataset.navProps || 'null');
    } catch {
        return null;
    }
}

function MobileLiquidGlassNav({ initial }: { initial: NavPayload }) {
    const [payload, setPayload] = useState<NavPayload>(initial);
    const [active, setActive] = useState<string>(initial.active);

    useEffect(() => {
        const sync = () => {
            const next = readPayload();
            if (!next) return;
            setPayload(next);
            setActive(next.active);
        };
        document.addEventListener('livewire:navigated', sync);
        return () => document.removeEventListener('livewire:navigated', sync);
    }, []);

    const tabs: LiquidGlassTab[] = payload.items.map((item) => ({
        value: item.value,
        label: item.label,
        icon: <NavIcon name={item.icon} />,
    }));

    const handleChange = (val: string) => {
        const item = payload.items.find((i) => i.value === val);
        if (!item) return;

        if (item.kind === 'button') {
            if (item.open) window.dispatchEvent(new CustomEvent(item.open));
            if (item.close) window.dispatchEvent(new CustomEvent(item.close));
            return;
        }

        if (item.href) {
            setActive(val);
            const lw = (window as unknown as { Livewire?: { navigate?: (url: string) => void } }).Livewire;
            if (lw?.navigate) {
                lw.navigate(item.href);
            } else {
                window.location.href = item.href;
            }
        }
    };

    const handleSearchOpen = (open: boolean) => {
        if (open) {
            window.dispatchEvent(new CustomEvent('open-command-menu'));
        }
    };

    return (
        <LiquidGlassTabBar
            tabs={tabs}
            value={active}
            onChange={handleChange}
            variant="emerald"
            searchable
            searchOpen={false}
            onSearchOpenChange={handleSearchOpen}
            tint={0.5}
            specular
        />
    );
}

let mountedRoot: Root | null = null;
let mountedEl: HTMLElement | null = null;

function unmountMobileNav() {
    if (mountedRoot) {
        mountedRoot.unmount();
        mountedRoot = null;
        mountedEl = null;
    }
}

function mountMobileNav() {
    const isMobile = window.matchMedia('(max-width: 1023px)').matches;
    const el = document.getElementById('liquid-glass-mobile-nav-root');

    if (!isMobile || !el) {
        unmountMobileNav();
        return;
    }

    if (mountedEl === el && mountedRoot) return;

    const payload = readPayload();
    if (!payload || !payload.items?.length) return;

    unmountMobileNav();
    mountedEl = el;
    mountedRoot = createRoot(el);
    mountedRoot.render(<MobileLiquidGlassNav initial={payload} />);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountMobileNav);
} else {
    mountMobileNav();
}
document.addEventListener('livewire:navigating', unmountMobileNav);
document.addEventListener('livewire:navigated', () => {
    requestAnimationFrame(() => mountMobileNav());
});
window.matchMedia('(max-width: 1023px)').addEventListener('change', mountMobileNav);

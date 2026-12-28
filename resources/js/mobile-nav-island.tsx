import React, { useEffect, useRef, useState } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import {
    AnimatePresence,
    motion,
    useMotionValue,
    useSpring,
    useTransform,
    useVelocity,
    animate,
} from 'framer-motion';

interface NavItemConfig {
    value: string;
    kind: 'link' | 'button';
    label: string;
    icon: string;
    href?: string;
    open?: string;
    close?: string;
}

interface MenuItemConfig {
    label: string;
    icon: string;
    href?: string;
    event?: string;
    action?: 'logout';
    destructive?: boolean;
}

interface MenuGroupConfig {
    heading: string;
    items: MenuItemConfig[];
}

interface NavPayload {
    active: string;
    logoutUrl: string;
    csrfToken: string;
    items: NavItemConfig[];
    databaseGroups: MenuGroupConfig[];
    moreGroups: MenuGroupConfig[];
}

// iOS 26 fluid spring physics (underdamped organic glide + elastic lens pop)
const SPRING_GLIDE = { type: 'spring' as const, stiffness: 360, damping: 27, mass: 0.85 };
const SPRING_SWELL = { type: 'spring' as const, stiffness: 420, damping: 23, mass: 0.72 };
const SPRING_MENU_OPEN = { type: 'spring' as const, stiffness: 370, damping: 27, mass: 0.85 };

function buildLiquidLensMapUri(w: number, h: number): string {
    const pad = Math.max(4, Math.round(Math.min(w, h) * 0.08));
    const innerW = Math.max(10, w - pad * 2);
    const innerH = Math.max(10, h - pad * 2);
    const rx = Math.round(innerH / 2);
    const innerBlur = Math.max(3, Math.round(Math.min(w, h) * 0.08));

    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}"><defs><linearGradient id="Y" x1="0" x2="0" y1="4%" y2="96%"><stop offset="0%" stop-color="#0F0"/><stop offset="100%" stop-color="#000"/></linearGradient><linearGradient id="X" x1="3%" x2="97%" y1="0" y2="0"><stop offset="0%" stop-color="#F00"/><stop offset="100%" stop-color="#000"/></linearGradient></defs><rect width="${w}" height="${h}" fill="#808080"/><g filter="blur(1.5px)"><rect width="${w}" height="${h}" fill="#000080"/><rect width="${w}" height="${h}" fill="url(#Y)" style="mix-blend-mode:screen"/><rect width="${w}" height="${h}" fill="url(#X)" style="mix-blend-mode:screen"/><rect x="${pad}" y="${pad}" width="${innerW}" height="${innerH}" rx="${rx}" ry="${rx}" fill="#808080" filter="blur(${innerBlur}px)"/></g></svg>`;

    return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`;
}

function MenuIcon({ name, className = 'w-[19px] h-[19px]' }: { name: string; className?: string }) {
    const props = {
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        strokeWidth: 1.8,
        strokeLinecap: 'round' as const,
        strokeLinejoin: 'round' as const,
        className,
        'aria-hidden': true,
    };

    switch (name) {
        case 'building-storefront':
            return <svg {...props}><path d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z" /></svg>;
        case 'chart-bar':
            return <svg {...props}><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>;
        case 'user-group':
            return <svg {...props}><path d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>;
        case 'users':
            return <svg {...props}><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>;
        case 'building-office':
            return <svg {...props}><path d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>;
        case 'identification':
            return <svg {...props}><path d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" /></svg>;
        case 'calendar-days':
            return <svg {...props}><path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>;
        case 'cube':
            return <svg {...props}><path d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" /></svg>;
        case 'tag':
            return <svg {...props}><path d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" /><path d="M6 6h.008v.008H6V6Z" /></svg>;
        case 'finger-print':
            return <svg {...props}><path d="M7.864 4.243A7.5 7.5 0 0 1 19.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 0 0 4.5 10.5a7.464 7.464 0 0 1-1.15 3.993m1.989 3.559A11.209 11.209 0 0 0 8.25 10.5a3.75 3.75 0 1 1 7.5 0c0 .527-.021 1.049-.064 1.565M12 10.5a14.94 14.94 0 0 1-3.6 9.75m6.633-4.596a18.666 18.666 0 0 1-2.485 5.33" /></svg>;
        case 'clock':
            return <svg {...props}><path d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>;
        case 'clipboard-document-list':
            return <svg {...props}><path d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" /></svg>;
        case 'clipboard-document-check':
            return <svg {...props}><path d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0 1 18 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375m-8.25-3 1.5 1.5 3-3.75" /></svg>;
        case 'shopping-cart':
            return <svg {...props}><path d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" /></svg>;
        case 'wrench-screwdriver':
            return <svg {...props}><path d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" /></svg>;
        case 'truck':
            return <svg {...props}><path d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" /></svg>;
        case 'fire':
            return <svg {...props}><path d="M15.362 5.214A8.252 8.252 0 0 1 12 21 8.25 8.25 0 0 1 6.038 7.047 8.287 8.287 0 0 0 9 9.601a8.983 8.983 0 0 1 3.361-6.867 8.21 8.21 0 0 0 3 2.48Z" /><path d="M12 18a3.75 3.75 0 0 0 .495-7.468 5.99 5.99 0 0 0-1.925 3.547 5.975 5.975 0 0 1-2.133-1.001A3.75 3.75 0 0 0 12 18Z" /></svg>;
        case 'scale':
            return <svg {...props}><path d="M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0 0 12 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52 2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 0 1-2.031.352 5.988 5.988 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.971Zm-16.5.52c.99-.203 1.99-.377 3-.52m0 0 2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.989 0 0 1-2.031.352 5.989 5.989 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L5.25 4.971Z" /></svg>;
        case 'document-text':
            return <svg {...props}><path d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>;
        case 'key':
            return <svg {...props}><path d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" /></svg>;
        case 'paper-airplane':
            return <svg {...props}><path d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" /></svg>;
        case 'archive-box':
            return <svg {...props}><path d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" /></svg>;
        case 'cpu-chip':
            return <svg {...props}><path d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 0 0 2.25-2.25V6.75a2.25 2.25 0 0 0-2.25-2.25H6.75A2.25 2.25 0 0 0 4.5 6.75v10.5a2.25 2.25 0 0 0 2.25 2.25Zm.75-12h9v9h-9v-9Z" /></svg>;
        case 'arrow-path-rounded-square':
            return <svg {...props}><path d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 0 0-3.7-3.7 48.678 48.678 0 0 0-7.324 0 4.006 4.006 0 0 0-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 0 0 3.7 3.7 48.656 48.656 0 0 0 7.324 0 4.006 4.006 0 0 0 3.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3-3 3" /></svg>;
        case 'arrows-right-left':
            return <svg {...props}><path d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>;
        case 'cog':
            return <svg {...props}><path d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" /><path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>;
        case 'logout':
            return <svg {...props}><path d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" /></svg>;
        default:
            return <svg {...props}><circle cx="12" cy="12" r="4" /></svg>;
    }
}

function NavIcon({ name }: { name: string }) {
    switch (name) {
        case 'home':
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" className="w-[24px] h-[24px]" aria-hidden="true">
                    <path d="M11.47 3.841a.75.75 0 0 1 1.06 0l8.69 8.69a.75.75 0 1 0 1.06-1.061l-8.689-8.69a2.25 2.25 0 0 0-3.182 0l-8.69 8.69a.75.75 0 1 0 1.061 1.06l8.69-8.689Z" />
                    <path d="m12 5.432 8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 0 1-.75-.75v-4.5a.75.75 0 0 0-.75-.75h-3a.75.75 0 0 0-.75.75V21a.75.75 0 0 1-.75.75H5.625a1.875 1.875 0 0 1-1.875-1.875v-6.198a2.29 2.29 0 0 0 .091-.086L12 5.432Z" />
                </svg>
            );
        case 'book-open':
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" className="w-[24px] h-[24px]" aria-hidden="true">
                    <path d="M11.25 4.533A9.707 9.707 0 0 0 6 3a9.735 9.735 0 0 0-3.25.555.75.75 0 0 0-.5.707v14.25a.75.75 0 0 0 1 .707A8.237 8.237 0 0 1 6 18.75c1.995 0 3.823.707 5.25 1.886V4.533ZM12.75 20.636A8.214 8.214 0 0 1 18 18.75c.966 0 1.89.166 2.75.47a.75.75 0 0 0 1-.708V4.262a.75.75 0 0 0-.5-.707A9.735 9.735 0 0 0 18 3a9.707 9.707 0 0 0-5.25 1.533v16.103Z" />
                </svg>
            );
        case 'clipboard-document-list':
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" className="w-[24px] h-[24px]" aria-hidden="true">
                    <path fillRule="evenodd" d="M7.502 6h7.128A3.375 3.375 0 0 1 18 9.375v9.375a3 3 0 0 0 3-3V6.108c0-1.505-1.125-2.811-2.664-2.94a48.972 48.972 0 0 0-.673-.05A3 3 0 0 0 15 1.5h-1.5a3 3 0 0 0-2.663 1.618c-.225.015-.45.032-.673.05C8.662 3.295 7.554 4.542 7.502 6ZM13.5 3A1.5 1.5 0 0 0 12 4.5h4.5A1.5 1.5 0 0 0 15 3h-1.5Z" clipRule="evenodd" />
                    <path fillRule="evenodd" d="M3 9.375C3 8.339 3.84 7.5 4.875 7.5h9.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-9.75A1.875 1.875 0 0 1 3 20.625V9.375ZM6 12a.75.75 0 0 1 .75-.75h.008a.75.75 0 0 1 .75.75v.008a.75.75 0 0 1-.75.75H6.75a.75.75 0 0 1-.75-.75V12Zm2.25 0a.75.75 0 0 1 .75-.75h3.75a.75.75 0 0 1 0 1.5H9a.75.75 0 0 1-.75-.75ZM6 15a.75.75 0 0 1 .75-.75h.008a.75.75 0 0 1 .75.75v.008a.75.75 0 0 1-.75.75H6.75a.75.75 0 0 1-.75-.75V15Zm2.25 0a.75.75 0 0 1 .75-.75h3.75a.75.75 0 0 1 0 1.5H9a.75.75 0 0 1-.75-.75ZM6 18a.75.75 0 0 1 .75-.75h.008a.75.75 0 0 1 .75.75v.008a.75.75 0 0 1-.75.75H6.75a.75.75 0 0 1-.75-.75V18Zm2.25 0a.75.75 0 0 1 .75-.75h3.75a.75.75 0 0 1 0 1.5H9a.75.75 0 0 1-.75-.75Z" clipRule="evenodd" />
                </svg>
            );
        case 'circle-stack':
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" className="w-[24px] h-[24px]" aria-hidden="true">
                    <path d="M21 6.375c0 2.692-4.03 4.875-9 4.875S3 9.067 3 6.375 7.03 1.5 12 1.5s9 2.183 9 4.875Z" />
                    <path d="M12 12.75c2.685 0 5.19-.586 7.078-1.609a8.283 8.283 0 0 0 1.897-1.384c.016.121.025.244.025.368C21 12.817 16.97 15 12 15s-9-2.183-9-4.875c0-.124.009-.247.025-.368a8.285 8.285 0 0 0 1.897 1.384C6.809 12.164 9.315 12.75 12 12.75Z" />
                    <path d="M12 16.5c2.685 0 5.19-.586 7.078-1.609a8.282 8.282 0 0 0 1.897-1.384c.016.121.025.244.025.368 0 2.692-4.03 4.875-9 4.875s-9-2.183-9-4.875c0-.124.009-.247.025-.368a8.284 8.284 0 0 0 1.897 1.384C6.809 15.914 9.315 16.5 12 16.5Z" />
                    <path d="M12 20.25c2.685 0 5.19-.586 7.078-1.609a8.282 8.282 0 0 0 1.897-1.384c.016.121.025.244.025.368 0 2.692-4.03 4.875-9 4.875s-9-2.183-9-4.875c0-.124.009-.247.025-.368a8.284 8.284 0 0 0 1.897 1.384C6.809 19.664 9.315 20.25 12 20.25Z" />
                </svg>
            );
        default:
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" className="w-[24px] h-[24px]" aria-hidden="true">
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

function navigateTo(url: string) {
    if (url === window.location.href) {
        return;
    }
    window.dispatchEvent(new CustomEvent('app:loading-start'));
    const lw = (window as unknown as { Livewire?: { navigate?: (url: string) => void } }).Livewire;
    if (lw?.navigate) {
        lw.navigate(url);
    } else {
        window.location.href = url;
    }
}

function submitLogout(logoutUrl: string, csrfToken: string) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = logoutUrl;
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = '_token';
    input.value = csrfToken;
    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
}

function UpwardSheetMenu({
    groups,
    logoutUrl,
    csrfToken,
    onClose,
}: {
    groups: MenuGroupConfig[];
    logoutUrl: string;
    csrfToken: string;
    onClose: () => void;
}) {
    return (
        <motion.div
            initial={{ scale: 0.05, y: 26, opacity: 1 }}
            animate={{
                scale: 1,
                y: 0,
                opacity: 1,
                transition: {
                    scale: SPRING_MENU_OPEN,
                    y: SPRING_MENU_OPEN,
                    opacity: { duration: 0.05 },
                },
            }}
            exit={{
                scale: 0.04,
                y: 26,
                opacity: 0,
                transition: {
                    scale: { duration: 0.25, ease: [0.32, 0.72, 0, 1] },
                    y: { duration: 0.25, ease: [0.32, 0.72, 0, 1] },
                    opacity: { duration: 0.05, delay: 0.2, ease: 'easeIn' },
                },
            }}
            style={{
                transformOrigin: '50% 100%',
                willChange: 'transform, opacity',
            }}
            className="pointer-events-auto w-[min(340px,calc(100vw-24px))] overflow-hidden rounded-[28px] bg-white/90 dark:bg-zinc-900/90 backdrop-blur-2xl border border-black/[0.08] dark:border-white/[0.12] shadow-[0_20px_56px_rgba(0,0,0,0.2)] dark:shadow-[0_20px_56px_rgba(0,0,0,0.68)] select-none"
        >
            <div className="max-h-[68dvh] overflow-y-auto overscroll-contain p-2">
                {groups.map((group, gIdx) => (
                    <div key={group.heading}>
                        {gIdx > 0 && <div className="my-1.5 mx-3 h-px bg-black/[0.08] dark:bg-white/[0.08]" />}
                        <div className="px-3.5 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                            {group.heading}
                        </div>
                        <div className="flex flex-col gap-0.5">
                            {group.items.map((item) => (
                                <motion.button
                                    key={`${group.heading}-${item.label}`}
                                    type="button"
                                    whileTap={{ scale: 0.96 }}
                                    transition={{ type: 'spring', stiffness: 520, damping: 26 }}
                                    onClick={() => {
                                        onClose();
                                        if (item.action === 'logout') {
                                            submitLogout(logoutUrl, csrfToken);
                                        } else if (item.event) {
                                            window.dispatchEvent(new CustomEvent(item.event));
                                        } else if (item.href) {
                                            navigateTo(item.href);
                                        }
                                    }}
                                    className={`w-full flex items-center gap-3.5 px-3.5 py-2.5 rounded-2xl text-left text-[15px] font-medium cursor-pointer ${
                                        item.destructive
                                            ? 'text-rose-600 dark:text-rose-400 active:bg-rose-500/10'
                                            : 'text-zinc-900 dark:text-white active:bg-black/[0.06] dark:active:bg-white/[0.08]'
                                    }`}
                                >
                                    <span className={item.destructive ? 'text-rose-500 dark:text-rose-400 shrink-0' : 'text-zinc-600 dark:text-zinc-300 shrink-0'}>
                                        <MenuIcon name={item.icon} />
                                    </span>
                                    <span className="truncate flex-1">{item.label}</span>
                                </motion.button>
                            ))}
                        </div>
                    </div>
                ))}
            </div>
        </motion.div>
    );
}

function MobileLiquidGlassNav({ initial }: { initial: NavPayload }) {
    const [payload, setPayload] = useState<NavPayload>(initial);
    const [active, setActive] = useState<string>(initial.active);
    const [openMenu, setOpenMenu] = useState<'database' | 'more' | null>(null);
    const [pressed, setPressed] = useState(false);
    const [dragIndex, setDragIndex] = useState<number | null>(null);

    const trackRef = useRef<HTMLDivElement>(null);
    const dragState = useRef<{
        armed: boolean;
        moved: boolean;
        startX: number;
        tabWidth: number;
    }>({ armed: false, moved: false, startX: 0, tabWidth: 78 });

    const lensX = useMotionValue(0);
    const barNudgeX = useMotionValue(0);
    const lensVelocity = useVelocity(lensX);
    const rawVelocityStretch = useTransform(lensVelocity, [-1400, 0, 1400], [0.14, 0, 0.14]);
    const velocityStretch = useSpring(rawVelocityStretch, { stiffness: 320, damping: 24, mass: 0.6 });
    const jellyScaleX = useTransform(velocityStretch, (s) => 1 + s);
    const jellyScaleY = useTransform(velocityStretch, (s) => 1 - s * 0.4);
    const count = Math.max(1, payload.items.length);

    const displayValue = openMenu ?? active;
    const displayIndex = Math.max(0, payload.items.findIndex((i) => i.value === displayValue));
    const litIndex = dragIndex !== null ? dragIndex : displayIndex;

    const getTabWidth = () => {
        const track = trackRef.current;
        if (!track) return 78;
        return Math.max(60, (track.clientWidth - 8) / count);
    };

    // Sinkronkan posisi kapsul ke tab aktif dengan animasi pegas mulus
    useEffect(() => {
        if (dragIndex !== null) return;
        const w = getTabWidth();
        const controls = animate(lensX, displayIndex * w, SPRING_GLIDE);
        return () => controls.stop();
    }, [displayIndex, count, dragIndex]);

    // Update posisi saat ukuran layar berubah
    useEffect(() => {
        const onResize = () => {
            if (dragIndex !== null) return;
            lensX.set(displayIndex * getTabWidth());
        };
        window.addEventListener('resize', onResize);
        return () => window.removeEventListener('resize', onResize);
    }, [displayIndex, count, dragIndex]);

    // Sync state saat wire:navigate selesai (tanpa unmount!)
    useEffect(() => {
        const sync = () => {
            const next = readPayload();
            if (!next) return;
            setPayload(next);
            setActive(next.active);
            setOpenMenu(null);
        };
        const onEsc = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setOpenMenu(null);
        };
        document.addEventListener('livewire:navigated', sync);
        window.addEventListener('keydown', onEsc);
        return () => {
            document.removeEventListener('livewire:navigated', sync);
            window.removeEventListener('keydown', onEsc);
        };
    }, []);

    const activateTab = (item: NavItemConfig) => {
        if (item.value === 'database') {
            setOpenMenu((prev) => (prev === 'database' ? null : 'database'));
            return;
        }
        if (item.value === 'more') {
            setOpenMenu((prev) => (prev === 'more' ? null : 'more'));
            return;
        }
        setOpenMenu(null);
        if (item.href) {
            setActive(item.value);
            navigateTo(item.href);
        }
    };

    const onPointerDown = (e: React.PointerEvent<HTMLDivElement>) => {
        if (e.pointerType === 'mouse' && e.button !== 0) return;
        const track = trackRef.current;
        if (!track) return;
        const w = getTabWidth();
        dragState.current = {
            armed: true,
            moved: false,
            startX: e.clientX,
            tabWidth: w,
        };
        setPressed(true);
        try {
            track.setPointerCapture(e.pointerId);
        } catch {}
    };

    const onPointerMove = (e: React.PointerEvent<HTMLDivElement>) => {
        const st = dragState.current;
        if (!st.armed) return;
        const track = trackRef.current;
        if (!track) return;

        if (!st.moved && Math.abs(e.clientX - st.startX) > 6) {
            st.moved = true;
        }
        if (st.moved) {
            const rect = track.getBoundingClientRect();
            const max = (count - 1) * st.tabWidth;
            const rawX = e.clientX - rect.left - 4 - st.tabWidth / 2;
            // Tight iOS rubber-band cap: lens max ±5px, whole bar gently nudges ±4px
            let pos = rawX;
            let nudge = 0;
            if (rawX < 0) {
                pos = Math.tanh(rawX / 40) * 5;
                nudge = Math.tanh(rawX / 70) * 4;
            } else if (rawX > max) {
                const excess = rawX - max;
                pos = max + Math.tanh(excess / 40) * 5;
                nudge = Math.tanh(excess / 70) * 4;
            }
            lensX.set(pos);
            barNudgeX.set(nudge);
            const clamped = Math.max(0, Math.min(max, rawX));
            const hovered = Math.max(0, Math.min(count - 1, Math.round(clamped / st.tabWidth)));
            setDragIndex(hovered);
        }
    };

    const finishPointer = (e: React.PointerEvent<HTMLDivElement>, cancelled = false) => {
        const st = dragState.current;
        if (!st.armed) return;
        const wasMoved = st.moved;
        st.armed = false;
        st.moved = false;
        setPressed(false);
        animate(barNudgeX, 0, SPRING_SWELL);

        const track = trackRef.current;
        if (track) {
            try {
                track.releasePointerCapture(e.pointerId);
            } catch {}
        }

        if (cancelled) {
            setDragIndex(null);
            animate(lensX, displayIndex * st.tabWidth, SPRING_GLIDE);
            return;
        }

        if (wasMoved && dragIndex !== null) {
            const targetItem = payload.items[dragIndex];
            const targetIdx = dragIndex;
            setDragIndex(null);
            animate(lensX, targetIdx * st.tabWidth, SPRING_GLIDE);
            if (targetItem) {
                activateTab(targetItem);
            }
            return;
        }

        // Normal tap
        setDragIndex(null);
        if (track) {
            const rect = track.getBoundingClientRect();
            const idx = Math.max(0, Math.min(count - 1, Math.floor((e.clientX - rect.left - 4) / st.tabWidth)));
            const targetItem = payload.items[idx];
            if (targetItem) {
                activateTab(targetItem);
            }
        }
    };

    const activeGroups = openMenu === 'database' ? payload.databaseGroups : openMenu === 'more' ? payload.moreGroups : [];
    const lensW = Math.round(trackRef.current ? getTabWidth() : 84);
    const lensH = 54;
    const lensMapUri = buildLiquidLensMapUri(lensW, lensH);

    return (
        <>
            {/* Chromatic Liquid Glass SVG Displacement Filter (R/G/B dispersion + clear center) */}
            <svg width="0" height="0" style={{ position: 'absolute' }} aria-hidden="true">
                <filter id="lg-filter" x="0" y="0" width="100%" height="100%" colorInterpolationFilters="sRGB">
                    <feImage x="0" y="0" width={lensW} height={lensH} href={lensMapUri} result="displacementMap" />
                    <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="34" xChannelSelector="R" yChannelSelector="G" />
                    <feColorMatrix type="matrix" result="displacedR" values="1 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1 0" />
                    <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="32" xChannelSelector="R" yChannelSelector="G" />
                    <feColorMatrix type="matrix" result="displacedG" values="0 0 0 0 0  0 1 0 0 0  0 0 0 0 0  0 0 0 1 0" />
                    <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="30" xChannelSelector="R" yChannelSelector="G" />
                    <feColorMatrix type="matrix" result="displacedB" values="0 0 0 0 0  0 0 0 0 0  0 0 1 0 0  0 0 0 1 0" />
                    <feBlend in="displacedR" in2="displacedG" mode="screen" result="rg" />
                    <feBlend in="rg" in2="displacedB" mode="screen" />
                </filter>
            </svg>

            {/* Backdrop lembut saat menu terbuka */}
            <AnimatePresence>
                {openMenu && (
                    <motion.div
                        key="nav-backdrop"
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        transition={{ duration: 0.16 }}
                        onClick={() => setOpenMenu(null)}
                        className="fixed inset-0 z-[90] bg-black/15 dark:bg-black/40 pointer-events-auto"
                    />
                )}
            </AnimatePresence>

            {/* Popup Menu ke atas */}
            <div className="relative z-[101] w-full flex flex-col items-center">
                <div className="mb-3 flex justify-center w-full pointer-events-none">
                    <AnimatePresence mode="wait">
                        {openMenu && activeGroups.length > 0 && (
                            <UpwardSheetMenu
                                key={openMenu}
                                groups={activeGroups}
                                logoutUrl={payload.logoutUrl}
                                csrfToken={payload.csrfToken}
                                onClose={() => setOpenMenu(null)}
                            />
                        )}
                    </AnimatePresence>
                </div>

                {/* Floating iOS 26 Frosted Tab Bar (Zero WebGL2, 100% 60/120fps GPU Spring) */}
                <motion.div
                    ref={trackRef}
                    onPointerDown={onPointerDown}
                    onPointerMove={onPointerMove}
                    onPointerUp={(e) => finishPointer(e, false)}
                    onPointerCancel={(e) => finishPointer(e, true)}
                    animate={{
                        scale: pressed ? 1.035 : 1,
                        y: pressed ? -1 : 0,
                    }}
                    transition={SPRING_SWELL}
                    style={{
                        x: barNudgeX,
                        width: `min(${count * 84 + 8}px, calc(100vw - 24px))`,
                        height: 62,
                        touchAction: 'none',
                        WebkitTapHighlightColor: 'transparent',
                        willChange: 'transform',
                    }}
                    className="pointer-events-auto relative flex items-center p-1 rounded-full select-none bg-white/85 dark:bg-zinc-900/85 backdrop-blur-2xl border border-black/[0.08] dark:border-white/[0.12] shadow-[0_8px_30px_rgba(0,0,0,0.12)] dark:shadow-[0_10px_34px_rgba(0,0,0,0.55)]"
                >
                    {/* Active Clear Liquid Glass Lens — bening (tanpa blur), membelokkan cahaya/konten di belakangnya */}
                    <motion.div
                        aria-hidden="true"
                        style={{
                            x: lensX,
                            width: `calc((100% - 8px) / ${count})`,
                            willChange: 'transform',
                        }}
                        className={`pointer-events-none absolute top-1 bottom-1 left-1 ${pressed ? 'z-40' : 'z-10'}`}
                    >
                        <motion.div
                            style={{
                                scaleX: jellyScaleX,
                                scaleY: jellyScaleY,
                                willChange: 'transform',
                            }}
                            className="w-full h-full"
                        >
                            <motion.div
                                animate={{
                                    scaleX: pressed ? 1.16 : 1,
                                    scaleY: pressed ? 1.32 : 1,
                                }}
                                transition={SPRING_SWELL}
                                style={
                                    pressed
                                        ? {
                                              willChange: 'transform',
                                              background: 'rgba(255, 255, 255, 0)',
                                              backdropFilter: 'blur(0.5px) url(#lg-filter) blur(1px) saturate(1.5) brightness(1.1)',
                                              WebkitBackdropFilter: 'blur(8px) saturate(1.8) brightness(1.15) contrast(1.05)',
                                              boxShadow:
                                                  'inset 0 0 0 1px rgba(255, 255, 255, 0.15), inset 1.5px 1.5px 0 rgba(255, 255, 255, 0.5), inset 0 0 12px rgba(255, 255, 255, 0.2), 0 8px 32px rgba(0, 0, 0, 0.2)',
                                          }
                                        : { willChange: 'transform' }
                                }
                                className={`w-full h-full rounded-full ${
                                    pressed
                                        ? ''
                                        : 'bg-black/[0.065] dark:bg-white/[0.11] ring-1 ring-inset ring-white/55 dark:ring-white/15'
                                }`}
                            />
                        </motion.div>
                    </motion.div>

                    {/* Tab Items — ikon & label tetap stabil, yang membesar hanya bar + kapsul aktif */}
                    {payload.items.map((item, i) => {
                        const isLit = litIndex === i;
                        return (
                            <div
                                key={item.value}
                                role="tab"
                                aria-selected={isLit}
                                className={`relative z-20 flex-1 h-full flex flex-col items-center justify-center gap-0.5 rounded-full cursor-pointer ${
                                    isLit
                                        ? 'text-emerald-600 dark:text-emerald-400'
                                        : 'text-zinc-600 dark:text-zinc-300'
                                }`}
                            >
                                <span className="flex items-center justify-center">
                                    <NavIcon name={item.icon} />
                                </span>
                                <span className="text-[10px] font-semibold leading-tight tracking-[0.01em]">
                                    {item.label}
                                </span>
                            </div>
                        );
                    })}
                </motion.div>
            </div>
        </>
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
document.addEventListener('livewire:navigated', mountMobileNav);
window.matchMedia('(max-width: 1023px)').addEventListener('change', mountMobileNav);

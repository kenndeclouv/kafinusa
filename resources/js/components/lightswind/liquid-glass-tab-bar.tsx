"use client";

import React, { useEffect, useLayoutEffect, useRef, useState } from "react";
import { animate, motion, useMotionValue, useReducedMotion } from "framer-motion";
import { cn } from "@/lib/utils";
import {
  GlassButton,
  GlassSegments,
  GLASS_FILL,
  LIQUID_GLASS_INKS,
  LiquidGlassProvider,
  LiquidGlassSurface,
  glassText,
  useGlassMaterial,
  useLiquidGlassAppearance,
  type LiquidGlassMaterial,
} from "./liquid-glass-core";

export interface LiquidGlassTab {
  value: string;
  label: string;
  icon: React.ReactNode;
  /** A count or a short word in a red badge. `true` shows a plain dot. */
  badge?: number | string | true;
  disabled?: boolean;
}

export interface LiquidGlassTabBarProps extends Omit<React.HTMLAttributes<HTMLElement>, "onChange" | "defaultValue"> {
  tabs: LiquidGlassTab[];
  value?: string;
  /** Default: the first tab. */
  defaultValue?: string;
  onChange?: (value: string) => void;
  /** Colour of the chosen tab. "primary" is blue, "glass" keeps the text's own colour. */
  variant?: "primary" | "accent" | "cyan" | "emerald" | "gold" | "danger" | "aurora" | "purple" | "glass";
  /** Names under the icons (default: true). They stay in the page for screen readers. */
  showLabels?: boolean;
  /** Shrinks to the chosen tab's icon, for example while the page scrolls down. */
  minimized?: boolean;
  /** Called when the shrunken bar is pressed. */
  onExpand?: () => void;
  /** Adds a search button that opens into a field beside the bar. */
  searchable?: boolean;
  searchOpen?: boolean;
  onSearchOpenChange?: (open: boolean) => void;
  query?: string;
  onQueryChange?: (query: string) => void;
  searchPlaceholder?: string;
  /** "regular" is frosted, "clear" is almost transparent, "solid" is opaque. */
  material?: LiquidGlassMaterial;
  /** Frost intensity of regular glass, from 0 to 1 (default: 0.5). */
  tint?: number;
  /** Light along the rim that follows the pointer (default: true). */
  specular?: boolean;
}

const HEIGHT = 62;
const GAP = 8;
/** The least the row takes while searching, where there is room. */
const SEARCH_WIDTH = 380;
const SPRING = { type: "spring", stiffness: 420, damping: 42 } as const;

/** Apple's system colours for dark glass. The chosen tab is small, so it gets them at full strength. */
const ON_DARK: Record<string, string> = {
  primary: "0 145 255",
  accent: "109 124 255",
  cyan: "60 211 254",
  emerald: "48 209 88",
  purple: "219 52 242",
  aurora: "255 55 95",
  gold: "255 146 48",
  danger: "255 66 69",
};

const useIsoLayoutEffect = typeof window === "undefined" ? useEffect : useLayoutEffect;

const SearchIcon = () => (
  <svg
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    strokeWidth="2.3"
    strokeLinecap="round"
    aria-hidden="true"
    className="h-6 w-6 shrink-0"
  >
    <circle cx="10.5" cy="10.5" r="6.4" />
    <path d="m15.4 15.4 5 5" />
  </svg>
);

/**
 * A floating tab bar. Press it and the bar swells while the chosen tab lifts into a clear lens you
 * can drag from tab to tab. It can shrink to one icon, and open a search field at its side.
 */
export const LiquidGlassTabBar = React.forwardRef<HTMLElement, LiquidGlassTabBarProps>(
  (
    {
      tabs,
      value,
      defaultValue,
      onChange,
      variant = "primary",
      showLabels = true,
      minimized = false,
      onExpand,
      searchable = false,
      searchOpen,
      onSearchOpenChange,
      query,
      onQueryChange,
      searchPlaceholder = "Search",
      material,
      tint = 0.5,
      specular = true,
      className,
      ...props
    },
    ref,
  ) => {
    const [internal, setInternal] = useState(defaultValue ?? tabs[0]?.value);
    const [internalOpen, setInternalOpen] = useState(false);
    const [internalQuery, setInternalQuery] = useState("");
    /** Width the row may take; null until it is measured. */
    const [room, setRoom] = useState<number | null>(null);
    const still = useReducedMotion();
    const host = useRef<HTMLDivElement>(null);
    const field = useRef<HTMLInputElement>(null);
    const searchBox = useRef<HTMLElement>(null);
    const opener = useRef<HTMLButtonElement>(null);
    const returnFocus = useRef(false);

    const current = value ?? internal;
    const selected = Math.max(
      0,
      tabs.findIndex((tab) => tab.value === current),
    );
    const searching = searchable && (searchOpen ?? internalOpen);
    const small = minimized || searching;
    const text = query ?? internalQuery;
    const look = useGlassMaterial(material);
    const dark = useLiquidGlassAppearance() === "dark" || material === "clear";
    const ink = dark ? ON_DARK[variant] : LIQUID_GLASS_INKS[variant]?.[0];
    const color = ink && `rgb(${ink})`;
    const glass = { material: look.material, tint: look.tint, frost: tint, appearance: look.appearance, specular };

    useIsoLayoutEffect(() => {
      const element = host.current;
      if (!element) return;
      const read = () => setRoom(element.clientWidth);
      read();
      const observer = new ResizeObserver(read);
      observer.observe(element);
      return () => observer.disconnect();
    }, []);

    // The small button, the tabs and the close button stay in the page and take turns being seen:
    // making their glass anew each time would hold up the first frame of the movement.
    const minimizes = searchable || onExpand !== undefined;
    const fade = (shown: boolean, delay: number) => ({
      initial: false as const,
      animate: shown
        ? { opacity: 1, visibility: "visible" as const }
        : { opacity: 0, transitionEnd: { visibility: "hidden" as const } },
      transition: still
        ? { duration: 0 }
        : { duration: shown ? 0.14 : 0.09, delay: shown ? delay : 0, visibility: { duration: 0, delay: 0 } },
    });
    const setSearch = (open: boolean) => {
      returnFocus.current = !open;
      if (searchOpen === undefined) setInternalOpen(open);
      if (!open) setQuery("");
      onSearchOpenChange?.(open);
    };
    const setQuery = (next: string) => {
      if (query === undefined) setInternalQuery(next);
      onQueryChange?.(next);
    };
    useEffect(() => {
      if (searching) {
        // On a touch screen the cursor would bring up the keyboard, over the page and the bar. There
        // the field waits to be tapped, as on an iPhone.
        const touch = window.matchMedia("(pointer: coarse)").matches;
        (touch ? searchBox : field).current?.focus({ preventScroll: true });
      } else if (returnFocus.current) opener.current?.focus({ preventScroll: true });
      returnFocus.current = false;
    }, [searching]);

    /* The row is the tabs, the search glass and its close button. All three widths move on one
       spring and the search glass fills what the others leave, so the gaps never change. */
    const side = searchable ? HEIGHT + GAP : 0;
    const wanted = tabs.length * 86 + 8;
    const full = Math.min(wanted, Math.max(0, (room ?? 0) - side));
    const left = small ? HEIGHT : full;
    const total = searching ? Math.min(room ?? 0, Math.max(full + side, SEARCH_WIDTH)) : left + side;
    const measured = room !== null;
    // On a very small phone the field needs that room, and the button on the left closes it too.
    const closable = searching && (room ?? 0) >= 260;
    const totalWidth = useMotionValue<number | string>(`min(${wanted + side}px, 100%)`);
    const leftWidth = useMotionValue<number | string>(`calc(100% - ${side}px)`);
    const closeWidth = useMotionValue(0);

    const mode = searching ? "search" : minimized ? "small" : "tabs";
    const shownMode = useRef(mode);
    /** While it moves, the tabs and the search glass are cut to the room each has at that moment. */
    const [cut, setCut] = useState(false);
    const clip = cut ? `inset(0 round ${HEIGHT / 2}px)` : "none";
    useIsoLayoutEffect(() => {
      if (!measured) return;
      const close = closable ? HEIGHT + GAP : 0;
      const from = shownMode.current;
      shownMode.current = mode;
      // Only a change of mode moves. A resize, or the first measurement, takes effect at once.
      if (still || from === mode) {
        totalWidth.set(total);
        leftWidth.set(left);
        closeWidth.set(close);
        setCut(false);
        return;
      }
      if ((from === "tabs") !== (mode === "tabs")) setCut(true);
      animate(totalWidth, total, SPRING);
      animate(closeWidth, close, SPRING);
      const last = animate(leftWidth, left, { ...SPRING, onComplete: () => setCut(false) });
      return () => last.stop();
    }, [measured, mode, total, left, closable, still, totalWidth, leftWidth, closeWidth]);

    return (
      <nav
        ref={ref}
        className={cn("flex w-full justify-center text-[10px] font-semibold", glassText(false), className)}
        {...props}
      >
        <LiquidGlassProvider>
          <div ref={host} className="flex w-full justify-center" style={{ height: HEIGHT }}>
            <motion.div className="flex h-full shrink-0" style={{ width: totalWidth }}>
              <motion.div className="relative h-full shrink-0" style={{ width: leftWidth, clipPath: clip }}>
                {(small || minimizes) && (
                  <motion.div className="absolute inset-y-0 left-0" {...fade(small, 0.08)}>
                    <GlassButton
                      {...glass}
                      aria-label={`Show tabs, ${tabs[selected]?.label}`}
                      onClick={() => (searching ? setSearch(false) : onExpand?.())}
                      className={cn("rounded-full p-0", look.className)}
                      style={{ width: HEIGHT, height: HEIGHT }}
                    >
                      {/* Minimized, it is the chosen tab: tinted, on the same patch as in the open bar. While
                          searching it is only the way back, so it is as plain as the search symbol. */}
                      <span
                        aria-hidden="true"
                        className={cn(
                          "absolute inset-1 rounded-full",
                          dark ? "bg-black/[0.34]" : "bg-black/[0.075]",
                          searching && "opacity-0",
                        )}
                      />
                      <span
                        className="relative flex h-[30px] w-[30px] items-center justify-center [&>svg]:h-full [&>svg]:w-full"
                        style={{ color: searching ? undefined : color }}
                      >
                        {tabs[selected]?.icon}
                      </span>
                    </GlassButton>
                  </motion.div>
                )}
                <motion.div
                  // Always at its full width: the tabs keep their places while they are uncovered.
                  className="absolute inset-y-0 left-0"
                  style={{ width: measured ? full : "100%" }}
                  {...fade(!small, 0)}
                >
                  <GlassSegments
                    {...glass}
                    profile="tabBar"
                    role="tablist"
                    selected={selected}
                    onSelectedChange={(index) => {
                      const next = tabs[index]?.value;
                      if (next === undefined) return;
                      if (value === undefined) setInternal(next);
                      onChange?.(next);
                    }}
                    selectionColor={color}
                    className={cn("select-none", look.className)}
                    style={
                      {
                        "--lwg-tab-count": tabs.length,
                        "--lwg-tab-selected-color": color ?? "currentColor",
                        width: "100%",
                        height: HEIGHT,
                      } as React.CSSProperties
                    }
                  >
                    {tabs.map((tab, index) => (
                      <button
                        key={tab.value}
                        type="button"
                        role="tab"
                        aria-selected={index === selected}
                        aria-label={tab.badge && tab.badge !== true ? `${tab.label}, ${tab.badge}` : tab.label}
                        // One stop for Tab; the arrow keys move between tabs.
                        tabIndex={index === selected ? 0 : -1}
                        disabled={tab.disabled}
                        data-lwg-segment=""
                        data-lwg-tab=""
                        data-selected={index === selected ? "" : undefined}
                        className="focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#0088ff]"
                      >
                        <span data-lwg-tab-icon="">{tab.icon}</span>
                        {showLabels && <span data-lwg-tab-label="">{tab.label}</span>}
                      </button>
                    ))}
                  </GlassSegments>
                  {tabs.map(
                    (tab, index) =>
                      tab.badge && (
                        <span
                          key={tab.value}
                          aria-hidden="true"
                          className={cn(
                            "pointer-events-none absolute flex items-center justify-center rounded-full bg-[#ff383c] text-[11px] font-semibold leading-none text-white",
                            tab.badge === true ? "h-2.5 w-2.5" : "h-[18px] min-w-[18px] px-[5px]",
                          )}
                          style={{
                            left: `calc(4px + (100% - 8px) * ${(index + 0.5) / tabs.length} + ${tab.badge === true ? 9 : 6}px)`,
                            top: showLabels ? 5 : 12,
                          }}
                        >
                          {tab.badge === true ? null : tab.badge}
                        </span>
                      ),
                  )}
                </motion.div>
              </motion.div>

              {searchable && (
                // One piece of glass for the button and the field, which only changes its width.
                <motion.div className="h-full min-w-0 flex-1" style={{ marginLeft: GAP, clipPath: clip }}>
                  <LiquidGlassSurface
                    material={material}
                    frost={tint}
                    specular={specular}
                    steady
                    ref={searchBox}
                    tabIndex={searching ? -1 : undefined}
                    role={searching ? "search" : undefined}
                    className={cn(
                      "relative h-full w-full rounded-full outline-none transition-transform duration-200 ease-out motion-reduce:transition-none",
                      !searching && "has-[button:active]:scale-[1.06]",
                      GLASS_FILL,
                      glassText(false),
                    )}
                  >
                    <span className="pointer-events-none absolute inset-y-0 left-[19px] flex items-center">
                      <SearchIcon />
                    </span>
                    <input
                      ref={field}
                      type="search"
                      enterKeyHint="search"
                      aria-label={searchPlaceholder}
                      aria-hidden={searching ? undefined : true}
                      tabIndex={searching ? undefined : -1}
                      placeholder={searchPlaceholder}
                      value={text}
                      onChange={(event) => setQuery(event.target.value)}
                      onKeyDown={(event) => {
                        if (event.key !== "Escape") return;
                        event.preventDefault();
                        setSearch(false);
                      }}
                      className={cn(
                        "absolute inset-y-0 left-0 w-full min-w-0 appearance-none border-0 bg-transparent py-0 text-ellipsis pl-[54px] pr-4 text-[17px] font-normal tracking-[-0.015em] text-inherit !shadow-none !outline-none !ring-0 transition-opacity duration-150 placeholder:text-current placeholder:opacity-60 motion-reduce:transition-none [&::-webkit-search-cancel-button]:hidden",
                        searching ? "opacity-100" : "pointer-events-none opacity-0",
                      )}
                    />
                    {!searching && (
                      <button
                        ref={opener}
                        type="button"
                        aria-label="Search"
                        onClick={() => setSearch(true)}
                        className="absolute inset-0 cursor-pointer rounded-full outline-none focus-visible:ring-2 focus-visible:ring-[#0088ff]"
                      />
                    )}
                  </LiquidGlassSurface>
                </motion.div>
              )}
              <motion.div className="relative h-full shrink-0" style={{ width: closeWidth }}>
                {searchable && (
                  // It waits at the end of the bar while the field makes room for it.
                  <motion.div className="absolute inset-y-0 right-0" {...fade(closable, 0.1)}>
                    <GlassButton
                      {...glass}
                      aria-label="Close search"
                      onClick={() => setSearch(false)}
                      className={cn("rounded-full p-0", look.className)}
                      style={{ width: HEIGHT, height: HEIGHT }}
                    >
                      <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2.3"
                        strokeLinecap="round"
                        aria-hidden="true"
                        className="h-6 w-6"
                      >
                        <path d="m5.5 5.5 13 13m0-13-13 13" />
                      </svg>
                    </GlassButton>
                  </motion.div>
                )}
              </motion.div>
            </motion.div>
          </div>
        </LiquidGlassProvider>
      </nav>
    );
  },
);
LiquidGlassTabBar.displayName = "LiquidGlassTabBar";

export default LiquidGlassTabBar;

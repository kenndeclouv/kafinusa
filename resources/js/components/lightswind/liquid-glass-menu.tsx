"use client";

import React, { createContext, useContext } from "react";
import { cn } from "@/lib/utils";
import {
  GlassContextMenuTrigger,
  GlassMenu,
  GlassMenuActions,
  GlassMenuHeading,
  GlassMenuItem,
  GlassMenuPopup,
  GlassMenuSeparator,
  GlassMenuSubmenu,
  GlassMenuSubmenuPopup,
  GlassMenuSubmenuTrigger,
  GlassMenuTrigger,
  LIQUID_GLASS_COLORS,
  LiquidGlassProvider,
  glassText,
  useGlassMaterial,
  useGlassTint,
  usePopupContainer,
  type GlassMenuItemBaseProps,
  type LiquidGlassMaterial,
} from "./liquid-glass-core";

export interface LiquidGlassMenuProps {
  open?: boolean;
  defaultOpen?: boolean;
  onOpenChange?: (open: boolean) => void;
  /** "regular" is frosted, "clear" is almost transparent, "solid" is opaque. */
  material?: LiquidGlassMaterial;
  /** Frost intensity of regular glass, from 0 to 1 (default: 0.5). */
  tint?: number;
  children?: React.ReactNode;
}

const Look = createContext<{ material?: LiquidGlassMaterial; tint: number; container?: HTMLElement }>({ tint: 0.5 });

/** A menu: a trigger and its content. The button itself grows into the panel. */
export function LiquidGlassMenu({ material, tint = 0.5, ...props }: LiquidGlassMenuProps) {
  const { marker, container } = usePopupContainer();
  return (
    <LiquidGlassProvider>
      {marker}
      <Look.Provider value={{ material, tint, container }}>
        <GlassMenu {...props} />
      </Look.Provider>
    </LiquidGlassProvider>
  );
}

/* âââ Triggers ââââââââââââââââââââââââââââââââââââââââââââââââââââ */
export interface LiquidGlassMenuTriggerProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: "glass" | "primary" | "accent" | "cyan" | "emerald" | "gold" | "danger" | "aurora" | "purple";
  size?: "sm" | "md" | "lg" | "icon";
}

const SIZES = {
  sm: "h-8 px-3.5 text-[13px] gap-1.5",
  md: "h-10 px-5 text-[15px] gap-2",
  lg: "h-[50px] px-7 text-[17px] gap-2",
  icon: "h-11 w-11 p-0 shrink-0",
};

export const LiquidGlassMenuTrigger = React.forwardRef<HTMLButtonElement, LiquidGlassMenuTriggerProps>(
  ({ variant = "glass", size = "md", className, ...props }, ref) => {
    const { material, tint } = useContext(Look);
    const color = LIQUID_GLASS_COLORS[variant];
    const look = useGlassMaterial(material, useGlassTint(variant), true);
    return (
      <GlassMenuTrigger
        ref={ref}
        material={look.material}
        tint={look.tint}
        frost={tint}
        appearance={look.appearance}
        // The panel it grows into keeps the theme's tone, so the button does too.
        adaptive={false}
        className={cn(
          "rounded-full tracking-[-0.01em]",
          color ? "font-semibold" : "font-medium",
          glassText(!!color),
          SIZES[size],
          look.className,
          className
        )}
        {...props}
      />
    );
  }
);
LiquidGlassMenuTrigger.displayName = "LiquidGlassMenuTrigger";

export interface LiquidGlassContextMenuTriggerProps extends React.HTMLAttributes<HTMLDivElement> {
  /** Leave the browser's own menu in place. */
  disabled?: boolean;
  /** A selector for parts that keep their own right-click, such as "a, input". */
  ignore?: string;
}

/** The area a context menu belongs to: right-click it, or press and hold on a touch screen. */
export const LiquidGlassContextMenuTrigger = React.forwardRef<HTMLDivElement, LiquidGlassContextMenuTriggerProps>(
  (props, ref) => <GlassContextMenuTrigger ref={ref} {...props} />
);
LiquidGlassContextMenuTrigger.displayName = "LiquidGlassContextMenuTrigger";

/* âââ Panel âââââââââââââââââââââââââââââââââââââââââââââââââââââââ */
export interface LiquidGlassMenuContentProps extends Omit<React.HTMLAttributes<HTMLDivElement>, "role"> {
  side?: "top" | "bottom" | "left" | "right" | "auto";
  align?: "start" | "center" | "end";
  /** Panel width in pixels (default: 256). */
  width?: number;
  /** Tallest the panel gets before it scrolls, in pixels (default: 532). */
  maxHeight?: number;
}

const usePanel = () => {
  const { material, tint } = useContext(Look);
  const look = useGlassMaterial(material);
  return {
    material: look.material,
    tint: look.tint,
    appearance: look.appearance,
    // A menu lies over the page's text, so it is never very thin.
    frost: 0.25 + 0.75 * tint,
    className: cn("text-zinc-900 dark:text-white", look.className),
  };
};

export const LiquidGlassMenuContent = React.forwardRef<HTMLDivElement, LiquidGlassMenuContentProps>(
  ({ className, ...props }, ref) => {
    const panel = usePanel();
    return <GlassMenuPopup ref={ref} container={useContext(Look).container} {...panel} className={cn(panel.className, className)} {...props} />;
  }
);
LiquidGlassMenuContent.displayName = "LiquidGlassMenuContent";

/* âââ Rows ââââââââââââââââââââââââââââââââââââââââââââââââââââââââ */
export type LiquidGlassMenuItemProps = Omit<GlassMenuItemBaseProps, "role" | "checked">;

export const LiquidGlassMenuItem = React.forwardRef<HTMLDivElement, LiquidGlassMenuItemProps>((props, ref) => (
  <GlassMenuItem ref={ref} {...props} />
));
LiquidGlassMenuItem.displayName = "LiquidGlassMenuItem";

export interface LiquidGlassMenuCheckboxItemProps extends LiquidGlassMenuItemProps {
  checked?: boolean;
  onCheckedChange?: (checked: boolean) => void;
}

/** An item that is on or off, with a check mark while on. */
export const LiquidGlassMenuCheckboxItem = React.forwardRef<HTMLDivElement, LiquidGlassMenuCheckboxItemProps>(
  ({ checked = false, onCheckedChange, onSelect, ...props }, ref) => (
    <GlassMenuItem
      ref={ref}
      role="menuitemcheckbox"
      checked={checked}
      onSelect={(event) => {
        onSelect?.(event);
        onCheckedChange?.(!checked);
      }}
      {...props}
    />
  )
);
LiquidGlassMenuCheckboxItem.displayName = "LiquidGlassMenuCheckboxItem";

const Radio = createContext<{ value?: string; onValueChange?: (value: string) => void }>({});

/** One choice among several. Put `LiquidGlassMenuRadioItem`s in it. */
export function LiquidGlassMenuRadioGroup({
  value,
  onValueChange,
  children,
}: {
  value?: string;
  onValueChange?: (value: string) => void;
  children?: React.ReactNode;
}) {
  return <Radio.Provider value={{ value, onValueChange }}>{children}</Radio.Provider>;
}

export interface LiquidGlassMenuRadioItemProps extends LiquidGlassMenuItemProps {
  value: string;
}

export const LiquidGlassMenuRadioItem = React.forwardRef<HTMLDivElement, LiquidGlassMenuRadioItemProps>(
  ({ value, onSelect, ...props }, ref) => {
    const group = useContext(Radio);
    return (
      <GlassMenuItem
        ref={ref}
        role="menuitemradio"
        checked={group.value === value}
        onSelect={(event) => {
          onSelect?.(event);
          group.onValueChange?.(value);
        }}
        {...props}
      />
    );
  }
);
LiquidGlassMenuRadioItem.displayName = "LiquidGlassMenuRadioItem";

/** A strip of icon buttons, for the few things done most. Put `LiquidGlassMenuItem`s in it. */
export const LiquidGlassMenuActions = GlassMenuActions;
/** A small title over a group of items. */
export const LiquidGlassMenuLabel = GlassMenuHeading;
/** A line between groups of items. */
export const LiquidGlassMenuSeparator = GlassMenuSeparator;

/* âââ Submenu âââââââââââââââââââââââââââââââââââââââââââââââââââââ */
export interface LiquidGlassMenuSubProps extends React.HTMLAttributes<HTMLDivElement> {
  /** "stack" opens over the menu, as on iPhone; "side" opens beside it, as on Mac. */
  presentation?: "stack" | "side";
  onOpenChange?: (open: boolean) => void;
}

/* The engine reads the trigger's icon and label for the way back, so it must be a direct child. */
export const LiquidGlassMenuSub = GlassMenuSubmenu as React.FC<LiquidGlassMenuSubProps>;
export const LiquidGlassMenuSubTrigger = GlassMenuSubmenuTrigger;

export const LiquidGlassMenuSubContent = React.forwardRef<
  HTMLDivElement,
  Omit<LiquidGlassMenuContentProps, "side" | "align"> & { side?: "left" | "right" }
>(({ className, ...props }, ref) => {
  const panel = usePanel();
  return <GlassMenuSubmenuPopup ref={ref} {...panel} className={cn(panel.className, className)} {...props} />;
});
LiquidGlassMenuSubContent.displayName = "LiquidGlassMenuSubContent";

export default LiquidGlassMenu;


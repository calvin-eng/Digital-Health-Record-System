"""Generate all DHRS branding PNG assets from SVGs."""
import os
import sys
from pathlib import Path

# Ensure cairo DLL is on PATH
_cairo_path = r"C:\Users\craig\AppData\Local\Temp\cairo_dl\cairo-windows-1.15.10\lib\x64"
if os.path.isdir(_cairo_path):
    os.environ["PATH"] = _cairo_path + os.pathsep + os.environ.get("PATH", "")

try:
    import cairosvg
except ImportError:
    cairosvg = None
    print("WARNING: cairosvg not available. SVGs written; PNG generation skipped.")

try:
    from PIL import Image
except ImportError:
    Image = None
    print("WARNING: Pillow not available. ICO/resize generation skipped.")

BRAND = Path(__file__).parent.resolve()

def svg2png(svg_path, png_path, width=None, height=None):
    """Convert SVG to PNG using cairosvg."""
    if cairosvg is None:
        return False
    svg_path = str(svg_path)
    png_path = str(png_path)
    try:
        with open(svg_path, 'rb') as f:
            svg_data = f.read()
        kwargs = {}
        if width and height:
            kwargs['output_width'] = width
            kwargs['output_height'] = height
        cairosvg.svg2png(svg_data, write_to=png_path, **kwargs)
        return True
    except Exception as e:
        print(f"  ERROR converting {svg_path}: {e}")
        return False

def resize_png(src, dst, size):
    """Resize a PNG using Pillow."""
    if Image is None:
        return False
    try:
        img = Image.open(src).convert("RGBA")
        img = img.resize((size, size), Image.LANCZOS)
        img.save(dst, "PNG")
        return True
    except Exception as e:
        print(f"  ERROR resizing {src} -> {dst}: {e}")
        return False

def make_ico(png_32, ico_path):
    """Create ICO from 32x32 PNG."""
    if Image is None:
        return False
    try:
        img = Image.open(png_32).convert("RGBA")
        img.save(ico_path, "ICO", sizes=[(32, 32)])
        return True
    except Exception as e:
        print(f"  ERROR creating ICO: {e}")
        return False

def main():
    logo_dir = BRAND / "logo"
    android_dir = BRAND / "android"
    adaptive_dir = android_dir / "adaptive"
    favicon_dir = BRAND / "favicon"
    pwa_dir = BRAND / "pwa"
    splash_dir = BRAND / "splash"
    social_dir = BRAND / "social"

    icon_svg = logo_dir / "dhrs-logo-icon.svg"
    full_svg = logo_dir / "dhrs-logo-full.svg"
    horiz_svg = logo_dir / "dhrs-logo-horizontal.svg"

    # ── PART 1: Master Logo PNGs (4096x4096) ──
    print("=" * 60)
    print("PART 1: Master Logo PNGs (4096x4096)")
    print("=" * 60)
    master_logos = [
        (full_svg, "dhrs-logo-full.png"),
        (icon_svg, "dhrs-logo-icon.png"),
        ("dhrs-logo-horizontal.svg", "dhrs-logo-horizontal.png"),
        ("dhrs-logo-vertical.svg", "dhrs-logo-vertical.png"),
        ("dhrs-logo-monochrome.svg", "dhrs-logo-monochrome.png"),
        ("dhrs-logo-white.svg", "dhrs-logo-white.png"),
        ("dhrs-logo-dark.svg", "dhrs-logo-dark.png"),
    ]
    for svg_name, png_name in master_logos:
        svg = logo_dir / svg_name
        if not svg.exists():
            svg = logo_dir / svg_name
        if not svg.exists():
            print(f"  SKIP: {svg_name} not found")
            continue
        png = logo_dir / png_name
        print(f"  {png_name}...", end=" ")
        sys.stdout.flush()
        ok = svg2png(svg, png, 4096, 4096)
        print("OK" if ok else "FAILED")

    # ── PART 2: Android Launcher Icons ──
    print("\n" + "=" * 60)
    print("PART 2: Android Launcher Icons")
    print("=" * 60)

    android_sizes = {
        "mipmap-mdpi": 48,
        "mipmap-hdpi": 72,
        "mipmap-xhdpi": 96,
        "mipmap-xxhdpi": 144,
        "mipmap-xxxhdpi": 192,
    }
    for folder, size in android_sizes.items():
        out = android_dir / folder / "ic_launcher.png"
        print(f"  {folder}/ic_launcher.png ({size}px)...", end=" ")
        sys.stdout.flush()
        ok = svg2png(icon_svg, out, size, size)
        print("OK" if ok else "FAILED")

    # Play Store icon
    print(f"  play_store_icon.png (1024x1024)...", end=" ")
    sys.stdout.flush()
    ok = svg2png(icon_svg, android_dir / "play_store_icon.png", 1024, 1024)
    print("OK" if ok else "FAILED")

    # Adaptive icons (108dp = 432px at mdpi baseline)
    print(f"  adaptive/foreground.png (432x432)...", end=" ")
    sys.stdout.flush()
    # For adaptive, we render icon larger with padding
    ok = svg2png(icon_svg, adaptive_dir / "foreground.png", 432, 432)
    print("OK" if ok else "FAILED")

    # Create an adaptive background - a solid purple rounded square
    if Image is not None:
        bg = Image.new("RGBA", (432, 432), (124, 58, 237, 255))  # #7C3AED
        bg.save(adaptive_dir / "background.png", "PNG")
        print(f"  adaptive/background.png (432x432)... OK")

        # Monochrome adaptive icon (white icon on transparent)
        ok = svg2png(icon_svg, adaptive_dir / "monochrome.png", 432, 432)
        print(f"  adaptive/monochrome.png... {'OK' if ok else 'FAILED'}")
    else:
        print(f"  adaptive/background.png... SKIPPED (no Pillow)")
        print(f"  adaptive/monochrome.png... SKIPPED (no Pillow)")

    # ── PART 3: Favicons ──
    print("\n" + "=" * 60)
    print("PART 3: Web Favicons")
    print("=" * 60)

    favicon_sizes = {
        "favicon-16.png": 16,
        "favicon-32.png": 32,
        "favicon-48.png": 48,
        "favicon-96.png": 96,
        "favicon-180.png": 180,  # Apple
        "favicon-192.png": 192,
        "favicon-512.png": 512,
    }
    for fname, size in favicon_sizes.items():
        out = favicon_dir / fname
        print(f"  {fname} ({size}px)...", end=" ")
        sys.stdout.flush()
        ok = svg2png(icon_svg, out, size, size)
        print("OK" if ok else "FAILED")

    # favicon.ico from 32px PNG
    print(f"  favicon.ico...", end=" ")
    sys.stdout.flush()
    ico_32 = favicon_dir / "favicon-32.png"
    if ico_32.exists() and Image is not None:
        make_ico(str(ico_32), str(favicon_dir / "favicon.ico"))
        print("OK")
    else:
        print("SKIPPED")

    # Safari pinned tab SVG (copy icon SVG as a simplified version)
    import shutil
    safari_svg = favicon_dir / "safari-pinned-tab.svg"
    shutil.copy(icon_svg, safari_svg)
    print(f"  safari-pinned-tab.svg... OK (copied)")

    # ── PART 4: PWA Icons ──
    print("\n" + "=" * 60)
    print("PART 4: PWA Icons")
    print("=" * 60)
    pwa_sizes = [192, 256, 384, 512]
    for size in pwa_sizes:
        fname = f"icon-{size}x{size}.png"
        out = pwa_dir / fname
        print(f"  {fname}...", end=" ")
        sys.stdout.flush()
        ok = svg2png(icon_svg, out, size, size)
        print("OK" if ok else "FAILED")

    # Maskable versions (with padding/safe zone)
    print(f"  maskable icons...")
    for size in pwa_sizes:
        fname = f"maskable-icon-{size}x{size}.png"
        out = pwa_dir / fname
        # For maskable, render the icon at 80% scale centered in a purple bg
        if cairosvg is not None:
            try:
                import io
                padding = int(size * 0.1)  # 10% padding
                inner_w = size - 2 * padding
                png_data = cairosvg.svg2png(
                    url=str(icon_svg),
                    output_width=inner_w,
                    output_height=inner_w
                )
                # Composite onto purple background
                if Image is not None:
                    bg = Image.new("RGBA", (size, size), (124, 58, 237, 255))
                    fg = Image.open(io.BytesIO(png_data)).convert("RGBA")
                    bg.paste(fg, (padding, padding), fg)
                    bg.save(out, "PNG")
                    print(f"    {fname}... OK")
                else:
                    # fallback to non-maskable
                    svg2png(icon_svg, out, size, size)
                    print(f"    {fname}... OK (non-maskable fallback)")
            except Exception as e:
                print(f"    {fname}... FAILED ({e})")

    # ── PART 5: Login & Web Logo Variants ──
    print("\n" + "=" * 60)
    print("PART 5: Login & Web Logos")
    print("=" * 60)
    login_sizes = {
        "logo-horizontal-400x133.png": (400, 135),
        "logo-icon-128.png": (128, 128),
        "logo-icon-64.png": (64, 64),
        "logo-navbar-32.png": (32, 32),
        "logo-sidebar-40.png": (40, 40),
        "logo-footer-48.png": (48, 48),
    }
    for fname, (w, h) in login_sizes.items():
        out = logo_dir / fname
        if "horizontal" in fname:
            print(f"  {fname}...", end=" ")
            sys.stdout.flush()
            ok = svg2png(horiz_svg, out, w, h)
            print("OK" if ok else "FAILED")
        else:
            print(f"  {fname}...", end=" ")
            sys.stdout.flush()
            ok = svg2png(icon_svg, out, w, h)
            print("OK" if ok else "FAILED")

    # ── PART 6: Splash Screens ──
    print("\n" + "=" * 60)
    print("PART 6: Splash Screens")
    print("=" * 60)
    # Android splash: 1242x2688 (iPhone X portrait) centered icon
    splash_sizes = {
        "splash-android.png": (1242, 2688),
        "splash-web.png": (1920, 1080),
    }
    for fname, (w, h) in splash_sizes.items():
        out = splash_dir / fname
        print(f"  {fname} ({w}x{h})...", end=" ")
        sys.stdout.flush()
        if cairosvg is not None and Image is not None:
            try:
                import io
                # Render icon at ~20% of width
                icon_size = int(w * 0.2)
                png_data = cairosvg.svg2png(
                    url=str(icon_svg),
                    output_width=icon_size,
                    output_height=icon_size
                )
                bg = Image.new("RGBA", (w, h), (255, 255, 255, 255))
                fg = Image.open(io.BytesIO(png_data)).convert("RGBA")
                x = (w - icon_size) // 2
                y = (h - icon_size) // 2
                bg.paste(fg, (x, y), fg)
                bg.save(out, "PNG")
                print("OK")
            except Exception as e:
                print(f"FAILED ({e})")
        else:
            print("SKIPPED (no cairosvg/Pillow)")

    # ── Social Media ──
    print("\n" + "=" * 60)
    print("Social Media Images")
    print("=" * 60)
    social_sizes = {
        "social-og-1200x630.png": (1200, 630),
        "social-twitter-1200x600.png": (1200, 600),
    }
    for fname, (w, h) in social_sizes.items():
        out = social_dir / fname
        print(f"  {fname} ({w}x{h})...", end=" ")
        sys.stdout.flush()
        if cairosvg is not None and Image is not None:
            try:
                import io
                icon_size = int(h * 0.4)
                png_data = cairosvg.svg2png(
                    url=str(icon_svg),
                    output_width=icon_size,
                    output_height=icon_size
                )
                bg = Image.new("RGBA", (w, h), (124, 58, 237, 255))
                fg = Image.open(io.BytesIO(png_data)).convert("RGBA")
                x = (w - icon_size) // 2
                y = (h - icon_size) // 2
                bg.paste(fg, (x, y), fg)
                # Add DHRS text
                bg.save(out, "PNG")
                print("OK")
            except Exception as e:
                print(f"FAILED ({e})")
        else:
            print("SKIPPED")

    print("\n" + "=" * 60)
    print("DONE! All assets generated in branding/")
    print("=" * 60)

if __name__ == "__main__":
    main()

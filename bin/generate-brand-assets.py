#!/usr/bin/env python3
"""Generate the TurtleTech brand assets used by the CRM interfaces.

Source artwork (in ``docs/``):

* ``turtletech-logo.png``        full lockup: mark + wordmark + tagline
* ``turtletech-logo-artwork.png`` the mark only (for favicons and compact logos)

Everything the interfaces reference is derived from those two files, so a logo
change only has to be made once and re-run through this script:

    python3 bin/generate-brand-assets.py

Outputs (SVGs wrap an optimised PNG in a ``data:`` URI so the ``.svg`` file
names the Blade templates already reference keep working):

    packages/Webkul/Admin/src/Resources/assets/images/logo.svg
    packages/Webkul/Admin/src/Resources/assets/images/dark-logo.svg
    packages/Webkul/Admin/src/Resources/assets/images/mobile-light-logo.svg
    packages/Webkul/Admin/src/Resources/assets/images/mobile-dark-logo.svg
    packages/Webkul/Admin/src/Resources/assets/images/favicon.ico
    packages/Webkul/Installer/src/Resources/assets/images/turtletech-logo.svg
    packages/Webkul/Installer/src/Resources/assets/images/favicon.ico
"""

import base64
import io
import os

from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

LOCKUP_SRC = os.path.join(ROOT, "docs", "turtletech-logo.png")
MARK_SRC = os.path.join(ROOT, "docs", "turtletech-logo-artwork.png")

ADMIN_IMAGES = os.path.join(ROOT, "packages/Webkul/Admin/src/Resources/assets/images")
INSTALLER_IMAGES = os.path.join(ROOT, "packages/Webkul/Installer/src/Resources/assets/images")

# The brand navy used by the artwork. In the reversed (dark mode) variants it
# becomes white; the signal coral dot is always kept as-is.
NAVY = (17, 55, 104)
CORAL = (239, 65, 54)
REVERSED = (255, 255, 255)

# Display size (px) the templates render the horizontal lockup at; the inner
# raster is generated at LOCKUP_RASTER_WIDTH so the logo stays crisp on
# high-density screens.
LOCKUP_BOX = (161, 40)
LOCKUP_RASTER_WIDTH = 700

# Display size (px) for the mark-only variants (``h-10`` in the header).
MARK_BOX = (37, 40)
MARK_RASTER_HEIGHT = 160


def reversed_copy(image):
    """Return the artwork with the brand navy swapped for white.

    Pixels are classified by distance to the two brand colours so the
    anti-aliased edge between the shell and the coral dot stays clean.
    """
    source = image.convert("RGBA")
    pixels = source.load()
    output = Image.new("RGBA", source.size)
    target = output.load()

    for y in range(source.height):
        for x in range(source.width):
            red, green, blue, alpha = pixels[x, y]

            if alpha == 0:
                target[x, y] = (0, 0, 0, 0)
                continue

            to_navy = (red - NAVY[0]) ** 2 + (green - NAVY[1]) ** 2 + (blue - NAVY[2]) ** 2
            to_coral = (red - CORAL[0]) ** 2 + (green - CORAL[1]) ** 2 + (blue - CORAL[2]) ** 2

            if to_coral < to_navy:
                target[x, y] = (red, green, blue, alpha)
            else:
                target[x, y] = (REVERSED[0], REVERSED[1], REVERSED[2], alpha)

    return output


def svg_wrap(image, box):
    """Wrap a raster image in a standalone SVG with a fixed display size."""
    png = io.BytesIO()
    image.save(png, format="PNG", optimize=True)

    width, height = box
    encoded = base64.b64encode(png.getvalue()).decode("ascii")

    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{width}" height="{height}" '
        f'viewBox="0 0 {image.width} {image.height}">'
        f'<image width="{image.width}" height="{image.height}" '
        f'href="data:image/png;base64,{encoded}"/>'
        f"</svg>\n"
    )


def write(path, contents):
    with open(path, "w", encoding="ascii") as handle:
        handle.write(contents)

    print(f"wrote {os.path.relpath(path, ROOT)} ({len(contents) // 1024} KB)")


def write_image(path, image, format=None, **options):
    kwargs = {"format": format} if format else {}
    kwargs.update(options)
    image.save(path, **kwargs)
    print(f"wrote {os.path.relpath(path, ROOT)} ({os.path.getsize(path) // 1024} KB)")


# Bands measured on ``docs/turtletech-logo.png`` (1754 x 886). The tagline is
# dropped: at header size (~40px) it is unreadable, and without it the wordmark
# has to be nudged back onto the mark's optical centre line.
LOCKUP_TOP = 250
LOCKUP_BOTTOM = 636
MARK_SPLIT_X = 470  # the mark never reaches past this column
WORDMARK_BAND = (300, 545)  # rows holding the wordmark, clear of the tagline
WORDMARK_SHIFT = 26
LOCKUP_ASPECT = 4.02  # width / height of the composed lockup, for sanity checks


def lockup():
    """Compose the horizontal lockup: mark + centred wordmark, no tagline."""
    image = Image.open(LOCKUP_SRC).convert("RGBA")

    if image.size != (1754, 886):
        raise SystemExit(
            f"{os.path.basename(LOCKUP_SRC)} is {image.size}, expected (1754, 886) - "
            "re-measure the band constants in bin/generate-brand-assets.py"
        )

    canvas = Image.new("RGBA", (image.width, LOCKUP_BOTTOM - LOCKUP_TOP), (0, 0, 0, 0))
    canvas.alpha_composite(
        image.crop((0, LOCKUP_TOP, MARK_SPLIT_X, LOCKUP_BOTTOM)), (0, 0)
    )
    canvas.alpha_composite(
        image.crop((MARK_SPLIT_X, WORDMARK_BAND[0], image.width, WORDMARK_BAND[1])),
        (MARK_SPLIT_X, WORDMARK_BAND[0] - LOCKUP_TOP + WORDMARK_SHIFT),
    )

    left, top, right, bottom = canvas.getchannel("A").getbbox()
    canvas = canvas.crop((left, top, right + 1, bottom + 1))

    aspect = canvas.width / canvas.height
    if abs(aspect - LOCKUP_ASPECT) > LOCKUP_ASPECT * 0.02:
        raise SystemExit(
            f"composed lockup aspect is {aspect:.2f}, expected ~{LOCKUP_ASPECT} - "
            "the source artwork changed, re-measure the band constants"
        )

    ratio = LOCKUP_RASTER_WIDTH / canvas.width
    return canvas.resize((LOCKUP_RASTER_WIDTH, round(canvas.height * ratio)), Image.LANCZOS)


def mark():
    image = Image.open(MARK_SRC).convert("RGBA")
    left, top, right, bottom = image.getchannel("A").getbbox()
    image = image.crop((left, top, right + 1, bottom + 1))

    ratio = MARK_RASTER_HEIGHT / image.height
    return image.resize((round(image.width * ratio), MARK_RASTER_HEIGHT), Image.LANCZOS)


def favicon(image, path):
    """Multi-resolution favicon built from the mark (padded to a square tile)."""
    side = max(image.size)
    tile = Image.new("RGBA", (side, side), (0, 0, 0, 0))
    tile.paste(image, ((side - image.width) // 2, (side - image.height) // 2))

    sizes = [(size, size) for size in (16, 32, 48, 64)]
    tile.save(path, format="ICO", sizes=sizes)
    print(f"wrote {os.path.relpath(path, ROOT)} ({os.path.getsize(path) // 1024} KB)")


def main():
    for directory in (ADMIN_IMAGES, INSTALLER_IMAGES):
        os.makedirs(directory, exist_ok=True)

    horizontal = lockup()
    horizontal_reversed = reversed_copy(horizontal)

    write(os.path.join(ADMIN_IMAGES, "logo.svg"), svg_wrap(horizontal, LOCKUP_BOX))
    write(os.path.join(ADMIN_IMAGES, "dark-logo.svg"), svg_wrap(horizontal_reversed, LOCKUP_BOX))
    write(
        os.path.join(INSTALLER_IMAGES, "turtletech-logo.svg"),
        svg_wrap(horizontal, LOCKUP_BOX),
    )

    compact = mark()
    compact_reversed = reversed_copy(compact)

    write(os.path.join(ADMIN_IMAGES, "mobile-light-logo.svg"), svg_wrap(compact, MARK_BOX))
    write(os.path.join(ADMIN_IMAGES, "mobile-dark-logo.svg"), svg_wrap(compact_reversed, MARK_BOX))

    favicon(compact, os.path.join(ADMIN_IMAGES, "favicon.ico"))
    favicon(compact, os.path.join(INSTALLER_IMAGES, "favicon.ico"))


if __name__ == "__main__":
    main()

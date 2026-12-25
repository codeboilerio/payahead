#!/usr/bin/env python3
"""Draws the Payahead identity (2026-12-25): icons, wordpress.org banners, README banners, social preview.

Mark: a coin dropped halfway into a slot. The paid half sits above the slab, tilted 8 degrees as it falls; the half
still to come is cut out of the slab as negative space. Ground mint #7CF0C0, ink #0B1F1A. Face: Sora (OFL).
Rendered with headless Chrome. Run: python3 art/src/make_art.py   Rules: art/BRAND.md. No brown.
"""
import os, subprocess, tempfile, shutil

SRC = os.path.dirname(os.path.abspath(__file__))
ART = os.path.dirname(SRC)
OUT_WPORG = os.path.normpath(os.path.join(ART, '..', '..', '..', 'submission', 'assets'))
CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'
FONT = os.path.join(SRC, 'Sora-Variable.ttf')
MINT, INK, WHITE = '#7CF0C0', '#0B1F1A', '#FFFFFF'


def mark(fill, x, y, size, rot=-8):
    """The mark (256 viewBox) placed at x,y and scaled to size px."""
    s = size / 256
    return (f'<g transform="translate({x} {y}) scale({s})" fill="{fill}">'
            f'<path transform="rotate({rot} 128 118)" d="M68 118A60 60 0 0 1 188 118Z"/>'
            '<path fill-rule="evenodd" d="M32 136H224V200Q224 224 200 224H56Q32 224 32 200Z '
            'M62 136A66 66 0 0 0 194 136Z"/></g>')


def page(w, h, body):
    return f'''<!doctype html><html><head><style>
@font-face{{font-family:Sora;src:url("file://{FONT}");font-weight:100 800}}
html,body{{margin:0;width:{w}px;height:{h}px;overflow:hidden}}
svg text{{font-family:Sora}}</style></head><body>
<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}">{body}</svg></body></html>'''


def shot(html, w, h, out):
    if os.path.exists(out):
        os.remove(out)
    d = tempfile.mkdtemp()
    f = os.path.join(d, 'p.html')
    open(f, 'w').write(html)
    subprocess.run([CHROME, '--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1',
                    f'--window-size={w},{h}', '--virtual-time-budget=3000', f'--screenshot={out}', 'file://' + f],
                   capture_output=True)
    shutil.rmtree(d)
    if not os.path.exists(out) or os.path.getsize(out) == 0:  # Chrome can exit 2 after writing the file
        raise SystemExit(f'render failed: {out}')


def icon(size):
    """Mint tile, ink mark inside the central ~72%, nudged up to the optical centre."""
    m = size * 0.78
    return page(size, size, f'<rect width="{size}" height="{size}" fill="{MINT}"/>'
                + mark(INK, (size - m) / 2, (size - m) / 2 - size * 0.04, m))


def slot_banner(w, h, ground, ink, coin, name_size, tag, tag_size, maker=True, rk=0.40, ck=0.78):
    """A slot runs the full width; the big coin drops into it on the right, cropped by the bottom edge.
    Tick marks along the slot, like a rule, count the instalments still to come."""
    sy = h * 0.58                       # slot line
    r = h * rk                        # coin radius
    cx = w - h * ck
    sh = max(6, h * 0.035)              # slot thickness
    g = []
    g.append(f'<rect width="{w}" height="{h}" fill="{ground}"/>')
    # paid half: above the slot, tilted as it falls
    g.append(f'<path transform="rotate(-8 {cx} {sy - sh*2.4})" d="M{cx - r} {sy - sh*2.4}A{r} {r} 0 0 1 {cx + r} {sy - sh*2.4}Z" fill="{coin}"/>')
    # the slot, broken where the coin passes
    gap = r + sh * 2.2
    g.append(f'<rect x="0" y="{sy}" width="{cx - gap}" height="{sh}" fill="{ink}"/>')
    g.append(f'<rect x="{cx + gap}" y="{sy}" width="{w - cx - gap}" height="{sh}" fill="{ink}"/>')
    # half still to come: outline below the slot, cropped by the edge
    sw = sh
    g.append(f'<path d="M{cx - r + sw/2} {sy + sh * 2.4}A{r - sw/2} {r - sw/2} 0 0 0 {cx + r - sw/2} {sy + sh * 2.4}" '
             f'fill="none" stroke="{coin}" stroke-width="{sw}" stroke-dasharray="{sw*2.6} {sw*1.6}"/>')
    # ticks on the slot, left of the coin, irregular on purpose (hand-set, not a grid)
    x, step, i = h * 0.16, h * 0.11, 0
    while x < cx - gap - step:
        th = sh * (3.2 if i % 4 == 0 else 1.8)
        g.append(f'<rect x="{x:.1f}" y="{sy - th:.1f}" width="{max(2, sh*0.45):.1f}" height="{th:.1f}" fill="{ink}"/>')
        x += step * (1 + (0.12 if i % 3 == 1 else 0)); i += 1
    lx = h * 0.16
    g.append(f'<text x="{lx}" y="{sy - h*0.14}" font-size="{name_size}" font-weight="700" letter-spacing="-{name_size*0.03}" fill="{ink}">Payahead</text>')
    if tag:
        g.append(f'<text x="{lx}" y="{sy + sh + tag_size*1.9}" font-size="{tag_size}" font-weight="400" fill="{ink}">{tag}</text>')
    if maker:
        ms = max(11, h * 0.034)
        g.append(f'<text x="{lx}" y="{h - h*0.07}" font-size="{ms}" font-weight="500" letter-spacing="{ms*0.08}" fill="{ink}" opacity="1">by Codeboiler</text>')
    return page(w, h, ''.join(g))


def main():
    os.makedirs(OUT_WPORG, exist_ok=True)
    shot(icon(512), 512, 512, os.path.join(ART, 'icon.png'))
    from PIL import Image  # Chrome has a minimum window size: draw at 512, resample down
    big = Image.open(os.path.join(ART, 'icon.png')).convert('RGB')
    for s in (256, 128):
        big.resize((s, s), Image.LANCZOS).save(os.path.join(OUT_WPORG, f'icon-{s}x{s}.png'))
    tag = 'Pre-orders and deposits for WooCommerce'
    shot(slot_banner(1544, 500, MINT, INK, INK, 132, tag, 34), 1544, 500, os.path.join(OUT_WPORG, 'banner-1544x500.png'))
    # the small banner is set on its own: bigger name, no tagline, no ticks crowding it
    shot(slot_banner(772, 250, MINT, INK, INK, 78, None, 0), 772, 250, os.path.join(OUT_WPORG, 'banner-772x250.png'))
    shot(slot_banner(1280, 640, MINT, INK, INK, 128, tag, 32, rk=0.27, ck=0.40), 1280, 640, os.path.join(ART, 'social-preview.png'))
    shot(slot_banner(1200, 300, MINT, INK, INK, 86, tag, 22), 1200, 300, os.path.join(ART, 'banner-light.png'))
    shot(slot_banner(1200, 300, INK, MINT, MINT, 86, tag, 22), 1200, 300, os.path.join(ART, 'banner-dark.png'))
    for f in ('icon-256x256.png', 'icon-128x128.png', 'banner-1544x500.png', 'banner-772x250.png'):
        shutil.copy(os.path.join(OUT_WPORG, f), os.path.join(ART, f))


if __name__ == '__main__':
    main()

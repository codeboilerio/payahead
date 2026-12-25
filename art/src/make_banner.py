"""Payahead banners: a ticket strip of days, from the deposit day to release day, the name one letter per day.
Draws the wordpress.org banners, the README banners (light and dark) and the GitHub social preview.
Run: python3 art/src/make_banner.py  (Pillow; fonts in art/src/fonts, OFL)."""
import os
from PIL import Image, ImageDraw, ImageFont
HERE = os.path.dirname(os.path.abspath(__file__)); ART = os.path.dirname(HERE)
MINT = (124, 240, 192); INK = (11, 31, 26)
K = 2  # drawn at 2x, then downscaled
DAYS = ['THU', 'FRI', 'SAT', 'SUN', 'MON', 'TUE', 'WED']
NAME = 'PAYAHEAD'
TAG = 'PRE-ORDERS  ·  DEPOSITS  ·  FOR WOOCOMMERCE'


def strip(W, H, u, cw, x0, top, tag_y, tag_align, bg, fg):
    """u: scale of the ticket parts; cw/x0/top/tag_y in output pixels. Cell 1 = deposit day, 2..9 letters, 10 release."""
    s = lambda v: int(round(v * K))
    f = lambda n, px: ImageFont.truetype(os.path.join(HERE, 'fonts', n), max(1, s(px * u)))
    big = lambda px: f('BigShoulders-Bold.ttf', px)
    mono = lambda px: f('IBMPlexMono-Regular.ttf', px)
    monob = lambda px: f('IBMPlexMono-Bold.ttf', px)
    im = Image.new('RGB', (s(W), s(H)), bg); d = ImageDraw.Draw(im)
    bot = top + 308 * u
    n = int((W - x0) // cw) + 2
    rel = 10
    xr = x0 + rel * cw
    d.rectangle([s(xr), s(top), s(xr + cw), s(bot)], fill=fg)  # release day fills its cell exactly
    lw = max(2, s(3 * u))
    d.line([(0, s(top)), (s(W), s(top))], fill=fg, width=lw)
    d.line([(0, s(bot)), (s(W), s(bot))], fill=fg, width=lw)
    for i in range(n):
        x = x0 + i * cw; cx = x + cw / 2; k = i - 1
        r = i == rel; c = bg if r else fg
        y = top + 10 * u
        while y < bot - 6 * u:
            d.ellipse([s(x - 2 * u), s(y), s(x + 2 * u), s(y + 4 * u)], fill=fg)
            y += 14 * u
        d.text((s(cx), s(top + 26 * u)), DAYS[i % 7], font=mono(14), fill=c, anchor='mm')
        d.text((s(cx), s(top + 62 * u)), str(9 + i), font=big(40), fill=c, anchor='mm')
        d.line([(s(x + 18 * u), s(top + 92 * u)), (s(x + cw - 18 * u), s(top + 92 * u))], fill=c, width=max(1, s(2 * u)))
        if k == 0:
            d.text((s(cx), s(top + 186 * u)), 'DEPOSIT', font=monob(19), fill=fg, anchor='mm')
            d.text((s(cx), s(top + 214 * u)), 'TODAY', font=monob(19), fill=fg, anchor='mm')
        elif 1 <= k <= 8:
            d.text((s(cx), s(top + 204 * u)), NAME[k - 1], font=big(176), fill=fg, anchor='mm')
        elif r:
            d.text((s(cx), s(top + 186 * u)), 'RELEASE', font=monob(18), fill=bg, anchor='mm')
            d.text((s(cx), s(top + 214 * u)), 'DAY', font=monob(18), fill=bg, anchor='mm')
    for i in range(n):  # ticket notches on every perforation, drawn last
        x = x0 + i * cw
        for yy in (top, bot):
            d.ellipse([s(x - 11 * u), s(yy - 11 * u), s(x + 11 * u), s(yy + 11 * u)], fill=bg, outline=fg, width=lw)
    tx = W - 44 * u if tag_align == 'r' else W / 2
    d.text((s(tx), s(tag_y)), TAG, font=mono(19), fill=fg, anchor='rm' if tag_align == 'r' else 'mm')
    return im.resize((W, H), Image.LANCZOS)


def save(im, name):
    im.save(os.path.join(ART, name))


# wordpress.org header (approved 2026-12-25): the strip runs off both edges.
b = strip(1544, 500, 1, 150, -136, 64, 436, 'r', MINT, INK)
save(b, 'banner-1544x500.png'); save(b.resize((772, 250), Image.LANCZOS), 'banner-772x250.png')
# README banners, 1200x300: ten whole cells, centred; dark swaps the colours.
u = 0.6; cw = 150 * u; x0 = (1200 - 10 * cw) / 2 - cw
save(strip(1200, 300, u, cw, x0, 34, 268, 'c', MINT, INK), 'banner-light.png')
save(strip(1200, 300, u, cw, x0, 34, 268, 'c', INK, MINT), 'banner-dark.png')
# Social preview, 1280x640: the strip larger, every cell and the full name inside the frame.
u = 0.78; cw = 150 * u; x0 = (1280 - 10 * cw) / 2 - cw
save(strip(1280, 640, u, cw, x0, 170, 540, 'c', MINT, INK), 'social-preview.png')

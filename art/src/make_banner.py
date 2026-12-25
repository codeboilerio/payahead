"""Payahead wordpress.org banners: a ticket strip of days, from the deposit day to release day.
Run: python3 art/src/make_banner.py  (Pillow; fonts in art/src/fonts, OFL)."""
import os
from PIL import Image, ImageDraw, ImageFont
HERE = os.path.dirname(os.path.abspath(__file__)); ART = os.path.dirname(HERE)
K = 2; W, H = 1544 * K, 500 * K
MINT = (124, 240, 192); INK = (11, 31, 26)
f = lambda n, s: ImageFont.truetype(os.path.join(HERE, 'fonts', n), s * K)
big = lambda s: f('BigShoulders-Bold.ttf', s)
mono = lambda s: f('IBMPlexMono-Regular.ttf', s)
monob = lambda s: f('IBMPlexMono-Bold.ttf', s)
im = Image.new('RGB', (W, H), MINT); d = ImageDraw.Draw(im)
top, bot, cw, x0 = 64 * K, 372 * K, 150 * K, -136 * K
n = (W - x0) // cw + 2
days = ['THU', 'FRI', 'SAT', 'SUN', 'MON', 'TUE', 'WED']
name = 'PAYAHEAD'
REL = 10  # cell index of release day (cell 1 = deposit day, 2..9 = letters)
# Release day: fill its cell exactly, edge to edge and rule to rule.
xr = x0 + REL * cw
d.rectangle([xr, top, xr + cw, bot], fill=INK)
d.line([(0, top), (W, top)], fill=INK, width=3 * K)
d.line([(0, bot), (W, bot)], fill=INK, width=3 * K)
for i in range(n):
    x = x0 + i * cw; cx = x + cw // 2; k = i - 1
    rel = i == REL; fg = MINT if rel else INK
    for y in range(top + 10 * K, bot - 6 * K, 14 * K):
        d.ellipse([x - 2 * K, y, x + 2 * K, y + 4 * K], fill=INK)
    d.text((cx, top + 26 * K), days[i % 7], font=mono(14), fill=fg, anchor='mm')
    d.text((cx, top + 62 * K), str(9 + i), font=big(40), fill=fg, anchor='mm')
    d.line([(x + 18 * K, top + 92 * K), (x + cw - 18 * K, top + 92 * K)], fill=fg, width=2 * K)
    if k == 0:
        d.text((cx, top + 186 * K), 'DEPOSIT', font=monob(19), fill=INK, anchor='mm')
        d.text((cx, top + 214 * K), 'TODAY', font=monob(19), fill=INK, anchor='mm')
    elif 1 <= k <= 8:
        d.text((cx, top + 204 * K), name[k - 1], font=big(176), fill=INK, anchor='mm')
    elif rel:
        d.text((cx, top + 186 * K), 'RELEASE', font=monob(18), fill=MINT, anchor='mm')
        d.text((cx, top + 214 * K), 'DAY', font=monob(18), fill=MINT, anchor='mm')
for i in range(n):  # ticket notches on every perforation, drawn last
    x = x0 + i * cw
    for yy in (top, bot):
        d.ellipse([x - 11 * K, yy - 11 * K, x + 11 * K, yy + 11 * K], fill=MINT, outline=INK, width=3 * K)
d.text((W - 44 * K, 436 * K), 'PRE-ORDERS  ·  DEPOSITS  ·  FOR WOOCOMMERCE', font=mono(19), fill=INK, anchor='rm')
im.resize((1544, 500), Image.LANCZOS).save(os.path.join(ART, 'banner-1544x500.png'))
im.resize((772, 250), Image.LANCZOS).save(os.path.join(ART, 'banner-772x250.png'))

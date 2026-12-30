"""flat.py <hex> <png…>: make a plain studio backdrop exactly one colour.

Fits a smooth surface to the picture's border, where only backdrop is seen,
and divides it out, so the objects seem to stand on the page itself.
"""
import sys

import numpy as np
from PIL import Image

want = np.array([int(sys.argv[1][i:i + 2], 16) / 255 for i in (0, 2, 4)])
for f in sys.argv[2:]:
    m = np.asarray(Image.open(f).convert("RGB")).astype(float) / 255
    h, w = m.shape[:2]
    y, x = np.mgrid[-1:1:h * 1j, -1:1:w * 1j]
    base = np.stack([np.ones_like(x), x, y, x * x, y * y, x * y, x**3, y**3], -1)
    edge = (abs(x) > .95) | (abs(y) > .95)
    out = np.empty_like(m)
    for c in range(3):
        keep = edge & (abs(m[..., c] - np.median(m[..., c][edge])) < .09)
        k, *_ = np.linalg.lstsq(base[keep], m[..., c][keep], rcond=None)
        out[..., c] = m[..., c] / (base @ k) * want[c]
    # the last tenth melts into the page colour, except where an object is cut off
    near = np.clip(np.maximum(abs(x), abs(y)) * 5 - 3.9, 0, 1) * np.clip(2.2 - abs(out - want).max(-1) / .045, 0, 1)
    out += (want - out) * near[..., None]
    Image.fromarray((out.clip(0, 1) * 255 + .5).astype("uint8")).save(f)

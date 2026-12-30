"""
Make the bundled pictures as light as they can be without looking worse.

    python tools/starter-sites/shrink_pictures.py <originals> [<slug>...]

<originals> is a copy of /starter-sites/ with the pictures as they were first
made. Pictures are always read from there and written to /starter-sites/, so
running this twice does not wear them out. Run build.py for the site afterwards:
the previews change from .jpg to .webp and the manifest lists them.

- assets/: same size in pixels. The lowest quality that still looks the same
  (measured) is used; a picture that hardly gets lighter stays as it is.
  Fine grain never measures as the same but looks it: those get quality 80, and
  only when that saves a lot.
- screenshots/: only the home page ships, it is the one the picker shows. The
  other pages stay with the originals.

Needs Pillow and numpy. Dev tooling only, never shipped.
"""

import glob
import io
import os
import sys
from multiprocessing import Pool

import numpy as np
from PIL import Image

PLUGIN = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
OUT = os.path.join(PLUGIN, "starter-sites")

QUALITIES = (62, 68, 74, 80)
LOOKS_SAME = 0.955   # average likeness, 1 is identical
WORST_PART = 0.80    # the weakest 1% of the picture
WORTH_IT = 0.90      # skip when less than 10% is saved
GRAIN_WORTH_IT = 0.75


def flat(im):
    """Grey values on a mid tone, so a cut-out's edges are measured too."""
    im = im.convert("RGBA")
    ground = Image.new("RGBA", im.size, (150, 150, 150, 255))
    return np.asarray(Image.alpha_composite(ground, im).convert("L"), dtype=np.float64)


def means(a, n=8):
    s = np.pad(a, ((1, 0), (1, 0))).cumsum(0).cumsum(1)
    return (s[n:, n:] - s[:-n, n:] - s[n:, :-n] + s[:-n, :-n]) / (n * n)


def likeness(a, b):
    """SSIM: the average, and the weakest 1%."""
    ma, mb = means(a), means(b)
    va, vb = means(a * a) - ma * ma, means(b * b) - mb * mb
    cov = means(a * b) - ma * mb
    s = ((2 * ma * mb + 6.5025) * (2 * cov + 58.5225)) / ((ma * ma + mb * mb + 6.5025) * (va + vb + 58.5225))
    return float(s.mean()), float(np.percentile(s, 1))


def webp(im, quality):
    out = io.BytesIO()
    im.save(out, "WEBP", quality=quality, method=6)
    return out.getvalue()


def save(path, data):
    with open(path, "wb") as f:
        f.write(data)


def shrink(job):
    src, rel = job
    path = os.path.join(src, rel)
    with open(path, "rb") as f:
        original = f.read()
    im = Image.open(path)
    im = im.convert("RGBA" if im.mode in ("RGBA", "LA", "P") else "RGB")
    target = os.path.join(OUT, rel)

    if "/screenshots/" in rel:
        small = target[:-4] + ".webp"
        for old in (target, small):
            if os.path.exists(old):
                os.remove(old)
        if not rel.endswith("/home.jpg"):
            return rel, len(original), 0, "not shipped"
        data = webp(im, 80)
        save(small, data)
        return rel, len(original), len(data), "preview"

    a = flat(im)
    for quality in QUALITIES:
        data = webp(im, quality)
        if len(data) > len(original) * WORTH_IT:
            break
        average, worst = likeness(a, flat(Image.open(io.BytesIO(data))))
        if average >= LOOKS_SAME and worst >= WORST_PART:
            save(target, data)
            return rel, len(original), len(data), "q%d %.3f %.3f" % (quality, average, worst)
    data = webp(im, 80)
    if len(data) <= len(original) * GRAIN_WORTH_IT:
        save(target, data)
        return rel, len(original), len(data), "q80 grain"
    save(target, original)
    return rel, len(original), len(original), "kept"


def main():
    src = os.path.abspath(sys.argv[1])
    if os.path.samefile(src, OUT):
        sys.exit("Give the folder with the originals, not starter-sites itself.")
    slugs = sys.argv[2:] or sorted(d for d in os.listdir(src) if os.path.isdir(os.path.join(src, d)))
    jobs = []
    for slug in slugs:
        for name in glob.glob(os.path.join(src, slug, "assets", "*.webp")) + glob.glob(os.path.join(src, slug, "screenshots", "*.jpg")):
            jobs.append((src, os.path.relpath(name, src)))
    with Pool(4) as pool:
        done = pool.map(shrink, jobs, chunksize=4)
    for row in done:
        print("%-46s %7d -> %7d  %s" % row)
    print("Total %.2f MB -> %.2f MB" % (sum(r[1] for r in done) / 1e6, sum(r[2] for r in done) / 1e6))


if __name__ == "__main__":
    main()

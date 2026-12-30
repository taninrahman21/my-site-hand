"""What the premium starter sites (restaurant, startup, portfolio, hotel) share.

Each site has its own look; this only holds the plumbing: fonts bundled in the
package, global styles with the site's CSS, and small helpers that keep the
slot declarations short.
"""

import os
import re

from blocks import button, buttons, column, columns, details, group, heading, image, navigation, paragraph, site_title, void
from common import STACKS, base_styles
from kit import link, template

LATIN = "U+20-7E, U+A0-AC, U+AE-FF, U+131, U+152-153, U+2C6, U+2DA, U+2DC, U+2013-2014, U+2018-201A, U+201C-201E, U+2022, U+2026, U+2039-203A, U+2044, U+20AC, U+2122, U+2190-2193, U+2212, U+2215"
LATIN_EXT = "U+100-130, U+132-151, U+154-17E, U+218-21B, U+1E80-1E85, U+1E9E, U+1EF2-1EF3"


def face(family, file, weight, fallback="system"):
    """(font stack, files) of a font bundled as <file>-latin(.ext).woff2."""
    return ("%s, %s" % ("'%s'" % family if " " in family else family, STACKS[fallback]),
            [{"file": "fonts/%s-%s.woff2" % (file, k), "weight": weight, "style": "normal", "range": r}
             for k, r in (("latin-ext", LATIN_EXT), ("latin", LATIN))])


def extra(font, family, file, weight):
    """Add a third font to a (stack, files) pair; the site's CSS calls it by name."""
    return (font[0], font[1] + [{**f, "family": family} for f in face(family, file, weight)[1]])


def pair(pid, name, head, body, weight):
    def role(kind, f):
        stack, files = f if isinstance(f, tuple) else (STACKS[f], None)
        return {"name": "%s %s" % (name, kind), "fontFamily": stack, **({"files": files} if files else {})}
    return {"id": pid, "name": name, "heading": {**role("headings", head), "fontWeight": weight}, "body": role("body", body)}


def styles(css_name, sizes, *, wide="1400px", content="720px", button_radius="999px", line="1.05", spacing="-0.02em", button_pad=("1rem", "1.8rem"), weight="600"):
    st = base_styles(button_radius=button_radius)
    for size in st["settings"]["typography"]["fontSizes"]:
        if size["slug"] in sizes:
            small, big = sizes[size["slug"]]
            size["size"], size["fluid"] = big, {"min": small, "max": big}
    st["settings"]["layout"] = {"contentSize": content, "wideSize": wide}
    st["settings"]["useRootPaddingAwareAlignments"] = True
    edge = "clamp(1.25rem, 4vw, 3.5rem)"
    st["styles"]["spacing"]["padding"] = {"top": "0px", "bottom": "0px", "left": edge, "right": edge}
    st["styles"]["elements"]["heading"]["typography"].update({"lineHeight": line, "letterSpacing": spacing})
    st["styles"]["elements"]["button"]["spacing"]["padding"] = {"top": button_pad[0], "right": button_pad[1], "bottom": button_pad[0], "left": button_pad[1]}
    st["styles"]["elements"]["button"]["typography"]["fontWeight"] = weight
    here = os.path.dirname(os.path.abspath(__file__))
    css = "".join(open(os.path.join(here, f + ".css"), encoding="utf-8").read() for f in ("premium", css_name))
    css = re.sub(r"/\*.*?\*/", "", css, flags=re.S)
    st["styles"]["css"] = "".join(line.strip() for line in css.splitlines())
    return st


def sp(n):
    return "var:preset|spacing|%s" % n


def box(n, x=None):
    return {"top": sp(n), "right": sp(x or n), "bottom": sp(n), "left": sp(x or n)}


CARD = "var(--wp--custom--radius--card, %s)"
ROW = {"type": "flex", "flexWrap": "nowrap", "justifyContent": "space-between", "verticalAlignment": "center"}
FLOW = {"type": "default"}


class Page:
    """Short names for one page's slots: p.t("hero.heading", "…")."""

    def __init__(self, s, page):
        self.s, self.page, self.sid = s, page, ""

    def sec(self, sid, label):
        self.sid = sid
        self.s.group("%s/%s" % (self.page, sid), self.page, label)

    def id(self, key):
        return "%s.%s.%s" % (self.page, self.sid, key)

    def t(self, key, default, label=None, max=None, hint=""):
        return self.s.text(self.id(key), default, label=label, max=max, hint=hint)

    def r(self, key, default, label=None, max=None, hint=""):
        return self.s.rich(self.id(key), default, label=label, max=max, hint=hint)

    def src(self, key, file, label="Picture", size=None, hint=""):
        return self.s.image("image:%s.%s-%s" % (self.page, self.sid, key), "assets/%s.webp" % file, label=label, size=size, hint=hint)

    def alt(self, key, text, label="Picture"):
        return self.t(key + "_alt", text, label=label + " description", max=160, hint="Describe the picture for people who cannot see it.")

    def pic(self, key, file, alt, label="Picture", aspect="4/5", radius="18px", cls=None, size=None, hint=""):
        return image(self.src(key, file, label, size, hint), self.alt(key, alt, label), aspect=aspect, radius=radius, class_name=cls)

    def faq(self, items, cls="pm-details"):
        return group(*[details(self.t("q%d" % i, q, label="Question %d" % i, max=140), self.r("a%d" % i, a, label="Answer %d" % i, max=480))
                       for i, (q, a) in enumerate(items, 1)], class_name=cls, gap="0")

    def form(self, label, thanks):
        return void("msh/el", {
            "type": "form",
            "to": self.s.text(self.id("to"), "", max=100, label="Send messages to", optional=True,
                              hint="An email address. Leave empty to use the one WordPress has for your site."),
            "button": self.t("form_button", label, label="Form button", max=40),
            "thanks": self.t("thanks", thanks, label="Message after sending", max=200)})

    def btn(self, key, label, to, top="50", **kw):
        return buttons(button(self.t(key, label, max=32), link(to), **kw), style={"spacing": {"margin": {"top": sp(top)}}})


def a(page, token):
    return '<a href="%s">%s</a>' % (link(page), token)


def text_link(page, token):
    return paragraph(a(page, token), class_name="pm-link")


def basics(s, name, tagline, phone, email, address, hours, hours_label="Opening hours"):
    s.group("site/basics", "site", "Business basics")
    s.text("site.title", name, max=60, label="Site title", hint="Shown in the header, browser tab and search results.")
    s.text("site.tagline", tagline, max=100, label="Tagline")
    return {
        "name": s.text("biz.name", name, max=80, label="Business name"),
        "phone": s.text("biz.phone", phone, max=32, label="Phone"),
        "email": s.text("biz.email", email, max=80, label="Email"),
        "address": s.text("biz.address", address, max=120, label="Address"),
        "hours": s.rich("biz.hours", hours, max=240, label=hours_label, hint="One line per item."),
    }


def header(s, cta, page, *, weight="400", size="x-large", cls=None):
    s.group("site/header", "site", "Header")
    return group(
        group(
            site_title(font_size=size, weight=weight),
            group(navigation(), buttons(button(s.text("header.cta", cta, max=24, label="Header button"), link(page))),
                  layout={"type": "flex", "flexWrap": "nowrap"}, gap=sp("50")),
            align="wide", layout=ROW,
        ),
        align="full", padding={"top": sp("40"), "bottom": sp("40")}, layout={"type": "constrained"}, class_name=cls,
    )


def menu(items):
    return paragraph("<br>".join(a(p, t) for p, t in items), class_name="pm-menu", text="muted")


def built(pages, titles, head, foot):
    out = []
    for i, (slug, title) in enumerate(titles):
        out.append({"slug": slug, "title": title, "markup": "\n\n".join(pages[slug]), **({} if i else {"is_front_page": True})})
    return {"pages": out, "parts": {"header": head, "footer": foot}, "templates": template()}

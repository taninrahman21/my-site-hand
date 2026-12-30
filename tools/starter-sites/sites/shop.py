"""Shop starter site: "Solenne", a small maker of lamps and ceramics.

A product showcase with an order page, not a WooCommerce shop. Every product's
name, price and photos are slots in one "site" group, so the home page, the
shop page, its own page and "more from the studio" all change together.

Motion is plain CSS (shop.css) stored in the site's global styles: it needs no
script, keeps working without the plugin, is off for visitors who ask for less
motion, and nothing is hidden where the browser lacks scroll animations.
"""

import os
import re

from blocks import (Site, button, buttons, column, columns, cover, details, group, heading, image, navigation,
                    paragraph, section, separator, site_title)
from common import STACKS, base_styles, check_palette, font_pair
from kit import link, template

MANIFEST = {
    "slug": "shop",
    "name": "Product shop",
    "category": "shop",
    "description": "A calm, premium shop window for handmade or designed products. Product pages, a journal, delivery and care, and an order page. Customers order by email or phone.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "clay", "name": "Warm clay", "colors": {
        "base": "#f6efe6", "surface": "#efe4d6", "accent": "#dfcfbc", "contrast": "#2a201a",
        "muted": "#6b5748", "primary": "#94401f", "on-primary": "#ffffff"}},
    {"id": "sage", "name": "Garden sage", "colors": {
        "base": "#f5f5ee", "surface": "#e9ebde", "accent": "#d3d8c2", "contrast": "#20261b",
        "muted": "#535c49", "primary": "#4c5f35", "on-primary": "#ffffff"}},
    {"id": "evening", "name": "Evening", "colors": {
        "base": "#1c1512", "surface": "#271d18", "accent": "#3a2b23", "contrast": "#f5e9da",
        "muted": "#c0ab98", "primary": "#e79a63", "on-primary": "#1c1512"}},
    {"id": "porcelain", "name": "Porcelain blue", "colors": {
        "base": "#f8f9fa", "surface": "#eaeff3", "accent": "#d3dde5", "contrast": "#18222b",
        "muted": "#4c5b68", "primary": "#2b5478", "on-primary": "#ffffff"}},
    {"id": "rosewood", "name": "Rosewood", "colors": {
        "base": "#fbf4f2", "surface": "#f4e5e1", "accent": "#e7cbc5", "contrast": "#2b1a1c",
        "muted": "#6c5053", "primary": "#8a2f42", "on-primary": "#ffffff"}},
    {"id": "ink", "name": "Paper and ink", "colors": {
        "base": "#ffffff", "surface": "#f4f3f1", "accent": "#e2e0dc", "contrast": "#161514",
        "muted": "#57534e", "primary": "#1f1d1b", "on-primary": "#ffffff"}},
]]

FIGTREE = "Figtree, " + STACKS["system"]


def _files(name, weight, ranges):
    return [{"file": "fonts/%s-%s.woff2" % (name, k), "weight": weight, "style": "normal", "range": r} for k, r in ranges]


FIGTREE_FILES = _files("figtree", "300 900", [
    ("latin-ext", "U+100-113, U+116-127, U+12A-12B, U+12E-130, U+132-137, U+139-13E, U+141-148, U+14A-14D, U+150-151, U+154-161, U+164-165, U+16A-17E, U+218-21B, U+1E80-1E85, U+1E9E, U+1EF2-1EF3, U+20B9"),
    ("latin", "U+20-7E, U+A0-AC, U+AE-FF, U+131, U+152-153, U+2C6, U+2DA, U+2DC, U+2013-2014, U+2018-201A, U+201C-201E, U+2022, U+2026, U+2039-203A, U+2044, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215"),
])
YOUNG_FILES = _files("young-serif", "400", [
    ("latin-ext", "U+100-130, U+132-151, U+154-17E, U+218-21B, U+1E80-1E85, U+1E9E, U+1EF2-1EF3"),
    ("latin", "U+20-7E, U+A0-AC, U+AE-FF, U+131, U+152-153, U+2C6, U+2DA, U+2DC, U+2013-2014, U+2018-201A, U+201C-201E, U+2022, U+2026, U+2039-203A, U+2044, U+20AC, U+2122, U+2212, U+2215"),
])


def _pair(pid, name, heading_stack, heading_files, weight):
    return {
        "id": pid, "name": name,
        "heading": {"name": name + " headings", "fontFamily": heading_stack, "fontWeight": weight,
                    **({"files": heading_files} if heading_files else {})},
        "body": {"name": name + " body", "fontFamily": FIGTREE, "files": FIGTREE_FILES},
    }


FONT_PAIRS = [
    _pair("studio", "Studio", "'Young Serif', " + STACKS["transitional"], YOUNG_FILES, "400"),
    _pair("clean", "Clean", FIGTREE, FIGTREE_FILES, "600"),
    _pair("fine", "Fine", STACKS["didone"], None, "400"),
    font_pair("classic", "Classic", "old-style", "system", "600"),
]


def _styles():
    st = base_styles(button_radius="999px")
    for size in st["settings"]["typography"]["fontSizes"]:
        new = {"x-large": ("2.25rem", "1.6rem"), "xx-large": ("4rem", "2.4rem"), "huge": ("6.5rem", "3.4rem")}.get(size["slug"])
        if new:
            size["size"], size["fluid"] = new[0], {"min": new[1], "max": new[0]}
    st["settings"]["layout"] = {"contentSize": "720px", "wideSize": "1400px"}
    st["settings"]["useRootPaddingAwareAlignments"] = True
    st["styles"]["spacing"]["padding"] = {"top": "0px", "bottom": "0px", "left": "clamp(1.25rem, 4vw, 3.5rem)", "right": "clamp(1.25rem, 4vw, 3.5rem)"}
    st["styles"]["elements"]["heading"]["typography"].update({"lineHeight": "1.06", "letterSpacing": "-0.02em"})
    st["styles"]["elements"]["button"]["spacing"]["padding"] = {"top": "1rem", "right": "1.9rem", "bottom": "1rem", "left": "1.9rem"}
    css = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), "shop.css"), encoding="utf-8").read()
    css = re.sub(r"/\*.*?\*/", "", css, flags=re.S)
    st["styles"]["css"] = "".join(line.strip() for line in css.splitlines())
    return st


STYLES = _styles()

NAVIGATION = [
    {"label": "Shop", "page": "shop"},
    {"label": "Studio", "page": "studio"},
    {"label": "Journal", "page": "journal"},
    {"label": "Delivery and care", "page": "care"},
]

# key, page slug, kind, name, price, photo + alt, detail photo + alt, lead, story, size, care
PRODUCTS = [
    ("dusk", "dusk-lamp", "Lighting", "Dusk lamp", "$240",
     ("p1", "Terracotta table lamp with a wide domed shade, glowing softly underneath"),
     ("d1", "The Dusk lamp in a dark room, its light falling down the stem"),
     "A wide, low shade that sends the light down and keeps it out of your eyes.",
     "We throw the shade and the stem as two pieces and join them by hand. The glaze pools a little at the rim, so no two are quite the same.",
     "Shade 34 cm wide, 38 cm tall. Stoneware, 2.8 kg. Takes one E14 bulb, which we include. Fabric cable, 1.8 m, with a switch.",
     "Dust with a dry cloth. If you need to, wipe the glaze with a damp one after the lamp has cooled."),
    ("ember", "ember-lamp", "Lighting", "Ember lamp", "$190",
     ("p5", "Round white glass lamp on a dark ceramic base"),
     ("d5", "The Ember lamp lit in the evening, standing on two books"),
     "A round glass globe on a heavy ceramic foot. Small enough for a bedside table.",
     "The glass is blown for us by a workshop two streets away. We make the foot to fit each globe, never the other way round.",
     "Globe 20 cm wide, 29 cm tall. Stoneware and opal glass, 1.9 kg. Warm LED bulb included, with a dimmer on the cable.",
     "Lift the globe off to clean it. Warm water is enough. Let it dry before you put it back."),
    ("twin", "twin-vases", "Ceramics", "Twin vases", "$118",
     ("p2", "A tall cream vase with olive branches beside a rounder sage green vase"),
     ("d2", "Close view of the sage vase holding fresh branches"),
     "One tall, one round. They were made to stand next to each other.",
     "The pair started as a mistake: two test pieces left on the same shelf. We liked them together and have sold them that way since.",
     "Tall vase 31 cm, round vase 26 cm. Stoneware, glazed inside and out. Both hold water.",
     "Rinse by hand with a bottle brush. Change the water every two days and the glaze will stay clear."),
    ("moon", "moon-vase", "Ceramics", "Moon vase", "$88",
     ("p6", "A large round cream vase with a small neck"),
     ("d6", "The Moon vase in a clay glaze with tall leafy branches"),
     "A full, round vase that needs only one branch.",
     "Round shapes are the hardest to throw, because the wall wants to fall in. We make six at a time and usually keep four.",
     "24 cm wide, 23 cm tall. Stoneware with a dry, chalky glaze. Holds water.",
     "Wash by hand. The matt surface can mark, so keep it away from oil and wine."),
    ("supper", "supper-bowls", "Ceramics", "Supper bowls, set of four", "$96",
     ("p3", "Four stacked bowls in clay, black and cream"),
     ("d3", "Four bowls seen from above, each in a different glaze"),
     "Deep enough for soup, wide enough for pasta. Four glazes that go together.",
     "This is the bowl we eat lunch from every day at the studio. We changed the foot three times until it stacked without a sound.",
     "19 cm wide, 7 cm deep. Stoneware. Safe in the oven up to 180 °C, the microwave and the dishwasher.",
     "Everyday use is fine. Let hot bowls cool before you put them in cold water."),
    ("jug", "morning-jug", "Ceramics", "Morning jug", "$74",
     ("p4", "A cream jug with a round handle on a dark background"),
     ("d4", "The Morning jug on a wooden board with two small cups"),
     "For milk, water, or the flowers you picked on the way home.",
     "The handle is pulled by hand and sized for four fingers. The lip is cut last, and it does not drip.",
     "21 cm tall, holds 1.1 litres. Stoneware, glazed inside. Safe in the dishwasher.",
     "Dishwasher or by hand. To remove tea marks, soak overnight with a spoon of baking soda."),
]


def build(s: Site):
    pages = {}

    # ---------------------------------------------------------------- basics
    s.group("site/basics", "site", "Business basics")
    s.text("site.title", "Solenne", max=60, label="Site title", hint="Shown in the header, browser tab and search results.")
    s.text("site.tagline", "Lamps and ceramics, made slowly by hand", max=100, label="Tagline")
    name = s.text("biz.name", "Solenne", max=80, label="Business name")
    phone = s.text("biz.phone", "(555) 014-2290", max=32, label="Phone")
    email = s.text("biz.email", "hello@solenne.example", max=80, label="Email", hint="Order buttons open an email to this address.")
    address = s.text("biz.address", "14 Kiln Yard, Marlow Bay", max=120, label="Address")
    hours = s.rich("biz.hours", "Wednesday to Friday: 10am to 5pm<br>Saturday: 11am to 4pm", max=200,
                   label="Opening hours", hint="One line per day range.")
    order_label = s.text("biz.order_button", "Order by email", max=28, label="Order button on products")
    mail = "mailto:" + email

    prod = {}
    for i, (key, page, kind, title, price, photo, photo2, *_rest) in enumerate(PRODUCTS, 1):
        s.group("site/product-%s" % key, "site", "Product %d: %s" % (i, title))
        p = "product.%s" % key
        prod[key] = {
            "page": page, "kind": kind,
            "name": s.text(p + ".name", title, max=60, label="Name", hint="Changes everywhere this product appears."),
            "price": s.text(p + ".price", price, max=24, label="Price"),
            "img": s.image("image:product.%s" % key, "assets/%s.webp" % photo[0], label="Main photo"),
            "alt": s.text(p + ".alt", photo[1], max=140, label="Main photo description", hint="Describe the photo for people who cannot see it."),
            "img2": s.image("image:product.%s-detail" % key, "assets/%s.webp" % photo2[0], label="Second photo"),
            "alt2": s.text(p + ".alt2", photo2[1], max=140, label="Second photo description"),
        }

    # ---------------------------------------------------------------- pieces
    def text_link(token, page):
        return paragraph('<a href="%s">%s</a>' % (link(page), token), class_name="sl-link")

    def product_card(key, aspect="9/11"):
        d = prod[key]
        return column(
            image(d["img"], d["alt"], aspect=aspect, radius="18px"),
            group(
                heading('<a href="%s">%s</a>' % (link(d["page"]), d["name"]), 3, font_size="medium"),
                paragraph(d["price"], text="muted"),
                layout={"type": "flex", "flexWrap": "nowrap", "justifyContent": "space-between", "verticalAlignment": "top"},
                class_name="sl-row", gap="1rem", margin={"top": "1rem"},
            ),
            class_name="sl-card",
        )

    def grid(*keys, aspect="9/11"):
        return columns(*[product_card(k, aspect) for k in keys], gap="var:preset|spacing|40", class_name="sl-grid")

    def head_row(prefix, title, link_text=None, page=None):
        kids = [heading(s.text(prefix + ".heading", title), font_size="xx-large")]
        if link_text:
            kids.append(text_link(s.text(prefix + ".link", link_text, max=40), page))
        return group(*kids, align="wide", margin={"bottom": "var:preset|spacing|60"}, class_name="sl-reveal",
                     layout={"type": "flex", "flexWrap": "wrap", "justifyContent": "space-between", "verticalAlignment": "bottom"})

    def page_top(page, title, lead):
        s.group("%s/intro" % page, page, "Introduction")
        return section(
            columns(
                column(heading(s.text(page + ".intro.heading", title), 1, font_size="huge"), width="62%"),
                column(paragraph(s.text(page + ".intro.lead", lead, max=280), font_size="large", text="muted"), width="38%", class_name="sl-lead"),
                gap="var:preset|spacing|60",
            ),
            pad="70",
        )

    def order_band(page, title, text, label="How to order", to="order"):
        """Dark rounded panel that closes a page."""
        s.group("%s/cta" % page, page, "Call to action")
        return section(
            group(
                columns(
                    column(heading(s.text(page + ".cta.heading", title), font_size="xx-large", text="base"), width="58%"),
                    column(
                        paragraph(s.text(page + ".cta.text", text), font_size="large"),
                        buttons(button(s.text(page + ".cta.button", label, max=28), link(to), bg="base", text="contrast"),
                                style={"spacing": {"margin": {"top": "var:preset|spacing|40"}}}),
                        width="42%",
                    ),
                    align=None, gap="var:preset|spacing|60",
                ),
                align="wide", bg="contrast", text="base", radius="var(--wp--custom--radius--card, 28px)", class_name="sl-reveal",
                padding={k: "var:preset|spacing|70" for k in ("top", "right", "bottom", "left")},
            ),
            pad="70",
        )

    # ---------------------------------------------------------------- header
    s.group("site/header", "site", "Header")
    header = group(
        group(
            site_title(font_size="x-large", weight="400"),
            group(
                navigation(),
                buttons(button(s.text("header.cta", "Order", max=24, label="Header button"), link("order"))),
                layout={"type": "flex", "flexWrap": "nowrap"}, gap="var:preset|spacing|50",
            ),
            align="wide", layout={"type": "flex", "flexWrap": "nowrap", "justifyContent": "space-between"},
        ),
        align="full", padding={"top": "var:preset|spacing|40", "bottom": "var:preset|spacing|40"},
        layout={"type": "constrained"},
    )

    s.group("site/footer", "site", "Footer")

    def menu(*items):
        return paragraph("<br>".join('<a href="%s">%s</a>' % (link(p), t) for p, t in items), class_name="sl-menu", text="muted")

    footer = group(
        columns(
            column(
                site_title(font_size="xx-large", weight="400"),
                paragraph(s.text("footer.about", "Lamps and ceramics, made by hand in small batches.", label="About text"), text="muted"),
                width="32%",
            ),
            column(
                heading(s.text("footer.shop_heading", "Shop", max=40, label="Products heading"), 3, font_size="medium"),
                menu(*[(d["page"], d["name"]) for d in prod.values()]),
            ),
            column(
                heading(s.text("footer.help_heading", "Help", max=40, label="Help heading"), 3, font_size="medium"),
                menu(*[(p, s.text("footer.link_" + k, t, max=40, label="Link: " + t)) for p, k, t in [
                    ("order", "order", "How to order"), ("care", "care", "Delivery and care"),
                    ("studio", "studio", "Our studio"), ("journal", "journal", "Journal")]]),
            ),
            column(
                heading(s.text("footer.visit_heading", "Visit", max=40, label="Address heading"), 3, font_size="medium"),
                paragraph(address + "<br>" + phone + "<br>" + email, text="muted"),
                paragraph(hours, text="muted"),
                width="26%",
            ),
            gap="var:preset|spacing|50",
        ),
        group(
            separator(),
            paragraph("© " + name + ". " + s.text("footer.legal", "Every piece is made to be used.", max=120, label="Legal line"),
                      text="muted", font_size="small"),
            align="wide",
        ),
        align="full", bg="surface",
        padding={"top": "var:preset|spacing|70", "bottom": "var:preset|spacing|50"},
        layout={"type": "constrained"},
    )

    # ------------------------------------------------------------------ home
    s.group("home/hero", "home", "Opening picture")
    hero = cover(
        heading(s.text("home.hero.heading", "Light that stays soft.", max=50, hint="Four to six words look best."), 1, font_size="huge",
                style={"color": {"text": "#ffffff"}}),
        paragraph(s.text("home.hero.subheading", "Lamps and ceramics, made slowly by hand for rooms you live in.", max=160), font_size="large",
                  style={"color": {"text": "#ffffff"}, "spacing": {"margin": {"top": "var:preset|spacing|40"}}}),
        buttons(button(s.text("home.hero.cta_primary", "See the collection", max=28), link("shop"), color=("#ffffff", "#2a201a")),
                style={"spacing": {"margin": {"top": "var:preset|spacing|50"}}}),
        src=s.image("image:home.hero", "assets/hero.webp", label="Full-screen picture", size="full",
                    hint="A wide photo, at least 1920 pixels. Keep the left side plain, because the words sit there."),
        alt=s.text("home.hero.image_alt", "A glowing table lamp, a dark vase with olive branches and a clay bowl in front of an arched wall", max=140,
                   label="Picture description"),
        gradient="linear-gradient(90deg,rgba(52,24,10,0.62) 0%,rgba(52,24,10,0.12) 60%,rgba(52,24,10,0) 100%)",
        min_height=100, class_name="sl-hero",
        layout={"type": "constrained", "contentSize": "1400px"},
    )

    s.group("home/statement", "home", "Statement")
    statement = section(
        columns(
            column(heading(s.text("home.statement.heading", "Four people, one room, and only as many pieces as we can make well.", max=140),
                           font_size="xx-large"), width="66%", class_name="sl-reveal"),
            column(
                paragraph(s.text("home.statement.body", "We throw, dry and glaze everything in the same workshop. We make a small batch, sell it, and start again."),
                          text="muted", font_size="large"),
                text_link(s.text("home.statement.link", "Visit the studio", max=40), "studio"),
                width="34%", vcenter=False, class_name="sl-reveal",
            ),
            gap="var:preset|spacing|70",
        ),
    )

    s.group("home/new", "home", "New this season")
    new = section(
        head_row("home.new", "New this season", "See everything", "shop"),
        grid("dusk", "twin", "supper", "jug"),
        pad="70",
    )

    s.group("home/evening", "home", "Day to evening")
    evening = group(
        group(
            image(s.image("image:home.day", "assets/day.webp", label="Daytime picture", size="full",
                          hint="Take both pictures from the same spot. Keep the left side plain, because the words sit there."),
                  s.text("home.evening.day_alt", "A white lamp, switched off, on a wooden sideboard in daylight", max=140, label="Daytime picture description"),
                  aspect="1/1", radius="18px", class_name="sl-day"),
            image(s.image("image:home.night", "assets/dusk.webp", label="Evening picture", size="full"),
                  s.text("home.evening.night_alt", "The same lamp switched on in the evening, warming the wall behind it", max=140, label="Evening picture description"),
                  aspect="1/1", radius="18px", class_name="sl-night"),
            group(
                heading(s.text("home.evening.heading", "Made for the end of the day.", max=60), font_size="xx-large"),
                paragraph(s.text("home.evening.text", "Our lamps point down, not out. The table is bright, the room is calm, and nobody has to squint.", max=200),
                          font_size="large"),
                text_link(s.text("home.evening.link", "See the lamps", max=40), "dusk-lamp"),
                class_name="sl-dusk-text",
            ),
            class_name="sl-dusk-pin", layout={"type": "default"},
        ),
        align="full", margin={"top": "0", "bottom": "0"}, class_name="sl-dusk", layout={"type": "default"},
    )

    s.group("home/rooms", "home", "Two ways in")

    def tile(key, img, alt, title, page):
        return column(cover(
            heading('<a href="%s">%s</a>' % (link(page), s.text("home.rooms.%s_title" % key, title, max=30, label=title + " title")),
                    font_size="xx-large", style={"color": {"text": "#ffffff"}}),
            src=s.image("image:home.%s" % key, "assets/%s.webp" % img, label=title + " picture"),
            alt=s.text("home.rooms.%s_alt" % key, alt, max=140, label=title + " picture description"),
            gradient="linear-gradient(180deg,rgba(30,16,8,0) 45%,rgba(30,16,8,0.72) 100%)",
            align=None, min_height=640, unit="px", position="bottom left", radius="28px", class_name="sl-tile",
        ), class_name="sl-reveal")

    rooms = section(
        columns(
            tile("lighting", "d5", "A round lamp glowing in a dark room", "Lighting", "ember-lamp"),
            tile("ceramics", "d3", "Four handmade bowls seen from above", "Ceramics", "shop"),
            gap="var:preset|spacing|40",
        ),
    )

    s.group("home/story", "home", "Studio story")
    story = section(
        group(
            columns(
                column(
                    heading(s.text("home.story.heading", "One small studio, a few good things."), font_size="xx-large", text="base"),
                    paragraph(s.text("home.story.text", "Each piece is thrown, dried and glazed in the same room. It takes about five weeks. We think you can feel it in the hand."),
                              font_size="large"),
                    buttons(button(s.text("home.story.button", "How we work", max=28), link("studio"), bg="base", text="contrast"),
                            style={"spacing": {"margin": {"top": "var:preset|spacing|40"}}}),
                    width="50%", vcenter=True,
                ),
                column(image(s.image("image:home.story", "assets/wheel.webp", label="Studio picture"),
                             s.text("home.story.alt", "A freshly thrown pot on a potter's wheel", max=140, label="Studio picture description"),
                             aspect="1/1", radius="18px", class_name="sl-zoom"), width="50%", vcenter=True),
                align=None, vcenter=True, gap="var:preset|spacing|70",
            ),
            align="wide", bg="contrast", text="base", radius="var(--wp--custom--radius--card, 28px)", class_name="sl-reveal",
            padding={k: "var:preset|spacing|70" for k in ("top", "right", "bottom", "left")},
        ),
        pad="60",
    )

    s.group("home/review", "home", "Review")
    review = section(
        group(
            paragraph(s.text("home.review.quote", "“I bought one lamp for the hall. Now it is the light we leave on all evening.”", max=200, label="Quote"),
                      align="center", font_size="xx-large",
                      style={"typography": {"fontFamily": "var:preset|font-family|heading", "lineHeight": "1.15"}}),
            paragraph(s.text("home.review.name", "Ines M., Dusk lamp", max=60, label="Name"), align="center", text="muted"),
            layout={"type": "constrained", "contentSize": "980px"}, class_name="sl-reveal",
        ),
    )

    s.group("home/promises", "home", "Good to know")
    promises = section(
        columns(*[column(
            heading(s.text("home.promises.item%d_title" % i, t, label="Point %d title" % i), 3),
            paragraph(s.text("home.promises.item%d_text" % i, d, label="Point %d text" % i), text="muted"),
        ) for i, (t, d) in enumerate([
            ("Packed by us", "Wrapped in paper and card, and sent within three days."),
            ("Thirty days to decide", "If it does not suit the room, send it back."),
            ("Mended for life", "Chipped a rim? We will repair it if we can."),
        ], 1)], gap="var:preset|spacing|60"),
        pad="70",
    )
    pages["home"] = [hero, statement, new, evening, rooms, story, review, promises]

    # ------------------------------------------------------------------ shop
    intro = page_top("shop", "The collection", "Six pieces, all in the studio now. When a batch is gone, the next one takes about five weeks.")
    s.group("shop/lighting", "shop", "Lighting")
    lighting = section(head_row("shop.lighting", "Lighting"), grid("dusk", "ember", aspect="1/1"), pad="50")
    s.group("shop/ceramics", "shop", "Ceramics")
    ceramics = section(head_row("shop.ceramics", "Ceramics"), grid("twin", "moon", "supper", "jug"), pad="70")
    pages["shop"] = [intro, lighting, ceramics,
                     order_band("shop", "Something made for your room?", "We take a few commissions each season: other sizes, other glazes, or a full table set.",
                                "Ask about a commission")]

    # -------------------------------------------------------------- products
    for idx, (key, page, kind, title, price, _p1, _p2, lead, story_text, size, care) in enumerate(PRODUCTS):
        d = prod[key]
        s.group("%s/product" % page, page, "Product")
        q = "%s.product" % page
        main = section(
            columns(
                column(
                    image(d["img"], d["alt"], aspect="9/10", radius="18px"),
                    image(d["img2"], d["alt2"], aspect="9/10", radius="18px", class_name="sl-zoom"),
                    width="56%",
                ),
                column(
                    paragraph('<a href="%s">%s</a>' % (link("shop"), s.text(q + ".back", "All pieces", max=30, label="Back link")), class_name="sl-link", font_size="small"),
                    heading(d["name"], 1, font_size="xx-large"),
                    paragraph(d["price"], font_size="x-large", style={"typography": {"fontFamily": "var:preset|font-family|heading"}}),
                    paragraph(s.text(q + ".lead", lead, label="Short description"), font_size="large"),
                    paragraph(s.text(q + ".story", story_text, max=320, label="Story"), text="muted"),
                    buttons(
                        button(order_label, mail),
                        button(s.text(q + ".cta", "How ordering works", max=28, label="Second button"), link("order"), outline=True),
                        style={"spacing": {"margin": {"top": "var:preset|spacing|50", "bottom": "var:preset|spacing|50"}}},
                    ),
                    group(
                        details(s.text(q + ".size_title", "Size and materials", max=40), s.text(q + ".size", size, max=320, label="Size and materials text")),
                        details(s.text(q + ".care_title", "Care", max=40), s.text(q + ".care", care, max=320, label="Care text")),
                        details(s.text(q + ".delivery_title", "Delivery and returns", max=40),
                                s.text(q + ".delivery", "Sent within three days, well wrapped. You have thirty days to change your mind.", max=320, label="Delivery text")),
                        class_name="sl-details", gap="0",
                    ),
                    width="44%", class_name="sl-stick",
                ),
                gap="var:preset|spacing|70",
            ),
            pad="50",
        )
        s.group("%s/more" % page, page, "More pieces")
        others = [PRODUCTS[(idx + n) % len(PRODUCTS)][0] for n in (1, 2, 3, 4)]
        more = section(head_row("%s.more" % page, "More from the studio", "See everything", "shop"), grid(*others), pad="70")
        pages[page] = [main, more]

    # ---------------------------------------------------------------- studio
    intro = page_top("studio", "Made in one room", "Solenne began in 2016 with one wheel and a borrowed kiln. We still work in the same yard, a few steps from the sea.")
    s.group("studio/picture", "studio", "Wide picture")
    wide = section(
        group(image(s.image("image:studio.shelves", "assets/studio.webp", label="Wide picture", size="full"),
                    s.text("studio.picture.alt", "Wooden shelves filled with finished vases, bowls, cups and jugs", max=140, label="Picture description"),
                    aspect="21/10", radius="28px", class_name="sl-zoom"), align="wide", layout={"type": "default"}),
        pad="20",
    )
    s.group("studio/process", "studio", "How we work")
    steps = []
    for i, (img, alt, t, d) in enumerate([
        ("wheel", "A clay pot on the wheel with a lump of clay beside it", "Thrown", "Every piece begins as a ball of stoneware clay. A bowl takes four minutes on the wheel. A moon vase takes forty."),
        ("glaze", "Twelve square test tiles in different glaze colours", "Glazed", "We mix our own glazes and test each one on small tiles. Most never leave the test board. The good ones stay for years."),
        ("kiln", "A brick kiln glowing orange, with a vase and bowls inside", "Fired", "Two firings, three days each with the cooling. We open the door on a Monday, and it still feels like a present."),
    ], 1):
        k = "studio.process.item%d" % i
        steps.append(group(
            image(s.image("image:studio.step%d" % i, "assets/%s.webp" % img, label="Step %d picture" % i),
                  s.text(k + "_alt", alt, max=140, label="Step %d picture description" % i), aspect="5/4", radius="18px", class_name="sl-zoom"),
            heading(s.text(k + "_title", t, label="Step %d title" % i), 3, font_size="x-large"),
            paragraph(s.text(k + "_text", d, label="Step %d text" % i), text="muted"),
            margin={"bottom": "var:preset|spacing|60"},
        ))
    process = section(
        columns(
            column(
                heading(s.text("studio.process.heading", "Five weeks, three pairs of hands"), font_size="xx-large"),
                paragraph(s.text("studio.process.text", "Nothing here is fast. Clay dries when it wants to, and the kiln decides the rest."), font_size="large", text="muted"),
                width="42%", class_name="sl-stick",
            ),
            column(*steps, width="58%"),
            gap="var:preset|spacing|70",
        ),
    )
    s.group("studio/people", "studio", "People")
    people = section(
        head_row("studio.people", "The four of us"),
        columns(*[column(
            heading(s.text("studio.people.person%d_name" % i, n, max=60, label="Person %d name" % i), 3),
            paragraph(s.text("studio.people.person%d_text" % i, t, label="Person %d text" % i), text="muted"),
        ) for i, (n, t) in enumerate([
            ("Clara Voss", "Started the studio. Throws the large pieces and worries about the kiln."),
            ("Mateo Lind", "Makes the lamps, from the first sketch to the last screw."),
            ("Hana Okafor", "Mixes the glazes and keeps the notebook nobody else can read."),
            ("Jonas Reed", "Packs your order, answers your email and makes the coffee."),
        ], 1)], gap="var:preset|spacing|50", class_name="sl-people"),
        bg="surface",
    )
    pages["studio"] = [intro, wide, process, people,
                       order_band("studio", "Come and see it", "The door is open from Wednesday to Saturday. You can watch, ask questions and buy from the shelf.", "Plan a visit")]

    # --------------------------------------------------------------- journal
    intro = page_top("journal", "Notes from the studio", "Short pieces about clay, light and the things we get wrong before we get them right.")

    def article(sid, label, img, alt, title, date, paras, flip=False):
        s.group("journal/%s" % sid, "journal", label)
        k = "journal.%s" % sid
        pic = column(image(s.image("image:journal.%s" % sid, "assets/%s.webp" % img, label="Picture"),
                           s.text(k + ".alt", alt, max=140, label="Picture description"), aspect="4/5", radius="18px", class_name="sl-zoom"),
                     width="46%", class_name="sl-stick")
        txt = column(
            paragraph(s.text(k + ".date", date, max=40, label="Date"), text="muted", font_size="small"),
            heading(s.text(k + ".heading", title), font_size="xx-large"),
            *[paragraph(s.rich("%s.p%d" % (k, n), t, max=600, label="Paragraph %d" % n), **({"font_size": "large"} if n == 1 else {})) for n, t in enumerate(paras, 1)],
            width="54%",
        )
        return section(columns(*([txt, pic] if flip else [pic, txt]), gap="var:preset|spacing|70"), pad="70")

    pages["journal"] = [
        intro,
        article("kiln", "First note", "kiln", "A kiln glowing orange with finished pieces inside", "Why we fire everything twice", "12 March", [
            "A pot that has been fired once looks finished. It is hard, it is pink, and it rings when you tap it. It would also leak all over your table.",
            "The first firing drives the water out of the clay and leaves it strong enough to handle. It stays thirsty, which is what we want: when we dip it in glaze, it drinks an even coat in about three seconds.",
            "The second firing is hotter and slower. The glaze melts, the clay tightens, and the two become one thing. That is the moment a bowl stops being a sponge and starts being a bowl.",
            "<strong>It costs us an extra week.</strong> It is also the reason we can say yes when you ask about the dishwasher.",
        ]),
        article("glaze", "Second note", "glaze", "Test tiles in twelve glaze colours", "Twelve tiles, one green", "20 January", [
            "Hana wanted the green of an olive leaf. The underside, not the top. It took twelve tiles and most of the winter.",
            "The first four were too blue. The next five looked right wet and grey when dry. Number ten was perfect, until we fired it again and could not repeat it.",
            "The one we use now is number twelve. It has a little iron and a little ash from the stove in the corner. On the Twin vases it turns darker where the glaze is thick, just under the neck. Look for it when yours arrives.",
        ], flip=True),
        article("branches", "Third note", "d6", "A round clay vase with tall olive branches", "How to arrange three branches", "4 November", [
            "You do not need a bouquet. Three branches and a vase with a narrow neck will do more for a room, and they last two weeks.",
            "Cut the first one twice as tall as the vase. Cut the second a hand shorter, and let it lean the other way. The third should be short and full, to hide the place where they cross.",
            "Then take one leaf off, step back, and stop. Stopping is the difficult part.",
        ]),
        order_band("journal", "Seen something you like?", "Everything in these notes is made here, and most of it is on the shelf now.", "See the collection", "shop"),
    ]

    # ------------------------------------------------------------------ care
    intro = page_top("care", "Delivery and care", "How your order travels, what happens if it breaks, and how to keep it looking good.")
    s.group("care/delivery", "care", "Delivery")
    delivery = section(
        columns(*[column(group(
            heading(s.text("care.delivery.item%d_title" % i, t, label="Item %d title" % i), font_size="x-large"),
            paragraph(s.text("care.delivery.item%d_text" % i, d, label="Item %d text" % i), text="muted"),
            bg="surface", radius="var(--wp--custom--radius--card, 28px)", min_height="100%",
            padding={k: "var:preset|spacing|50" for k in ("top", "right", "bottom", "left")},
        ), class_name="sl-reveal") for i, (t, d) in enumerate([
            ("Sent in three days", "We pack every order ourselves. Local parcels take two to four days, and others take five to ten."),
            ("$12 flat, or free", "One price for delivery, however many pieces you choose. Orders over $200 travel free."),
            ("Broken? We replace it", "Send us a photo within a week. We will send another, and you can keep the pieces for the garden."),
        ], 1)], gap="var:preset|spacing|40"),
        pad="40",
    )
    s.group("care/looking-after", "care", "Looking after it")
    after = section(
        columns(
            column(image(s.image("image:care.parcel", "assets/parcel.webp", label="Picture"),
                         s.text("care.looking-after.alt", "Two cardboard parcels tied with cream ribbon and a clay cup on top", max=140, label="Picture description"),
                         aspect="4/5", radius="18px", class_name="sl-zoom"), width="44%", class_name="sl-stick"),
            column(
                heading(s.text("care.looking-after.heading", "Use it every day"), font_size="xx-large"),
                paragraph(s.text("care.looking-after.text", "Our pieces are made for kitchens, not cabinets. A few habits will keep them well."), font_size="large", text="muted"),
                group(*[details(s.text("care.looking-after.q%d" % i, q, max=120, label="Question %d" % i),
                                s.rich("care.looking-after.a%d" % i, a, label="Answer %d" % i)) for i, (q, a) in enumerate([
                    ("Can it go in the dishwasher?", "Bowls, cups and jugs: yes. Vases and lamps: please wash by hand."),
                    ("What about the oven?", "Supper bowls are safe up to 180 °C. Put them in while the oven is still cold, so they warm up slowly."),
                    ("The bottom scratches my table", "We sand every foot, but wood is soft. Ask us for felt dots. They are free."),
                    ("Which bulb does my lamp take?", "It is written under the base. We send a warm one with every lamp, and spares cost <strong>$6</strong>."),
                    ("How do I return something?", "Email us within thirty days. Pack it as it came, and we will refund you when it arrives."),
                    ("It chipped after a year. Now what?", "Send a photo. We can often smooth or fill a rim, and we only charge for the postage."),
                ], 1)], class_name="sl-details", gap="0", margin={"top": "var:preset|spacing|50"}),
                width="56%",
            ),
            gap="var:preset|spacing|70",
        ),
    )
    pages["care"] = [intro, delivery, after,
                     order_band("care", "Still wondering?", "Write to us. Jonas answers every email, usually on the same day.", "Contact us")]

    # ----------------------------------------------------------------- order
    intro = page_top("order", "Order from us", "There is no checkout here. You write to us, we answer in person, and your parcel leaves within three days.")
    s.group("order/steps", "order", "How it works")
    how = section(
        columns(*[column(
            heading(s.text("order.steps.item%d_title" % i, t, label="Step %d title" % i), font_size="x-large"),
            paragraph(s.text("order.steps.item%d_text" % i, d, label="Step %d text" % i), text="muted"),
            class_name="sl-reveal",
        ) for i, (t, d) in enumerate([
            ("1. Tell us what you like", "Send the name of the piece, how many, and where it is going."),
            ("2. We reply with the total", "You get the full price with delivery, a date, and a safe payment link."),
            ("3. It leaves the studio", "We wrap it, send it and email you the tracking number."),
        ], 1)], gap="var:preset|spacing|60"),
        pad="40",
    )
    s.group("order/contact", "order", "Contact")

    def fact(label_id, label, value):
        return group(
            paragraph(s.text("order.contact." + label_id, label, max=30, label=label + " label"), text="muted", font_size="small"),
            paragraph(value, font_size="large"), gap="0.25rem",
        )

    contact = section(
        columns(
            column(image(s.image("image:order.picture", "assets/d4.webp", label="Picture"),
                         s.text("order.contact.alt", "A cream jug and two small cups on a wooden board", max=140, label="Picture description"),
                         aspect="1/1", radius="28px", class_name="sl-zoom"), width="50%", vcenter=True),
            column(
                heading(s.text("order.contact.heading", "Write, call or knock"), font_size="xx-large"),
                fact("email_label", "Email", email),
                fact("phone_label", "Phone", phone),
                fact("address_label", "Studio", address),
                fact("hours_label", "Open", hours),
                buttons(button(order_label, mail), style={"spacing": {"margin": {"top": "var:preset|spacing|40"}}}),
                width="50%", vcenter=True,
            ),
            vcenter=True, gap="var:preset|spacing|70",
        ),
    )
    pages["order"] = [intro, how, contact]

    titles = [("home", "Home"), ("shop", "Shop")] + [(p[1], p[3]) for p in PRODUCTS] + [
        ("studio", "Studio"), ("journal", "Journal"), ("care", "Delivery and care"), ("order", "Order")]
    out = []
    for slug, title in titles:
        page = {"slug": slug, "title": title, "markup": "\n\n".join(pages[slug])}
        if slug == "home":
            page["is_front_page"] = True
        out.append(page)
    return {"pages": out, "parts": {"header": header, "footer": footer}, "templates": template()}

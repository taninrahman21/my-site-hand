"""Premium restaurant starter site: "Cinder", a small dining room built around one open fire.

Dark, close and warm. Signature dishes are shared slots, so the home page strip
and the menu always agree. Tables are booked by phone, email or the contact
form; there is no booking engine to set up.
"""

from blocks import (Site, button, buttons, column, columns, cover, group, heading, image, paragraph, section,
                    separator, site_title)
from common import check_palette
from kit import link
from premium import CARD, FLOW, Page, a, basics, box, built, face, header, menu, pair, sp, styles, text_link

MANIFEST = {
    "slug": "fine-dining",
    "name": "Fine restaurant",
    "category": "restaurant",
    "description": "A dark, cinematic site for a restaurant that takes food seriously. A full menu with prices, a wine list, the kitchen's story, private dining and table requests.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "ember", "name": "Ember", "colors": {
        "base": "#120e0b", "surface": "#1d1712", "accent": "#35281e", "contrast": "#f7ecdd",
        "muted": "#b8a48f", "primary": "#f28b46", "on-primary": "#1a0d05"}},
    {"id": "cellar", "name": "Wine cellar", "colors": {
        "base": "#150b0e", "surface": "#211216", "accent": "#3c2027", "contrast": "#f8e9e6",
        "muted": "#c0a3a2", "primary": "#e8848a", "on-primary": "#1f080c"}},
    {"id": "olive", "name": "Olive grove", "colors": {
        "base": "#0f110b", "surface": "#191c12", "accent": "#2d331f", "contrast": "#f1f0de",
        "muted": "#a9ab90", "primary": "#c6cf6a", "on-primary": "#15180a"}},
    {"id": "tide", "name": "Night tide", "colors": {
        "base": "#0a1114", "surface": "#111c20", "accent": "#1f3239", "contrast": "#e9f1f0",
        "muted": "#98adb0", "primary": "#74c3c0", "on-primary": "#07191b"}},
    {"id": "linen", "name": "Linen and brick", "colors": {
        "base": "#faf5ec", "surface": "#f1e8da", "accent": "#e2d3be", "contrast": "#241a13",
        "muted": "#66543f", "primary": "#9c3a1c", "on-primary": "#ffffff"}},
    {"id": "salt", "name": "Salt and ink", "colors": {
        "base": "#ffffff", "surface": "#f4f3f0", "accent": "#e3e0d9", "contrast": "#151412",
        "muted": "#57534b", "primary": "#23201c", "on-primary": "#ffffff"}},
]]

HANKEN = face("Hanken Grotesk", "hanken", "400 700")
FONT_PAIRS = [
    pair("supper", "Supper", face("Gloock", "gloock", "400", "didone"), HANKEN, "400"),
    pair("plain", "Plain", HANKEN, HANKEN, "600"),
    pair("bookish", "Bookish", "old-style", HANKEN, "500"),
    pair("classic", "Classic", "didone", "system", "400"),
]

STYLES = styles("fine_dining", {"large": ("1.15rem", "1.3rem"), "x-large": ("1.6rem", "2.1rem"),
                                "xx-large": ("2.5rem", "4.5rem"), "huge": ("3.6rem", "8.75rem")},
                line="1.02", spacing="-0.015em", button_radius="4px")

NAVIGATION = [
    {"label": "Menu", "page": "menu"},
    {"label": "Wine", "page": "wine"},
    {"label": "The kitchen", "page": "kitchen"},
    {"label": "Private dining", "page": "private-dining"},
]

WHITE = {"color": {"text": "#ffffff"}}

# key, name, price, description, picture, alt
DISHES = [
    ("lamb", "Rack of lamb", "$46", "Oak smoke, thyme, its own juices", "ribs", "A roasted rack of lamb with thyme on a dark slate board"),
    ("shellfish", "Shellfish in broth", "$24", "Prawns, mussels, fennel, burnt toast", "prawn", "Prawns, mussels and white fish in a bowl with fennel and toast"),
    ("beef", "Beef fillet", "$48", "Charred tomato, asparagus, bone sauce", "steak", "A thick seared beef fillet with asparagus and a stuffed tomato"),
    ("pasta", "Hand-cut pasta", "$21", "Brown butter, lemon, smoked cheese", "pasta", "Fresh pasta ribbons held in a floured hand above the pasta machine"),
    ("carrots", "Ember carrots", "$17", "Burnt honey, bitter leaves, seeds", "plate", "Glazed carrots under bitter leaves on a white plate, on a busy table"),
]


def build(s: Site):
    pages = {}
    biz = basics(s, "Cinder", "A small dining room around one fire", "(555) 018-4420", "table@cinder.example",
                 "9 Tannery Row, Eastport", "Tuesday to Thursday: 5pm to 10pm<br>Friday and Saturday: 5pm to 11pm<br>Sunday: 12pm to 4pm")

    dish = {}
    for key, name, price, text, img, alt in DISHES:
        s.group("site/dish-%s" % key, "site", "Signature dish: " + name)
        p = "dish." + key
        dish[key] = {
            "name": s.text(p + ".name", name, max=60, label="Name", hint="Changes on the home page and on the menu."),
            "price": s.text(p + ".price", price, max=16, label="Price"),
            "text": s.text(p + ".text", text, max=120, label="Description"),
            "img": s.image("image:dish." + key, "assets/%s.webp" % img, label="Photo"),
            "alt": s.text(p + ".alt", alt, max=160, label="Photo description", hint="Describe the photo for people who cannot see it."),
        }

    def line(name, price, text):
        """One dish: name, dotted leader, price, description."""
        return group(
            group(heading(name, 3), paragraph(price, class_name="cn-price"), layout=FLOW, class_name="cn-line"),
            paragraph(text, text="muted"),
            layout=FLOW, class_name="cn-dish",
        )

    def shared(key):
        return line(dish[key]["name"], dish[key]["price"], dish[key]["text"])

    def rows(p, items):
        out = []
        for i, it in enumerate(items, 1):
            if isinstance(it, str):
                out.append(shared(it))
            else:
                n, pr, tx = it
                out.append(line(p.t("item%d_name" % i, n), p.t("item%d_price" % i, pr, max=16), p.t("item%d_desc" % i, tx)))
        return out

    def opening(p, title, lead, img, alt, pos=None):
        """Wide picture with the page title on it."""
        p.sec("intro", "Opening picture")
        return cover(
            heading(p.t("heading", title), 1, font_size="huge", style=WHITE),
            paragraph(p.t("lead", lead, max=260), font_size="large", style=WHITE),
            src=p.src("picture", img, size="full", hint="A wide, dark photo works best. The words sit at the bottom left."), alt=p.alt("picture", alt),
            gradient="linear-gradient(180deg,rgba(12,8,5,0.55) 0%,rgba(12,8,5,0.12) 35%,rgba(12,8,5,0.86) 100%)",
            min_height=78, class_name="cn-hero cn-short" + (" " + pos if pos else ""), layout={"type": "constrained", "contentSize": "1400px"},
        )

    def book(p, title, text):
        """The band that ends every page."""
        p.sec("book", "Book a table")
        return section(
            columns(
                column(heading(p.t("heading", title), font_size="xx-large", text="on-primary"), width="60%"),
                column(
                    paragraph(p.t("text", text), font_size="large", text="on-primary"),
                    p.btn("button", "Ask for a table", "visit", "40", bg="on-primary", text="primary"),
                    width="40%",
                ),
                vcenter=False, gap=sp("60"),
            ),
            bg="primary", pad="70", class_name="cn-book",
        )

    # ---------------------------------------------------------------- frame
    head = header(s, "Book a table", "visit", size="x-large")
    s.group("site/footer", "site", "Footer")
    foot = group(
        columns(
            column(
                heading(s.text("footer.hours_heading", "The fire is lit", max=40, label="Opening hours heading"), 3, font_size="medium", text="muted"),
                paragraph(biz["hours"], font_size="large"), width="42%"),
            column(
                heading(s.text("footer.find_heading", "Find us", max=40, label="Address heading"), 3, font_size="medium", text="muted"),
                paragraph(biz["address"] + "<br>" + biz["phone"] + "<br>" + biz["email"], font_size="large"), width="34%"),
            column(
                heading(s.text("footer.more_heading", "More", max=40, label="Links heading"), 3, font_size="medium", text="muted"),
                menu([(k, s.text("footer.link_" + k.replace("-", "_"), t, max=40, label="Link: " + t)) for k, t in
                      [("menu", "Menu"), ("wine", "Wine"), ("kitchen", "The kitchen"), ("private-dining", "Private dining"), ("visit", "Book a table")]]),
                width="24%"),
            gap=sp("60"), class_name="pm-foot",
        ),
        group(
            site_title(font_size="huge", weight="400"),
            separator(),
            paragraph("© " + biz["name"] + ". " + s.text("footer.legal", "Please tell us about allergies when you book.", max=120, label="Small print"), text="muted", font_size="small"),
            align="wide", class_name="cn-sign", margin={"top": sp("70")},
        ),
        align="full", bg="base", padding={"top": sp("70"), "bottom": sp("50")}, layout={"type": "constrained"},
    )

    # ----------------------------------------------------------------- home
    p = Page(s, "home")
    p.sec("hero", "Opening picture")
    hero = cover(
        heading(p.t("heading", "Dinner, cooked over one fire.", max=50, hint="Four to six words look best."), 1, font_size="huge", style=WHITE),
        group(
            paragraph(p.t("subheading", "Twenty-eight seats, a short menu, and a hearth in the middle of the room.", max=160), font_size="large", style=WHITE),
            buttons(button(p.t("cta_primary", "Ask for a table", max=28), link("visit"))),
            layout=FLOW, class_name="cn-hero-row",
        ),
        src=p.src("picture", "ribs-wide", label="Full-screen picture", size="full", hint="A wide, dark photo, at least 1920 pixels. The words sit at the bottom."),
        alt=p.alt("picture", "A roasted rack of lamb with fresh thyme on dark slate", "Full-screen picture"),
        gradient="linear-gradient(180deg,rgba(12,8,5,0.6) 0%,rgba(12,8,5,0) 30%,rgba(12,8,5,0.25) 55%,rgba(12,8,5,0.92) 100%)",
        min_height=100, class_name="cn-hero", layout={"type": "constrained", "contentSize": "1400px"},
    )
    p.sec("statement", "Statement")
    statement = section(
        group(
            paragraph(p.t("text", "We buy what is good that morning. We cook it over oak, ash and apple wood. Then we bring it to you before it has time to cool down.", max=260, hint="Two or three short sentences."),
                      font_size="xx-large", class_name="cn-fill", style={"typography": {"fontFamily": "var:preset|font-family|heading", "lineHeight": "1.12"}}),
            text_link("kitchen", p.t("link", "Meet the kitchen", max=40)),
            align="wide", layout=FLOW,
        ),
    )
    p.sec("dishes", "Signature dishes")
    strip = group(
        group(
            group(
                heading(p.t("heading", "Plates people come back for", max=60), font_size="xx-large"),
                paragraph(p.t("text", "The menu moves with the season. These five have earned their place."), text="muted", font_size="large"),
                text_link("menu", p.t("link", "See the whole menu", max=40)),
                layout=FLOW, class_name="cn-strip-text",
            ),
            *[group(
                image(d["img"], d["alt"], aspect="3/4", radius="6px"),
                group(heading(a("menu", d["name"]), 3), paragraph(d["price"], class_name="cn-price"), layout=FLOW, class_name="cn-line"),
                paragraph(d["text"], text="muted"),
                layout=FLOW, class_name="cn-card pm-hit",
            ) for d in dish.values()],
            layout=FLOW, class_name="cn-track",
        ),
        align="full", bg="surface", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="cn-strip",
    )
    p.sec("room", "The room")
    room = cover(
        heading(p.t("heading", "No music you have to shout over. No rush to turn the table.", max=90), font_size="xx-large", align="center", style=WHITE),
        src=p.src("picture", "room", size="full", hint="A dark, wide photo of your room."), alt=p.alt("picture", "A quiet, dark dining room with whitewashed walls and light from one tall window"),
        gradient="linear-gradient(180deg,rgba(12,8,5,0.5) 0%,rgba(12,8,5,0.35) 50%,rgba(12,8,5,0.6) 100%)",
        min_height=92, class_name="cn-room", layout={"type": "constrained", "contentSize": "980px"},
    )
    p.sec("tonight", "Tonight's menu")
    tonight = section(
        columns(
            column(p.pic("picture", "pass", "Three finished plates waiting at the kitchen pass", aspect="3/4", radius="6px", cls="pm-zoom"), width="42%", class_name="pm-stick"),
            column(
                heading(p.t("heading", "On tonight", max=40), font_size="xx-large"),
                paragraph(p.t("text", "Five courses for $85, or choose as you like. Small tables are welcome to share."), text="muted", font_size="large"),
                group(*rows(p, [("Ember bread", "$8", "Cultured butter, burnt onion salt"), "carrots", "shellfish", "lamb",
                                ("Smoked cream", "$13", "Roasted plum, oat crumble")]),
                      layout=FLOW, class_name="cn-list", margin={"top": sp("50")}),
                p.btn("button", "Read the full menu", "menu", outline=True),
                width="58%",
            ),
            gap=sp("70"),
        ),
    )
    p.sec("ways", "Wine and private dining")

    def tile(key, img, alt, title, text, page, width):
        return column(cover(
            heading(a(page, p.t(key + "_title", title, max=40, label=title + " title")), font_size="xx-large", style=WHITE),
            paragraph(p.t(key + "_text", text, max=140, label=title + " text"), style=WHITE),
            src=p.src(key, img, label=title + " picture"), alt=p.alt(key, alt, title + " picture"),
            gradient="linear-gradient(180deg,rgba(12,8,5,0.05) 35%,rgba(12,8,5,0.88) 100%)",
            align=None, min_height=620, unit="px", position="bottom left", radius="6px", class_name="cn-tile pm-hit",
        ), width=width, class_name="pm-reveal")

    ways = section(
        columns(
            tile("wine", "pour", "Wine being poured beside a row of clean glasses", "Forty bottles", "A short list from growers we have met. Twelve of them by the glass.", "wine", "58%"),
            tile("private", "table", "A long wooden table laid for dinner", "The long table", "One evening, one table, up to fourteen of you.", "private-dining", "42%"),
            gap=sp("40"),
        ),
        pad="50",
    )
    p.sec("review", "Review")
    review = section(
        group(
            paragraph(p.t("quote", "“You smell the oak from the street. Then you sit down, and nobody looks at their phone for three hours.”", max=220, label="Quote"),
                      font_size="xx-large", align="center", style={"typography": {"fontFamily": "var:preset|font-family|heading", "lineHeight": "1.12"}}),
            paragraph(p.t("name", "Adaeze O., a regular since the first winter", max=80), align="center", text="muted"),
            align="wide", layout={"type": "constrained", "contentSize": "1080px"}, class_name="pm-reveal",
        ),
    )
    pages["home"] = [hero, statement, strip, room, tonight, ways, review,
                     book(p, "The fire is lit at five.", "We keep six seats at the counter for people who just walk in.")]

    # ----------------------------------------------------------------- menu
    p = Page(s, "menu")
    p.sec("intro", "Introduction")
    intro = section(
        columns(
            column(heading(p.t("heading", "The menu"), 1, font_size="huge"), width="60%"),
            column(paragraph(p.t("lead", "It changes when the market does. This is what we are cooking this week.", max=220), font_size="large", text="muted"),
                   paragraph(p.t("note", "V: no meat or fish. Ask us about allergies.", max=120, label="Note"), font_size="small"), width="40%", class_name="cn-low"),
            gap=sp("60"),
        ), pad="70",
    )

    def course(sid, label, title, items, img=None, alt=None, flip=False, note=None):
        p.sec(sid, label)
        text = column(
            heading(p.t("heading", title), font_size="xx-large"),
            *([paragraph(p.t("note", note, label="Note", max=160), text="muted")] if note else []),
            group(*rows(p, items), layout=FLOW, class_name="cn-list", margin={"top": sp("50")}),
            width="58%",
        )
        pic = column(p.pic("picture", img, alt, aspect="4/5", radius="6px", cls="pm-zoom"), width="42%", class_name="pm-stick")
        return section(columns(*([pic, text] if flip else [text, pic]), gap=sp("70")), pad="70")

    first = course("start", "To start", "To start", [
        ("Ember bread", "$8", "Cultured butter, burnt onion salt (V)"), ("Oysters, two ways", "$5 each", "Raw with apple, or grilled with chilli butter"),
        ("Charred olives", "$7", "Orange peel, wild oregano (V)"), "carrots", "shellfish", "pasta"],
        "dough", "Rounds of bread dough on a floured board beside a rolling pin")
    fire = course("fire", "From the fire", "From the fire", [
        "lamb", "beef", ("Whole sea bream", "$38", "Lemon leaves, green olive, sea salt"),
        ("Cabbage, slowly", "$26", "Eight hours in the ashes, hazelnut, brown butter (V)"),
        ("Half a chicken", "$34", "Hay smoke, garlic, roasting juices")],
        "plating", "Two cooks finishing plates by hand under a bright kitchen light", flip=True, note="Everything here is cooked to order. Good things take twenty minutes.")
    p.sec("sides", "Sides and sweet")
    ends = section(
        columns(
            column(heading(p.t("sides_heading", "On the side", label="Left heading"), font_size="x-large"),
                   group(*rows(p, [("Ash potatoes", "$9", "Sour cream, chives (V)"), ("Green leaves", "$8", "Mustard, shallot (V)"), ("Beans and smoked tomato", "$10", "Soft herbs (V)")]), layout=FLOW, class_name="cn-list")),
            column(heading(p.t("sweet_heading", "To finish", label="Right heading"), font_size="x-large"),
                   group(*[line(p.t("sweet%d_name" % i, n, label="Sweet %d name" % i), p.t("sweet%d_price" % i, pr, label="Sweet %d price" % i, max=16), p.t("sweet%d_desc" % i, t, label="Sweet %d description" % i))
                           for i, (n, pr, t) in enumerate([("Smoked cream", "$13", "Roasted plum, oat crumble"), ("Chocolate, just set", "$14", "Olive oil, sea salt"), ("Three cheeses", "$18", "Honeycomb, seed crackers")], 1)], layout=FLOW, class_name="cn-list")),
            gap=sp("70"),
        ), bg="surface",
    )
    p.sec("set", "Set menu")
    setmenu = section(
        group(
            columns(
                column(heading(p.t("heading", "Leave it to us"), font_size="xx-large"),
                       paragraph(p.t("text", "Five courses, chosen that afternoon, for the whole table. We only ask what you do not eat."), font_size="large", text="muted"), width="62%"),
                column(paragraph(p.t("price", "$85", label="Price", max=16), font_size="huge", text="primary", style={"typography": {"fontFamily": "var:preset|font-family|heading", "lineHeight": "1"}}),
                       paragraph(p.t("price_note", "per person, or $130 with wine", label="Text under price", max=80), text="muted"), width="38%", vcenter=True),
                align=None, vcenter=True, gap=sp("60"),
            ),
            align="wide", bg="surface", radius=CARD % "6px", padding=box("70"), class_name="pm-reveal",
        ), pad="70",
    )
    pages["menu"] = [intro, first, fire, ends, setmenu, book(p, "Hungry yet?", "Tell us the day and how many you are. We answer before the evening service.")]

    # ----------------------------------------------------------------- wine
    p = Page(s, "wine")
    top = opening(p, "Forty bottles", "We know the people who made every one of them. Ask, and we will talk for too long.", "pour-wide", "Wine being poured from a decanter beside a row of clean glasses")
    p.sec("glass", "By the glass")

    def wines(prefix, title, items):
        return column(
            heading(p.t(prefix + "_heading", title, label=title + " heading"), font_size="x-large"),
            group(*[line(p.t("%s%d_name" % (prefix, i), n, label="%s %d name" % (title, i)), p.t("%s%d_price" % (prefix, i), pr, label="%s %d price" % (title, i), max=16),
                         p.t("%s%d_desc" % (prefix, i), t, label="%s %d description" % (title, i))) for i, (n, pr, t) in enumerate(items, 1)], layout=FLOW, class_name="cn-list"))

    glass = section(
        group(heading(p.t("heading", "Open tonight"), font_size="xx-large"),
              paragraph(p.t("text", "By the glass, 125 ml. Any bottle on the list can be opened if you will have two."), text="muted", font_size="large"),
              align="wide", layout=FLOW, margin={"bottom": sp("60")}),
        columns(
            wines("white", "White and orange", [("Coastal white, year three", "$13", "Salt, lemon peel, a little wax"), ("Old vines on chalk", "$15", "Pear skin, flint"), ("Ten days on skins", "$14", "Tea, apricot, dry finish")]),
            wines("red", "Red", [("Mountain red", "$14", "Light, cold, sour cherry"), ("The neighbour's field", "$16", "Black olive, pepper"), ("Late picked", "$19", "Dark fruit, smoke, patience")]),
            gap=sp("70"),
        ),
    )
    p.sec("pairing", "Wine with the menu")
    pairing = section(
        columns(
            column(p.pic("picture", "glass", "Red wine falling into a tall glass against a black background", aspect="4/5", radius="6px", cls="pm-zoom"), width="44%"),
            column(
                heading(p.t("heading", "Five glasses, one evening"), font_size="xx-large"),
                paragraph(p.t("text", "With the set menu we pour a glass for each course. It starts bright and ends dark, a bit like the room.", max=260), font_size="large", text="muted"),
                paragraph(p.t("price", "$45 per person", label="Price", max=40), font_size="x-large", text="primary", style={"typography": {"fontFamily": "var:preset|font-family|heading"}}),
                p.btn("button", "See the set menu", "menu", outline=True),
                width="56%", vcenter=True),
            vcenter=True, gap=sp("70"),
        ), bg="surface",
    )
    p.sec("dry", "Without alcohol")
    dry = section(
        columns(
            column(heading(p.t("heading", "Nothing in it, plenty to it"), font_size="xx-large"),
                   paragraph(p.t("text", "We make these here every morning. They get the same glass and the same attention."), text="muted", font_size="large"), width="42%", class_name="pm-stick"),
            column(group(*rows(p, [("Smoked apple", "$9", "Pressed cold, finished over the coals"), ("Beetroot and black pepper", "$9", "Earthy, sharp, very red"),
                                   ("Burnt lemon soda", "$8", "Exactly what it sounds like"), ("Cold oolong", "$8", "Brewed overnight, poured like wine")]), layout=FLOW, class_name="cn-list"), width="58%"),
            gap=sp("70"),
        ),
    )
    pages["wine"] = [top, glass, pairing, dry, book(p, "Come for a glass.", "The counter is open to anyone, with or without dinner.")]

    # -------------------------------------------------------------- kitchen
    p = Page(s, "kitchen")
    top = opening(p, "One hearth, four cooks", "We took out the gas on the day we got the keys. We have not missed it.", "chef", "A cook seen from behind, working at the pass under warm lamps", "cn-high")
    p.sec("story", "Our story")
    story = section(
        columns(
            column(heading(p.t("heading", "It began with a bad oven"), font_size="xx-large"), width="46%", class_name="pm-stick"),
            column(
                paragraph(p.t("p1", "The first winter, the oven broke on a Friday with a full room. Ruth lit the old fireplace and cooked everything there. People asked for the same again the next week.", label="Paragraph 1", max=480), font_size="large"),
                paragraph(p.t("p2", "So the oven went, and the hearth stayed. It is three metres wide and never fully goes out. In the morning we bake bread in what is left of the night before.", label="Paragraph 2", max=480), text="muted"),
                paragraph(p.t("p3", "A fire cannot be set to a number. You watch it, move things, and wait. That is the whole secret.", label="Paragraph 3", max=480), text="muted"),
                width="54%"),
            gap=sp("70"),
        ),
    )
    p.sec("woods", "Three woods")
    woods = section(
        heading(p.t("heading", "Three woods, three jobs"), font_size="xx-large"),
        columns(*[column(
            paragraph(p.t("item%d_title" % i, t, label="Wood %d name" % i, max=24), font_size="xx-large", text="primary", style={"typography": {"fontFamily": "var:preset|font-family|heading", "lineHeight": "1"}}),
            paragraph(p.t("item%d_text" % i, d, label="Wood %d text" % i), text="muted"), class_name="cn-rule",
        ) for i, (t, d) in enumerate([("Oak", "Burns long and even. It does the heavy work: lamb, beef, bread."), ("Ash", "Quick and clean, with little smoke. Best for fish and greens."),
                                      ("Apple", "Sweet smoke, used last. A handful for the final minute, never more.")], 1)], gap=sp("60"), class_name="pm-stagger"),
        bg="surface", layout={"type": "constrained", "contentSize": "1400px"},
    )
    p.sec("hands", "Two pictures")
    hands = section(
        columns(
            column(p.pic("left", "pasta", "Fresh pasta ribbons held in a floured hand", "Left picture", aspect="4/5", radius="6px", cls="pm-zoom"), width="42%"),
            column(p.pic("right", "plating", "Two cooks finishing plates by hand", "Right picture", aspect="4/3", radius="6px", cls="pm-zoom"),
                   paragraph(p.t("text", "We make the pasta at three, the sauces at four, and eat together at half past. Then we open the door."), font_size="large"), width="58%", class_name="cn-drop"),
            gap=sp("50"),
        ),
    )
    p.sec("growers", "Who we buy from")
    growers = section(
        columns(
            column(heading(p.t("heading", "Who we buy from"), font_size="xx-large"), paragraph(p.t("text", "Most of them deliver in person and stay for coffee."), text="muted", font_size="large"), width="42%", class_name="pm-stick"),
            column(group(*[group(heading(p.t("item%d_name" % i, n), 3), paragraph(p.t("item%d_text" % i, t), text="muted"), layout=FLOW, class_name="cn-dish") for i, (n, t) in enumerate([
                ("Low Field Farm", "Lamb and beef, one animal at a time"), ("Sister Boats", "Whatever came up in the nets before six"),
                ("The Glasshouse", "Tomatoes, herbs and every bitter leaf we use"), ("Old Orchard", "Apples for the table, branches for the fire")], 1)], layout=FLOW, class_name="cn-list"), width="58%"),
            gap=sp("70"),
        ), pad="70",
    )
    pages["kitchen"] = [top, story, woods, hands, growers, book(p, "Sit where you can see it.", "Ask for the counter. It is warm, loud and the best seat we have.")]

    # -------------------------------------------------------------- private
    p = Page(s, "private-dining")
    top = opening(p, "Your own evening", "Birthdays, small weddings, or a quiet table for people who have not met in years.", "dinner", "Friends pouring drinks at a candlelit wooden table in the evening")
    p.sec("rooms", "Three ways")
    three = section(
        heading(p.t("heading", "Three ways to do it"), font_size="xx-large"),
        columns(*[column(group(
            heading(p.t("item%d_title" % i, t, label="Option %d title" % i), 3, font_size="x-large"),
            paragraph(p.t("item%d_seats" % i, n, label="Option %d size" % i, max=40), text="primary"),
            paragraph(p.t("item%d_text" % i, d, label="Option %d text" % i), text="muted"),
            paragraph(p.t("item%d_price" % i, pr, label="Option %d price" % i, max=60), font_size="large"),
            bg="surface", radius=CARD % "6px", padding=box("50"), min_height="100%", layout=FLOW,
        )) for i, (t, n, d, pr) in enumerate([
            ("The long table", "8 to 14 people", "At the back of the room, close to the fire. You share the menu and pass the plates.", "From $85 a person"),
            ("The whole room", "Up to 28 people", "The door is closed, the music is yours, and the kitchen cooks only for you.", "From $3,400 an evening"),
            ("The courtyard", "Up to 40, May to September", "Standing, with a glass in hand and food straight from the outdoor grill.", "From $60 a person")], 1)], gap=sp("40"), class_name="pm-stagger"),
        layout={"type": "constrained", "contentSize": "1400px"},
    )
    p.sec("ask", "Ask about a date")
    ask = section(
        columns(
            column(
                heading(p.t("heading", "Ask about a date"), font_size="xx-large"),
                paragraph(p.t("text", "Tell us the day, how many you are, and what you are celebrating. Marcus replies within a day with a menu and a price.", max=260), font_size="large", text="muted"),
                p.pic("picture", "tablewine", "Glasses and a dark bottle on a laid table in the afternoon light", aspect="3/2", radius="6px"),
                width="46%"),
            column(group(p.form("Send request", "Thank you. Marcus will write to you within a day."), bg="surface", radius=CARD % "6px", padding=box("50"), layout=FLOW), width="54%"),
            gap=sp("70"),
        ), pad="70",
    )
    pages["private-dining"] = [top, three, ask]

    # ---------------------------------------------------------------- visit
    p = Page(s, "visit")
    p.sec("intro", "Introduction")
    intro = section(
        columns(
            column(heading(p.t("heading", "Ask for a table"), 1, font_size="huge"), width="60%"),
            column(paragraph(p.t("lead", "Write or call. A person answers, usually Marcus, usually before five.", max=220), font_size="large", text="muted"), width="40%", class_name="cn-low"),
            gap=sp("60"),
        ), pad="70",
    )
    p.sec("request", "Table request")

    def fact(key, label, value, big="large"):
        return group(paragraph(p.t(key, label, max=30, label=label + " label"), text="muted", font_size="small"), paragraph(value, font_size=big), gap="0.25rem", layout=FLOW)

    req = section(
        columns(
            column(group(p.form("Ask for this table", "Thank you. We will confirm your table by email before five."), bg="surface", radius=CARD % "6px", padding=box("50"), layout=FLOW),
                   paragraph(p.t("hint", "Please add the day, the time and how many you are. We hold a table for fifteen minutes.", max=160, label="Text under the form"), text="muted", font_size="small"), width="54%"),
            column(
                fact("phone_label", "Call", biz["phone"], "x-large"), fact("email_label", "Write", biz["email"]), fact("hours_label", "Open", biz["hours"]), fact("address_label", "Find us", biz["address"]),
                width="46%", class_name="cn-facts"),
            gap=sp("70"),
        ), pad="40",
    )
    p.sec("photo", "Wide picture")
    photo = section(group(p.pic("picture", "bar", "The bar in the evening, with bottles lit from behind", aspect="21/9", radius="6px", cls="pm-zoom", size="full"), align="wide", layout=FLOW), pad="50")
    p.sec("questions", "Questions")
    qs = section(
        columns(
            column(heading(p.t("heading", "Before you come"), font_size="xx-large"), width="42%", class_name="pm-stick"),
            column(p.faq([
                ("Do you keep seats for walk-ins?", "Yes. Six seats at the counter are never booked. Come at five or after nine for the best chance."),
                ("Can you cook for allergies?", "Almost always. Tell us when you book, and tell us again when you sit down."),
                ("Are children welcome?", "Very. Sunday lunch is the easiest, and we make a smaller plate of anything."),
                ("What if we need to cancel?", "Call us as early as you can. Tables of six or more pay a deposit, which we give back up to <strong>48 hours</strong> before."),
                ("Is there parking?", "The street is free after six. The tram stops at the end of the row."),
            ]), width="58%"),
            gap=sp("70"),
        ), pad="70",
    )
    pages["visit"] = [intro, req, photo, qs]

    return built(pages, [("home", "Home"), ("menu", "Menu"), ("wine", "Wine"), ("kitchen", "The kitchen"), ("private-dining", "Private dining"), ("visit", "Visit")], head, foot)

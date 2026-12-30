"""Hotel starter site: "Halia House", nine rooms on an island cliff.

Light, quiet and blue. Rooms are shared slots (name, price, picture), so every
page shows the same room the same way. Booking is by message, phone or email:
there is no calendar to set up, and any booking link can go on the buttons.
"""

from blocks import (Site, button, buttons, column, columns, cover, group, heading, image, paragraph, section, separator, site_title)
from common import check_palette
from kit import link
from premium import CARD, FLOW, ROW, Page, a, basics, box, built, face, header, menu, pair, sp, styles, text_link

MANIFEST = {
    "slug": "hotel",
    "name": "Boutique hotel",
    "category": "hospitality",
    "description": "A bright, slow site for a small hotel, guest house or villa. A page for each room with its price, dining, the island, how to get there, and a form to ask for dates.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "aegean", "name": "White and sea", "colors": {
        "base": "#fdfcfa", "surface": "#eef3f5", "accent": "#d3e1e8", "contrast": "#0f2a3d",
        "muted": "#4c6271", "primary": "#1b5a86", "on-primary": "#ffffff"}},
    {"id": "terrace", "name": "Terrace", "colors": {
        "base": "#fdf9f4", "surface": "#f6ebdf", "accent": "#ebd3bd", "contrast": "#33211a",
        "muted": "#6e574a", "primary": "#a2431f", "on-primary": "#ffffff"}},
    {"id": "olive", "name": "Olive grove", "colors": {
        "base": "#fcfcf7", "surface": "#eff1e5", "accent": "#d8ddc2", "contrast": "#232a1a",
        "muted": "#565e48", "primary": "#4d6127", "on-primary": "#ffffff"}},
    {"id": "bougainvillea", "name": "Bougainvillea", "colors": {
        "base": "#fefbfb", "surface": "#f8edf1", "accent": "#edcfda", "contrast": "#2f1722",
        "muted": "#6b525d", "primary": "#9a2458", "on-primary": "#ffffff"}},
    {"id": "nightswim", "name": "Night swim", "colors": {
        "base": "#0a1a26", "surface": "#112635", "accent": "#1f3e52", "contrast": "#f0f5f6",
        "muted": "#a3b8c4", "primary": "#9ed0e6", "on-primary": "#0a1a26"}},
    {"id": "chalk", "name": "Chalk", "colors": {
        "base": "#ffffff", "surface": "#f5f4f1", "accent": "#e3e0da", "contrast": "#1c1b19",
        "muted": "#5b5852", "primary": "#33302b", "on-primary": "#ffffff"}},
]]

KARLA = face("Karla", "karla", "400 700")
FONT_PAIRS = [
    pair("island", "Island", face("Marcellus", "marcellus", "400", "old-style"), KARLA, "400"),
    pair("plain", "Plain", KARLA, KARLA, "500"),
    pair("fine", "Fine", "didone", KARLA, "400"),
    pair("classic", "Classic", "old-style", "system", "500"),
]

STYLES = styles("hotel", {"large": ("1.2rem", "1.4rem"), "x-large": ("1.6rem", "2.1rem"),
                          "xx-large": ("2.3rem", "4.25rem"), "huge": ("3.2rem", "8.5rem")},
                line="1.06", spacing="-0.02em", button_radius="999px", weight="600")

NAVIGATION = [
    {"label": "Rooms", "page": "rooms"},
    {"label": "Dining", "page": "dining"},
    {"label": "The island", "page": "island"},
    {"label": "Find us", "page": "find-us"},
]

WHITE = {"color": {"text": "#ffffff"}}

# key, page, name, price, short, picture+alt, second+alt, lead, story, facts, extras
ROOMS = [
    ("morning", "morning-room", "The Morning Room", "from $180", "First light, white walls, a window on the lane",
     ("bright", "A white bedroom in soft morning light, with a copper bedside lamp and a small vase"), ("orchid", "A white orchid on a small round table beside a wall lamp"),
     "The smallest room, and the one people ask for by name.",
     "The sun comes in at seven and moves across the bed until nine. The walls are half a metre thick, so it stays cool while the lane outside wakes up. There is a table for one book and one coffee.",
     [("For", "Two people"), ("Size", "19 m²"), ("Bed", "160 cm, linen sheets"), ("View", "The lane and a lemon tree")]),
    ("cove", "cove-room", "The Cove Room", "from $240", "Oak, linen and the sound of the harbour",
     ("bed", "A wide bed with white linen beside sheer curtains and an oak wall"), ("alley", "A narrow white lane with a blue door and a tree above the wall"),
     "A quiet room on the harbour side, made for sleeping late.",
     "We lined one wall with oak from an old boat shed. The curtains are thin enough to see the light and thick enough to ignore it. In the evening you hear cups, chairs and somebody's radio, far below.",
     [("For", "Two people"), ("Size", "26 m²"), ("Bed", "180 cm, linen sheets"), ("View", "The harbour, from the bath too")]),
    ("long", "long-room", "The Long Room", "from $320", "Two windows, a sofa, space for four",
     ("suite", "A bright, wide bedroom with two tall windows, a large bed and a soft grey rug"), ("lamp", "A bedside lamp and white flowers next to a bed with a brown blanket"),
     "The old school room of the village. It still has the best windows.",
     "Forty square metres, high ceilings and a sofa that turns into two beds. Families take it for a week and leave shells on every shelf. We have stopped tidying them away.",
     [("For", "Up to four people"), ("Size", "41 m²"), ("Bed", "200 cm and a double sofa bed"), ("View", "Sea on one side, village on the other")]),
]


def build(s: Site):
    pages = {}
    biz = basics(s, "Halia House", "Nine rooms above the sea", "(555) 019-6035", "stay@haliahouse.example", "Upper Steps 11, Halia",
                 "Open from April to the end of October<br>Check in from 3pm, check out by 11am", "Season and times")

    room = {}
    for i, (key, page, name, price, short, pic1, pic2, *_r) in enumerate(ROOMS, 1):
        s.group("site/room-%s" % key, "site", "Room %d: %s" % (i, name))
        q = "room." + key
        room[key] = {
            "page": page,
            "name": s.text(q + ".name", name, max=50, label="Name", hint="Changes everywhere this room appears."),
            "price": s.text(q + ".price", price, max=30, label="Price"), "short": s.text(q + ".short", short, max=100, label="Short description"),
            "img": s.image("image:room." + key, "assets/%s.webp" % pic1[0], label="Main photo"), "alt": s.text(q + ".alt", pic1[1], max=160, label="Main photo description", hint="Describe the photo for people who cannot see it."),
        }

    def room_card(key, aspect="4/5"):
        d = room[key]
        return column(
            image(d["img"], d["alt"], aspect=aspect, radius="4px"),
            group(heading(a(d["page"], d["name"]), 3, font_size="x-large"), paragraph(d["price"], text="muted"), layout=ROW, class_name="hh-row"),
            paragraph(d["short"], text="muted"), class_name="hh-room pm-hit")

    def rooms_grid(*keys, aspect="4/5"):
        return columns(*[room_card(k, aspect) for k in keys], gap=sp("40"), class_name="pm-stagger hh-rooms")

    def top(p, title, lead):
        p.sec("intro", "Introduction")
        return section(group(heading(p.t("heading", title), 1, font_size="huge", align="center"), paragraph(p.t("lead", lead, max=240), font_size="large", text="muted", align="center"),
                             align="wide", layout={"type": "constrained", "contentSize": "1100px"}, class_name="hh-top"), pad="70")

    def scene(p, sid, label, img, alt, aspect="21/9"):
        """Picture that grows to the edges while you scroll."""
        p.sec(sid, label)
        return section(group(p.pic("picture", img, alt, aspect=aspect, radius="4px", size="full", hint="A wide photo, at least 1900 pixels.", cls="hh-grow"), align="full", layout=FLOW, class_name="hh-scene"), pad="20")

    def ask(p, title, text):
        p.sec("ask", "Ask for dates")
        return section(group(
            heading(p.t("heading", title), font_size="huge", align="center"),
            paragraph(p.t("text", text), font_size="large", text="muted", align="center"),
            buttons(button(p.t("button", "Ask for your dates", max=32), link("book")), justify="center", style={"spacing": {"margin": {"top": sp("50")}}}),
            align="wide", layout={"type": "constrained", "contentSize": "1200px"}, class_name="pm-reveal"), bg="surface", pad="80")

    # ---------------------------------------------------------------- frame
    head = header(s, "Book", "book", size="x-large", cls="hh-head")
    s.group("site/footer", "site", "Footer")
    foot = group(
        columns(
            column(site_title(font_size="xx-large", weight="400"), paragraph(s.text("footer.about", "A small hotel in an old village, run by the family that lives next door.", label="About text"), text="base"), width="38%"),
            column(heading(s.text("footer.rooms_heading", "Rooms", max=40, label="Rooms heading"), 3, font_size="medium", text="base"), paragraph("<br>".join(a(d["page"], d["name"]) for d in room.values()), class_name="pm-menu")),
            column(heading(s.text("footer.more_heading", "Your stay", max=40, label="Links heading"), 3, font_size="medium", text="base"),
                   paragraph("<br>".join(a(k, s.text("footer.link_" + k.replace("-", "_"), t, max=40, label="Link: " + t)) for k, t in [("dining", "Dining"), ("island", "The island"), ("find-us", "Find us"), ("book", "Book")]), class_name="pm-menu")),
            column(heading(s.text("footer.contact_heading", "Say hello", max=40, label="Contact heading"), 3, font_size="medium", text="base"), paragraph(biz["address"] + "<br>" + biz["phone"] + "<br>" + biz["email"]), paragraph(biz["hours"]), width="28%"),
            gap=sp("50"), class_name="pm-foot"),
        paragraph("© " + biz["name"] + ". " + s.text("footer.legal", "Please do not feed the cat. She has eaten.", max=120, label="Small print"), font_size="small", class_name="hh-legal"),
        align="full", bg="contrast", text="base", padding={"top": sp("80"), "bottom": sp("50")}, layout={"type": "constrained", "contentSize": "1400px"}, class_name="hh-foot",
    )

    # ----------------------------------------------------------------- home
    p = Page(s, "home")
    p.sec("hero", "Opening")
    hero = group(
        heading(p.t("heading", "Sleep above the sea", max=40, hint="Three to five words look best."), 1, font_size="huge", align="center"),
        image(p.src("picture", "steps", "Opening picture", "full", "A wide photo, at least 1920 pixels. The title overlaps its top edge."), p.alt("picture", "White steps with pebble mosaic leading down to a deep blue sea with small boats", "Opening picture"), aspect="16/9", radius="4px", class_name="hh-hero-pic"),
        group(paragraph(p.t("subheading", "Halia House is nine rooms in an old cliff village. No lobby, no lift, and nothing between you and the water.", max=200), font_size="large"),
              buttons(button(p.t("cta_primary", "See the rooms", max=28), link("rooms")), button(p.t("cta_secondary", "Ask for dates", max=28), link("book"), outline=True)), layout=FLOW, class_name="hh-hero-row"),
        align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="hh-hero",
    )
    p.sec("facts", "In short")
    facts = section(columns(*[column(paragraph(p.t("item%d_title" % i, t, label="Fact %d" % i, max=24), font_size="x-large", style={"typography": {"fontFamily": "var:preset|font-family|heading"}}), paragraph(p.t("item%d_text" % i, x, label="Fact %d text" % i), text="muted"), class_name="hh-rule") for i, (t, x) in enumerate([
        ("Nine rooms", "and never more than twenty guests"), ("84 steps", "down to the water, 84 back up"), ("Breakfast", "until everyone has had some"), ("April to October", "then the village sleeps, and so do we")], 1)], gap=sp("40"), class_name="pm-two"), pad="70")
    p.sec("rooms", "Rooms")
    rooms = section(
        group(heading(p.t("heading", "Three rooms to start with"), font_size="xx-large"), text_link("rooms", p.t("link", "All about the rooms", max=40)), align="wide", layout={"type": "flex", "flexWrap": "wrap", "justifyContent": "space-between", "verticalAlignment": "bottom"}, margin={"bottom": sp("60")}),
        rooms_grid("morning", "cove", "long"), pad="70")
    wide = scene(p, "view", "Wide picture", "dome", "A white chapel with a blue dome above a calm, misty sea", "2/1")
    p.sec("day", "A day here")
    day = section(
        heading(p.t("heading", "A day here"), font_size="xx-large", align="center"),
        *[columns(
            column(p.pic("pic%d" % i, img, alt, "Picture %d" % i, aspect="4/3", radius="4px", cls="pm-zoom"), width="54%"),
            column(paragraph(p.t("time%d" % i, tm, label="Time %d" % i, max=16), text="primary", font_size="large"), heading(p.t("title%d" % i, t, label="Title %d" % i), 3, font_size="xx-large"), paragraph(p.t("text%d" % i, x, label="Text %d" % i), font_size="large", text="muted"), width="46%", vcenter=True, class_name="hh-pad"),
            vcenter=True, gap=sp("60"), class_name="hh-day" + (" hh-flip" if i == 2 else "")) for i, (img, alt, tm, t, x) in enumerate([
            ("tray", "A small wooden tray with bottles, a jar and a flower on a white table by the sea", "8:30", "Breakfast finds you", "On the terrace, on your step, or in bed. Bread from the corner, honey from the hill, coffee until you say stop."),
            ("beach", "A wooden path leading to straw umbrellas and a calm blue sea", "13:00", "Down to the water", "Twelve minutes on foot, or three on the back of Niko's truck. We pack towels, peaches and a very old umbrella."),
            ("sun", "Low evening sun over the sea, seen from a terrace with a shade sail", "20:10", "Everyone stops talking", "The sun goes down behind the far island. It takes four minutes. Then somebody opens a bottle.")], 1)],
        layout={"type": "constrained", "contentSize": "1400px"})
    p.sec("table", "Dining")
    table = section(columns(
        column(heading(p.t("heading", "One long table, one good dinner"), font_size="xx-large"), paragraph(p.t("text", "Three evenings a week Eleni cooks for whoever is here. You eat what the boats brought, and you leave knowing everyone's name.", max=260), font_size="large", text="muted"), p.btn("button", "About dinner", "dining", outline=True), width="46%", vcenter=True),
        column(p.pic("picture", "orange", "A small orange tree in a clay pot on a terrace, with the bay behind it", aspect="5/4", radius="4px", cls="pm-zoom"), width="54%"), vcenter=True, gap=sp("70")), pad="70")
    p.sec("review", "Guest review")
    review = section(group(paragraph(p.t("quote", "“We came for three nights and stayed for nine. My phone is still somewhere under the bed.”", max=200, label="Quote"), font_size="xx-large", align="center", style={"typography": {"fontFamily": "var:preset|font-family|heading", "lineHeight": "1.15"}}),
                           paragraph(p.t("name", "Imogen and Pál, the Cove Room", label="Name"), align="center", text="muted"), align="wide", layout={"type": "constrained", "contentSize": "1000px"}, class_name="pm-reveal"))
    pages["home"] = [hero, facts, rooms, wide, day, table, review, ask(p, "When would you like to come?", "Tell us your dates. We answer the same day, usually with a joke about the steps.")]

    # ---------------------------------------------------------------- rooms
    p = Page(s, "rooms")
    intro = top(p, "The rooms", "No two are alike. The house was built by hand, by people without a ruler.")
    p.sec("list", "All rooms")
    lists = section(paragraph(p.t("intro", "Prices are for two people, with breakfast.", max=80, label="Line above the rooms"), text="muted", align="center"), rooms_grid("morning", "cove", "long", aspect="3/4"), pad="30")
    p.sec("every", "In every room")
    every = section(columns(
        column(heading(p.t("heading", "In every room"), font_size="xx-large"), paragraph(p.t("text", "The things that matter at eleven at night."), font_size="large", text="muted"), width="40%", class_name="pm-stick"),
        column(columns(*[column(*[group(heading(p.t("item%d_title" % i, t, label="Item %d title" % i), 3, font_size="large"), paragraph(p.t("item%d_text" % i, x, label="Item %d text" % i), text="muted"), layout=FLOW, class_name="hh-item") for i, t, x in half]) for half in [
            [(1, "Linen sheets", "Dried outside, a little rough, very cool."), (2, "Thick walls", "Quiet and cool, without a machine humming."), (3, "A real shower", "Hot, strong and big enough to turn around in.")],
            [(4, "Good coffee", "Ground that morning, with a small pot."), (5, "No television", "There is one next door, if there is a final."), (6, "Wifi that works", "We are romantic, not cruel.")]]], align=None, gap=sp("50")), width="60%"), gap=sp("70")), bg="surface")
    p.sec("questions", "Questions")
    rq = section(columns(column(heading(p.t("heading", "Before you book"), font_size="xx-large"), width="40%", class_name="pm-stick"),
        column(p.faq([("Can I get here with a suitcase?", "Yes. The village has no cars, but Niko's donkey-sized electric truck meets you at the gate."), ("Are children welcome?", "Always. The Long Room fits four, and we have cots, crayons and patience."),
                      ("Is there air conditioning?", "In every room. Most guests turn it off after the first night."), ("What if my plans change?", "You can cancel for free up to <strong>14 days</strong> before you arrive."), ("How many steps, honestly?", "Eighty-four to the water and twenty-two to breakfast. If stairs are hard for you, ask for the Long Room.")]), width="60%"), gap=sp("70")), pad="80")
    pages["rooms"] = [intro, lists, every, rq, ask(p, "Found yours?", "Tell us which room and when. If it is taken, we will be honest and suggest another.")]

    for idx, (key, page, name, price, short, pic1, pic2, lead, story, fct) in enumerate(ROOMS):
        d = room[key]
        p = Page(s, page)
        p.sec("room", "The room")
        main = section(columns(
            column(image(d["img"], d["alt"], aspect="4/5", radius="4px"), p.pic("second", pic2[0], pic2[1], "Second photo", aspect="4/5", radius="4px", cls="pm-zoom"), width="56%", class_name="hh-pics"),
            column(paragraph(a("rooms", p.t("back", "All rooms", max=30, label="Back link")), class_name="pm-link", font_size="small"),
                   heading(d["name"], 1, font_size="xx-large"), paragraph(d["price"], font_size="x-large", text="primary", style={"typography": {"fontFamily": "var:preset|font-family|heading"}}),
                   paragraph(p.t("lead", lead, label="Short text"), font_size="large"), paragraph(p.t("story", story, label="Story", max=480), text="muted"),
                   group(*[group(paragraph(p.t("fact%d_label" % i, l, label="Fact %d label" % i, max=24), text="muted"), paragraph(p.t("fact%d_value" % i, v, label="Fact %d" % i, max=60)), layout=FLOW, class_name="hh-fact") for i, (l, v) in enumerate(fct, 1)], layout=FLOW, class_name="hh-facts"),
                   p.btn("button", "Ask for this room", "book", "40"), paragraph(p.t("note", "Breakfast, towels for the beach and the wifi are included.", max=120, label="Small note"), font_size="small", text="muted"),
                   width="44%", class_name="pm-stick"),
            gap=sp("70")), pad="50")
        p.sec("more", "Other rooms")
        others = [ROOMS[(idx + n) % 3][0] for n in (1, 2)]
        more = section(heading(p.t("heading", "Or one of these"), font_size="xx-large"), rooms_grid(*others, aspect="4/3"), pad="70", layout={"type": "constrained", "contentSize": "1400px"})
        pages[page] = [main, more]

    # --------------------------------------------------------------- dining
    p = Page(s, "dining")
    intro = top(p, "Come hungry", "There is no restaurant here. There is a kitchen, a terrace and Eleni.")
    pic = scene(p, "terrace", "Wide picture", "lounge", "A shaded terrace room with low chairs, a stone floor and palm trees outside")
    p.sec("meals", "Three meals")
    meals = section(columns(*[column(paragraph(p.t("item%d_time" % i, w, label="Meal %d time" % i, max=50), text="primary"), heading(p.t("item%d_title" % i, t, label="Meal %d title" % i), 3, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Meal %d text" % i), text="muted"), paragraph(p.t("item%d_price" % i, pr, label="Meal %d price" % i, max=40)), class_name="hh-rule") for i, (w, t, x, pr) in enumerate([
        ("Every morning, from 8", "Breakfast", "Warm bread, thick yoghurt, eggs from two streets up, and fruit you have to lean over to eat.", "Included"), ("On request", "A basket for the beach", "Tomatoes, cheese, a small bottle, two peaches. We would like the basket back.", "$22 for two"),
        ("Tuesday, Thursday and Saturday", "The long table", "Four courses and one conversation. We sit down when the sun does.", "$48 a person, with wine")], 1)], gap=sp("50"), class_name="pm-stagger"), pad="70")
    p.sec("menu", "Last Thursday")
    menu_ = section(columns(
        column(p.pic("picture", "tray", "A wooden tray with bottles, a jar and a flower on a white table by the sea", aspect="4/5", radius="4px", cls="pm-zoom"), width="44%", class_name="pm-stick"),
        column(heading(p.t("heading", "Last Thursday we ate"), font_size="xx-large"), group(*[group(heading(p.t("dish%d" % i, n, label="Dish %d" % i, max=60), 3, font_size="large"), paragraph(p.t("dish%d_text" % i, x, label="Dish %d text" % i), text="muted"), layout=FLOW, class_name="hh-item") for i, (n, x) in enumerate([
            ("Tomatoes, still warm", "With salt from the rocks below the house"), ("Split peas and capers", "The way Eleni's aunt will not admit she makes them"), ("Whole fish, lemon, oregano", "It had been swimming at noon"), ("Orange cake", "From the small tree on the terrace"), ("Something from an unmarked bottle", "Please sit down first")], 1)], layout=FLOW, class_name="hh-facts"),
               paragraph(p.t("note", "Tell us what you do not eat. It is not a problem, it is a puzzle.", max=120, label="Note"), text="muted"), width="56%"), gap=sp("70")), bg="surface")
    pages["dining"] = [intro, pic, meals, menu_, ask(p, "Save a chair?", "Dinner is for guests of the house first. Friends from the village fill the rest.")]

    # --------------------------------------------------------------- island
    p = Page(s, "island")
    intro = top(p, "The island", "You can walk across it in a morning. Most people get as far as the first café.")
    pic = scene(p, "above", "Wide picture", "aerial", "White houses, blue pools and narrow lanes on a hillside, seen from above", "2/1")
    p.sec("places", "Places we like")
    places = section(
        heading(p.t("heading", "Five places we send our friends"), font_size="xx-large"),
        group(*[group(p.pic("pic%d" % i, img, alt, "Picture %d" % i, aspect="4/5" if i % 2 else "4/3", radius="4px", cls="pm-zoom"), heading(p.t("name%d" % i, n, label="Place %d" % i), 3, font_size="x-large"), paragraph(p.t("text%d" % i, x, label="Place %d text" % i), text="muted"), layout=FLOW, class_name="hh-place") for i, (img, alt, n, x) in enumerate([
            ("bay", "A clear green and blue bay below red and pale cliffs", "Red cove", "Go before ten. Wear shoes you can swim in. Bring nothing you would miss."),
            ("beach", "A wooden path leading to straw umbrellas and the sea", "The easy beach", "Sand, shade, cold drinks. Nobody will judge you."),
            ("alley", "A narrow white lane with a blue door and a tree above the wall", "Tailor's Lane", "No shops, no signs, four cats. Turn left at the lemon tree."),
            ("sunset", "Evening sun behind a steep coast with white houses", "The far point", "One hour on foot along the edge. Take water, and a torch for the way back."),
            ("houses", "White houses stepping down a steep hill above a dark blue sea", "Upper village", "Climb until you run out of steps. The view is the café, and the café is Maria's kitchen.")], 1)], align="wide", layout=FLOW, class_name="hh-places"),
        layout={"type": "constrained", "contentSize": "1400px"})
    p.sec("when", "When to come")
    when = section(heading(p.t("heading", "When to come"), font_size="xx-large"), columns(*[column(group(heading(p.t("item%d_title" % i, t, label="Season %d" % i), 3, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Season %d text" % i), text="muted"), paragraph(p.t("item%d_temp" % i, d, label="Season %d weather" % i, max=60), text="primary"), bg="base", radius=CARD % "4px", padding=box("50"), min_height="100%", layout=FLOW)) for i, (t, x, d) in enumerate([
        ("April and May", "Wild flowers, empty paths, and a sea for the brave.", "22 °C, sea 18 °C"), ("June to August", "Long evenings, loud crickets, cold melon. Book early.", "30 °C, sea 25 °C"), ("September and October", "Our favourite. Warm water, slow days, everyone in a good mood.", "25 °C, sea 24 °C")], 1)], gap=sp("40"), class_name="pm-stagger"),
        bg="surface", layout={"type": "constrained", "contentSize": "1400px"})
    pages["island"] = [intro, pic, places, when, ask(p, "Seen enough?", "We keep a hand-drawn map for you at breakfast. It is wrong in two places, on purpose.")]

    # -------------------------------------------------------------- find us
    p = Page(s, "find-us")
    intro = top(p, "Getting here", "It takes a plane, a boat and one small truck. The last part is the best.")
    p.sec("steps", "The way")
    way = section(columns(
        column(p.pic("picture", "cliff", "A golden house built into a red cliff above the sea, with a white boat below", aspect="4/5", radius="4px", cls="pm-zoom"), width="44%", class_name="pm-stick"),
        column(*[group(paragraph(p.t("step%d_time" % i, w, label="Step %d time" % i, max=40), text="primary"), heading(p.t("step%d_title" % i, t, label="Step %d title" % i), 2, font_size="xx-large"), paragraph(p.t("step%d_text" % i, x, label="Step %d text" % i), font_size="large", text="muted"), layout=FLOW, class_name="hh-step") for i, (w, t, x) in enumerate([
            ("2 to 4 hours", "Fly to the mainland", "Eastport has flights from most large cities. Sit on the left if you like mountains."), ("90 minutes", "Take the ferry", "Four boats a day in summer, two in spring. Buy the ticket at the harbour, and a cheese pie next to it."),
            ("12 minutes", "Look for Niko", "He waits at the pier with a sign and a small blue truck. Your bags ride, and you may too."), ("22 steps", "Ring the bell", "Or just come in. Somebody is always in the kitchen.")], 1)], width="56%", class_name="hh-steps"), gap=sp("70")), pad="50")
    p.sec("facts", "Address and phone")
    addr = section(columns(*[column(paragraph(p.t(k + "_label", l, label=l + " label", max=30), text="muted"), paragraph(v, font_size="large"), class_name="hh-rule") for k, l, v in [("address", "Address", biz["address"]), ("phone", "Phone", biz["phone"]), ("email", "Email", biz["email"]), ("hours", "Season", biz["hours"])]], gap=sp("40")), bg="surface", pad="70")
    pages["find-us"] = [intro, way, addr, ask(p, "Need a hand?", "Send us your flight and we will plan the rest.")]

    # ----------------------------------------------------------------- book
    p = Page(s, "book")
    p.sec("form", "Booking request")
    book = section(columns(
        column(heading(p.t("heading", "Ask for your dates"), 1, font_size="huge"), paragraph(p.t("lead", "Write when you want to come, how many you are, and which room you like. Eleni answers the same day with a price and a yes, or a better idea.", max=280), font_size="large", text="muted"),
               group(*[group(paragraph(p.t(k + "_label", l, label=l + " label", max=30), text="muted"), paragraph(v), layout=FLOW, class_name="hh-fact") for k, l, v in [("phone", "Call", biz["phone"]), ("email", "Write", biz["email"]), ("hours", "Season", biz["hours"])]], layout=FLOW, class_name="hh-facts"), width="50%"),
        column(group(p.form("Send request", "Thank you. Eleni will write to you today."), bg="surface", radius=CARD % "4px", padding=box("60"), layout=FLOW), width="50%"), gap=sp("70")), pad="70")
    p.sec("prices", "Prices")
    prices = section(heading(p.t("heading", "Prices, in short"), font_size="xx-large"), group(*[group(heading(a(d["page"], d["name"]), 3, font_size="x-large"), paragraph(d["short"], text="muted"), paragraph(d["price"], font_size="large"), layout=FLOW, class_name="hh-line pm-hit") for d in room.values()], align="wide", layout=FLOW, class_name="hh-lines"),
        paragraph(p.t("note", "Per night for two, with breakfast. Stay seven nights and the last one is ours.", max=140, label="Note"), text="muted"), layout={"type": "constrained", "contentSize": "1400px"}, pad="70")
    pages["book"] = [book, prices, scene(p, "evening", "Wide picture", "pool", "A round pool in the evening, with lights in the arches of a white house")]

    return built(pages, [("home", "Home"), ("rooms", "Rooms")] + [(r[1], r[2]) for r in ROOMS] + [("dining", "Dining"), ("island", "The island"), ("find-us", "Find us"), ("book", "Book")], head, foot)

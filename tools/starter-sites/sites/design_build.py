"""Design-and-build studio starter site: "Balsa", houses shown as scale models.

The opening picture is one house in four stages (drawn, framed, finished, lived
in) that wipe over each other while you scroll. Suits architects, interior
designers and builders. The models are our own 3D renders.
"""

from blocks import (Site, button, buttons, column, columns, group, heading, image, paragraph, section, site_title)
from common import check_palette
from kit import link
from premium import CARD, FLOW, Page, a, basics, box, built, face, header, menu, pair, sp, styles, text_link

MANIFEST = {
    "slug": "design-build",
    "name": "Design and build studio",
    "category": "construction",
    "description": "For architects, interior designers and builders. A drawing turns into a finished house as you scroll. A page for each project, how you work week by week, honest prices, and a contact form.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "concrete", "name": "Concrete", "colors": {
        "base": "#e6e4de", "surface": "#f3f1ec", "accent": "#cfccc3", "contrast": "#1b1a18",
        "muted": "#56534c", "primary": "#b0360d", "on-primary": "#ffffff"}},
    {"id": "plaster", "name": "Plaster", "colors": {
        "base": "#ffffff", "surface": "#f4f3f0", "accent": "#e2dfd8", "contrast": "#1a1917",
        "muted": "#5b5852", "primary": "#b8380f", "on-primary": "#ffffff"}},
    {"id": "spruce", "name": "Spruce", "colors": {
        "base": "#e9ebe4", "surface": "#f5f6f1", "accent": "#cbd1c2", "contrast": "#17201a",
        "muted": "#4f5950", "primary": "#25603f", "on-primary": "#ffffff"}},
    {"id": "blueprint", "name": "Blueprint", "colors": {
        "base": "#eceff4", "surface": "#f8f9fc", "accent": "#cdd6e6", "contrast": "#101a33",
        "muted": "#4d5870", "primary": "#1f46b4", "on-primary": "#ffffff"}},
    {"id": "clay", "name": "Clay", "colors": {
        "base": "#f3e9e0", "surface": "#fbf5ef", "accent": "#e2cfbf", "contrast": "#2a1b14",
        "muted": "#67544a", "primary": "#94401f", "on-primary": "#ffffff"}},
    {"id": "graphite", "name": "Graphite", "colors": {
        "base": "#1a1a19", "surface": "#252523", "accent": "#3b3a37", "contrast": "#f2f0ea",
        "muted": "#b0ada4", "primary": "#ff8a5c", "on-primary": "#1a1a19"}},
]]

_regular, _bold = face("Barlow", "barlow-400", "400"), face("Barlow", "barlow-600", "600")
BARLOW = (_regular[0], _regular[1] + _bold[1])
CONDENSED = face("Barlow Condensed", "barlow-condensed", "600")
FONT_PAIRS = [
    pair("site-sign", "Site sign", CONDENSED, BARLOW, "600"),
    pair("quiet", "Quiet", BARLOW, BARLOW, "600"),
    pair("bookish", "Bookish", "transitional", BARLOW, "500"),
    pair("native", "Native", "system", "system", "700"),
]

STYLES = styles("design_build", {"large": ("1.2rem", "1.45rem"), "x-large": ("1.7rem", "2.35rem"),
                                 "xx-large": ("2.6rem", "5.25rem"), "huge": ("4rem", "11.5rem")},
                wide="1560px", line="0.95", spacing="-0.015em", button_radius="0px", button_pad=("0.95rem", "1.6rem"))

NAVIGATION = [
    {"label": "Projects", "page": "projects"},
    {"label": "How we work", "page": "how-we-work"},
    {"label": "Prices", "page": "prices"},
    {"label": "Studio", "page": "studio"},
]

# key, page, name, place, year+size, picture, second picture, line, story x2, facts, what the model changed
PROJECTS = [
    ("hill", "hillside-house", "Hillside House", "A family of five on a steep plot", "2025, 212 m²",
     ("hill-day", "A scale model of a house with a concrete ground floor and a timber box on top, on stacked plywood contours with a pool"),
     ("hill-2", "The corner of the model where the timber floor hangs over the terrace and the pool"),
     "Everyone told them to flatten the hill. We left it where it was.",
     "The plot drops four metres from the road to the garden. Levelling it would have cost more than the kitchen, the bathrooms and the pool together.",
     "So the house stands in the slope. Concrete below, where it touches the ground. Timber above, where it catches the sun. The upper floor reaches out over the terrace, which gave them shade in summer for free.",
     [("Finished", "May 2025"), ("Size", "212 m²"), ("Time on site", "31 weeks"), ("Agreed price", "$684,000"), ("Final price", "$684,000")],
     [("The stairs moved", "In the first model you walked past the bathroom to get to breakfast. The youngest noticed."), ("The pool turned", "We put a lamp where the sun is at five o'clock. The pool was in the shade, so we turned it."), ("The chimney shrank", "It looked like a hat.")]),
    ("barn", "long-barn", "Long Barn", "Two potters and a very long table", "2024, 148 m²",
     ("barn", "A scale model of a long black timber house with a metal roof and one large glass opening"),
     ("barn-2", "The same model at night, with warm light on a long table and orange stools"),
     "One roof, one room, one table that seats sixteen.",
     "They had sold a town house with eleven doors. For the new one they asked for as few as we could manage. There are four.",
     "Everything happens in the middle: cooking, eating, arguing about glazes. The bedrooms sit at the far ends. The black boards are burned pine, which needs no paint for about fifty years.",
     [("Finished", "September 2024"), ("Size", "148 m²"), ("Time on site", "24 weeks"), ("Agreed price", "$398,000"), ("Final price", "$391,500")],
     [("The opening grew", "From three metres to nearly five. They stood a paper table in it and could not stop smiling."), ("One door left", "There were five in the plan. They took one out of the model with tweezers."), ("The terrace got wood", "Concrete looked cold next to the black.")]),
    ("court", "courtyard-house", "Courtyard House", "A house that looks at one tree", "2024, 176 m²",
     ("court", "A scale model of a low brick house with a white roof around a square courtyard with one tree"),
     ("court-2", "Looking down into the courtyard of the model, with the tree and glass walls on all sides"),
     "The neighbours are close on every side. So the windows face in.",
     "The plot is flat, narrow and overlooked by nine kitchens. A normal house here would have lived with its curtains closed.",
     "We turned it inside out. Brick to the street, glass to the middle. The tree was already there, an old hornbeam, and it now belongs to every room in the house.",
     [("Finished", "March 2024"), ("Size", "176 m²"), ("Time on site", "29 weeks"), ("Agreed price", "$512,000"), ("Final price", "$519,800")],
     [("The tree stayed", "It cost us one bathroom. Nobody has asked for it back."), ("The roof got lower", "By forty centimetres, so the evening sun reaches the grass."), ("Two skylights", "The hall was dark in the model. You can test that with a torch.")]),
    ("row", "narrow-house", "Narrow House", "Four metres wide, three floors, one couple", "2023, 118 m²",
     ("row", "A scale model of a narrow timber house squeezed between two white town houses"),
     ("row-2", "The narrow house at night, every floor lit, with a small orange figure at the door"),
     "Between two old neighbours there was a gap. Now there is a home.",
     "It had been a parking space for thirty years. Two cars, badly. The city said nothing would fit, and then we brought the model to the meeting.",
     "Each floor is one room. The stairs run up the back wall with a skylight over them, so the light falls three floors down to the front door.",
     [("Finished", "November 2023"), ("Size", "118 m²"), ("Time on site", "33 weeks"), ("Agreed price", "$455,000"), ("Final price", "$455,000")],
     [("The kitchen went up", "To the first floor, where the sun is. The groceries go up in a lift the size of a shoebox."), ("Timber, not white", "We made both fronts. The white one looked like it was apologising."), ("The roof opened", "One skylight became the best room in the house.")]),
]


def build(s: Site):
    pages = {}
    biz = basics(s, "Balsa", "Houses, small first", "(555) 017-4420", "hello@balsa.example", "The Old Joinery, 9 Mill Yard, Eastport",
                 "Monday to Friday, 8am to 5pm<br>Model days on the first Saturday of the month")
    proj = {}
    for i, (key, page, name, short, year, pic1, *_r) in enumerate(PROJECTS, 1):
        s.group("site/project-%s" % key, "site", "Project %d: %s" % (i, name))
        q = "project." + key
        proj[key] = {"page": page,
                     "name": s.text(q + ".name", name, max=50, label="Name", hint="Changes everywhere this project appears."),
                     "short": s.text(q + ".short", short, max=80, label="Short description"), "year": s.text(q + ".year", year, max=40, label="Year and size"),
                     "img": s.image("image:project." + key, "assets/%s.webp" % pic1[0], label="Main picture"),
                     "alt": s.text(q + ".alt", pic1[1], max=160, label="Main picture description", hint="Describe the picture for people who cannot see it.")}

    def tile(key):
        d = proj[key]
        return group(image(d["img"], d["alt"], aspect="3/2", radius="0px"),
                     group(heading(a(d["page"], d["name"]), 3, font_size="x-large"), paragraph(d["year"], text="muted"), layout=FLOW, class_name="bl-row"),
                     paragraph(d["short"], text="muted"), layout=FLOW, class_name="bl-tile pm-hit")

    def tiles(*keys):
        return group(*[tile(k) for k in keys], align="wide", layout=FLOW, class_name="bl-tiles")

    def top(p, title, lead):
        p.sec("intro", "Introduction")
        return section(group(heading(p.t("heading", title), 1, font_size="huge"), paragraph(p.t("lead", lead, max=240), font_size="large"), align="wide", layout=FLOW, class_name="bl-top"), pad="60")

    def cta(p, title, text):
        p.sec("cta", "Call to action")
        return section(columns(
            column(heading(p.t("heading", title), font_size="huge", text="on-primary"), width="62%"),
            column(paragraph(p.t("text", text), font_size="large"), buttons(button(p.t("button", "Tell us about your plot", max=32), link("contact"), bg="base", text="contrast")), width="38%", class_name="bl-end"),
            gap=sp("60")), bg="primary", text="on-primary", pad="80", class_name="bl-cta")

    def rows(p, items, cls="bl-list", level=3):
        return group(*[group(heading(p.t("item%d_title" % i, t, label="Item %d title" % i), level, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Item %d text" % i), text="muted"), layout=FLOW, class_name="bl-item") for i, (t, x) in enumerate(items, 1)], layout=FLOW, class_name=cls)

    # ---------------------------------------------------------------- frame
    head = header(s, "Start a project", "contact", size="x-large", weight="600", cls="bl-head")
    s.group("site/footer", "site", "Footer")
    foot = group(
        columns(
            column(paragraph(s.text("footer.line", "Bring a sketch. We will bring the glue.", label="Large line", max=60), font_size="xx-large", class_name="bl-foot-line"), width="46%"),
            column(paragraph("<br>".join(a(k, s.text("footer.link_" + k.replace("-", "_"), t, max=40, label="Link: " + t)) for k, t in [("projects", "Projects"), ("how-we-work", "How we work"), ("prices", "Prices"), ("studio", "Studio"), ("contact", "Contact")]), class_name="pm-menu")),
            column(paragraph(biz["address"] + "<br>" + biz["phone"] + "<br>" + biz["email"]), paragraph(biz["hours"]), width="30%"),
            gap=sp("50"), class_name="pm-foot"),
        group(site_title(font_size="large", weight="600"), paragraph("© " + biz["name"] + ". " + s.text("footer.legal", "No trees were moved without asking.", max=120, label="Small print"), font_size="small"), align="wide", layout=FLOW, class_name="bl-legal"),
        align="full", bg="contrast", text="base", padding={"top": sp("80"), "bottom": sp("50")}, layout={"type": "constrained", "contentSize": "1560px"}, class_name="bl-foot")

    # ----------------------------------------------------------------- home
    p = Page(s, "home")
    p.sec("hero", "Opening: one house in four stages")
    steps = [("hill-drawing", "A line drawing of a two storey house on a slope", "Drawn", "Every wall, to the millimetre. Three weeks."),
             ("hill-frame", "The same house as a small timber frame on plywood contours", "Framed", "In balsa wood, on our table. You can move walls with your fingers."),
             ("hill-day", "The finished model, with a concrete ground floor, timber upper floor and a pool", "Finished", "Then we build exactly that, only fifty times larger."),
             ("hill-night", "The same house in the evening with warm light in every room", "Lived in", "The first evening. We bring the soup.")]
    hero = group(group(
        group(heading(p.t("heading", "We build it small first", max=40, hint="Four or five short words look best."), 1, font_size="huge"),
              group(paragraph(p.t("subheading", "Balsa designs and builds houses. One team, one price, and a model you can hold before anyone digs a hole.", max=160), font_size="large"),
                    buttons(button(p.t("cta_primary", "See the houses", max=28), link("projects"))), layout=FLOW, class_name="bl-hero-row"),
              layout=FLOW, class_name="bl-hero-text"),
        *[group(p.pic("stage%d" % i, img, alt, "Stage %d picture" % i, aspect="16/9", radius="0px", size="full", hint="All four pictures should show the same thing from the same angle, at least 1900 pixels wide."),
                group(heading(p.t("stage%d_title" % i, t, label="Stage %d" % i, max=24), 2, font_size="x-large"), paragraph(p.t("stage%d_text" % i, x, label="Stage %d text" % i, max=100)), bg="surface", layout=FLOW, class_name="bl-label"),
                layout=FLOW, class_name="bl-stage bl-s%d" % i) for i, (img, alt, t, x) in enumerate(steps, 1)],
        align="full", layout=FLOW, class_name="bl-pin"), align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="bl-hero")
    p.sec("why", "Why a model")
    why = section(group(paragraph(p.r("text", "Most people walk through their house for the first time when it is <strong>too late to change it</strong>. Ours hold it in both hands in week five.", max=240, label="Large text"), font_size="xx-large"), text_link("how-we-work", p.t("link", "How we work, week by week", max=40)), align="wide", layout=FLOW, class_name="bl-say"), pad="80")
    p.sec("projects", "Projects")
    projects = section(tiles("barn", "court", "row", "hill"), text_link("projects", p.t("link", "All projects", max=40)), layout={"type": "constrained", "contentSize": "1560px"}, pad="30", class_name="bl-after")
    p.sec("inside", "Lift the roof")
    inside = section(
        group(heading(p.t("heading", "Lift off the roof and look around"), font_size="huge"), align="wide", layout=FLOW, class_name="bl-narrow"),
        p.pic("picture", "inside", "A model of a house without its roof: living room, orange kitchen, long table, bedroom and bathroom", aspect="16/9", radius="0px", size="full", hint="A wide picture, at least 1900 pixels.", cls="bl-roof"),
        columns(*[column(heading(p.t("item%d_title" % i, t, label="Point %d title" % i), 3, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Point %d text" % i), text="muted")) for i, (t, x) in enumerate([
            ("Put the sofa in", "We make your furniture too, at the same scale. The big sofa is always the first surprise."), ("Follow the light", "A lamp plays the sun. You see breakfast in March and dinner in June."), ("Change your mind", "Moving a wall takes a minute here. On site it takes a week and an argument.")], 1)], gap=sp("50"), class_name="pm-stagger"),
        bg="surface", layout={"type": "constrained", "contentSize": "1560px"})
    p.sec("price", "One price")
    price = section(columns(
        column(heading(p.t("heading", "One team. One price. One phone number."), font_size="xx-large"), paragraph(p.t("text", "The people who draw your house are the people who build it. So nobody can blame the other half.", max=200), font_size="large", text="muted"), p.btn("button", "See our prices", "prices"), width="44%"),
        column(group(*[group(paragraph(p.t("row%d_label" % i, l, label="Row %d" % i, max=40), text="muted"), paragraph(p.t("row%d_before" % i, b, label="Row %d, the usual way" % i, max=60)), paragraph(p.t("row%d_after" % i, c, label="Row %d, with you" % i, max=60), class_name="bl-yes"), layout=FLOW, class_name="bl-cells") for i, (l, b, c) in enumerate([
            ("You ask about", "The usual way", "With us"), ("Contracts", "One for the architect, one for the builder, six more later", "One"), ("The price", "An estimate, then a surprise", "Fixed before we start"), ("Changes", "On site, on paper, on your bill", "On the model, for free"), ("When it leaks", "It was the other company", "It was us. We are on our way")], 1)], layout=FLOW, class_name="bl-table"), width="56%"), gap=sp("70")))
    p.sec("quote", "Client quote")
    quote = section(columns(column(p.pic("picture", "row-2", "A narrow house at night with every floor lit and a small figure at the door", aspect="4/5", radius="0px", cls="pm-zoom"), width="38%"),
        column(paragraph(p.t("quote", "“Our son keeps the model by his bed. He puts the little orange man to sleep every night.”", max=200, label="Quote"), font_size="xx-large", class_name="bl-quote"), paragraph(p.t("name", "Lena and Ossi, the Narrow House", label="Name"), text="muted"), width="62%", vcenter=True), vcenter=True, gap=sp("70")), pad="70")
    pages["home"] = [hero, why, projects, inside, price, quote, cta(p, "Got a plot, or half an idea?", "Send us a photo, a map or a drawing on a napkin. The first meeting is free and there is cake.")]

    # ------------------------------------------------------------- projects
    p = Page(s, "projects")
    intro = top(p, "Forty-one small houses", "And forty-one big ones that look just like them. Here are four.")
    p.sec("list", "All projects")
    lst = section(tiles("hill", "barn", "court", "row"), paragraph(p.t("note", "The models live in our studio. Come and lift the roofs on the first Saturday of the month.", max=140, label="Note"), text="muted"), layout={"type": "constrained", "contentSize": "1560px"}, pad="30")
    pages["projects"] = [intro, lst, cta(p, "Yours could be number forty-two", "Tell us where it is and who will live there. We will tell you what we think, for free.")]

    for idx, (key, page, name, short, year, pic1, pic2, line, st1, st2, facts, changes) in enumerate(PROJECTS):
        d = proj[key]
        p = Page(s, page)
        p.sec("project", "The project")
        main = section(group(heading(d["name"], 1, font_size="huge"), paragraph(p.t("line", line, label="One line"), font_size="x-large", class_name="bl-line"), align="wide", layout=FLOW, class_name="bl-top bl-ptop"),
                       image(d["img"], d["alt"], aspect="16/9", radius="0px", class_name="bl-roof"), layout={"type": "constrained", "contentSize": "1560px"}, pad="50")
        p.sec("story", "The story")
        story = section(columns(
            column(group(*[group(paragraph(p.t("fact%d_label" % i, l, label="Fact %d label" % i, max=24), text="muted"), paragraph(p.t("fact%d_value" % i, v, label="Fact %d" % i, max=40)), layout=FLOW, class_name="bl-fact") for i, (l, v) in enumerate(facts, 1)], layout=FLOW, class_name="bl-facts"), width="34%", class_name="pm-stick"),
            column(paragraph(p.t("body1", st1), font_size="large"), paragraph(p.t("body2", st2), font_size="large"), width="66%", class_name="bl-story"), gap=sp("70")), pad="50")
        p.sec("changes", "What the model changed")
        chg = section(columns(
            column(p.pic("picture", pic2[0], pic2[1], aspect="4/5", radius="0px", cls="pm-zoom"), width="46%"),
            column(heading(p.t("heading", "What the model changed"), font_size="xx-large"), rows(p, changes), width="54%", vcenter=True), gap=sp("70")), bg="surface")
        p.sec("next", "Next project")
        nxt = PROJECTS[(idx + 1) % 4][0]
        n = proj[nxt]
        after = section(columns(column(paragraph(p.t("label", "Next house", label="Small label", max=30), text="muted"), heading(a(n["page"], n["name"]), 2, font_size="huge"), paragraph(n["short"], font_size="large"), width="50%", vcenter=True),
                                column(image(n["img"], n["alt"], aspect="3/2", radius="0px"), width="50%"), vcenter=True, gap=sp("60"), class_name="pm-hit"), pad="70")
        pages[page] = [main, story, chg, after]

    # ---------------------------------------------------------- how we work
    p = Page(s, "how-we-work")
    intro = top(p, "Forty weeks, start to soup", "A normal house takes us about ten months. This is what happens, and when we need you.")
    p.sec("weeks", "Week by week")
    weeks = section(group(*[group(paragraph(p.t("step%d_time" % i, w, label="Step %d weeks" % i, max=24), font_size="xx-large", class_name="bl-week"),
                                  group(heading(p.t("step%d_title" % i, t, label="Step %d title" % i), 2, font_size="xx-large"), paragraph(p.t("step%d_text" % i, x, label="Step %d text" % i, max=320), font_size="large", text="muted"), layout=FLOW),
                                  paragraph(p.t("step%d_you" % i, y, label="Step %d: your part" % i, max=100), class_name="bl-you"), layout=FLOW, class_name="bl-step") for i, (w, t, x, y) in enumerate([
        ("0", "We stand on your plot", "At breakfast, at noon and in the evening. We want to know where the wind comes from and what the neighbours can see.", "You bring boots."),
        ("1–4", "We draw", "Three ideas, by hand. You keep the one you cannot stop thinking about.", "You need two evenings."),
        ("5–7", "We build it small", "In balsa, card and plywood, fifty times smaller. You take the model home for a week and put it on the kitchen table.", "You move the walls. Please use the tweezers."),
        ("8", "We agree on a price", "We know every beam by now, so we can give you one number. It does not change unless you change the house.", "You sign once."),
        ("9–38", "We build it big", "Same people, larger tools. Every Friday you get photos, and what comes next, in five lines.", "You visit whenever you like. There is a helmet with your name on it."),
        ("39–40", "We hand over the keys", "We clean, test every tap, and fix the list. Then we cook soup in your new kitchen and leave.", "You bring spoons.")], 1)], align="wide", layout=FLOW, class_name="bl-steps"), pad="30")
    p.sec("bench", "Wide picture")
    bench = section(p.pic("picture", "bench", "A workbench with a floor plan, an orange pencil, a small timber frame and samples of brick, wood and metal", aspect="21/9", radius="0px", size="full", hint="A wide picture, at least 1600 pixels.", cls="bl-roof"), layout={"type": "constrained", "contentSize": "1560px"}, pad="30")
    p.sec("questions", "Questions")
    qs = section(columns(column(heading(p.t("heading", "Fair questions"), font_size="xx-large"), width="36%", class_name="pm-stick"),
        column(p.faq([("Can you work with my architect?", "Yes. We make the model from their drawings and build from there."), ("Do you only build new houses?", "No. Extensions, attics and the occasional very serious garden shed."), ("Who gets the permits?", "We do. It is boring and we are good at it."),
                      ("What if we are late?", "We pay you <strong>$150 a day</strong> until you can move in. It has happened twice."), ("Do we keep the model?", "Of course. It is the only house you can dust in a minute.")]), width="64%"), gap=sp("70")), pad="80")
    pages["how-we-work"] = [intro, weeks, bench, qs, cta(p, "Ready for week zero?", "We have room for three new houses this year.")]

    # --------------------------------------------------------------- prices
    p = Page(s, "prices")
    intro = top(p, "What it costs", "Real numbers from real houses. Yours will differ, but not by magic.")
    p.sec("kinds", "Three kinds of work")
    kinds = section(columns(*[column(group(heading(p.t("item%d_title" % i, t, label="Kind %d" % i), 2, font_size="xx-large"), paragraph(p.t("item%d_text" % i, x, label="Kind %d text" % i), text="muted"), paragraph(p.t("item%d_price" % i, pr, label="Kind %d price" % i, max=40), font_size="x-large", class_name="bl-price"), paragraph(p.r("item%d_list" % i, li, label="Kind %d includes" % i, max=240, hint="One line per item.")),
            bg="surface", padding=box("60", "50"), min_height="100%", layout=FLOW, class_name="bl-kind")) for i, (t, x, pr, li) in enumerate([
        ("The model", "For when you only have a plot and a question.", "$6,400", "Three drawings<br>One model to keep<br>A price for the real thing<br>Taken off your bill if we build it"),
        ("An extension", "One good room more, and light where there was none.", "from $3,100 a m²", "Drawings and permits<br>The model<br>Everything built and finished<br>Ten year guarantee"),
        ("A house", "From an empty plot to a full table.", "from $2,650 a m²", "Drawings and permits<br>The model, with your furniture<br>Everything built and finished<br>Ten year guarantee, one soup")], 1)], gap=sp("30"), class_name="pm-stagger"), pad="30")
    p.sec("example", "One house, all the costs")
    ex = section(columns(column(heading(p.t("heading", "The Long Barn, every dollar"), font_size="xx-large"), paragraph(p.t("text", "Gisela and Tom let us show you their bill. It came out $6,500 under the price we agreed, so we gave it back.", max=220), font_size="large", text="muted"), width="38%", class_name="pm-stick"),
        column(group(*[group(paragraph(p.t("row%d_label" % i, l, label="Cost %d" % i, max=40)), paragraph(p.t("row%d_value" % i, v, label="Cost %d amount" % i, max=24)), layout=FLOW, class_name="bl-bar bl-w%d" % i) for i, (l, v) in enumerate([("Ground and base", "$58,200"), ("Timber frame and boards", "$121,900"), ("Roof", "$46,300"), ("Windows and doors", "$52,700"), ("Kitchen, bath and floors", "$71,400"), ("Drawing, model and permits", "$41,000")], 1)], layout=FLOW, class_name="bl-bars"),
               group(heading(p.t("total_label", "Together", label="Total label", max=30), 3, font_size="x-large"), paragraph(p.t("total", "$391,500", label="Total", max=24), font_size="x-large"), layout=FLOW, class_name="bl-row bl-total"), width="62%"), gap=sp("70")))
    p.sec("questions", "Questions")
    qp = section(columns(column(heading(p.t("heading", "About the money"), font_size="xx-large"), width="38%", class_name="pm-stick"),
        column(p.faq([("When do I pay?", "In six parts, each one after something is finished. Never before."), ("What is not included?", "The plot, garden plants and furniture. We tell you about anything else before you sign."), ("Can you work to a budget?", "Yes, please tell us the real one. We will show you what it buys, in balsa."), ("What if I want something bigger halfway?", "Then we price it, you say yes or no, and it goes on one sheet of paper.")]), width="62%"), gap=sp("70")), bg="surface", pad="80")
    pages["prices"] = [intro, kinds, ex, qp, cta(p, "Want a number for yours?", "Tell us the size and the place. You get an honest first guess within two days.")]

    # --------------------------------------------------------------- studio
    p = Page(s, "studio")
    intro = top(p, "Nine people, one long bench", "Half of us draw, half of us build, and everyone sweeps.")
    p.sec("bench", "Wide picture")
    wide = section(p.pic("picture", "bench", "A workbench with a floor plan, an orange pencil, a small timber frame and material samples", aspect="16/9", radius="0px", size="full", cls="bl-roof"), layout={"type": "constrained", "contentSize": "1560px"}, pad="30")
    p.sec("story", "Our story")
    story = section(columns(column(p.pic("picture", "inside-2", "The living room of a model: a green sofa, an orange chair and a round table", aspect="4/5", radius="0px", cls="pm-zoom"), width="42%"),
        column(heading(p.t("heading", "It started with a mistake"), font_size="xx-large"), paragraph(p.t("body1", "In 2009 Marta drew a beautiful house for her sister. On moving day they found out that the fridge door opened into the stairs. The drawing had been correct. Nobody had been able to read it.", max=400), font_size="large"), paragraph(p.t("body2", "The next house she built in balsa wood first, on the kitchen table. Her sister moved the fridge with one finger. We have worked that way ever since.", max=400), font_size="large"), width="58%", vcenter=True, class_name="bl-story"), vcenter=True, gap=sp("70")))
    p.sec("people", "People")
    people = section(heading(p.t("heading", "Who you will meet"), font_size="xx-large"), group(*[group(heading(p.t("name%d" % i, n, label="Person %d" % i, max=40), 3, font_size="x-large"), paragraph(p.t("role%d" % i, r, label="Person %d role" % i, max=60)), paragraph(p.t("about%d" % i, x, label="Person %d text" % i), text="muted"), layout=FLOW, class_name="bl-person") for i, (n, r, x) in enumerate([
        ("Marta Lindqvist", "Architect, founder", "Draws with a pencil the length of a match."), ("Ravi Menon", "Architect", "Knows where the sun is. Always."), ("Jonas Berg", "Site manager", "Has never raised his voice. It worries people."),
        ("Ifeoma Obi", "Structures", "Tells us what will fall down, kindly."), ("Pilar Santos", "Model maker", "Makes chairs the size of a fingernail."), ("Bo", "Dog", "Eats samples.")], 1)], align="wide", layout=FLOW, class_name="bl-people"), bg="surface", layout={"type": "constrained", "contentSize": "1560px"})
    pages["studio"] = [intro, wide, story, people, cta(p, "Come and lift a roof", "First Saturday of the month, ten to two. Children get glue.")]

    # -------------------------------------------------------------- contact
    p = Page(s, "contact")
    p.sec("form", "Contact form")
    con = section(columns(
        column(heading(p.t("heading", "Tell us about your plot"), 1, font_size="huge"), paragraph(p.t("lead", "Where is it, how big, and who will live there? If you have a drawing, tell us and we will ask for it. Marta answers within two days.", max=280), font_size="large"),
               group(*[group(paragraph(p.t(k + "_label", l, label=l + " label", max=30), text="muted"), paragraph(v), layout=FLOW, class_name="bl-fact") for k, l, v in [("phone", "Call", biz["phone"]), ("email", "Write", biz["email"]), ("address", "Visit", biz["address"]), ("hours", "Open", biz["hours"])]], layout=FLOW, class_name="bl-facts"), width="54%"),
        column(group(p.form("Send it", "Thank you. Marta will write to you within two days."), bg="surface", padding=box("60", "50"), layout=FLOW), width="46%"), gap=sp("70")), pad="60")
    p.sec("next", "What happens next")
    nx = section(columns(*[column(heading(p.t("item%d_title" % i, t, label="Step %d" % i), 2, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Step %d text" % i), text="muted"), class_name="bl-rule") for i, (t, x) in enumerate([("We write back", "With questions, and one honest first thought."), ("We visit", "An hour on your plot. It costs nothing."), ("You decide", "If you like us, we sharpen the pencils.")], 1)], gap=sp("50")), pad="70")
    pages["contact"] = [con, nx]

    return built(pages, [("home", "Home"), ("projects", "Projects")] + [(r[1], r[2]) for r in PROJECTS] + [("how-we-work", "How we work"), ("prices", "Prices"), ("studio", "Studio"), ("contact", "Contact")], head, foot)

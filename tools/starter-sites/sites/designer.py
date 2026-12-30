"""Designer portfolio starter site: "Noor Adler", identity, packaging and books.

White page, very large type, and one strong colour per project. A project's
name, year and main picture are shared slots, so the home page, the work page
and "next project" stay the same.
"""

from blocks import (Site, button, buttons, column, columns, cover, group, heading, image, paragraph, section, separator, site_title)
from common import check_palette
from kit import link
from premium import CARD, FLOW, Page, a, basics, box, built, face, header, menu, pair, sp, styles, text_link

MANIFEST = {
    "slug": "designer",
    "name": "Designer portfolio",
    "category": "portfolio",
    "description": "A bold portfolio for a designer, illustrator or small studio. Full-screen projects that stack as you scroll, a case study for each one, services, and a contact page.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "gallery", "name": "Gallery white", "colors": {
        "base": "#ffffff", "surface": "#f3f3f0", "accent": "#dfdfd9", "contrast": "#0d0d0c",
        "muted": "#5a5a55", "primary": "#1f3fd6", "on-primary": "#ffffff"}},
    {"id": "tomato", "name": "Tomato", "colors": {
        "base": "#fdfbf8", "surface": "#f5f0e9", "accent": "#e6dccf", "contrast": "#16110e",
        "muted": "#61574f", "primary": "#c0301a", "on-primary": "#ffffff"}},
    {"id": "forest", "name": "Forest", "colors": {
        "base": "#fbfcf9", "surface": "#eff2ea", "accent": "#d5dccb", "contrast": "#0d130f",
        "muted": "#525c53", "primary": "#15573b", "on-primary": "#ffffff"}},
    {"id": "sun", "name": "Black and sun", "colors": {
        "base": "#0e0e0d", "surface": "#1a1a18", "accent": "#32322e", "contrast": "#f6f5ef",
        "muted": "#aaa99f", "primary": "#f5bd1f", "on-primary": "#0e0e0d"}},
    {"id": "blush", "name": "Blush", "colors": {
        "base": "#fdf6f6", "surface": "#f8e6e8", "accent": "#efc9ce", "contrast": "#1a0f12",
        "muted": "#665055", "primary": "#1f3fd6", "on-primary": "#ffffff"}},
    {"id": "ink", "name": "Ink", "colors": {
        "base": "#ffffff", "surface": "#f4f4f4", "accent": "#e0e0e0", "contrast": "#0a0a0a",
        "muted": "#565656", "primary": "#111111", "on-primary": "#ffffff"}},
]]

ARCHIVO = face("Archivo", "archivo", "400 700")
FONT_PAIRS = [
    pair("poster", "Poster", face("Archivo Wide", "archivo-wide", "700"), ARCHIVO, "700"),
    pair("swiss", "Swiss", ARCHIVO, ARCHIVO, "600"),
    pair("bookish", "Bookish", "didone", ARCHIVO, "400"),
    pair("native", "Native", "system", "system", "750"),
]

STYLES = styles("designer", {"large": ("1.15rem", "1.35rem"), "x-large": ("1.4rem", "1.75rem"),
                             "xx-large": ("2.1rem", "4rem"), "huge": ("2.9rem", "9rem")},
                wide="1720px", line="0.98", spacing="-0.04em", button_radius="999px", button_pad=("0.9rem", "1.6rem"))

NAVIGATION = [
    {"label": "Work", "page": "work"},
    {"label": "About", "page": "about"},
]

WHITE, BLACK = "#ffffff", "#0d0d0c"

PROJECTS = [
    ("halden", "Halden", "Coffee, from label to lorry", "2025", WHITE, "Five coffee tins in white, red, black, pink and yellow on a cobalt blue background",
     "A small roaster with a big problem: on the shelf, nobody saw it.",
     "Halden roasts good coffee in a harbour town. The old bag was brown, with a drawing of the harbour. So were the eleven bags next to it.",
     "We threw out the drawing and kept the name. Two lines, as large as the tin allows. Each roast gets two colours and no explanation. From three metres away you know what it is. From one metre you know which.",
     [("Client", "Halden Roasters"), ("My part", "Name, identity, packaging"), ("With", "Tove Lind, printing")],
     "If you can read it from the door, you do not need a slogan.",
     [("+64%", "sold in shops in the first year"), ("2", "colours per tin, never more"), ("0", "drawings of the harbour")],
     ("A white and blue Halden tin next to a blue mug on red", "Two small Halden tins stacked on a pink background")),
    ("tempo", "Tempo", "Clocks that do one thing", "2024", WHITE, "Three round wall clocks in white, yellow and blue against a red wall",
     "A clock company that wanted an app. I talked them out of it.",
     "Tempo had made clocks since 1961. They asked for something smart: weather, messages, perhaps a voice.",
     "We made three clocks that tell the time. One for the kitchen, one for the hall, one you can read from the garden. Thick hands, short marks, no numbers. The box says how to hang it, and that is the whole manual.",
     [("Client", "Tempo"), ("My part", "Product, identity, packaging"), ("With", "Aki Mori, engineering")],
     "It is ten past ten. That is all it has to say.",
     [("3", "sizes, one drawing"), ("9 min", "to hang it, with coffee"), ("1961", "still on the back, where it belongs")],
     ("A round tomato red clock with white hands", "Close view of a large yellow clock face with black hands")),
    ("murmur", "Murmur", "A speaker with one knob", "2024", BLACK, "Three speakers with round holes in front, in white, black and yellow, on a yellow background",
     "Everything loud about it is on the outside.",
     "Four engineers had built a very good speaker. It looked like a router. They had six weeks and no money for a new mould.",
     "So we worked with what a drill can do. The holes are the pattern, the pattern is the logo, and the logo is the front. One knob turns it on, up, down and off. Children understood it first.",
     [("Client", "Murmur Audio"), ("My part", "Product surface, identity, launch"), ("With", "The four engineers")],
     "One knob. You will work it out.",
     [("6 weeks", "from first call to first box"), ("132", "holes, all of them needed"), ("1", "knob")],
     ("A red speaker with a white knob on a blue background", "Close view of a red knob on a yellow speaker")),
    ("ostrova", "Ostrova", "Six covers, one shelf", "2023", WHITE, "Six books with simple geometric covers standing in a row on a dark green background",
     "Short novels from small languages, for people who judge by the cover.",
     "Ostrova publishes six translated novels each year. Wonderful books by writers you have not met yet, which makes them hard to sell.",
     "Each cover is one shape from the story: a sun, a well, a row of salt. No faces, no quotes, no gold stickers. Together they look like a set of flags. People started to buy all six.",
     [("Client", "Ostrova Press"), ("My part", "Series design, covers, type"), ("With", "Six translators")],
     "Draw the one thing you still remember a week later.",
     [("18", "books so far"), ("1 in 3", "readers buys the full set"), ("2nd", "printing, for every title")],
     ("A stack of five books with a green triangle on the top cover", "Two books standing up, one blue with yellow circles")),
]


def build(s: Site):
    pages = {}
    biz = basics(s, "Noor Adler", "Brands, boxes and books", "(555) 012-9087", "noor@adler.example", "Studio 3, Old Print Works, Eastport", "Monday to Thursday: 9am to 5pm")
    mail = "mailto:" + biz["email"]

    proj = {}
    for i, (key, name, kind, year, ink, alt, *_r) in enumerate(PROJECTS, 1):
        s.group("site/project-%s" % key, "site", "Project %d: %s" % (i, name))
        q = "project." + key
        proj[key] = {
            "name": s.text(q + ".name", name, max=30, label="Name", hint="Changes everywhere this project appears."),
            "kind": s.text(q + ".kind", kind, max=60, label="Short description"),
            "year": s.text(q + ".year", year, max=12, label="Year"),
            "img": s.image("image:project." + key, "assets/%s.webp" % key, label="Main picture", size="full", hint="Wide, with one plain colour behind. The name sits at the top."),
            "alt": s.text(q + ".alt", alt, max=160, label="Main picture description", hint="Describe the picture for people who cannot see it."),
            "ink": {"color": {"text": ink}},
        }

    def plate(key, cls, level=2, linked=True, height=86, extra=()):
        """A project's picture with its name on it."""
        d = proj[key]
        shade = "rgba(255,255,255,0)" if d["ink"]["color"]["text"] == BLACK else "rgba(0,0,0,0.18)"
        return cover(
            heading(a(key, d["name"]) if linked else d["name"], level, font_size="huge", style=d["ink"]),
            group(paragraph(d["kind"], font_size="large", style=d["ink"]), paragraph(d["year"], font_size="large", style=d["ink"]), *extra, layout=FLOW, class_name="na-facts"),
            src=d["img"], alt=d["alt"], gradient="linear-gradient(180deg,%s 0%%,rgba(0,0,0,0) 45%%)" % shade,
            align=None if linked else "full", min_height=height, radius="24px" if linked else None, class_name="na-plate na-%s %s" % (key, cls), layout=FLOW,
        )

    def hello(p, title="Have something to make?"):
        p.sec("hello", "Say hello")
        return section(
            group(paragraph(p.t("text", title, max=80), font_size="x-large", text="on-primary"),
                  heading('<a href="%s">%s</a>' % (mail, p.t("link", "Write to me", max=30, label="Large link", hint="Opens an email to the address in your business details.")), font_size="huge", text="on-primary"),
                  align="wide", layout=FLOW, class_name="na-hello"),
            bg="primary", pad="80",
        )

    # ---------------------------------------------------------------- frame
    head = header(s, "Get in touch", "contact", weight="700", size="large")
    s.group("site/footer", "site", "Footer")
    foot = group(
        columns(
            column(site_title(font_size="x-large", weight="700"), paragraph(s.text("footer.about", "Independent designer. One project at a time, two at most.", label="About text"), text="muted"), width="42%"),
            column(menu([(k, s.text("footer.link_" + k, t, max=40, label="Link: " + t)) for k, t in [("work", "Work"), ("about", "About"), ("contact", "Contact")]])),
            column(menu([(k, d["name"]) for k, d in proj.items()])),
            column(paragraph(biz["email"] + "<br>" + biz["phone"] + "<br>" + biz["address"], text="muted"), width="26%"),
            gap=sp("50"), class_name="pm-foot"),
        paragraph("© " + biz["name"] + ". " + s.text("footer.legal", "All work shown with the clients' permission.", max=120, label="Small print"), text="muted", font_size="small", class_name="na-legal"),
        align="full", bg="base", padding={"top": sp("70"), "bottom": sp("50")}, layout={"type": "constrained", "contentSize": "1720px"},
    )

    # ----------------------------------------------------------------- home
    p = Page(s, "home")
    p.sec("hero", "Opening")
    hero = section(
        group(
            heading(p.t("heading", "I make brands you can pick up and hold.", max=60, hint="One short sentence about what you do."), 1, font_size="huge"),
            group(paragraph(p.t("subheading", "Noor Adler, independent designer. Identities, packaging and books for people who make real things.", max=180), font_size="large"),
                  paragraph(p.t("note", "Next free month: March", max=50, label="Short note"), class_name="na-dot"), layout=FLOW, class_name="na-hero-row"),
            align="wide", layout=FLOW, class_name="na-hero"),
        pad="60",
    )
    p.sec("projects", "Projects")
    # The intro line gives this section its own slot, so it gets a proper name.
    stack = section(
        paragraph(p.t("intro", "Four recent projects", max=60, label="Line above the projects"), text="muted", class_name="na-line"),
        group(*[group(plate(k, "na-card pm-hit"), layout=FLOW, class_name="na-slot") for k in proj], align="wide", layout=FLOW, class_name="na-stack"),
        pad="20", layout={"type": "constrained", "contentSize": "1720px"},
    )
    p.sec("services", "What I do")
    services = section(
        heading(p.t("heading", "What people call me for"), font_size="xx-large"),
        group(*[group(heading(p.t("item%d_title" % i, t, label="Service %d" % i, max=30), 3, font_size="xx-large"), paragraph(p.t("item%d_text" % i, x, label="Service %d text" % i), font_size="large", text="muted"), layout=FLOW, class_name="na-row") for i, (t, x) in enumerate([
            ("Naming", "Short, sayable, and still free to register."), ("Identity", "A mark, a voice, and rules that fit on one page."), ("Packaging", "Boxes, tins and labels that survive a wet lorry."),
            ("Books", "Covers, series and the quiet pages inside."), ("Launch", "The site, the film, the first hundred posters.")], 1)], align="wide", layout=FLOW, class_name="na-rows"),
        layout={"type": "constrained", "contentSize": "1720px"},
    )
    p.sec("me", "About")
    me = section(
        columns(
            column(p.pic("picture", "desk", "A still life of a coffee tin, a yellow clock, two books and a red mug", aspect="9/11", radius="24px", cls="pm-zoom"), width="44%"),
            column(heading(p.t("heading", "One person, both hands"), font_size="xx-large"),
                   paragraph(p.t("text", "I work alone, on purpose. You talk to the person who draws, and the person who draws goes to the factory. It is slower for a week and faster for a year.", max=300), font_size="large"),
                   text_link("about", p.t("link", "More about me", max=40)), width="56%", vcenter=True, class_name="na-pad"),
            vcenter=True, gap=sp("70")), bg="surface",
    )
    p.sec("words", "Client quote")
    words = section(
        group(paragraph(p.t("quote", "“Noor asked us what we would keep if the building was on fire. That became the logo.”", max=180, label="Quote"), font_size="xx-large", style={"typography": {"fontFamily": "var:preset|font-family|heading", "lineHeight": "1.05"}}),
              paragraph(p.t("name", "Erik Strand, Halden Roasters", label="Name"), text="muted"), align="wide", layout=FLOW, class_name="na-quote pm-reveal"))
    pages["home"] = [hero, stack, services, me, words, hello(p)]

    # ----------------------------------------------------------------- work
    p = Page(s, "work")
    p.sec("intro", "Introduction")
    intro = section(group(heading(p.t("heading", "Work"), 1, font_size="huge"), paragraph(p.t("lead", "I show few projects, and only the ones I would do again.", max=160), font_size="large", text="muted"), align="wide", layout=FLOW, class_name="na-top"), pad="60")
    p.sec("list", "Projects")
    grid = section(
        paragraph(p.t("intro", "Newest first", max=60, label="Line above the projects"), text="muted", class_name="na-line"),
        group(*[group(plate(k, "na-tile pm-hit", height=62), layout=FLOW, class_name="na-slot") for k in proj], align="wide", layout=FLOW, class_name="na-grid"), pad="20", layout={"type": "constrained", "contentSize": "1720px"})
    p.sec("also", "Earlier work")
    also = section(
        heading(p.t("heading", "Earlier"), font_size="xx-large"),
        group(*[group(heading(p.t("item%d_name" % i, n), 3, font_size="large"), paragraph(p.t("item%d_text" % i, t), text="muted"), paragraph(p.t("item%d_year" % i, y, label="Item %d year" % i, max=12), text="muted"), layout=FLOW, class_name="na-old") for i, (n, t, y) in enumerate([
            ("Low Tide", "Tinned fish, packaging", "2022"), ("Museum of Small Things", "Signs and tickets", "2022"), ("Field Notes from Nowhere", "Magazine, four issues", "2021"), ("Bruk", "Hand tools, identity", "2020"), ("Hotel Meridian", "Keys, cards, matchboxes", "2019")], 1)],
              align="wide", layout=FLOW, class_name="na-rows"), layout={"type": "constrained", "contentSize": "1720px"})
    pages["work"] = [intro, grid, also, hello(p, "Yours could be next.")]

    # --------------------------------------------------------- case studies
    for idx, (key, name, kind, year, ink, alt, lead, before, after, facts, line, nums, alts) in enumerate(PROJECTS):
        p = Page(s, key)
        # Uses only shared slots, so a small line of its own names the section.
        p.sec("top", "Opening picture")
        opening = plate(key, "na-open", 1, linked=False, height=100, extra=[paragraph(p.t("role", facts[1][1], label="Third fact", max=60), font_size="large", style=proj[key]["ink"])])
        p.sec("story", "The story")
        story = section(
            columns(
                column(heading(p.t("heading", lead, max=120), font_size="xx-large"), width="58%"),
                column(*[group(paragraph(p.t("fact%d_label" % i, l, label="Fact %d label" % i, max=30), text="muted"), paragraph(p.t("fact%d_value" % i, v, label="Fact %d" % i, max=60)), layout=FLOW, class_name="na-fact") for i, (l, v) in enumerate(facts, 1)], width="42%", class_name="na-low"),
                gap=sp("70")),
            columns(column(width="42%"), column(paragraph(p.t("before", before, label="The problem", max=480), font_size="large"), paragraph(p.t("after", after, label="What I did", max=480), font_size="large"), width="58%"), gap=sp("70"), class_name="na-text"),
        )
        p.sec("pictures", "Two pictures")
        pics = section(columns(
            column(p.pic("left", key + "2", alts[0], "Left picture", aspect="9/11", radius="24px", cls="pm-zoom")),
            column(p.pic("right", key + "3", alts[1], "Right picture", aspect="9/11", radius="24px", cls="pm-zoom"), class_name="na-shift"), gap=sp("40")), pad="50")
        p.sec("line", "Large line")
        big = section(group(paragraph(p.t("text", line, max=100), font_size="huge", style={"typography": {"fontFamily": "var:preset|font-family|heading", "lineHeight": "0.98"}}, class_name="na-big"),
                            columns(*[column(paragraph(p.t("num%d" % i, n, label="Number %d" % i, max=12), font_size="xx-large", class_name="na-num"), paragraph(p.t("num%d_text" % i, t, label="Number %d text" % i), text="muted"), class_name="na-rule") for i, (n, t) in enumerate(nums, 1)], align=None, gap=sp("50")),
                            align="wide", layout=FLOW, class_name="na-lines"))
        p.sec("next", "Next project")
        nxt = PROJECTS[(idx + 1) % len(PROJECTS)][0]
        after_ = section(paragraph(p.t("label", "Next project", max=40, label="Line above"), text="muted", class_name="na-line"),
                         group(plate(nxt, "na-next pm-hit", height=70), align="wide", layout=FLOW), pad="50", layout={"type": "constrained", "contentSize": "1720px"})
        pages[key] = [opening, story, pics, big, after_]

    # ---------------------------------------------------------------- about
    p = Page(s, "about")
    p.sec("intro", "Introduction")
    intro = section(group(heading(p.t("heading", "Hello, I am Noor.", max=50), 1, font_size="huge"), align="wide", layout=FLOW, class_name="na-top"), pad="60")
    p.sec("story", "My story")
    story = section(columns(
        column(p.pic("picture", "desk", "A still life of a coffee tin, a yellow clock, two books and a red mug", aspect="9/11", radius="24px", cls="pm-zoom"), width="44%", class_name="pm-stick"),
        column(*[paragraph(p.t("p%d" % i, t, label="Paragraph %d" % i, max=480), font_size="large") for i, t in enumerate([
            "I grew up above a print shop. My first toy was a drawer of wooden letters, and I still think an R is something you can drop on your foot.",
            "I studied graphic design, then spent six years in a large agency, making things that lived on screens for about a week. I missed the smell of ink. In 2018 I left and rented a room in the old print works.",
            "Now I design for makers: roasters, publishers, clockmakers, people with a van. I like small budgets, clear deadlines and clients who know their product better than their market.",
            "When I am not working I repair radios. They rarely work afterwards."], 1)],
            text_link("contact", p.t("link", "Work with me", max=40)), width="56%", class_name="na-pad"),
        gap=sp("70")), pad="50")
    p.sec("how", "How I work")
    how = section(heading(p.t("heading", "How it goes"), font_size="xx-large"),
        columns(*[column(paragraph(p.t("step%d_time" % i, w, label="Step %d time" % i, max=30), text="muted"), heading(p.t("step%d_title" % i, t, label="Step %d title" % i), 3, font_size="x-large"), paragraph(p.t("step%d_text" % i, x, label="Step %d text" % i), text="muted"), class_name="na-rule") for i, (w, t, x) in enumerate([
            ("Week 1", "I visit", "I watch how it is made, and ask the questions a child would ask."), ("Weeks 2 to 4", "I draw", "You see one idea, finished. If it is wrong, we start again. It is rarely wrong twice."),
            ("Weeks 5 to 8", "We make it", "Samples, tests, mistakes, samples. I am at the printer when it runs.")], 1)], gap=sp("50"), class_name="pm-stagger"),
        bg="surface", layout={"type": "constrained", "contentSize": "1720px"})
    p.sec("list", "Clients and prizes")
    lists = section(columns(*[column(heading(p.t(k + "_heading", h, label=h + " heading"), font_size="x-large"), paragraph(p.r(k + "_text", t, label=h + " list", max=400, hint="One line per item."), font_size="large", text="muted", class_name="na-lines-list")) for k, h, t in [
        ("clients", "Clients", "Halden Roasters<br>Tempo<br>Murmur Audio<br>Ostrova Press<br>Museum of Small Things<br>Low Tide"),
        ("prizes", "Prizes", "Best packaging, Northern Design Week, 2025<br>Book series of the year, 2024<br>Honourable mention, Type Days, 2023"),
        ("talks", "Talks", "“Read it from the door”, Print Club, 2025<br>“No, you do not need an app”, Makers Fair, 2024")]], gap=sp("60")))
    pages["about"] = [intro, story, how, lists, hello(p, "I answer every letter.")]

    # -------------------------------------------------------------- contact
    p = Page(s, "contact")
    p.sec("intro", "Introduction")
    intro = section(group(heading(p.t("heading", "Tell me what you make.", max=50), 1, font_size="huge"), align="wide", layout=FLOW, class_name="na-top"), pad="60")
    p.sec("form", "Contact form")
    form = section(columns(
        column(paragraph(p.t("lead", "A few lines are enough: what it is, who buys it, and when it has to be ready. I reply within two days, also when the answer is no.", max=260), font_size="large"),
               *[group(paragraph(p.t(k + "_label", l, label=l + " label", max=30), text="muted"), paragraph(v, font_size="large"), layout=FLOW, class_name="na-fact") for k, l, v in [("email", "Email", biz["email"]), ("phone", "Phone", biz["phone"]), ("address", "Studio", biz["address"]), ("hours", "Hours", biz["hours"])]], width="44%"),
        column(group(p.form("Send it", "Thank you. I will write back within two days."), bg="surface", radius=CARD % "24px", padding=box("50"), layout=FLOW), width="56%"), gap=sp("70")), pad="40")
    p.sec("before", "Before you write")
    before = section(columns(column(heading(p.t("heading", "Before you write"), font_size="xx-large"), width="44%", class_name="pm-stick"),
        column(p.faq([("What does it cost?", "Packaging starts at <strong>$6,000</strong>, an identity at <strong>$9,000</strong>. You get one fixed price before we start."),
                      ("How long does it take?", "Six to ten weeks. A factory may add a few more, and I will tell you which."),
                      ("Do you work with new companies?", "Yes, if the product already exists. I design things, not plans for things."),
                      ("Will you do a free sketch first?", "No. But I will happily tell you what I would change, and you may keep that.")]), width="56%"), gap=sp("70")), pad="70")
    pages["contact"] = [intro, form, before]

    return built(pages, [("home", "Home"), ("work", "Work")] + [(x[0], x[1]) for x in PROJECTS] + [("about", "About"), ("contact", "Contact")], head, foot)

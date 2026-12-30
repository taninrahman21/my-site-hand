"""Academy starter site: "Half Past", evening courses for adults.

Butter yellow and cobalt, big round letters. On the home page a notebook
teaches one small lesson (drawing a pear) while you scroll. A course's name,
price, start date and picture are shared slots. Joining is by message: there is
no payment to set up, and any payment link can go on the buttons.
"""

from blocks import (Site, button, buttons, column, columns, group, heading, image, paragraph, section, site_title)
from common import check_palette
from kit import link
from premium import CARD, FLOW, Page, a, basics, box, built, extra, face, header, menu, pair, sp, styles, text_link

MANIFEST = {
    "slug": "academy",
    "name": "Academy and courses",
    "category": "education",
    "description": "A cheerful site for courses, a school or a workshop. A notebook draws a whole lesson as you scroll. A page for each course with its weekly plan and price, teachers, prices and a form to join.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "butter", "name": "Butter and cobalt", "colors": {
        "base": "#fffbec", "surface": "#fff1c2", "accent": "#ffd74d", "contrast": "#141c4d",
        "muted": "#4e5478", "primary": "#1b3fd6", "on-primary": "#ffffff"}},
    {"id": "mint", "name": "Mint and forest", "colors": {
        "base": "#f8fdf9", "surface": "#e2f5ea", "accent": "#a8e0c3", "contrast": "#0f2b22",
        "muted": "#476057", "primary": "#0f6b4b", "on-primary": "#ffffff"}},
    {"id": "bubblegum", "name": "Bubblegum", "colors": {
        "base": "#fff9fa", "surface": "#ffe6eb", "accent": "#ffbccb", "contrast": "#3a1026",
        "muted": "#714d5f", "primary": "#b51f52", "on-primary": "#ffffff"}},
    {"id": "chalkboard", "name": "Chalkboard", "colors": {
        "base": "#14241f", "surface": "#1d332c", "accent": "#2f5145", "contrast": "#f6f3e4",
        "muted": "#b0c2b8", "primary": "#ffd74d", "on-primary": "#14241f"}},
    {"id": "orange", "name": "Orange peel", "colors": {
        "base": "#fffaf4", "surface": "#ffecd8", "accent": "#ffc794", "contrast": "#33190a",
        "muted": "#6e5546", "primary": "#b84309", "on-primary": "#ffffff"}},
    {"id": "paper", "name": "Plain paper", "colors": {
        "base": "#ffffff", "surface": "#f4f5f8", "accent": "#dfe3ee", "contrast": "#12162a",
        "muted": "#54596f", "primary": "#2443c4", "on-primary": "#ffffff"}},
]]

FIGTREE = extra(face("Figtree", "figtree", "400 700"), "Shantell Sans", "shantell", "500")
FONT_PAIRS = [
    pair("recess", "Recess", face("Gabarito", "gabarito", "400 800"), FIGTREE, "750"),
    pair("handmade", "Handmade", face("Shantell Sans", "shantell", "500"), FIGTREE, "500"),
    pair("calm", "Calm", FIGTREE, FIGTREE, "700"),
    pair("storybook", "Storybook", "old-style", FIGTREE, "600"),
]

STYLES = styles("academy", {"large": ("1.2rem", "1.4rem"), "x-large": ("1.6rem", "2.1rem"),
                            "xx-large": ("2.4rem", "4.5rem"), "huge": ("3.4rem", "9.5rem")},
                wide="1480px", line="1", spacing="-0.03em", button_radius="999px", button_pad=("1.05rem", "1.9rem"), weight="700")

NAVIGATION = [
    {"label": "Courses", "page": "courses"},
    {"label": "How it works", "page": "how-it-works"},
    {"label": "Teachers", "page": "teachers"},
    {"label": "Prices", "page": "prices"},
]

# key, page, name, when, price, line, alt, lead, by the end, weeks, teacher
COURSES = [
    ("draw", "drawing", "Drawing from zero", "Mondays, starts 11 January", "$190", "For people who say they cannot draw.",
     "A blue cup full of coloured pencils on a yellow background", "You can draw. Someone told you once that you could not, and you believed them. Eight Mondays will sort that out.",
     ["Draw what is in front of you, not what you think is there", "Make things look round", "Fill a sketchbook without tearing out a page", "Draw a friend who still recognises themselves"],
     [("A pear", "Two circles and some courage."), ("Your own hand", "It is always with you and it never complains."), ("A chair", "Perspective, without the word."), ("A dark corner", "Light, shade and a soft pencil."), ("A street", "Outside, in coats."), ("A face", "Sixty seconds each, no mercy."), ("Colour", "Three crayons are enough."), ("The wall", "We hang everything up and bring snacks.")],
     ("Mina Holt", "Illustrator. Draws on receipts.")),
    ("photo", "photography", "Photos, not snaps", "Tuesdays, starts 12 January", "$210", "Any camera. The one in your pocket is fine.",
     "A blue and white camera on a pink background", "You have eleven thousand photos and you like six. We will teach you to take fewer and like more.",
     ["See light before you see things", "Know what those three numbers do", "Take a portrait nobody deletes", "Choose the one good photo out of forty"],
     [("Light", "One window, one apple."), ("Closer", "Then closer again."), ("The numbers", "Speed, opening, grain. One evening and done."), ("People", "How to ask, and how to wait."), ("Night", "Bring gloves."), ("A story", "Five photos, no words."), ("Editing", "Mostly deleting."), ("The show", "One photo each, printed large.")],
     ("Tomas Reyes", "Photographer. Owns one lens.")),
    ("clay", "clay", "First clay", "Wednesdays, starts 13 January", "$280", "Mud, patience, and a bowl you will never sell.",
     "An orange pot, a white vase and a small blue bowl on a green background", "The first one will collapse. So will the second. The third one holds soup, and you will show it to strangers.",
     ["Make a bowl, a cup and something odd", "Work on the wheel without swearing much", "Mix a glaze and guess what it will do", "Let go of a pot you loved"],
     [("Pinch", "One lump, two thumbs."), ("Coil", "Snakes, but useful."), ("Slab", "Flat things that stand up."), ("The wheel", "It wins today."), ("The wheel again", "You win a little."), ("Trimming", "Feet for your pots."), ("Glaze", "Chemistry in a bucket."), ("Opening the kiln", "Like a birthday, but hot.")],
     ("Ada Okoro", "Potter. Has very strong thumbs.")),
    ("write", "short-stories", "Very short stories", "Thursdays, starts 14 January", "$170", "One page a week. You can write one page.",
     "A stack of yellow, white and red books with a yellow pen on top, on a blue background", "Nobody finishes a novel on Thursday evenings. A page, though, is two cups of tea.",
     ["Start in the middle", "Cut the first paragraph, every time", "Write people who sound like people", "Finish eight stories, two of them good"],
     [("An object", "Something in your pocket, and who lost it."), ("Two people", "One of them is lying."), ("A place", "With weather."), ("No adjectives", "It hurts, then it helps."), ("Funny", "The hardest week."), ("Someone wants something", "That is all a story is."), ("Endings", "Stop earlier."), ("Reading night", "Out loud, with lamps.")],
     ("Jun Park", "Writer. Deletes for a living.")),
    ("code", "first-code", "First lines of code", "Mondays, starts 11 January", "$240", "Make a small, useless, wonderful website.",
     "A dark blue keyboard with white, yellow, red and blue keys on an orange background", "No maths, no hoodie. By week eight you have a page on the internet that does something silly, and you know why it works.",
     ["Read code without fear", "Build a page from an empty file", "Make buttons that do things", "Search for an answer like a professional"],
     [("Hello", "Your name, on a page, on the internet."), ("Boxes", "Everything is boxes."), ("Colour and type", "The fun evening."), ("Phones", "Make it fit."), ("A button", "It does something!"), ("Remembering", "The page knows you came back."), ("Broken", "We break it on purpose and fix it."), ("Show and tell", "Useless websites only.")],
     ("Lio Marsh", "Developer. Types with four fingers.")),
    ("bread", "bread", "Slow bread", "Saturdays, starts 16 January", "$260", "Flour, water, salt and a free Saturday.",
     "A round-ended loaf on a blue plate with a rolling pin on a white background", "Bread is mostly waiting. We fill the waiting with butter, coffee and talking about bread.",
     ["Keep a starter alive for longer than a houseplant", "Know when dough is ready by touching it", "Bake a loaf that sings when it cools", "Eat the mistakes"],
     [("Four things", "Flour, water, salt, time."), ("The starter", "Give it a name."), ("Folding", "Not kneading. Folding."), ("Shape", "Tight on the outside, calm on the inside."), ("Heat", "A pot, a lid, a very hot oven."), ("Rye", "Dark, sour, excellent."), ("Buns", "Because it is nearly over."), ("The long breakfast", "Bring everyone.")],
     ("Greta Lind", "Baker. Asleep by nine.")),
]


def build(s: Site):
    pages = {}
    biz = basics(s, "Half Past", "Evening courses for curious people", "(555) 018-7730", "hello@halfpast.example", "Second floor, 30 Bell Street, Eastport",
                 "Classes start at half past seven<br>The kettle is on from seven", "Times")
    course = {}
    for i, (key, page, name, when, price, line, alt, *_r) in enumerate(COURSES, 1):
        s.group("site/course-%s" % key, "site", "Course %d: %s" % (i, name))
        q = "course." + key
        course[key] = {"page": page,
                       "name": s.text(q + ".name", name, max=50, label="Name", hint="Changes everywhere this course appears."), "when": s.text(q + ".when", when, max=60, label="Day and start"),
                       "price": s.text(q + ".price", price, max=24, label="Price"), "line": s.text(q + ".line", line, max=90, label="Short line"),
                       "img": s.image("image:course." + key, "assets/%s.webp" % key, label="Picture"), "alt": s.text(q + ".alt", alt, max=160, label="Picture description", hint="Describe the picture for people who cannot see it.")}

    def tile(key):
        d = course[key]
        return column(image(d["img"], d["alt"], aspect="1/1", radius="32px"),
                      group(heading(a(d["page"], d["name"]), 3, font_size="x-large"), paragraph(d["price"], font_size="large", class_name="hp-pill"), layout=FLOW, class_name="hp-row"),
                      paragraph(d["line"]), paragraph(d["when"], text="muted"), class_name="hp-tile pm-hit")

    def tiles(*rows):
        return [columns(*[tile(k) for k in r], gap=sp("40"), class_name="hp-tiles pm-stagger") for r in rows]

    def top(p, title, lead):
        p.sec("intro", "Introduction")
        return section(group(heading(p.t("heading", title), 1, font_size="huge"), paragraph(p.t("lead", lead, max=240), font_size="large"), align="wide", layout=FLOW, class_name="hp-top"), bg="accent", pad="70", class_name="hp-band")

    def cta(p, title, text, label="Save me a chair"):
        p.sec("cta", "Call to action")
        return section(group(heading(p.t("heading", title), font_size="huge", text="on-primary", align="center"), paragraph(p.t("text", text), font_size="large", align="center"),
                             buttons(button(p.t("button", label, max=32), link("join"), bg="accent", text="contrast"), justify="center"), align="wide", layout={"type": "constrained", "contentSize": "1100px"}, class_name="hp-cta"), bg="primary", text="on-primary", pad="80")

    # ---------------------------------------------------------------- frame
    head = header(s, "Join a class", "join", size="x-large", weight="800", cls="hp-head")
    s.group("site/footer", "site", "Footer")
    foot = group(
        columns(
            column(site_title(font_size="xx-large", weight="800"), paragraph(s.text("footer.about", "Small evening classes for grown-ups. No exams, no grades, some biscuits.", label="About text")), width="38%"),
            column(heading(s.text("footer.courses_heading", "Courses", max=40, label="Courses heading"), 3, font_size="large", text="base"), paragraph("<br>".join(a(d["page"], d["name"]) for d in course.values()), class_name="pm-menu")),
            column(heading(s.text("footer.more_heading", "The school", max=40, label="Links heading"), 3, font_size="large", text="base"),
                   paragraph("<br>".join(a(k, s.text("footer.link_" + k.replace("-", "_"), t, max=40, label="Link: " + t)) for k, t in [("how-it-works", "How it works"), ("teachers", "Teachers"), ("prices", "Prices"), ("join", "Join a class")]), class_name="pm-menu")),
            column(heading(s.text("footer.contact_heading", "Find us", max=40, label="Contact heading"), 3, font_size="large", text="base"), paragraph(biz["address"] + "<br>" + biz["phone"] + "<br>" + biz["email"]), paragraph(biz["hours"]), width="26%"),
            gap=sp("50"), class_name="pm-foot"),
        paragraph("© " + biz["name"] + ". " + s.text("footer.legal", "You are never too late. Class starts at half past.", max=120, label="Small print"), font_size="small", class_name="hp-legal"),
        align="full", bg="contrast", text="base", padding={"top": sp("80"), "bottom": sp("50")}, layout={"type": "constrained", "contentSize": "1480px"}, class_name="hp-foot")

    # ----------------------------------------------------------------- home
    p = Page(s, "home")
    p.sec("hero", "Opening")
    hero = group(
        group(heading(p.t("heading", "Your evening just got interesting", max=50, hint="Four to six short words look best."), 1, font_size="huge", align="center"),
              paragraph(p.t("subheading", "Small classes for grown-ups who always wanted to learn that one thing. Twelve chairs, eight weeks, half past seven.", max=180), font_size="large", align="center"),
              buttons(button(p.t("cta_primary", "See the courses", max=28), link("courses")), button(p.t("cta_secondary", "How it works", max=28), link("how-it-works"), outline=True), justify="center"), layout=FLOW, class_name="hp-hero-text"),
        p.pic("picture", "desk", "A blue alarm clock at half past seven between books, a camera, pencils, pots and a loaf of bread", "Opening picture", aspect="24/11", radius="0px", size="full", hint="A wide picture on one plain colour, at least 1900 pixels. Yellow blends into the page.", cls="hp-desk"),
        align="full", margin={"top": "0", "bottom": "0"}, bg="accent", layout=FLOW, class_name="hp-hero")
    p.sec("lesson", "The notebook lesson")
    notes = [("pear1", "Two light circles on a pencil line", "Draw two circles.", "One small, one large. Wobbly is good."), ("pear2", "The outline of a pear around the circles", "Walk around them.", "Slowly. Add a stem, and a leaf if you feel brave."),
             ("pear3", "The pear with pencil shading on the right", "Find the shadow.", "Where is the lamp? Shade the other side."), ("pear4", "The finished pear in yellow and orange crayon with a blue leaf", "Now some colour.", "The leaf is blue because you decided so.")]
    lesson = group(group(
        group(heading(p.t("heading", "First lesson, free: draw a pear", max=60), font_size="xx-large"), paragraph(p.t("text", "Keep scrolling. It takes four steps and no talent.", max=120), font_size="large"), layout=FLOW, class_name="hp-lesson-text"),
        group(*[group(p.pic("step%d" % i, img, alt, "Step %d picture" % i, aspect="1/1", radius="0px", hint="A drawing on a see-through background, the same size in every step."),
                      group(paragraph(p.t("step%d_title" % i, t, label="Step %d" % i, max=40), font_size="x-large", class_name="hp-hand"), paragraph(p.t("step%d_text" % i, x, label="Step %d text" % i, max=90), font_size="large", class_name="hp-hand"), layout=FLOW, class_name="hp-note"),
                      layout=FLOW, class_name="hp-step hp-p%d" % i) for i, (img, alt, t, x) in enumerate(notes, 1)], layout=FLOW, class_name="hp-page"),
        align="full", layout=FLOW, class_name="hp-pin"), align="full", bg="primary", text="on-primary", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="hp-lesson")
    p.sec("courses", "Courses")
    courses = section(group(heading(p.t("heading", "Six ways to spend an evening"), font_size="xx-large"), text_link("courses", p.t("link", "All courses", max=40)), align="wide", layout={"type": "flex", "flexWrap": "wrap", "justifyContent": "space-between", "verticalAlignment": "bottom"}, margin={"bottom": sp("60")}),
                      *tiles(("draw", "photo", "clay"), ("write", "code", "bread")))
    p.sec("why", "Why it works")
    why = section(columns(
        column(p.pic("picture", "clock", "A yellow alarm clock showing half past seven on a blue background", aspect="4/5", radius="40px", cls="pm-zoom"), width="42%"),
        column(heading(p.t("heading", "School, but only the good parts"), font_size="xx-large"), group(*[group(heading(p.t("item%d_title" % i, t, label="Point %d title" % i), 3, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Point %d text" % i)), layout=FLOW, class_name="hp-item") for i, (t, x) in enumerate([
            ("Twelve chairs", "The teacher knows your name by the second evening."), ("No grades", "Nobody has ever failed. One person fell asleep, and we let them."), ("Everything is here", "Pencils, clay, flour, cameras to borrow. Bring yourself."), ("Miss one, keep going", "Sick, late, in love? Come to the same class next term for free.")], 1)], layout=FLOW, class_name="hp-list"), width="58%", vcenter=True), vcenter=True, gap=sp("70")), bg="surface")
    p.sec("voices", "What people say")
    voices = section(heading(p.t("heading", "What they wrote on the wall"), font_size="xx-large", align="center"), columns(*[column(group(paragraph(p.t("item%d_text" % i, x, label="Note %d" % i, max=180), font_size="x-large", class_name="hp-hand"), paragraph(p.t("item%d_name" % i, n, label="Note %d name" % i, max=60)), bg=bg, padding=box("50"), min_height="100%", layout=FLOW, class_name="hp-sticky")) for i, (x, n, bg) in enumerate([
        ("I am 61 and I drew my husband. He looks surprised.", "Ruth, Drawing from zero", "accent"), ("My website shows a duck. If you click it, there are more ducks.", "Imran, First lines of code", "surface"), ("The bowl leaks. I have never loved anything more.", "Sofie, First clay", "accent")], 1)], gap=sp("50"), class_name="hp-notes"))
    pages["home"] = [hero, lesson, courses, why, voices, cta(p, "Twelve chairs. One is yours.", "The next term starts in January. Classes fill up around the time people make resolutions.")]

    # -------------------------------------------------------------- courses
    p = Page(s, "courses")
    intro = top(p, "Pick an evening", "Eight weeks each, starting in January. No experience needed. None, really.")
    p.sec("list", "All courses")
    pages["courses"] = [intro, section(*tiles(("draw", "photo", "clay"), ("write", "code", "bread")), paragraph(p.t("note", "Every course has twelve chairs. If it is full, we write you down and call when one is free.", max=140, label="Note"), text="muted")),
                        cta(p, "Cannot choose?", "Tell us what you wanted to be when you were nine. We will take it from there.", "Help me choose")]

    for idx, (key, page, name, when, price, line, alt, lead, ends, weeks, teacher) in enumerate(COURSES):
        d = course[key]
        p = Page(s, page)
        p.sec("course", "The course")
        main = section(columns(
            column(paragraph(d["when"], class_name="hp-pill"), heading(d["name"], 1, font_size="huge"), paragraph(p.t("lead", lead, label="Intro text", max=280), font_size="large"),
                   group(buttons(button(p.t("button", "Join this class", max=28), link("join"))), paragraph(d["price"], font_size="x-large", class_name="hp-price"), layout=FLOW, class_name="hp-buy"), width="54%", vcenter=True),
            column(image(d["img"], d["alt"], aspect="1/1", radius="40px"), width="46%", vcenter=True), vcenter=True, gap=sp("70")), bg="accent", pad="60", class_name="hp-band")
        p.sec("end", "By the end")
        end = section(columns(column(heading(p.t("heading", "By week eight you can"), font_size="xx-large"), width="42%"),
                              column(group(*[paragraph(p.t("item%d" % i, x, label="Point %d" % i, max=100), font_size="large", class_name="hp-tick") for i, x in enumerate(ends, 1)], layout=FLOW, class_name="hp-ticks"), width="58%"), gap=sp("70")), pad="80")
        p.sec("weeks", "Week by week")
        wk = section(heading(p.t("heading", "Eight evenings"), font_size="xx-large"), group(*[group(heading(p.t("week%d_title" % i, t, label="Week %d" % i, max=40), 3, font_size="x-large"), paragraph(p.t("week%d_text" % i, x, label="Week %d text" % i, max=120)), bg="base", radius=CARD % "24px", padding=box("40"), layout=FLOW, class_name="hp-week") for i, (t, x) in enumerate(weeks, 1)], align="wide", layout=FLOW, class_name="hp-weeks"),
                     bg="surface", layout={"type": "constrained", "contentSize": "1480px"})
        p.sec("teacher", "Teacher")
        tch = section(group(paragraph(p.t("label", "Your teacher", label="Small label", max=40), align="center"), heading(p.t("name", teacher[0], label="Teacher", max=40), 2, font_size="huge", align="center"), paragraph(p.t("about", teacher[1], label="About the teacher"), font_size="x-large", align="center", class_name="hp-hand"), text_link("teachers", p.t("link", "Meet all six", max=40)), align="wide", layout={"type": "constrained", "contentSize": "1000px"}, class_name="hp-teacher"), pad="80")
        p.sec("more", "Other courses")
        others = [COURSES[(idx + n) % 6][0] for n in (1, 2, 3)]
        more = section(heading(p.t("heading", "Free on another evening?"), font_size="xx-large"), *tiles(others), layout={"type": "constrained", "contentSize": "1480px"}, pad="70")
        pages[page] = [main, end, wk, tch, more]

    # --------------------------------------------------------- how it works
    p = Page(s, "how-it-works")
    intro = top(p, "What happens at half past", "You are nervous. Everyone is. Here is the whole evening, so nothing surprises you.")
    p.sec("evening", "One evening")
    ev = section(group(*[group(paragraph(p.t("step%d_time" % i, tm, label="Time %d" % i, max=12), font_size="huge", class_name="hp-time"), group(heading(p.t("step%d_title" % i, t, label="Step %d" % i), 2, font_size="xx-large"), paragraph(p.t("step%d_text" % i, x, label="Step %d text" % i), font_size="large", text="muted"), layout=FLOW), layout=FLOW, class_name="hp-evening") for i, (tm, t, x) in enumerate([
        ("7:00", "The kettle", "Come early if you like. There is tea, and someone who also came early."), ("7:30", "Ten minutes of showing", "The teacher does it first, slowly, and usually gets something wrong."), ("7:40", "Your turn", "An hour of making. Music, quiet talk, help when you raise an eyebrow."),
        ("8:45", "The table", "We put everything on one table and look at it. Kindly. This is where you learn the most."), ("9:15", "Home", "With something in your bag that did not exist this morning.")], 1)], align="wide", layout=FLOW, class_name="hp-evenings"))
    p.sec("questions", "Questions")
    qs = section(columns(column(heading(p.t("heading", "Before you ask"), font_size="xx-large"), width="38%", class_name="pm-stick"),
        column(p.faq([("What if I am really bad at it?", "Wonderful. You have the most to gain, and the best stories."), ("Do I need to buy anything?", "No. Everything you need for class is in the price."), ("How old are people?", "Our youngest is 19 and our oldest is 84. They sit next to each other."), ("Can I bring a friend?", "Yes, and you both get <strong>$20 off</strong>."), ("What if I miss a week?", "We send you the notes, and you can take that evening again next term for free."), ("Do I get a certificate?", "You get a drawing, a loaf or a website. We think that is better.")]), width="62%"), gap=sp("70")), bg="surface")
    pages["how-it-works"] = [intro, ev, qs, cta(p, "See you at half past", "Come and sit in on a class for free. If you hate it, there is still tea.", "Try one evening")]

    # ------------------------------------------------------------- teachers
    p = Page(s, "teachers")
    intro = top(p, "Six people who love one thing", "None of them planned to teach. That is why they are good at it.")
    p.sec("list", "Teachers")
    lst = section(*[group(heading(p.t("name%d" % i, c[10][0], label="Teacher %d" % i, max=40), 2, font_size="xx-large"), group(paragraph(p.t("role%d" % i, r, label="Teacher %d subject" % i, max=60), font_size="large"), paragraph(p.t("about%d" % i, x, label="Teacher %d text" % i, max=300), text="muted"), layout=FLOW), image(course[c[0]]["img"], course[c[0]]["alt"], aspect="1/1", radius="24px"), align="wide", layout=FLOW, class_name="hp-person") for i, (c, r, x) in enumerate(zip(COURSES, [
        "Drawing from zero", "Photos, not snaps", "First clay", "Very short stories", "First lines of code", "Slow bread"], [
        "Mina drew for newspapers for fourteen years, mostly politicians. She prefers pears. She believes a rubber is a kind of cheating, but she will lend you hers.", "Tomas once waited nine hours for a fox. He got the photo, and a cold. He will teach you to wait about nine minutes.", "Ada started at fifty, in a class just like this one. She still has her first bowl. It is an ashtray now, and she does not smoke.",
        "Jun has published two books and thrown away eleven. In class Jun reads your page out loud, and it always sounds better than you feared.", "Lio learned to code to make a website for a cat. The cat is famous now. Lio is not, and prefers it that way.", "Greta gets up at three on work days, so Saturday at nine feels like the afternoon. She can tell from the crust what mood you were in."]), 1)], layout={"type": "constrained", "contentSize": "1480px"})
    pages["teachers"] = [intro, lst, cta(p, "Come and meet them", "The first evening is free, and the teachers are more nervous than you.", "Try one evening")]

    # --------------------------------------------------------------- prices
    p = Page(s, "prices")
    intro = top(p, "One price, everything in it", "Eight evenings, all materials, and more tea than is sensible.")
    p.sec("list", "Course prices")
    pr = section(group(*[group(heading(a(d["page"], d["name"]), 2, font_size="xx-large"), paragraph(d["when"], text="muted"), paragraph(d["price"], font_size="xx-large", class_name="hp-price"), layout=FLOW, class_name="hp-line pm-hit") for d in course.values()], align="wide", layout=FLOW, class_name="hp-lines"))
    p.sec("help", "Paying less")
    hl = section(columns(*[column(group(heading(p.t("item%d_title" % i, t, label="Card %d title" % i), 2, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Card %d text" % i)), bg="base", radius=CARD % "32px", padding=box("50"), min_height="100%", layout=FLOW, class_name="hp-card")) for i, (t, x) in enumerate([
        ("With a friend", "Sign up together and you both pay $20 less. You also have someone to blame."), ("In three parts", "Pay in January, February and March. It costs nothing extra."), ("The empty chair", "In every class one chair costs whatever you can pay. Write to us. We do not ask why.")], 1)], gap=sp("40"), class_name="pm-stagger"), bg="surface")
    p.sec("questions", "Questions")
    qp = section(columns(column(heading(p.t("heading", "Money questions"), font_size="xx-large"), width="38%", class_name="pm-stick"), column(p.faq([("What if I stop halfway?", "Tell us before week three and you get the rest back."), ("Can my work pay for it?", "Often, yes. We write you a proper bill that looks very serious."), ("Is there a gift card?", "Yes, drawn by the Monday class. No two are the same.")]), width="62%"), gap=sp("70")))
    pages["prices"] = [intro, pr, hl, qp, cta(p, "Cheaper than a sofa you do not need", "And you will sit on it more often.")]

    # ----------------------------------------------------------------- join
    p = Page(s, "join")
    p.sec("form", "Join form")
    jn = section(columns(
        column(heading(p.t("heading", "Save me a chair"), 1, font_size="huge"), paragraph(p.t("lead", "Tell us your name and the course. Ask anything you like. We write back the next day with a yes, a map, and what to wear.", max=280), font_size="large"),
               group(*[group(paragraph(p.t(k + "_label", l, label=l + " label", max=30)), paragraph(v), layout=FLOW, class_name="hp-fact") for k, l, v in [("phone", "Call", biz["phone"]), ("email", "Write", biz["email"]), ("address", "Come", biz["address"]), ("hours", "When", biz["hours"])]], layout=FLOW, class_name="hp-facts"), width="52%"),
        column(group(p.form("Save my chair", "Hooray. Look for our letter tomorrow, and sharpen something."), bg="base", radius=CARD % "32px", padding=box("60"), layout=FLOW, class_name="hp-form"), width="48%"), gap=sp("70")), bg="accent", pad="70", class_name="hp-band")
    p.sec("next", "What happens next")
    nx = section(columns(*[column(paragraph(p.t("item%d_num" % i, str(i), label="Number %d" % i, max=6), font_size="xx-large", class_name="hp-num"), heading(p.t("item%d_title" % i, t, label="Step %d" % i), 2, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Step %d text" % i), text="muted")) for i, (t, x) in enumerate([("We write back", "By the next day, from a person, with a map."), ("You pay when you are sure", "After the first evening, not before."), ("You sit down", "At half past seven. Any chair. They are all good.")], 1)], gap=sp("50"), class_name="pm-stagger"))
    pages["join"] = [jn, nx]

    return built(pages, [("home", "Home"), ("courses", "Courses")] + [(c[1], c[2]) for c in COURSES] + [("how-it-works", "How it works"), ("teachers", "Teachers"), ("prices", "Prices"), ("join", "Join")], head, foot)

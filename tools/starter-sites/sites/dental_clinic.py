"""Clinic starter site: "Linden Street", a dentist for people who do not like dentists.

Peach and deep green, a soft serif, and teeth with faces. The opening picture
ends in a smile, and one line walks you through a first visit while you scroll.
Every treatment is a set of shared slots. Booking is by message or phone; a
link to any booking service can go on the buttons.
"""

from blocks import (Site, button, buttons, column, columns, group, heading, image, paragraph, section, site_title)
from common import check_palette
from kit import link
from premium import CARD, FLOW, Page, a, basics, box, built, face, header, pair, sp, styles, text_link

MANIFEST = {
    "slug": "dental-clinic",
    "name": "Clinic and dentist",
    "category": "health",
    "description": "A warm site for a dentist or a small clinic. A line walks visitors through their first visit as they scroll. A page for each treatment with honest answers, the team, prices and a form to ask for a time.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "peach", "name": "Peach and leaf", "colors": {
        "base": "#fffaf5", "surface": "#fdeadd", "accent": "#f9cdb4", "contrast": "#14332a",
        "muted": "#4f665d", "primary": "#1d5240", "on-primary": "#ffffff"}},
    {"id": "mint", "name": "Fresh mint", "colors": {
        "base": "#f8fdfb", "surface": "#e3f4ec", "accent": "#b9dccb", "contrast": "#102e2b",
        "muted": "#476460", "primary": "#0c5f5c", "on-primary": "#ffffff"}},
    {"id": "sky", "name": "Clear sky", "colors": {
        "base": "#fafcff", "surface": "#e6f0fc", "accent": "#bcd6f5", "contrast": "#11264a",
        "muted": "#4d5f7d", "primary": "#1b4d9b", "on-primary": "#ffffff"}},
    {"id": "lilac", "name": "Lilac", "colors": {
        "base": "#fdfbff", "surface": "#f0e9fa", "accent": "#d9c8f0", "contrast": "#2a1a45",
        "muted": "#655879", "primary": "#5b3596", "on-primary": "#ffffff"}},
    {"id": "clay", "name": "Clay", "colors": {
        "base": "#fffaf7", "surface": "#f8e8df", "accent": "#eec3ae", "contrast": "#3b1d14",
        "muted": "#735547", "primary": "#94391f", "on-primary": "#ffffff"}},
    {"id": "evening", "name": "Evening", "colors": {
        "base": "#10241e", "surface": "#18332b", "accent": "#285043", "contrast": "#fbf1e8",
        "muted": "#b3c6bd", "primary": "#f9cdb4", "on-primary": "#10241e"}},
]]

ONEST = face("Onest", "onest", "400 700")
FONT_PAIRS = [
    pair("linden", "Linden", face("Young Serif", "young-serif", "400", "old-style"), ONEST, "400"),
    pair("clean", "Clean", ONEST, ONEST, "600"),
    pair("bookish", "Bookish", "old-style", ONEST, "500"),
    pair("plain", "Plain", "system", "system", "700"),
]

STYLES = styles("dental_clinic", {"large": ("1.15rem", "1.35rem"), "x-large": ("1.45rem", "1.95rem"),
                                  "xx-large": ("2.3rem", "4.4rem"), "huge": ("3.1rem", "8rem")},
                wide="1440px", line="1.04", spacing="-0.02em", button_radius="999px", button_pad=("1.1rem", "2rem"), weight="600")

NAVIGATION = [
    {"label": "Treatments", "page": "treatments"},
    {"label": "Your first visit", "page": "first-visit"},
    {"label": "The team", "page": "team"},
    {"label": "Prices", "page": "prices"},
]

# key, page, name, price, time, line, alt, lead, does it hurt, steps, questions
CARE = [
    ("check", "check-up", "Check-up", "$60", "30 minutes", "We look, we count, we tell you everything.", "A smiling white tooth looking into a dentist's mirror",
     "Twice a year we look around, take a picture if we need one, and tell you what we see in normal words.", "No. The mirror is a little cold.",
     [("We talk first", "Sitting up, coats on. Anything that bothers you goes on the list."), ("We look", "Ten minutes, a mirror and a good lamp. We say out loud what we find."), ("We draw it", "You leave with a small map of your mouth and what can wait.")],
     [("How often should I come?", "For most people twice a year. If your teeth are behaving, we will tell you to come less."), ("Do you always take X-rays?", "Only when we cannot see enough without one, and we tell you why first."), ("It has been years. Will you be cross?", "Never. We are just glad you came.")]),
    ("clean", "cleaning", "Cleaning", "$85", "45 minutes", "Like a car wash, but for your face.", "A smiling white tooth next to a green toothbrush",
     "We take off what your brush cannot reach. You will spend the rest of the day touching your teeth with your tongue.", "It tickles near the gums. Tell us and we slow down.",
     [("The rough bits", "A small tool hums the hard stuff away. You can listen to your own music."), ("The polish", "Paste, a soft spinning cup, and a flavour you choose. Mint is not required."), ("The lesson", "Two minutes on the one spot you always miss. Everyone has one.")],
     [("Will my teeth feel strange after?", "Smooth, and sometimes a little sensitive to cold for a day."), ("Can I eat afterwards?", "Straight away, unless we used fluoride. Then give it half an hour."), ("How often do I need it?", "Once or twice a year. We will tell you which.")]),
    ("fill", "fillings", "Fillings", "from $140", "40 to 60 minutes", "A small hole today beats a big one later.", "A white tooth with a shining gold filling on a green background",
     "Holes do not heal, but small ones are quick to mend. We match the colour, so only you and your dentist will ever know.", "The numbing pinches for a moment. After that you feel us working, not pain.",
     [("We make it numb", "First a gel, then the pinch, then we wait until it really works."), ("We mend it", "The bad part comes out, the new part goes in. Raise your hand and we stop."), ("You bite", "We polish until it feels like yours. You go home with a numb lip and a good story.")],
     [("Are they metal?", "No. We use tooth-coloured fillings unless you ask for gold. Some people do."), ("How long do they last?", "Often ten years or more. We check them each time you come."), ("Can I drive home?", "Yes. Just wait with hot coffee until your lip is back.")]),
    ("kids", "children", "Children", "$45", "20 to 30 minutes", "First visits are mostly about the chair.", "A big smiling tooth next to a small one wearing an orange crown",
     "The first visit is a ride in the chair and a look at the mirror. If the mouth stays shut, that is fine too. We are patient people.", "No. The worst part is leaving the toy box.",
     [("The chair", "It goes up. It goes down. This can take a while."), ("The counting", "We count teeth out loud. Bears may be counted too."), ("The crown", "Everyone leaves with a paper crown. Parents may ask for one.")],
     [("When should we start?", "Around the first birthday, or when the first tooth says hello."), ("Can I stay in the room?", "Of course. You can even have the chair, with them on your lap."), ("What if my child cries?", "Then we stop, and try a shorter visit another day. Nobody is in trouble.")]),
    ("white", "whitening", "Whitening", "$290", "One hour, then at home", "A few shades. Still your teeth.", "A cool white tooth in dark sunglasses on a coral background",
     "We make trays that fit only you, and you do the rest at home while watching something. No glowing in the dark, promise.", "Teeth can feel sensitive to cold for a few days. It passes.",
     [("The check", "We make sure your teeth are healthy enough. If not, we say no."), ("The trays", "A quick scan, no goo. They are ready in three days."), ("Two weeks", "One hour each evening at home. We look at the result together.")],
     [("How long does it last?", "A year or two. Coffee and red wine have opinions about this."), ("Does it work on fillings?", "No, only on teeth. We tell you before you start if it will show."), ("Is it safe?", "With a dentist checking first, for most people yes. We do not do it for anyone under 18 or while pregnant.")]),
    ("braces", "straight-teeth", "Straight teeth", "from $1,900", "6 to 18 months", "Clear trays, slow and steady.", "A row of white teeth with small green and orange braces on a wire",
     "Slightly crooked can be lovely, and we will say so. If yours bother you, we can move them a little at a time.", "Each new tray feels tight for a day or two. That is how you know it works.",
     [("The scan", "Five minutes with a tiny camera. You see your future teeth on a screen."), ("The plan", "How long, how much, and what happens if you do nothing. You take it home and think."), ("The trays", "A new one every two weeks. We see you every two months.")],
     [("Am I too old?", "Our oldest patient with trays is 71. She started because of a wedding. Hers."), ("Will people notice?", "Only if you tell them. You will tell them."), ("Can I pay monthly?", "Yes, spread over the whole treatment, at no extra cost.")]),
]


def build(s: Site):
    pages = {}
    biz = basics(s, "Linden Street", "A dentist for people who do not like dentists", "(555) 014-3322", "hello@lindenstreet.example", "9 Linden Street, Oakford",
                 "Monday to Thursday, 8 to 6<br>Friday, 8 to 2")
    care = {}
    for i, (key, page, name, price, time, line, alt, *_r) in enumerate(CARE, 1):
        s.group("site/care-%s" % key, "site", "Treatment %d: %s" % (i, name))
        q = "care." + key
        care[key] = {"page": page,
                     "name": s.text(q + ".name", name, max=40, label="Name", hint="Changes everywhere this treatment appears."),
                     "price": s.text(q + ".price", price, max=24, label="Price"), "time": s.text(q + ".time", time, max=40, label="How long"),
                     "line": s.text(q + ".line", line, max=90, label="Short line"),
                     "img": s.image("image:care." + key, "assets/%s.webp" % key, label="Picture"), "alt": s.text(q + ".alt", alt, max=160, label="Picture description", hint="Describe the picture for people who cannot see it.")}

    WIDE = {"type": "constrained", "contentSize": "1440px"}

    def tile(key):
        d = care[key]
        return column(image(d["img"], d["alt"], aspect="4/5", radius="999px"), heading(a(d["page"], d["name"]), 3, font_size="x-large", align="center"), paragraph(d["line"], text="muted", align="center"), class_name="ls-tile pm-hit")

    def tiles(*rows):
        return [columns(*[tile(k) for k in r], gap=sp("60"), class_name="ls-tiles") for r in rows]

    def top(p, title, lead):
        p.sec("intro", "Introduction")
        return section(group(heading(p.t("heading", title), 1, font_size="huge", align="center"), paragraph(p.t("lead", lead, max=240), font_size="large", align="center"), align="wide", layout={"type": "constrained", "contentSize": "1100px"}, class_name="ls-top"), bg="accent", pad="80", class_name="ls-band")

    def cta(p, title, text, label="Ask for a time"):
        p.sec("cta", "Call to action")
        return section(columns(
            column(heading(p.t("heading", title), font_size="huge", text="on-primary"), paragraph(p.t("text", text), font_size="large"),
                   buttons(button(p.t("button", label, max=32), link("book"), bg="accent", text="contrast")), paragraph(p.t("call", "Or call", label="Before the phone number", max=40) + " " + biz["phone"]), vcenter=True, width="60%"),
            column(p.pic("picture", "door", "A round-topped green door with a brass handle in a peach wall", aspect="4/5", radius="999px", cls="ls-arch"), vcenter=True, width="40%"), vcenter=True, gap=sp("80")), bg="primary", text="on-primary", pad="80", class_name="ls-cta")

    def faq(p, title, items, bg=None):
        p.sec("questions", "Questions")
        return section(columns(column(heading(p.t("heading", title), font_size="xx-large"), width="40%", class_name="pm-stick"), column(p.faq(items), width="60%"), gap=sp("70")), bg=bg)

    # ---------------------------------------------------------------- frame
    head = header(s, "Ask for a time", "book", size="x-large", weight="400", cls="ls-head")
    s.group("site/footer", "site", "Footer")
    foot = group(
        columns(
            column(site_title(font_size="xx-large", weight="400"), paragraph(s.text("footer.about", "Gentle dentists, plain words, and a waiting room with real chairs.", label="About text")), width="38%"),
            column(heading(s.text("footer.care_heading", "Treatments", max=40, label="Treatments heading"), 3, font_size="large"), paragraph("<br>".join(a(d["page"], d["name"]) for d in care.values()), class_name="pm-menu")),
            column(heading(s.text("footer.more_heading", "The clinic", max=40, label="Links heading"), 3, font_size="large"),
                   paragraph("<br>".join(a(k, s.text("footer.link_" + k.replace("-", "_"), t, max=40, label="Link: " + t)) for k, t in [("first-visit", "Your first visit"), ("team", "The team"), ("prices", "Prices"), ("book", "Ask for a time")]), class_name="pm-menu")),
            column(heading(s.text("footer.contact_heading", "Come by", max=40, label="Contact heading"), 3, font_size="large"), paragraph(biz["address"] + "<br>" + biz["phone"] + "<br>" + biz["email"]), paragraph(biz["hours"]), width="26%"),
            gap=sp("50"), class_name="pm-foot"),
        paragraph("© " + biz["name"] + ". " + s.text("footer.legal", "Floss the ones you want to keep.", max=120, label="Small print"), font_size="small", class_name="ls-legal"),
        align="full", bg="surface", padding={"top": sp("80"), "bottom": sp("50")}, layout=WIDE, class_name="ls-foot")

    # ----------------------------------------------------------------- home
    p = Page(s, "home")
    p.sec("hero", "Opening")
    hero = group(
        group(heading(p.t("heading", "Nobody loves the dentist", max=40, hint="Three to five words look best."), 1, font_size="huge"),
              group(paragraph(p.t("subheading", "Let us work on that. Gentle hands, plain words, and nobody will ask you a question while your mouth is full.", max=180), font_size="large"),
                    buttons(button(p.t("cta_primary", "Ask for a time", max=28), link("book")), button(p.t("cta_secondary", "Your first visit", max=28), link("first-visit"), outline=True)), layout=FLOW), layout=FLOW, class_name="ls-hero-text"),
        p.pic("picture", "smile", "A big smiling tooth between a plant, a dentist's mirror, a toothbrush, a cup and two small teeth, one in sunglasses", "Opening picture", aspect="20/9", radius="0px", size="full", hint="A wide picture on one plain colour, at least 1900 pixels. The bottom edge is cut into a smile.", cls="ls-smile"),
        align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="ls-hero")
    p.sec("care", "Treatments")
    crs = section(group(heading(p.t("heading", "Six things we do well"), font_size="xx-large", align="center"), paragraph(p.t("text", "And a few we send to someone better at them.", max=160), font_size="large", align="center"), align="wide", layout=FLOW, class_name="ls-title"),
                  *tiles(("check", "clean", "fill"), ("kids", "white", "braces")))
    p.sec("visit", "Your first visit")
    stops = [("door", "The green door", "You ring, someone says your name. There is a coat hook and no smell of dentist."), ("chat", "A chat, sitting up", "Ten minutes in a normal chair. Tell us what went wrong last time."), ("check", "The look", "A mirror, a lamp, and your hand on the stop button. We count out loud."),
             ("plan", "The plan", "What needs doing, what can wait, and what it costs. On paper, in words you know."), ("kids", "Done. Crown optional", "Most people say the same thing on the way out: was that it?")]
    alts = {"door": "A green door in a peach wall", "chat": "A green dentist's chair under a lamp", "check": "A smiling tooth and a dentist's mirror", "plan": "A small tooth standing next to a potted plant", "kids": "A little tooth wearing an orange crown"}
    files = {"plan": "plan", "kids": "crown"}
    visit = section(group(heading(p.t("heading", "Your first visit, step by step"), font_size="huge", text="on-primary", align="center"), paragraph(p.t("text", "Not knowing is the scary part. So here is all of it.", max=140), font_size="large", align="center"), align="wide", layout={"type": "constrained", "contentSize": "1000px"}, class_name="ls-title"),
                    group(*[group(p.pic("stop%d" % i, files.get(k, k), alts[k], "Stop %d picture" % i, aspect="1/1", radius="999px", hint="Shown in a circle.", cls="ls-dot"),
                                  group(heading(p.t("stop%d_title" % i, t, label="Stop %d" % i, max=50), 3, font_size="xx-large", text="on-primary"), paragraph(p.t("stop%d_text" % i, x, label="Stop %d text" % i, max=180), font_size="large"), layout=FLOW, class_name="ls-say"),
                                  layout=FLOW, class_name="ls-stop") for i, (k, t, x) in enumerate(stops, 1)], align="wide", layout=FLOW, class_name="ls-path"),
                    bg="primary", text="on-primary", layout=WIDE, class_name="ls-visit")
    p.sec("promises", "Promises")
    prom = section(columns(column(heading(p.t("heading", "Three promises, kept daily"), font_size="xx-large"), width="36%", class_name="pm-stick"),
                           column(group(*[group(heading(p.t("item%d_title" % i, t, label="Promise %d" % i), 3, font_size="xx-large"), paragraph(p.t("item%d_text" % i, x, label="Promise %d text" % i), font_size="large", text="muted"), layout=FLOW, class_name="ls-promise") for i, (t, x) in enumerate([
                               ("Raise a hand and we stop", "Every time, without a sigh. You are the one with the mouth open."), ("The price on paper is the price", "If something changes, we ask before we carry on."), ("No speeches about sugar", "You know. We know. Let us fix it and move on.")], 1)], layout=FLOW), width="64%"), gap=sp("70")))
    p.sec("voice", "What people say")
    voice = section(columns(column(p.pic("picture", "white", "A tooth in dark sunglasses on a coral background", aspect="4/5", radius="999px", cls="ls-arch"), width="38%", vcenter=True),
                            column(paragraph(p.t("quote", "I had not been for eleven years. I practised my excuses in the car. Nobody asked.", label="Quote", max=220), font_size="xx-large", class_name="ls-quote"), paragraph(p.t("name", "Marguerite, a patient since March", label="Name", max=60), font_size="large"), width="62%", vcenter=True), vcenter=True, gap=sp("80")), bg="surface")
    pages["home"] = [hero, crs, visit, prom, voice, cta(p, "The hard part is calling", "So write instead. Tell us how you feel about dentists. We have heard worse.")]

    # ----------------------------------------------------------- treatments
    p = Page(s, "treatments")
    intro = top(p, "What can we do for you?", "Six things, explained without a single Latin word.")
    p.sec("list", "All treatments")
    pages["treatments"] = [intro, section(*tiles(("check", "clean", "fill"), ("kids", "white", "braces"))),
                           faq(p, "Not sure which one?", [("I have a toothache right now", "Call us before ten and we see you the same day. Until then, cold on the outside helps and heat does not."), ("I only want a second opinion", "Bring your plan or your pictures. It costs the same as a check-up, and we are happy to agree with your dentist."), ("Do you do implants?", "No. We send you to someone who does them every day, and we look after you before and after.")], "surface"),
                           cta(p, "Tell us where it hurts", "Or that nothing does, and you would like to keep it that way.")]

    for idx, (key, page, name, price, time, line, alt, lead, hurt, steps, questions) in enumerate(CARE):
        d = care[key]
        p = Page(s, page)
        p.sec("care", "The treatment")
        main = section(columns(
            column(heading(d["name"], 1, font_size="huge"), paragraph(p.t("lead", lead, label="Intro text", max=280), font_size="large"),
                   group(*[group(paragraph(p.t(k + "_label", l, label=l + " label", max=30), text="muted"), paragraph(v, font_size="x-large", class_name="ls-serif"), layout=FLOW) for k, l, v in (("price", "Price", d["price"]), ("time", "How long", d["time"]))], layout=FLOW, class_name="ls-facts"),
                   buttons(button(p.t("button", "Ask for a time", max=28), link("book"))), width="58%", vcenter=True),
            column(image(d["img"], d["alt"], aspect="4/5", radius="999px", class_name="ls-arch"), width="42%", vcenter=True), vcenter=True, gap=sp("80")), bg="surface", pad="70", class_name="ls-soft")
        p.sec("hurt", "Does it hurt?")
        hu = section(group(paragraph(p.t("label", "Does it hurt?", label="Question", max=40), font_size="large", align="center"), heading(p.t("answer", hurt, label="Honest answer", max=120), font_size="xx-large", text="on-primary", align="center"), align="wide", layout={"type": "constrained", "contentSize": "1000px"}, class_name="ls-hurt"), bg="primary", text="on-primary", pad="80", class_name="ls-dip")
        p.sec("steps", "What happens")
        st = section(heading(p.t("heading", "What happens"), font_size="xx-large"), columns(*[column(paragraph(p.t("step%d_num" % i, str(i), label="Number %d" % i, max=6), font_size="xx-large", class_name="ls-num"), heading(p.t("step%d_title" % i, t, label="Step %d" % i, max=50), 3, font_size="x-large"), paragraph(p.t("step%d_text" % i, x, label="Step %d text" % i), text="muted")) for i, (t, x) in enumerate(steps, 1)], gap=sp("60"), class_name="pm-stagger"), layout=WIDE)
        qs = faq(p, "People also ask", questions, "surface")
        p.sec("more", "Other treatments")
        more = section(heading(p.t("heading", "While you are here"), font_size="xx-large", align="center"), *tiles([CARE[(idx + n) % 6][0] for n in (1, 2, 3)]))
        pages[page] = [main, hu, st, qs, more]

    # ---------------------------------------------------------- first visit
    p = Page(s, "first-visit")
    intro = top(p, "It is mostly talking", "Forty minutes, no surprises. If you only want to talk, that counts as a visit.")
    p.sec("room", "The room")
    room = group(p.pic("picture", "room", "A treatment room with a green dentist's chair, a lamp, a plant and small teeth with faces", "Wide picture", aspect="16/9", radius="0px", size="full", cls="pm-zoom ls-wide"), align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW)
    p.sec("times", "The visit in minutes")
    tm = section(heading(p.t("heading", "Forty minutes, minute by minute"), font_size="xx-large"), group(*[group(paragraph(p.t("item%d_time" % i, m, label="Minute %d" % i, max=12), font_size="xx-large", class_name="ls-serif"), heading(p.t("item%d_title" % i, t, label="Moment %d" % i), 3, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Moment %d text" % i), text="muted"), layout=FLOW, class_name="ls-row") for i, (m, t, x) in enumerate([
        ("0", "Hello", "One short form. You can fill it in at home if you prefer your own pen."), ("5", "The chat", "What brought you, what scares you, what you would like. No instruments in sight."), ("15", "The look", "We explain each thing before it goes near your mouth."), ("30", "The plan", "We sit up again and go through it together, with prices."), ("40", "Goodbye", "Nothing is booked unless you want it to be.")], 1)], align="wide", layout=FLOW, class_name="ls-rows"), layout=WIDE)
    p.sec("bring", "What to bring")
    br = section(columns(*[column(group(heading(p.t("item%d_title" % i, t, label="Card %d title" % i), 2, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Card %d text" % i)), bg="base", radius=CARD % "40px", padding=box("60"), min_height="100%", layout=FLOW, class_name="ls-card")) for i, (t, x) in enumerate([
        ("Bring", "Your insurance card, a list of medicines, and old X-rays if they are easy to find."), ("Do not bring", "Guilt about flossing. We have a drawer full of it already."), ("If you are nervous", "Bring a friend, headphones or both. Ask for the first time of the day, so there is no waiting.")], 1)], gap=sp("40"), class_name="pm-stagger"), bg="surface")
    pages["first-visit"] = [intro, room, tm, br, faq(p, "Before you come", [("Can I just talk to someone first?", "Yes. Write to us or call, and a dentist will ring you back the same week."), ("What if I need to cancel?", "Tell us the day before and it costs nothing. Life happens."), ("Is there parking?", "Behind the building, four spaces. The bus stops at the corner.")]), cta(p, "Shall we say hello?", "Pick a day that suits you. Mornings are the quietest.")]

    # ----------------------------------------------------------------- team
    p = Page(s, "team")
    intro = top(p, "The people behind the masks", "Four of us, and a plant called Gerald. We have worked together for nine years and still have lunch.")
    p.sec("list", "The team")
    lst = section(group(*[group(heading(p.t("name%d" % i, n, label="Name %d" % i, max=40), 2, font_size="xx-large"), group(paragraph(p.t("role%d" % i, r, label="Job %d" % i, max=60), font_size="large"), paragraph(p.t("about%d" % i, x, label="About %d" % i, max=300), text="muted"), layout=FLOW), layout=FLOW, class_name="ls-person") for i, (n, r, x) in enumerate([
        ("Dr. Ines Varga", "Dentist, opened the clinic", "Ines was afraid of dentists until she was twenty-four, which was awkward, because she was studying to be one. She explains things twice without being asked."),
        ("Dr. Sam Adeyemi", "Dentist, children and braces", "Sam can make a coin disappear and is on first-name terms with most of the bears in Oakford. Adults may also ask for the coin."),
        ("Petra Lind", "Hygienist", "Petra has the lightest hands on the street. She hums while she works and takes requests."),
        ("Jo Castell", "Front desk", "Jo knows who is nervous before they sit down. If you call, you get Jo, not a menu of numbers.")], 1)], align="wide", layout=FLOW, class_name="ls-people"))
    p.sec("join", "Working here")
    jb = section(columns(column(p.pic("picture", "plan", "A small tooth standing next to a potted plant", aspect="4/5", radius="999px", cls="ls-arch"), width="36%", vcenter=True), column(heading(p.t("heading", "We could use one more"), font_size="xx-large"), paragraph(p.t("text", "We are looking for a second hygienist who likes people more than plaque. Four days a week, long lunches, and Gerald needs watering.", max=300), font_size="large"), text_link("book", p.t("link", "Write to us", max=40)), width="64%", vcenter=True), vcenter=True, gap=sp("80")), bg="surface")
    pages["team"] = [intro, lst, jb, cta(p, "Come and meet us", "You may look at the room first and decide later.")]

    # --------------------------------------------------------------- prices
    p = Page(s, "prices")
    intro = top(p, "No surprises here either", "These are our prices. You get them on paper before we start, and they do not grow.")
    p.sec("list", "Price list")
    pr = section(group(*[group(heading(a(d["page"], d["name"]), 2, font_size="xx-large"), paragraph(d["time"], text="muted"), paragraph(d["price"], font_size="xx-large", class_name="ls-serif"), layout=FLOW, class_name="ls-line pm-hit") for d in care.values()], align="wide", layout=FLOW, class_name="ls-lines"))
    p.sec("pay", "Ways to pay")
    pay = section(columns(*[column(group(heading(p.t("item%d_title" % i, t, label="Card %d title" % i), 2, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Card %d text" % i)), bg="base", radius=CARD % "40px", padding=box("60"), min_height="100%", layout=FLOW, class_name="ls-card")) for i, (t, x) in enumerate([
        ("With insurance", "We work with most plans and send the papers for you. You pay only your part."), ("Without insurance", "Two check-ups and one cleaning for $165 a year. It pays for itself by spring."), ("Bit by bit", "Anything over $300 can be split over six months, at no extra cost.")], 1)], gap=sp("40"), class_name="pm-stagger"), bg="surface")
    pages["prices"] = [intro, pr, pay, faq(p, "Money, plainly", [("What if you find more to do?", "We stop, sit you up and give you a new price. You decide, then or next week."), ("Is the first chat free?", "If we only talk, yes. If we look, it is a check-up."), ("Do you give a guarantee?", "If a filling fails within two years, we replace it and say sorry.")]), cta(p, "Questions about a bill?", "Even one from another dentist. We are good at reading them.", "Write to us")]

    # ----------------------------------------------------------------- book
    p = Page(s, "book")
    p.sec("form", "Ask for a time")
    bk = section(columns(
        column(heading(p.t("heading", "Say when"), 1, font_size="huge"), paragraph(p.t("lead", "Tell us which days suit you and how you feel about dentists. We write back the same day with two times to choose from.", max=280), font_size="large"),
               group(*[group(paragraph(p.t(k + "_label", l, label=l + " label", max=30)), paragraph(v), layout=FLOW, class_name="ls-fact") for k, l, v in [("phone", "Call", biz["phone"]), ("email", "Write", biz["email"]), ("address", "Come by", biz["address"]), ("hours", "Open", biz["hours"])]], layout=FLOW, class_name="ls-contact"), width="52%"),
        column(group(p.form("Ask for a time", "Thank you. That was the hardest part. We write back today."), bg="base", radius=CARD % "40px", padding=box("60"), layout=FLOW, class_name="ls-form"), width="48%"), gap=sp("80")), bg="accent", pad="80", class_name="ls-band")
    p.sec("urgent", "If it hurts now")
    ur = section(group(heading(p.t("heading", "Does it hurt right now?"), 2, font_size="xx-large", align="center"), paragraph(p.t("text", "Do not write, call. We keep two places free every morning. If your face is swelling or you cannot breathe or swallow well, go to the emergency room straight away.", max=300), font_size="large", align="center"), paragraph(biz["phone"], font_size="xx-large", align="center", class_name="ls-serif"), align="wide", layout={"type": "constrained", "contentSize": "900px"}, class_name="ls-urgent"))
    pages["book"] = [bk, ur]

    return built(pages, [("home", "Home"), ("treatments", "Treatments")] + [(c[1], c[2]) for c in CARE] + [("first-visit", "Your first visit"), ("team", "The team"), ("prices", "Prices"), ("book", "Ask for a time")], head, foot)

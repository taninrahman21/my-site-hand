"""AI startup starter site: "Kestrel", software that answers a small team's support inbox.

The product pictures are not screenshots: every window, bubble and list is made
of ordinary text blocks, so the owner can type their own product into them.
"""

from blocks import (Site, button, buttons, column, columns, group, heading, image, paragraph, section, separator, site_title)
from common import check_palette
from kit import link
from premium import CARD, FLOW, Page, a, basics, box, built, face, header, menu, pair, sp, styles, text_link

MANIFEST = {
    "slug": "ai-startup",
    "name": "AI startup",
    "category": "startup",
    "description": "A bright, confident site for a software or AI product. Product windows you can edit like text, pricing plans, customer stories, a changelog and a demo request form.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "lime", "name": "Fresh lime", "colors": {
        "base": "#f8f9f4", "surface": "#eceee4", "accent": "#cdf463", "contrast": "#10140c",
        "muted": "#51594a", "primary": "#1f5b2e", "on-primary": "#ffffff"}},
    {"id": "sky", "name": "Clear sky", "colors": {
        "base": "#f7f9fc", "surface": "#e9eef6", "accent": "#a9d3ff", "contrast": "#0d1522",
        "muted": "#4c5769", "primary": "#1c4c9c", "on-primary": "#ffffff"}},
    {"id": "coral", "name": "Coral", "colors": {
        "base": "#fbf8f6", "surface": "#f3ebe6", "accent": "#ffbfa3", "contrast": "#1c110c",
        "muted": "#62524a", "primary": "#a2380f", "on-primary": "#ffffff"}},
    {"id": "iris", "name": "Iris", "colors": {
        "base": "#f9f8fc", "surface": "#eeebf6", "accent": "#d3c3ff", "contrast": "#140f20",
        "muted": "#575067", "primary": "#51309f", "on-primary": "#ffffff"}},
    {"id": "midnight", "name": "Midnight", "colors": {
        "base": "#0c100b", "surface": "#171d14", "accent": "#31511c", "contrast": "#f0f6e6",
        "muted": "#a5b098", "primary": "#cdf463", "on-primary": "#10140c"}},
    {"id": "mono", "name": "Mono", "colors": {
        "base": "#ffffff", "surface": "#f3f3f2", "accent": "#e0e0dd", "contrast": "#111111",
        "muted": "#575757", "primary": "#1b1b1b", "on-primary": "#ffffff"}},
]]

INSTRUMENT = face("Instrument Sans", "instrument", "400 700")
FONT_PAIRS = [
    pair("friendly", "Friendly", face("Bricolage Grotesque", "bricolage", "500 800"), INSTRUMENT, "700"),
    pair("quiet", "Quiet", INSTRUMENT, INSTRUMENT, "600"),
    pair("editorial", "Editorial", "transitional", INSTRUMENT, "500"),
    pair("native", "Native", "system", "system", "700"),
]

STYLES = styles("ai_startup", {"large": ("1.15rem", "1.3rem"), "x-large": ("1.5rem", "1.9rem"),
                               "xx-large": ("2.3rem", "4rem"), "huge": ("3.1rem", "7rem")},
                line="1.02", spacing="-0.035em", button_radius="12px", button_pad=("0.95rem", "1.5rem"))

NAVIGATION = [
    {"label": "Product", "page": "product"},
    {"label": "Pricing", "page": "pricing"},
    {"label": "Customers", "page": "customers"},
    {"label": "What's new", "page": "changelog"},
]


def build(s: Site):
    pages = {}
    biz = basics(s, "Kestrel", "Answers for every customer, in your own voice", "(555) 016-7730", "hello@kestrel.example",
                 "Unit 4, 220 Harbour Street, Eastport", "Monday to Friday: 8am to 6pm", "Support hours")

    def small(token, cls=None, text="muted"):
        return paragraph(token, text=text, font_size="small", class_name=cls)

    def panel(*kids, cls="", bg="base", pad="40"):
        return group(*kids, bg=bg, radius=CARD % "20px", padding=box(pad), layout=FLOW, class_name=("ks-panel " + cls).strip())

    def cta(p, title, text, label="Start free"):
        p.sec("cta", "Call to action")
        return section(
            group(
                heading(p.t("heading", title), font_size="huge", text="base"),
                group(paragraph(p.t("text", text), font_size="large"),
                      buttons(button(p.t("button", label, max=28), link("contact"), bg="accent", text="contrast")),
                      layout=FLOW, class_name="ks-cta-row"),
                align="wide", bg="contrast", text="base", radius=CARD % "28px", padding=box("70"), layout=FLOW, class_name="ks-cta pm-reveal",
            ), pad="50",
        )

    def top(p, title, lead, kids=(), label="Introduction"):
        p.sec("intro", label)
        return section(
            group(heading(p.t("heading", title), 1, font_size="huge"),
                  paragraph(p.t("lead", lead, max=280), font_size="large", text="muted"), *kids,
                  align="wide", layout=FLOW, class_name="ks-top"), pad="70",
        )

    # ---------------------------------------------------------------- frame
    head = header(s, "Start free", "contact", weight="700", size="x-large", cls="ks-head")
    s.group("site/footer", "site", "Footer")
    links = lambda items: menu([(pg, s.text("footer.link_" + k, t, max=40, label="Link: " + t)) for pg, k, t in items])
    foot = group(
        columns(
            column(site_title(font_size="xx-large", weight="700"),
                   paragraph(s.text("footer.about", "Made by nine people who used to answer the emails themselves.", label="About text"), text="muted"), width="40%"),
            column(heading(s.text("footer.product_heading", "Product", max=40, label="First links heading"), 3, font_size="medium"),
                   links([("product", "product", "How it works"), ("pricing", "pricing", "Pricing"), ("changelog", "changelog", "What's new")])),
            column(heading(s.text("footer.company_heading", "Company", max=40, label="Second links heading"), 3, font_size="medium"),
                   links([("about", "about", "About us"), ("customers", "customers", "Customers"), ("contact", "contact", "Contact")])),
            column(heading(s.text("footer.contact_heading", "Talk to us", max=40, label="Contact heading"), 3, font_size="medium"),
                   paragraph(biz["email"] + "<br>" + biz["phone"] + "<br>" + biz["address"], text="muted"), width="26%"),
            gap=sp("50"), class_name="pm-foot",
        ),
        group(separator(), small("© " + biz["name"] + ". " + s.text("footer.legal", "We never sell or share your customers' messages.", max=120, label="Small print")), align="wide", margin={"top": sp("60")}),
        align="full", bg="base", padding={"top": sp("70"), "bottom": sp("50")}, layout={"type": "constrained"},
    )

    # ----------------------------------------------------------------- home
    p = Page(s, "home")
    p.sec("hero", "Opening")
    tickets = [("Priya N.", "Where is my order?", "Answered"), ("Tom Bell", "Can I change the size?", "Answered"),
               ("Lena Fox", "Refund for a broken cup", "Needs you"), ("Omar H.", "Do you ship to Norway?", "Answered")]
    window = group(
        group(
            small(p.t("inbox_title", "Inbox", label="Window: list title", max=30), "ks-cap"),
            *[group(paragraph(p.t("ticket%d_name" % i, n, label="Window: customer %d" % i, max=30), class_name="ks-name"),
                    small(p.t("ticket%d_text" % i, t, label="Window: question %d" % i, max=60)),
                    paragraph(p.t("ticket%d_state" % i, st, label="Window: status %d" % i, max=20), font_size="small", class_name="ks-chip" + (" ks-hot" if i == 3 else "")),
                    layout=FLOW, class_name="ks-ticket" + (" ks-on" if i == 1 else "")) for i, (n, t, st) in enumerate(tickets, 1)],
            layout=FLOW, class_name="ks-side", bg="surface",
        ),
        group(
            group(paragraph(p.t("ask", "Hi! I ordered the blue mugs last Tuesday and they are still not here. Can you check?", label="Window: customer message", max=180)), layout=FLOW, class_name="ks-bubble ks-in", bg="surface"),
            group(*[small(p.t("work%d" % i, t, label="Window: step %d" % i, max=60), "ks-work") for i, t in enumerate(["Found order 4821", "Checked the parcel: arrives tomorrow", "Matched your tone of voice"], 1)], layout=FLOW, class_name="ks-works"),
            group(paragraph(p.t("reply", "Hi Priya, good news: your mugs left us on Friday and will be with you tomorrow before noon. I have added free delivery to your next order, for the wait.", label="Window: reply", max=260)), layout=FLOW, class_name="ks-bubble ks-out", bg="accent"),
            group(paragraph(p.t("send", "Send reply", label="Window: first button", max=24), font_size="small", class_name="ks-key ks-key-main"), paragraph(p.t("edit", "Edit first", label="Window: second button", max=24), font_size="small", class_name="ks-key"),
                  small(p.t("time", "Written in 4 seconds", label="Window: small note", max=40)), layout=FLOW, class_name="ks-keys"),
            layout=FLOW, class_name="ks-main",
        ),
        bg="base", radius=CARD % "20px", layout=FLOW, class_name="ks-window",
    )
    hero = section(
        group(
            heading(p.t("heading", "Every customer gets an answer in two minutes.", max=70, hint="Say what changes for the customer."), 1, font_size="huge"),
            group(
                paragraph(p.t("subheading", "Kestrel reads the question, checks the order, and writes back the way your team would. You approve it, or let it send.", max=220), font_size="large", text="muted"),
                buttons(button(p.t("cta_primary", "Start free", max=28), link("contact")), button(p.t("cta_secondary", "See how it works", max=28), link("product"), outline=True)),
                layout=FLOW, class_name="ks-hero-row"),
            align="wide", layout=FLOW, class_name="ks-hero-text",
        ),
        group(window, align="wide", bg="accent", radius=CARD % "28px", layout=FLOW, class_name="ks-stage"),
        pad="60", class_name="ks-hero",
    )
    p.sec("names", "Customer names")
    names = section(
        group(small(p.t("text", "Small teams with big inboxes use it every day", label="Text")),
              group(*[paragraph(p.t("name%d" % i, n, label="Name %d" % i, max=24), font_size="x-large") for i, n in enumerate(["Fernhollow", "Parcelo", "Oat & Oak", "Tidewell", "Kippo", "Lumenry"], 1)],
                    layout=FLOW, class_name="ks-names"), align="wide", layout=FLOW), pad="40",
    )
    p.sec("morning", "Before and after")
    morning = group(
        group(
            image(p.src("mess", "mess", "First picture", "full", "Take both pictures from the same spot."), p.alt("mess", "A big untidy pile of envelopes on a green background", "First picture"), aspect="192/100", radius="0px", class_name="ks-mess"),
            image(p.src("tidy", "tidy", "Second picture", "full"), p.alt("tidy", "The same envelopes sorted into three neat trays", "Second picture"), aspect="192/100", radius="0px", class_name="ks-tidy"),
            group(heading(p.r("before", "Monday, 8:58.<br>The weekend arrives.", label="Words before", max=60), font_size="xx-large"), layout=FLOW, class_name="ks-word ks-before"),
            group(heading(p.r("after", "Monday, 9:06.<br>Three need you.", label="Words after", max=60), font_size="xx-large"), layout=FLOW, class_name="ks-word ks-after"),
            layout=FLOW, class_name="ks-pin"),
        align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="ks-morning",
    )
    p.sec("why", "Why it works")

    def cell(cls, *kids, bg="surface", text=None):
        return group(*kids, bg=bg, text=text, radius=CARD % "24px", layout=FLOW, class_name="ks-cell " + cls)

    def words(key, title, text, tone="muted"):
        return group(heading(p.t(key + "_title", title), 3, font_size="x-large", **({"text": "base"} if tone is None else {})), paragraph(p.t(key + "_text", text), **({"text": tone} if tone else {})), layout=FLOW, class_name="ks-words")

    week = [("Mon", 62), ("Tue", 70), ("Wed", 66), ("Thu", 81), ("Fri", 88), ("Sat", 94), ("Sun", 96)]
    bento = section(
        heading(p.t("heading", "It does the work, not just the talking"), font_size="xx-large", class_name="ks-wide"),
        group(
            cell("ks-c1", words("check", "It checks before it speaks", "Orders, stock, refunds, your own rules. If it cannot find the answer, it says so."),
                 panel(*[group(small(p.t("fact%d_name" % i, n, label="Card: label %d" % i, max=30)), paragraph(p.t("fact%d_value" % i, v, label="Card: value %d" % i, max=40)), layout=FLOW, class_name="ks-fact") for i, (n, v) in enumerate([("Order", "4821, two blue mugs"), ("Parcel", "Out for delivery"), ("Refund rule", "Up to $40, no approval"), ("Customer since", "March, five orders")], 1)], cls="ks-float")),
            cell("ks-c2 ks-pic", words("voice", "It sounds like you", "It learns from the replies you already sent."), image(p.src("voice", "talk", "Voice picture"), p.alt("voice", "Two speech bubbles, one white and one dark green", "Voice picture"), aspect="1/1", radius="0px")),
            cell("ks-c3 ks-pic", words("human", "It knows when to ring", "Angry, unusual or expensive? It calls a person and explains."), image(p.src("human", "bell", "Bell picture"), p.alt("human", "A bright red bell beside a small green envelope", "Bell picture"), aspect="1/1", radius="0px")),
            cell("ks-c4", words("week", "Better every day", "The share of questions solved without your team, in one customer's first week.", None),
                 group(*[paragraph(p.t("day%d" % i, d, label="Day %d" % i, max=8), font_size="small", class_name="ks-bar ks-b%d" % i) for i, (d, _v) in enumerate(week, 1)], layout=FLOW, class_name="ks-bars"), bg="contrast", text="base"),
            cell("ks-c5 ks-pic", words("safe", "Private by default", "Your messages train your Kestrel, and nobody else's."), image(p.src("safe", "lock", "Lock picture"), p.alt("safe", "A lime green padlock on a dark green background", "Lock picture"), aspect="1/1", radius="0px")),
            align="wide", layout=FLOW, class_name="ks-bento",
        ),
    )
    p.sec("start", "How to start")
    start = section(
        columns(
            column(heading(p.t("heading", "Live by Thursday"), font_size="xx-large"), paragraph(p.t("text", "No project, no consultant. One person and about an hour of coffee."), font_size="large", text="muted"),
                   text_link("product", p.t("link", "See each step", max=40)), width="42%", class_name="pm-stick"),
            column(*[group(paragraph(p.t("step%d_day" % i, d, label="Step %d day" % i, max=20), font_size="small", class_name="ks-tag", ), heading(p.t("step%d_title" % i, t, label="Step %d title" % i), 3, font_size="x-large"), paragraph(p.t("step%d_text" % i, x, label="Step %d text" % i), text="muted"),
                           bg="surface", radius=CARD % "20px", padding=box("50"), layout=FLOW, class_name="ks-step") for i, (d, t, x) in enumerate([
                ("Tuesday", "Connect your inbox", "Email, chat and your shop. Sign in, press allow, done."),
                ("Wednesday", "Let it read", "It goes through last year's replies and shows you what it learned. Fix anything that is off."),
                ("Thursday", "Say yes", "It writes, you approve. When you trust it with a topic, let it send on its own.")], 1)], width="58%", class_name="ks-steps"),
            gap=sp("70"),
        ),
    )
    p.sec("quote", "Customer quote")
    quote = section(
        group(paragraph(p.r("text", "“We used to lose Monday to the inbox. Now <strong>we lose about eight minutes</strong>, and the customers think we hired someone.”", label="Quote", max=220, hint="Words in bold get the marker colour."), font_size="xx-large", class_name="ks-mark",
                        style={"typography": {"fontFamily": "var:preset|font-family|heading", "lineHeight": "1.14"}}),
              paragraph(p.t("name", "Maya Ferris, runs Oat & Oak with a team of five", label="Name"), text="muted"),
              text_link("customers", p.t("link", "Read more stories", max=40)), align="wide", layout=FLOW, class_name="ks-quote"),
    )
    p.sec("questions", "Questions")
    qs = section(
        columns(column(heading(p.t("heading", "Fair questions"), font_size="xx-large"), width="42%", class_name="pm-stick"),
                column(p.faq([("What if it gets something wrong?", "For the first weeks nothing leaves without your yes. After that you choose, topic by topic, what it may send alone. Every reply is logged and can be corrected."),
                              ("Will customers know it is not a person?", "That is up to you. Many teams sign replies with <strong>“Kestrel, with the team”</strong>. If someone asks, it always tells the truth."),
                              ("Which languages does it speak?", "It answers in the language of the question. You can check a translation before it goes out."),
                              ("Can we leave?", "Any time. You take your replies, rules and history with you in one file.")]), width="58%"),
                gap=sp("70")), pad="70",
    )
    pages["home"] = [hero, names, morning, bento, start, quote, qs, cta(p, "Give Monday back to your team.", "Free for the first 100 answers. No card needed.")]

    # -------------------------------------------------------------- product
    p = Page(s, "product")
    intro = top(p, "It reads, checks, writes and learns", "Four quiet jobs, done in the time it takes to find your glasses.")

    def feature(sid, label, title, text, points, visual, flip=False):
        p.sec(sid, label)
        words_ = column(heading(p.t("heading", title), font_size="xx-large"), paragraph(p.t("text", text, max=300), font_size="large", text="muted"),
                        group(*[paragraph(p.t("point%d" % i, t, label="Point %d" % i, max=90), class_name="ks-tick") for i, t in enumerate(points, 1)], layout=FLOW, class_name="ks-ticks"), width="46%", vcenter=True)
        pic = column(visual(), width="54%", vcenter=True)
        return section(columns(*([pic, words_] if flip else [words_, pic]), vcenter=True, gap=sp("70")), pad="60")

    def rows_card(title, items, cls=""):
        return lambda: group(panel(paragraph(p.t("card_title", title, label="Card title", max=40), class_name="ks-name"),
                                   *[group(small(p.t("row%d_name" % i, n, label="Card: label %d" % i, max=50)), paragraph(p.t("row%d_value" % i, v, label="Card: value %d" % i, max=50)), layout=FLOW, class_name="ks-fact") for i, (n, v) in enumerate(items, 1)]),
                             bg="accent", radius=CARD % "28px", layout=FLOW, class_name="ks-stand " + cls)

    def shot(img, alt):
        return lambda: p.pic("picture", img, alt, aspect="1/1", radius="28px", cls="pm-zoom")

    reads = feature("reads", "It reads", "It reads the whole story", "Not just the last message. It looks at earlier emails, past orders and the mood, so nobody has to explain things twice.",
                    ["Email, chat and shop messages in one list", "Sorts by what is urgent, not by what is new", "Finds the question inside a long email"],
                    rows_card("What it noticed", [("Question", "Where is my parcel?"), ("Mood", "Patient, for now"), ("Last contact", "Two weeks ago, solved"), ("Worth knowing", "Birthday gift, needed Friday")]))
    checks = feature("checks", "It checks", "It checks before it answers", "Kestrel looks things up in the tools you already use. It never guesses a date, a price or a policy.",
                     ["Live orders, stock and tracking", "Your refund and delivery rules", "Says “I will find out” when it does not know"],
                     rows_card("Your rules", [("Refund under $40", "Yes, right away"), ("Late parcel", "Say sorry, offer free delivery"), ("Damaged item", "Ask for a photo, send a new one"), ("Anything legal", "Call a person")], "ks-alt"), flip=True)
    writes = feature("writes", "It writes", "It writes like your team", "Warm, short, or a little cheeky. It picks up the words you use and leaves out the ones you never would.",
                     ["Learns from replies you have already sent", "Change one sentence and it remembers", "Answers in the customer's own language"], shot("talk", "Two speech bubbles, one white and one dark green"))
    rings = feature("asks", "It asks", "It knows when to stop", "Some messages deserve a person. Kestrel hands them over with a summary, so you start in the middle, not at the beginning.",
                    ["Hands over angry or unusual messages", "Explains what it already checked", "Goes quiet when you take over"], shot("bell", "A bright red bell beside a small green envelope"), flip=True)
    p.sec("connects", "Works with")
    connects = section(
        heading(p.t("heading", "Works with what you have"), font_size="xx-large", class_name="ks-wide"),
        columns(*[column(panel(heading(p.t("item%d_title" % i, t, label="Item %d title" % i), 3), paragraph(p.t("item%d_text" % i, x, label="Item %d text" % i), text="muted"), bg="surface", pad="50", cls="ks-full")) for i, (t, x) in enumerate([
            ("Your inbox", "Any email address, shared or personal."), ("Your shop", "Orders, stock, refunds and tracking."), ("Your chat", "The bubble on your site, and team chat for the handover.")], 1)], gap=sp("40"), class_name="pm-stagger"),
        layout={"type": "constrained", "contentSize": "1400px"}, pad="70",
    )
    pages["product"] = [intro, reads, checks, writes, rings, connects, cta(p, "See it answer a real question.", "Send us three emails you are tired of. We will show you what Kestrel writes.", "Book a demo")]

    # -------------------------------------------------------------- pricing
    p = Page(s, "pricing")
    intro = top(p, "Pay for answers, not for seats", "Invite the whole team. You only pay when Kestrel solves something.")
    p.sec("plans", "Plans")
    plans = []
    for i, (n, pr, per, who, inc, btn_, hot) in enumerate([
        ("Starter", "$0", "for the first 100 answers", "To see if it is any good.", ["One inbox", "You approve every reply", "Help by email"], "Start free", False),
        ("Team", "$79", "a month, 1,000 answers", "For teams who want Monday back.", ["Every inbox and your shop", "Sends on its own, when you allow it", "Rules, tone of voice, reports", "Help within an hour"], "Start with Team", True),
        ("Busy season", "$249", "a month, 5,000 answers", "For when it gets loud.", ["Everything in Team", "Several shops and brands", "Someone who knows your name"], "Talk to us", False)], 1):
        k = "plan%d_" % i
        plans.append(column(group(
            heading(p.t(k + "name", n, label="Plan %d name" % i, max=30), 3, font_size="x-large"),
            paragraph(p.t(k + "who", who, label="Plan %d for whom" % i, max=80)),
            paragraph(p.t(k + "price", pr, label="Plan %d price" % i, max=12), font_size="huge", class_name="ks-price", style={"typography": {"fontFamily": "var:preset|font-family|heading"}}),
            small(p.t(k + "per", per, label="Plan %d text under price" % i, max=50), text=None),
            buttons(button(p.t(k + "button", btn_, label="Plan %d button" % i, max=28), link("contact"), **({"bg": "contrast", "text": "base"} if hot else {})), style={"spacing": {"margin": {"top": sp("40"), "bottom": sp("40")}}}),
            *[paragraph(p.t(k + "item%d" % j, t, label="Plan %d, point %d" % (i, j), max=80), class_name="ks-tick") for j, t in enumerate(inc, 1)],
            bg="accent" if hot else "surface", radius=CARD % "24px", padding=box("50"), min_height="100%", layout=FLOW, class_name="ks-plan")))
    plans = section(columns(*plans, gap=sp("40")), pad="30")
    p.sec("sum", "What it saves")
    save = section(
        columns(*[column(paragraph(p.t("item%d_value" % i, v, label="Number %d" % i, max=16), font_size="xx-large", class_name="ks-num", style={"typography": {"fontFamily": "var:preset|font-family|heading"}}), paragraph(p.t("item%d_text" % i, t, label="Number %d text" % i), text="muted"), class_name="ks-rule") for i, (v, t) in enumerate([
            ("7 cents", "is what one answer costs on the Team plan"), ("4 minutes", "is what one answer costs a person"), ("1,000", "answers is about two full weeks of typing")], 1)], gap=sp("60")), pad="70",
    )
    p.sec("questions", "Questions")
    pq = section(columns(column(heading(p.t("heading", "About the bill"), font_size="xx-large"), width="42%", class_name="pm-stick"),
                         column(p.faq([("What counts as an answer?", "A conversation Kestrel finishes without a person. If someone on your team has to step in, it is free."),
                                       ("What if we use more?", "We write to you first. Extra answers cost <strong>9 cents</strong> each, and you can set a limit."),
                                       ("Is there a contract?", "No. Pay by the month and stop when you like. Pay for a year and get two months free."),
                                       ("Do you have a price for charities?", "Yes, half price. Write to us from your work address.")]), width="58%"), gap=sp("70")), pad="70")
    pages["pricing"] = [intro, plans, save, pq, cta(p, "The first hundred are on us.", "That is usually enough to know.")]

    # ------------------------------------------------------------ customers
    p = Page(s, "customers")
    intro = top(p, "Small teams, big inboxes", "Three businesses, their numbers, and what they do with the time.")

    def story(sid, name, num, cap, title, text, who, bg):
        p.sec(sid, name)
        dark = bg == "contrast"
        return section(group(columns(
            column(paragraph(p.t("number", num, label="Big number", max=12), font_size="huge", class_name="ks-price", style={"typography": {"fontFamily": "var:preset|font-family|heading"}}), paragraph(p.t("caption", cap, label="Text under number")), width="40%"),
            column(heading(p.t("heading", title), font_size="xx-large", **({"text": "base"} if dark else {})), paragraph(p.t("text", text, max=420), font_size="large"), paragraph(p.t("who", who, label="Name")), width="60%"),
            align=None, gap=sp("60")), align="wide", bg=bg, **({"text": "base"} if dark else {}), radius=CARD % "28px", padding=box("70"), layout=FLOW, class_name="ks-story"), pad="20")

    pages["customers"] = [intro,
        story("oat", "First story", "8 min", "a day in the inbox, down from three hours", "Oat & Oak bakes again", "Maya sells bread boxes by post. Every Monday began with ninety emails about parcels. Kestrel answers those now, and Maya is back at the oven by nine.", "Maya Ferris, founder", "accent"),
        story("tide", "Second story", "91%", "of questions solved the same minute", "Tidewell stopped saying sorry", "In summer everyone wants to move their surf lesson. Kestrel checks the tide table, offers two new times and books the one they pick. The team is in the water, where they should be.", "Jules Arden, head of lessons", "surface"),
        story("parcel", "Third story", "11", "languages, answered by a team of four", "Parcelo went abroad", "They wanted to sell in Norway but nobody spoke Norwegian. Kestrel does. The team reads a translation of every reply, and has learned some very polite Norwegian on the way.", "Ravi Menon, customer team", "contrast"),
        cta(p, "Your turn?", "Tell us how many emails you get. We will tell you, honestly, if we can help.", "Write to us")]

    # ------------------------------------------------------------ changelog
    p = Page(s, "changelog")
    intro = top(p, "What's new", "We ship something small every week and something big every season.")
    logs = []
    for i, (d, tag_, t, x, pts) in enumerate([
        ("9 June", "New", "It can move appointments", "Kestrel now sees your calendar. When someone asks for another time, it offers two that are really free and books the one they choose.", ["Works with any shared calendar", "Asks you first, until you say otherwise"]),
        ("22 May", "Better", "Shorter replies, same warmth", "You told us some answers were a little long. They are now about a third shorter, and people write back less often to ask what we meant.", ["Set the length for each topic", "See old and new side by side"]),
        ("3 May", "New", "Photos in messages", "Send a picture of a chipped cup, and Kestrel sees the chip. It matches it with the order and starts a replacement.", ["Photos are deleted after 30 days", "You can turn this off"]),
        ("14 April", "Fixed", "Names with accents", "Zoë is Zoë again. We are sorry, Zoë.", ["Also fixed: Søren, Łucja and José"])], 1):
        p.sec("entry-%d" % i, "News %d" % i)
        logs.append(section(columns(
            column(paragraph(p.t("date", d, label="Date", max=24), font_size="large"), paragraph(p.t("tag", tag_, label="Label", max=16), font_size="small", class_name="ks-tag"), width="28%", class_name="pm-stick"),
            column(heading(p.t("heading", t), font_size="xx-large"), paragraph(p.t("text", x, max=360), font_size="large", text="muted"), group(*[paragraph(p.t("point%d" % j, y, label="Point %d" % j, max=90), class_name="ks-tick") for j, y in enumerate(pts, 1)], layout=FLOW, class_name="ks-ticks"), width="72%"),
            gap=sp("60"), class_name="ks-log"), pad="40"))
    pages["changelog"] = [intro, *logs, cta(p, "Missing something?", "Half of this list began as an email from a customer.", "Send us an idea")]

    # ---------------------------------------------------------------- about
    p = Page(s, "about")
    intro = top(p, "We used to be the inbox", "Before we wrote software, we answered emails. Around two hundred thousand of them.")
    p.sec("story", "Our story")
    st = section(columns(
        column(p.pic("picture", "mess-square", "A big untidy pile of envelopes on a green background", aspect="1/1", radius="28px", cls="pm-zoom"), width="48%", class_name="pm-stick"),
        column(paragraph(p.t("p1", "Kestrel began in the back room of an online shop. Ines and Daniel answered customers all day and packed boxes at night. Most questions were the same nine questions.", label="Paragraph 1", max=480), font_size="large"),
               paragraph(p.t("p2", "They wrote a small program to look up parcels. Then one to write the first line. A year later it was doing half the work, and other shops asked if they could have it too.", label="Paragraph 2", max=480), font_size="large"),
               paragraph(p.t("p3", "We are nine people now. Everyone here still answers customers one morning a week, by hand. It keeps us honest.", label="Paragraph 3", max=480), font_size="large"), width="52%", vcenter=True),
        gap=sp("70")), pad="60")
    p.sec("believe", "What we believe")
    believe = section(heading(p.t("heading", "Three things we argue about"), font_size="xx-large", class_name="ks-wide"),
        columns(*[column(panel(heading(p.t("item%d_title" % i, t, label="Item %d title" % i), 3, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Item %d text" % i), text="muted"), bg="base", pad="50", cls="ks-full")) for i, (t, x) in enumerate([
            ("Say when you do not know", "A wrong answer costs more than a slow one. Ours admits it, and asks."), ("People first, always one click away", "Nobody should have to type “human” five times."), ("Boring where it matters", "Your data, your bill and your exit should never be a surprise.")], 1)], gap=sp("40"), class_name="pm-stagger"),
        bg="surface", layout={"type": "constrained", "contentSize": "1400px"})
    p.sec("team", "Team")
    team = section(columns(column(heading(p.t("heading", "Nine people, one parrot"), font_size="xx-large"), width="42%", class_name="pm-stick"),
        column(group(*[group(heading(p.t("person%d_name" % i, n, label="Person %d name" % i, max=40), 3), paragraph(p.t("person%d_text" % i, x, label="Person %d role" % i, max=100), text="muted"), layout=FLOW, class_name="ks-person") for i, (n, x) in enumerate([
            ("Ines Calder", "Co-founder. Answered the first email and will answer the last."), ("Daniel Osei", "Co-founder. Builds the part that checks things."), ("Yuki Tanabe", "Teaches it to write, and more often, to stop."),
            ("Sofia Brandt", "Makes the screens calm."), ("Theo Marsh", "Looks after customers in the first weeks.")], 1)], layout=FLOW, class_name="ks-people"), width="58%"), gap=sp("70")))
    pages["about"] = [intro, st, believe, team, cta(p, "Come and work here.", "We hire slowly and read every letter. A person does, we promise.", "Write to us")]

    # -------------------------------------------------------------- contact
    p = Page(s, "contact")
    p.sec("form", "Contact form")
    contact = section(columns(
        column(heading(p.t("heading", "Show us your inbox"), 1, font_size="huge"),
               paragraph(p.t("lead", "Tell us what you sell and what people keep asking. You get a free account and a short video of Kestrel answering your questions.", max=280), font_size="large", text="muted"),
               group(*[paragraph(p.t("point%d" % i, t, label="Point %d" % i, max=90), class_name="ks-tick") for i, t in enumerate(["Free for the first 100 answers", "No card, no call unless you want one", "We reply within one working day"], 1)], layout=FLOW, class_name="ks-ticks"), width="50%"),
        column(group(p.form("Send it over", "Thank you. A real person will write back within one working day."), bg="surface", radius=CARD % "28px", padding=box("50"), layout=FLOW), width="50%", vcenter=False),
        gap=sp("70")), pad="70")
    p.sec("other", "Other ways")
    other = section(columns(*[column(small(p.t(k + "_label", l, label=l + " label", max=30)), paragraph(v, font_size="large"), class_name="ks-rule") for k, l, v in [("email", "Write", biz["email"]), ("phone", "Call", biz["phone"]), ("hours", "We are here", biz["hours"]), ("address", "Visit", biz["address"])]], gap=sp("40")), pad="70")
    pages["contact"] = [contact, other]

    return built(pages, [("home", "Home"), ("product", "Product"), ("pricing", "Pricing"), ("customers", "Customers"), ("changelog", "What's new"), ("about", "About"), ("contact", "Contact")], head, foot)

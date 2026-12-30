"""Law firm starter site: "Pell & Rowan", lawyers who write in plain words.

Ivory paper, oxblood and one very large serif. On the home page real-looking
legal sentences are crossed out while you scroll and become one plain line.
Each area of work is a set of shared slots. Also suits an accountant, a tax
adviser or a notary: change the words, keep the idea.
"""

from blocks import (Site, button, buttons, column, columns, group, heading, image, paragraph, section, site_title)
from common import check_palette
from kit import link
from premium import CARD, FLOW, Page, a, basics, box, built, face, header, pair, sp, styles, text_link

MANIFEST = {
    "slug": "law-firm",
    "name": "Law or finance firm",
    "category": "legal",
    "description": "A quiet, confident site for a law firm, an accountant or an adviser. Legal sentences cross themselves out and turn into plain words as you scroll. A page for each area of work, a small dictionary, the people, fees and a contact form.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "oxblood", "name": "Ivory and oxblood", "colors": {
        "base": "#f8f1e2", "surface": "#efe5d0", "accent": "#d9c6a3", "contrast": "#241a18",
        "muted": "#66574f", "primary": "#741824", "on-primary": "#fbf5e9"}},
    {"id": "navy", "name": "Paper and navy", "colors": {
        "base": "#f8f5ee", "surface": "#ebe7dc", "accent": "#cfc8b6", "contrast": "#131b2c",
        "muted": "#575f70", "primary": "#1c2f5c", "on-primary": "#f8f5ee"}},
    {"id": "bottle", "name": "Bottle green", "colors": {
        "base": "#f6f3e6", "surface": "#e8e5d2", "accent": "#cbc8a6", "contrast": "#16211b",
        "muted": "#57625a", "primary": "#17442f", "on-primary": "#f6f3e6"}},
    {"id": "ink", "name": "Ink", "colors": {
        "base": "#fbfaf7", "surface": "#efede8", "accent": "#d6d2c9", "contrast": "#141414",
        "muted": "#5c5a56", "primary": "#1f1f1f", "on-primary": "#fbfaf7"}},
    {"id": "plum", "name": "Plum", "colors": {
        "base": "#faf4f1", "surface": "#f0e4e0", "accent": "#dcc3bd", "contrast": "#28151f",
        "muted": "#6b5560", "primary": "#5a1f45", "on-primary": "#faf4f1"}},
    {"id": "library", "name": "Library at night", "colors": {
        "base": "#1c1413", "surface": "#291d1b", "accent": "#4d3833", "contrast": "#f6ecd9",
        "muted": "#c0ada0", "primary": "#e3b36b", "on-primary": "#1c1413"}},
]]

FRANKLIN = face("Libre Franklin", "franklin", "400 700")
FONT_PAIRS = [
    pair("chambers", "Chambers", face("Libre Caslon Display", "caslon-display", "400", "old-style"), FRANKLIN, "400"),
    pair("modern", "Modern", FRANKLIN, FRANKLIN, "600"),
    pair("old-book", "Old book", "old-style", "old-style", "500"),
    pair("classic", "Classic", "transitional", FRANKLIN, "400"),
]

STYLES = styles("law_firm", {"large": ("1.15rem", "1.3rem"), "x-large": ("1.6rem", "2.1rem"),
                             "xx-large": ("2.5rem", "4.8rem"), "huge": ("3.5rem", "10.5rem")},
                wide="1480px", line="1.02", spacing="-0.02em", button_radius="0px", button_pad=("1.1rem", "1.9rem"), weight="600")

NAVIGATION = [
    {"label": "What we do", "page": "what-we-do"},
    {"label": "Dictionary", "page": "dictionary"},
    {"label": "People", "page": "people"},
    {"label": "Fees", "page": "fees"},
]

# key, page, name, line, alt, lead, fixed price, when to call, how it goes, legalese, plain
AREAS = [
    ("work", "work", "Work", "Contracts, dismissal, and the meeting you were not told about.", "A dark red leather briefcase with brass clips",
     "Something changed at work and the letter is three pages long. Bring it. We will tell you what it says, what it does not say, and what to do before Friday.", "$450", "for reading a contract and telling you what we think",
     ["You have been let go, or feel it coming", "You are asked to sign something quickly", "Your job changed and your pay did not", "You want to leave and take your clients with you"],
     [("Do not sign yet", "Almost every deadline in a letter like that can move by a week. We ask."), ("We read it", "Two days. You get one page back, in words you would use."), ("We write or we talk", "Most of it ends with one good letter. You approve every word.")],
     "The Employee shall, notwithstanding the cessation of the aforementioned engagement, remain bound by the covenants set forth in Schedule 4.", "You cannot work for a competitor for six months. We think that is too long."),
    ("home", "home-and-land", "Home and land", "Buying, selling, and the neighbour's fence.", "A large brass key with a dark red paper tag",
     "It is the biggest thing you will ever buy, and you get the papers four days before. We read them with you, and we find the driveway that belongs to somebody else.", "$1,800", "for buying or selling a home, start to finish",
     ["You found a house and want to be sure", "The fence is not where the map says", "You are renting and the landlord is silent", "You inherited a place together"],
     [("We check", "Who owns it, who may cross it, and what may be built next door."), ("We explain", "One page, with the three things that matter circled."), ("We go with you", "On the day you sign, one of us sits next to you.")],
     "Together with all easements, appurtenances and hereditaments thereunto belonging or in anywise appertaining.", "The neighbour may drive over your garden. Every day. Forever."),
    ("family", "family", "Family", "Before, during and after.", "Three brass rings, one standing and two lying down",
     "Nobody comes to us on their best day. We start with what the children need this week, and the furniture can wait.", "$280", "for a first hour, and it stays between us",
     ["You are thinking about separating", "You agree already and want it on paper", "You are marrying and one of you owns a business", "The plan for the children stopped working"],
     [("We listen", "One hour. Nothing gets started unless you say so."), ("We make a plan", "Where everyone sleeps, who pays what, and what happens in the holidays."), ("We keep it calm", "Around a table if we can. In court only if we must.")],
     "The parties shall confer in good faith regarding the residential schedule of the minor children.", "You two decide together where the children sleep."),
    ("business", "business", "Business", "Starting one, sharing one, selling one.", "A dark red rubber stamp standing on a signed agreement",
     "You shook hands, and that was the nice part. We write down what you both meant, while you still like each other.", "$1,200", "for a partner agreement that fits on six pages",
     ["You start something with a friend", "A client does not pay", "Someone wants to buy you", "You use a contract you found online"],
     [("We ask awkward questions", "What if one of you gets ill, bored or rich?"), ("We write it", "Six pages, not sixty. You will understand all six."), ("We stay near", "A quick question by email is free. We mean it.")],
     "In the event of deadlock, the Members shall appoint an independent third party whose determination shall be final and binding.", "If you cannot agree, Aunt Rosa decides."),
    ("wills", "wills", "Wills", "One page now saves them a year later.", "A cream envelope with a dark red wax seal and a fountain pen",
     "It takes an afternoon and nobody has ever regretted it. You say who gets the house, who gets the dog, and who gets to decide when you cannot.", "$390", "for a will, or $560 for two of you",
     ["You have children, a house or a dog", "You are married again", "Your parents have never talked about it", "You want to leave something to a cause"],
     [("You tell us", "Forty minutes, tea, and a short list of names."), ("We write it", "Back within a week, one to three pages."), ("You sign it here", "Two people watch. We have two people.")],
     "I give, devise and bequeath the residue and remainder of my estate, of whatsoever kind and wheresoever situate.", "Everything else goes to Maria."),
    ("fight", "disputes", "Disputes", "We prefer a good letter to a long war.", "Two chess kings, one white and one dark red, facing each other",
     "Sometimes the other side will not listen. Then we are very good at being listened to. But first we tell you what it costs, and whether it is worth it.", "$350", "to tell you honestly if you should fight",
     ["You were sued", "Somebody owes you money", "A builder left with the job half done", "You are angry and want a second opinion"],
     [("We count", "What you can win, what it costs, how long it takes. Sometimes the answer is: let it go."), ("We write one letter", "Seven out of ten end here."), ("We go to court", "Prepared, on time, and without shouting.")],
     "We hereby reserve all rights, remedies and defenses available at law and in equity, none of which are waived herein.", "Pay by Friday, please."),
]


def build(s: Site):
    pages = {}
    biz = basics(s, "Pell & Rowan", "Lawyers who write in plain words", "(555) 012-4180", "hello@pellrowan.example", "14 Chancel Row, Eastport",
                 "Monday to Friday, 9 to 5:30<br>Evenings if you ask", "Office hours")
    WIDE = {"type": "constrained", "contentSize": "1480px"}
    area = {}
    for i, (key, page, name, line, alt, _lead, price, _pf, *_r) in enumerate(AREAS, 1):
        s.group("site/area-%s" % key, "site", "Area %d: %s" % (i, name))
        q = "area." + key
        area[key] = {"page": page, "name": s.text(q + ".name", name, max=40, label="Name", hint="Changes everywhere this area appears."), "line": s.text(q + ".line", line, max=90, label="Short line"),
                     "price": s.text(q + ".price", price, max=24, label="Fixed price"),
                     "img": s.image("image:area." + key, "assets/%s.webp" % {"fight": "disputes"}.get(key, key), label="Picture", hint="An object on a plain background the colour of the page looks best."), "alt": s.text(q + ".alt", alt, max=160, label="Picture description", hint="Describe the picture for people who cannot see it.")}

    def plate(key):
        d = area[key]
        return column(image(d["img"], d["alt"], aspect="1/1", radius="0px"), heading(a(d["page"], d["name"]), 3, font_size="xx-large"), paragraph(d["line"], text="muted"), class_name="pl-plate pm-hit")

    def plates(*rows):
        return [columns(*[plate(k) for k in r], gap="0", class_name="pl-plates") for r in rows]

    def top(p, title, lead):
        p.sec("intro", "Introduction")
        return section(group(heading(p.t("heading", title), 1, font_size="huge"), paragraph(p.t("lead", lead, max=260), font_size="large"), align="wide", layout=FLOW, class_name="pl-top"), pad="70")

    def case(p, sid, label, old, new, num=None):
        p.sec(sid, label)
        return group(group(
            paragraph("<s>" + p.t("old", old, label="The legal sentence", max=320, hint="It is crossed out while people scroll.") + "</s>", font_size="xx-large", class_name="pl-old"),
            paragraph(p.t("new", new, label="In plain words", max=120), font_size="huge", class_name="pl-new"),
            align="full", layout=FLOW, class_name="pl-page"), align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="pl-case")

    def cta(p, title, text, label="Write to us"):
        p.sec("cta", "Call to action")
        return section(columns(
            column(heading(p.t("heading", title), font_size="huge", text="on-primary"), paragraph(p.t("text", text), font_size="large"),
                   buttons(button(p.t("button", label, max=32), link("contact"), bg="base", text="contrast")), vcenter=True, width="58%"),
            column(p.pic("picture", "seal", "A dark red wax seal with an ampersand on a cream envelope", aspect="4/5", radius="0px", cls="pl-seal"), vcenter=True, width="42%"), vcenter=True, gap=sp("80")), bg="primary", text="on-primary", pad="80", class_name="pl-cta")

    def faq(p, title, items, bg="surface"):
        p.sec("questions", "Questions")
        return section(columns(column(heading(p.t("heading", title), font_size="xx-large"), width="40%", class_name="pm-stick"), column(p.faq(items), width="60%"), gap=sp("70")), bg=bg)

    # ---------------------------------------------------------------- frame
    head = header(s, "Write to us", "contact", size="x-large", weight="400", cls="pl-head")
    s.group("site/footer", "site", "Footer")
    foot = group(
        group(site_title(font_size="huge", weight="400"), align="wide", layout=FLOW, class_name="pl-sign"),
        columns(
            column(paragraph(s.text("footer.about", "Lawyers in Eastport since 1987. We still answer the phone.", label="About text"), font_size="large"), width="38%"),
            column(paragraph("<br>".join(a(d["page"], d["name"]) for d in area.values()), class_name="pm-menu")),
            column(paragraph("<br>".join(a(k, s.text("footer.link_" + k.replace("-", "_"), t, max=40, label="Link: " + t)) for k, t in [("what-we-do", "What we do"), ("dictionary", "Dictionary"), ("people", "People"), ("fees", "Fees"), ("contact", "Contact")]), class_name="pm-menu")),
            column(paragraph(biz["address"] + "<br>" + biz["phone"] + "<br>" + biz["email"]), paragraph(biz["hours"]), width="26%"),
            gap=sp("50"), class_name="pm-foot"),
        paragraph("© " + biz["name"] + ". " + s.text("footer.legal", "This website is information, not legal advice. For advice, call us. We are nice.", max=140, label="Small print"), font_size="small", class_name="pl-legal"),
        align="full", bg="contrast", text="base", padding={"top": sp("80"), "bottom": sp("50")}, layout=WIDE, class_name="pl-foot")

    # ----------------------------------------------------------------- home
    p = Page(s, "home")
    p.sec("hero", "Opening")
    hero = group(
        group(heading(p.t("heading", "Difficult days, plain words", max=44, hint="Three to five words look best."), 1, font_size="huge"), layout=FLOW, class_name="pl-hero-title"),
        p.pic("picture", "desk", "A desk with old books, a stamp, a stack of papers with a pen, a sealed envelope and a brass key", "Opening picture", aspect="32/15", radius="0px", size="full", hint="A wide picture on a plain background the colour of the page, at least 1900 pixels.", cls="pl-desk"),
        group(paragraph(p.t("subheading", "We are lawyers for people who did not plan on needing one. You will understand everything we send you.", max=180), font_size="large"),
              buttons(button(p.t("cta_primary", "Write to us", max=28), link("contact")), button(p.t("cta_secondary", "What we do", max=28), link("what-we-do"), outline=True)), layout=FLOW, class_name="pl-hero-text"),
        align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="pl-hero")
    c1 = case(p, "sentence", "Crossed-out sentence", "Notwithstanding anything to the contrary contained herein, the Employer shall, in the event of incapacity of the Employee arising from illness or injury, continue to remit the Remuneration for a period not exceeding twelve (12) consecutive weeks.", "If you are ill, you still get paid.")
    c2 = case(p, "sentence-two", "Crossed-out sentence 2", "The Lessee shall surrender the Premises in the condition in which they were received, reasonable wear and tear and damage by the elements excepted, failing which the Deposit shall be forfeited in whole or in part.", "Clean the oven and you get your money back.")
    p.sec("areas", "What we do")
    areas = section(group(heading(p.t("heading", "Six things we know by heart"), font_size="xx-large"), text_link("what-we-do", p.t("link", "All of it, explained", max=40)), align="wide", layout={"type": "flex", "flexWrap": "wrap", "justifyContent": "space-between", "verticalAlignment": "bottom"}, margin={"bottom": sp("60")}),
                    *plates(("work", "home", "family"), ("business", "wills", "fight")), class_name="pl-areas")
    p.sec("numbers", "Numbers")
    nums = section(columns(*[column(paragraph(p.t("item%d_value" % i, v, label="Number %d" % i, max=12), font_size="huge", class_name="pl-num"), paragraph(p.t("item%d_text" % i, x, label="Number %d text" % i, max=120), font_size="large")) for i, (v, x) in enumerate([
        ("1987", "The year Ada Pell got tired of long letters."), ("1 page", "The longest answer you will get from us. The rest goes in the back."), ("7 in 10", "Disputes that end with one letter and no judge.")], 1)], gap=sp("60"), class_name="pl-nums pm-stagger"), bg="surface")
    p.sec("quote", "What people say")
    quote = section(group(paragraph(p.t("quote", "I read the letter from Pell & Rowan to my mother on the phone. She is 84. She said: good, and what is for dinner?", label="Quote", max=240), font_size="xx-large", class_name="pl-quote"), paragraph(p.t("name", "Teo, sold his late father's house", label="Name", max=60), font_size="large", text="muted"), align="wide", layout=FLOW, class_name="pl-voice"), pad="80")
    pages["home"] = [hero, c1, c2, areas, nums, quote, cta(p, "Send us the letter", "The one on the kitchen table. We will tell you what it says, and if you need us at all.")]

    # ----------------------------------------------------------- what we do
    p = Page(s, "what-we-do")
    intro = top(p, "What we do", "Six areas, one way of working: we read it, we explain it, we fix it. If you need something else, we know who to call.")
    p.sec("list", "All areas")
    pages["what-we-do"] = [intro, section(*plates(("work", "home", "family"), ("business", "wills", "fight")), pad="40", class_name="pl-areas"),
                           faq(p, "Not on the list?", [("Do you do criminal law?", "No, but we know two people who do it very well. Call and we give you a name straight away."), ("Can you just read something for me?", "Yes. It is half of what we do. Send it and we tell you the price before we start."), ("Do I need a lawyer at all?", "Often you do not. We say so in the first call, and that call is free.")]),
                           cta(p, "Not sure where you fit?", "Tell us what happened, in any order. Sorting it is our job.")]

    for idx, (key, page, name, line, alt, lead, price, price_for, when, steps, old, new) in enumerate(AREAS):
        d = area[key]
        p = Page(s, page)
        p.sec("area", "The area")
        main = section(columns(
            column(heading(d["name"], 1, font_size="huge"), paragraph(p.t("lead", lead, label="Intro text", max=300), font_size="large"), buttons(button(p.t("button", "Write to us", max=28), link("contact"))), width="54%", vcenter=True),
            column(image(d["img"], d["alt"], aspect="1/1", radius="0px"), width="46%", vcenter=True), vcenter=True, gap=sp("70")), pad="50", class_name="pl-area")
        c = case(p, "sentence", "Crossed-out sentence", old, new)
        p.sec("when", "When to call")
        wh = section(columns(column(heading(p.t("heading", "Call us when"), font_size="xx-large"), width="40%", class_name="pm-stick"), column(group(*[paragraph(p.t("item%d" % i, x, label="Reason %d" % i, max=100), font_size="x-large", class_name="pl-when") for i, x in enumerate(when, 1)], layout=FLOW, class_name="pl-whens"), width="60%"), gap=sp("70")), bg="surface")
        p.sec("steps", "How it goes")
        st = section(heading(p.t("heading", "How it goes"), font_size="xx-large"), columns(*[column(paragraph(p.t("step%d_num" % i, str(i), label="Number %d" % i, max=6), font_size="xx-large", class_name="pl-num"), heading(p.t("step%d_title" % i, t, label="Step %d" % i, max=50), 3, font_size="x-large"), paragraph(p.t("step%d_text" % i, x, label="Step %d text" % i), text="muted"), class_name="pl-step") for i, (t, x) in enumerate(steps, 1)], gap=sp("60"), class_name="pm-stagger"), layout=WIDE)
        p.sec("price", "Fixed price")
        pr = section(group(paragraph(d["price"], font_size="huge", class_name="pl-num"), paragraph(p.t("text", price_for, label="What it covers", max=100), font_size="x-large", class_name="pl-serif"), text_link("fees", p.t("link", "All our fees", max=40)), align="wide", layout=FLOW, class_name="pl-price"), bg="surface", pad="80")
        p.sec("more", "Other areas")
        more = section(heading(p.t("heading", "We also know about"), font_size="xx-large"), *plates([AREAS[(idx + n) % 6][0] for n in (1, 2, 3)]), layout=WIDE, class_name="pl-areas")
        pages[page] = [main, c, wh, st, pr, more]

    # ----------------------------------------------------------- dictionary
    p = Page(s, "dictionary")
    intro = top(p, "Words you should not have to know", "Lawyers love old words. Here are the ones you will meet, and what they mean when nobody is showing off.")
    def words(sid, label, items):
        p.sec(sid, label)
        return group(*[group(heading(p.t("word%d" % i, w, label="Word %d" % i, max=40), 2, font_size="xx-large"), paragraph(p.t("mean%d" % i, m, label="Meaning %d" % i, max=160), font_size="x-large", class_name="pl-serif"), layout=FLOW, class_name="pl-word") for i, (w, m) in enumerate(items, 1)], align="wide", layout=FLOW, class_name="pl-words")
    dic = section(words("words", "Dictionary", [
        ("Affidavit", "You say it happened, and you sign it."), ("Bona fide", "For real."), ("Easement", "Someone else may walk there."), ("Force majeure", "A flood, a war, a strike. Not a hangover."), ("Hereinafter", "From now on."), ("Indemnify", "If it goes wrong, I pay."),
        ("Lien", "They can keep your car until you pay the garage."), ("Notwithstanding", "Even if."), ("Pro bono", "Free. We do it every Tuesday."), ("Retainer", "Money up front, so we pick up the phone."), ("Tort", "You broke it. Not a cake."), ("Without prejudice", "This is an offer, and you may not quote me.")]), pad="50", layout=WIDE)
    p.sec("books", "Missing a word?")
    bk = section(columns(column(p.pic("picture", "books", "Three old books with a small white chess piece on top", aspect="1/1", radius="0px"), width="44%", vcenter=True), column(heading(p.t("heading", "Met a word that is not here?"), font_size="xx-large"), paragraph(p.t("text", "Send it to us. We write back with the meaning, and we add it to the list. The worst one of the year wins a lunch.", max=240), font_size="large"), text_link("contact", p.t("link", "Send a word", max=40)), width="56%", vcenter=True), vcenter=True, gap=sp("70")))
    pages["dictionary"] = [intro, dic, bk, cta(p, "We read so you can sleep", "Send us the page you do not understand. A first look is free.")]

    # --------------------------------------------------------------- people
    p = Page(s, "people")
    intro = top(p, "Four lawyers, one kettle", "We share one floor, one printer and one rule: if your neighbour would not understand it, write it again.")
    p.sec("cups", "Picture")
    cups = group(p.pic("picture", "cups", "Four coffee mugs in a row: red, white, black and cream", "Wide picture", aspect="16/7", radius="0px", size="full", cls="pl-cups"), align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW)
    p.sec("list", "The people")
    lst = section(group(*[group(heading(p.t("name%d" % i, n, label="Name %d" % i, max=40), 2, font_size="xx-large"), group(paragraph(p.t("role%d" % i, r, label="Job %d" % i, max=70), font_size="large"), paragraph(p.t("about%d" % i, x, label="About %d" % i, max=320), text="muted"), layout=FLOW), layout=FLOW, class_name="pl-word pl-person") for i, (n, r, x) in enumerate([
        ("Ada Pell", "Founder. Family and wills. Red mug.", "Ada opened the firm in 1987 with a typewriter and a grudge against long sentences. She has written more than two thousand wills and remembers most of the dogs."),
        ("Jonas Rowan", "Partner. Home and land. White mug.", "Jonas can read a map from 1911 upside down. He once found out that a client's kitchen was in the next town."),
        ("Priya Nair", "Partner. Work and business. Black mug.", "Priya worked for the big companies first, so she knows what their letters really mean. She answers before lunch."),
        ("Leon Abara", "Disputes. Cream mug.", "Leon is the calmest person in any room, which is very annoying for the other side. He plays chess badly and in public.")], 1)], align="wide", layout=FLOW, class_name="pl-words"), pad="70", layout=WIDE)
    pages["people"] = [intro, cups, lst, cta(p, "There is a fifth mug", "It is for whoever comes in next. How do you take it?")]

    # ----------------------------------------------------------------- fees
    p = Page(s, "fees")
    intro = top(p, "What it costs", "You know the price before we start. If it turns out to be more work than we thought, that is our problem.")
    p.sec("list", "Fixed prices")
    fees = section(group(*[group(heading(a(area[c[0]]["page"], area[c[0]]["name"]), 2, font_size="xx-large"), paragraph(p.t("for_%s" % c[0], c[7], label="%s: what it covers" % c[2], max=100), text="muted"), paragraph(area[c[0]]["price"], font_size="xx-large", class_name="pl-num"), layout=FLOW, class_name="pl-word pl-fee pm-hit") for c in AREAS], align="wide", layout=FLOW, class_name="pl-words"), pad="50", layout=WIDE)
    p.sec("cards", "Good to know")
    cards = section(columns(*[column(group(heading(p.t("item%d_title" % i, t, label="Card %d title" % i), 2, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Card %d text" % i)), bg="base", radius=CARD % "0px", padding=box("60"), min_height="100%", layout=FLOW, class_name="pl-card")) for i, (t, x) in enumerate([
        ("The first call is free", "Twenty minutes. Often that is all you need, and we are happy about it."), ("When it takes longer", "Court cannot have a fixed price. Then it is $240 an hour, with a limit that you set."), ("On Tuesdays", "Two hours, no charge, no questions about why. Come in and take a number.")], 1)], gap=sp("40"), class_name="pm-stagger"), bg="surface")
    pages["fees"] = [intro, fees, cards, faq(p, "About money", [("When do I pay?", "Half when we start and half when we finish. For small things, at the end."), ("What if I lose?", "We tell you the risk on paper before you decide. We do not take cases just because they are interesting."), ("Can I pay in parts?", "Yes, up to six months, at no extra cost.")], None), cta(p, "Ask for a price", "Tell us what it is about. You get a number back, not a brochure.", "Ask for a price")]

    # -------------------------------------------------------------- contact
    p = Page(s, "contact")
    p.sec("form", "Contact form")
    cf = section(columns(
        column(heading(p.t("heading", "What happened?"), 1, font_size="huge"), paragraph(p.t("lead", "A few sentences are enough. Please leave out secret details for now. We write back within one working day.", max=280), font_size="large"),
               group(*[group(paragraph(p.t(k + "_label", l, label=l + " label", max=30)), paragraph(v), layout=FLOW, class_name="pl-fact") for k, l, v in [("phone", "Call", biz["phone"]), ("email", "Write", biz["email"]), ("address", "Visit", biz["address"]), ("hours", "Open", biz["hours"])]], layout=FLOW, class_name="pl-facts"), width="52%"),
        column(group(p.form("Send it", "Thank you. It is on our table now. We write back within one working day."), bg="surface", radius=CARD % "0px", padding=box("60"), layout=FLOW, class_name="pl-form"), width="48%"), gap=sp("80")), pad="70", class_name="pl-ask")
    p.sec("bring", "Before you come")
    br = section(columns(column(heading(p.t("heading", "Three things to bring"), font_size="xx-large"), width="40%", class_name="pm-stick"), column(group(*[paragraph(p.t("item%d" % i, x, label="Thing %d" % i, max=120), font_size="x-large", class_name="pl-when") for i, x in enumerate(["The letter, and the envelope it came in", "A list of dates, as far as you remember", "Someone who listens well, if you like"], 1)], layout=FLOW, class_name="pl-whens"), width="60%"), gap=sp("70")), bg="surface")
    pages["contact"] = [cf, br]

    return built(pages, [("home", "Home"), ("what-we-do", "What we do")] + [(c[1], c[2]) for c in AREAS] + [("dictionary", "Dictionary"), ("people", "People"), ("fees", "Fees"), ("contact", "Contact")], head, foot)

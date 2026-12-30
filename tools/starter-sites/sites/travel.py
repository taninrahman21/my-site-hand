"""Travel starter site: "Longway", slow trips by train, boat and foot.

The headline stands behind a mountain, and one day of a trip runs down the
page from sunrise to a sky full of stars, with a line that draws itself. Each
trip is a set of shared slots. Asking for a place is by message; a link to any
booking service can go on the buttons.
"""

from blocks import (Site, button, buttons, column, columns, group, heading, image, paragraph, section, site_title)
from common import check_palette
from kit import link
from premium import CARD, FLOW, Page, a, basics, box, built, face, header, pair, sp, styles, text_link

MANIFEST = {
    "slug": "travel",
    "name": "Travel company",
    "category": "travel",
    "description": "A travel site for people who sell trips, tours or walks. The headline stands behind a mountain and one day runs down the page from sunrise to stars. A page for each trip with its days, price and pictures, the guides, good to know and a form to ask for a place.",
    "version": "1.0.0",
}

PALETTES = [check_palette(p) for p in [
    {"id": "forest", "name": "Forest and sunset", "colors": {
        "base": "#fdf8ee", "surface": "#f5ead6", "accent": "#f6b56a", "contrast": "#16301f",
        "muted": "#56665a", "primary": "#b8410f", "on-primary": "#ffffff"}},
    {"id": "coast", "name": "Coast", "colors": {
        "base": "#fafcfb", "surface": "#e4f0ef", "accent": "#f3cf8b", "contrast": "#0f2f3a",
        "muted": "#4c646b", "primary": "#0b6570", "on-primary": "#ffffff"}},
    {"id": "desert", "name": "Desert", "colors": {
        "base": "#fff9f1", "surface": "#f9e6d2", "accent": "#f0b184", "contrast": "#3a1a10",
        "muted": "#74564a", "primary": "#9c3318", "on-primary": "#ffffff"}},
    {"id": "alpine", "name": "Alpine", "colors": {
        "base": "#fbfcfe", "surface": "#e8eef6", "accent": "#f5b9a0", "contrast": "#14233d",
        "muted": "#51607a", "primary": "#24508f", "on-primary": "#ffffff"}},
    {"id": "moss", "name": "Moss", "colors": {
        "base": "#fbfbf1", "surface": "#ecefd6", "accent": "#e9d06f", "contrast": "#232c12",
        "muted": "#5c654a", "primary": "#47661a", "on-primary": "#ffffff"}},
    {"id": "campfire", "name": "Campfire", "colors": {
        "base": "#14211a", "surface": "#1d2e24", "accent": "#7a4a22", "contrast": "#fbf1df",
        "muted": "#b7c3b4", "primary": "#f6b56a", "on-primary": "#14211a"}},
]]

FAMILJEN = face("Familjen Grotesk", "familjen", "400 700")
FONT_PAIRS = [
    pair("poster", "Railway poster", face("Hepta Slab", "hepta", "600 900", "slab"), FAMILJEN, "800"),
    pair("compass", "Compass", FAMILJEN, FAMILJEN, "700"),
    pair("journal", "Journal", "old-style", FAMILJEN, "600"),
    pair("field", "Field notes", "humanist", "humanist", "700"),
]

STYLES = styles("travel", {"large": ("1.2rem", "1.4rem"), "x-large": ("1.45rem", "1.9rem"),
                           "xx-large": ("2.1rem", "3.9rem"), "huge": ("2.9rem", "7.6rem")},
                wide="1480px", line="1.02", spacing="-0.045em", button_radius="999px", button_pad=("1.05rem", "1.9rem"), weight="700")

NAVIGATION = [
    {"label": "Trips", "page": "trips"},
    {"label": "How we travel", "page": "how-we-travel"},
    {"label": "Guides", "page": "guides"},
    {"label": "Good to know", "page": "good-to-know"},
]

# key, page, name, days, by, price, line, alt, wide picture + alt, lead, days list, picture + alt, picture + alt, months
TRIPS = [
    ("tea", "tea-train", "The Tea Train", "8 days", "Train and foot", "$1,490", "Green hills, slow wheels, a lot of tea.", "A narrow red path between bright green tea bushes",
     "tea-wide", "A wide tea field in the morning mist", "The slowest train in the hills has open doors and a man who sells peanuts. We get off where it is prettiest, which is almost everywhere.",
     [("Day 1", "Arrive, and do nothing", "Shoes off. Dinner is at the long table, and you may fall asleep in it."), ("Day 2", "The blue train", "Six hours, forty tunnels, no hurry."), ("Days 3 and 4", "Between the bushes", "We walk with the pickers in the morning and drink what they picked in the afternoon."), ("Days 5 and 6", "The road down", "By bus, with music. You will know the songs by the second hour."), ("Days 7 and 8", "One more cup", "A last breakfast on the porch, then the night train home.")],
     "tea-road", "A road winding through tea hills under a wide sky", "tea-cup", "A hand holding up a glass of tea in front of snowy mountains", "January to April"),
    ("desert", "desert-road", "The Desert Road", "7 days", "Bus and foot", "$1,320", "Clay towns, spice, and very loud silence.", "A clay town on a hill above palm trees and a river",
     "desert-wide", "An old clay town glowing in the evening sun", "The road goes from the blue town over the mountains and stops where the sand starts. There we get out, and nobody says anything for a while.",
     [("Day 1", "Through the gate", "We meet under the big arch. Get lost first, dinner after."), ("Day 2", "The market", "You learn to smell the difference between four kinds of cumin."), ("Days 3 and 4", "The clay town", "We sleep inside the walls. The stairs are steep and the bread is hot."), ("Days 5 and 6", "Sand", "Two hours on foot, one night outside, more stars than you ordered."), ("Day 7", "Back, with sand in everything", "It will fall out of your books for years.")],
     "arch", "An old town seen through a round brick arch", "spices", "Tall cones of spices at a market stall", "October to March"),
    ("cabins", "red-cabins", "Three Red Cabins", "6 days", "Boat and foot", "$1,680", "Cold water, warm stove, no signal.", "Red and yellow wooden cabins by the water below grey mountains",
     "cabins-wide", "Three wooden cabins on a grassy shore", "Two are red and one is yellow, and people argue about the name every year. There is a stove, a boat, and a fish that has been avoiding us since 2016.",
     [("Day 1", "The last boat", "It leaves at five. Do not miss it, there is really no other boat."), ("Days 2 and 3", "The shore", "Long walks in good socks. Soup at every end."), ("Day 4", "The fish", "We try again."), ("Day 5", "Above the town", "Up through the snow for the view, down for the cinnamon buns."), ("Day 6", "Home", "You will miss the stove by Tuesday.")],
     "snow", "A snowy town between dark water and mountains", "sun", "The sun going down over a calm sea", "May to September"),
    ("high", "high-path", "The High Path", "9 days", "On foot", "$1,890", "Up slowly. Down slower.", "Walking boots on golden grass in front of a snowy mountain",
     "peak-wide", "A snowy peak above a red autumn forest", "You do not have to be fast, you have to like walking. We carry little, sleep in huts, and stop whenever somebody says: look.",
     [("Days 1 and 2", "Getting used to it", "Short walks, big dinners. Your legs are allowed to complain."), ("Days 3 and 4", "The red forest", "Up through the last trees. The hut has eleven beds and one guitar."), ("Days 5 and 6", "The ridge", "The early start, the famous photo, the cold nose."), ("Day 7", "A day of nothing", "Boots off. We mean it."), ("Days 8 and 9", "Down to the lake", "And straight in, for those who dare.")],
     "ridge", "A walker with a red backpack on a snowy ridge", "lake", "A person on a big rock looking out over the mountains", "September to November"),
    ("boats", "two-boats", "Two Small Boats", "5 days", "Rowing boat", "$980", "You row, the river does the rest.", "Two wooden rowing boats on a blue lake",
     "boats-wide", "A deep blue lake below a forest", "Two boats, eight people, and a river that has never hurried in its life. No experience needed. If you can stir soup, you can row.",
     [("Day 1", "Left, right, left", "An hour of going in circles. Then it clicks."), ("Day 2", "The wide water", "Lunch on an island that is ours until three."), ("Day 3", "The village", "They know us there. There will be a dance, and you will be in it."), ("Day 4", "The long day", "Twelve miles, two swims, one very good sleep."), ("Day 5", "The harbour", "We hand back the boats. Somebody always cries.")],
     "sun", "The sun going down over calm water", "lake", "A person on a big rock looking out over the mountains", "June to September"),
    ("engine", "old-engine", "The Old Engine", "4 days", "Steam train", "$760", "Coal, whistles, and grown-ups waving.", "A steam train with red wagons in a green valley",
     "engine-wide", "A steam train crossing a green meadow", "She is almost a hundred years old and climbs better than most of us. You ride in the open wagon and arrive with soot on your nose.",
     [("Day 1", "The engine shed", "Meet the driver, the fireman, and the cat who runs the place."), ("Day 2", "Up the pass", "Six hours to the top. You could walk faster, and you would miss everything."), ("Day 3", "The other side", "A town with one hotel, one bar and one piano."), ("Day 4", "Down again", "They let you pull the whistle. Yes, everyone.")],
     "window", "River and hills seen through a train window", "street", "A steep old street with yellow houses", "May to October"),
]


def build(s: Site):
    pages = {}
    biz = basics(s, "Longway", "Slow trips by train, boat and foot", "(555) 017-2264", "hello@longway.example", "Platform 4, Old Station, Oakford",
                 "Monday to Friday, 9 to 5<br>We answer slower when we are up a mountain", "Office hours")
    WIDE = {"type": "constrained", "contentSize": "1480px"}
    trip = {}
    for i, T in enumerate(TRIPS, 1):
        key, page, name, days, by, price, line, alt, wide, wide_alt = T[:10]
        s.group("site/trip-%s" % key, "site", "Trip %d: %s" % (i, name))
        q = "trip." + key
        hint = "Changes everywhere this trip appears."
        trip[key] = {"page": page, "name": s.text(q + ".name", name, max=40, label="Name", hint=hint), "days": s.text(q + ".days", days, max=24, label="How long", hint=hint), "by": s.text(q + ".by", by, max=40, label="How you travel", hint=hint),
                     "price": s.text(q + ".price", price, max=24, label="Price", hint=hint), "when": s.text(q + ".when", T[16], max=40, label="Months", hint=hint), "line": s.text(q + ".line", line, max=90, label="Short line"),
                     "img": s.image("image:trip." + key, "assets/%s.webp" % {"high": "boots"}.get(key, key), label="Poster picture", hint="A tall picture. The name is printed over the top."), "alt": s.text(q + ".alt", alt, max=160, label="Poster picture description", hint="Describe the picture for people who cannot see it.")}

    def poster(key):
        d = trip[key]
        return column(image(d["img"], d["alt"], aspect="3/4", radius="22px"), group(heading(a(d["page"], d["name"]), 3, font_size="xx-large"), paragraph(d["days"] + " · " + d["price"], font_size="large"), layout=FLOW, class_name="lw-name"), paragraph(d["line"], font_size="large", class_name="lw-line"), class_name="lw-poster pm-hit")

    def posters(*rows):
        return [columns(*[poster(k) for k in r], gap=sp("40"), class_name="lw-posters pm-stagger") for r in rows]

    def top(p, title, lead):
        p.sec("intro", "Introduction")
        return section(group(heading(p.t("heading", title), 1, font_size="huge"), paragraph(p.t("lead", lead, max=260), font_size="large"), align="wide", layout=FLOW, class_name="lw-top"), pad="70", class_name="lw-dawn")

    def cta(p, title, text, label="Ask for a place"):
        p.sec("cta", "Call to action")
        return group(p.pic("picture", "stars", "The milky way above dark trees", "Background picture", aspect="2/1", radius="0px", size="full", cls="lw-back"),
                     group(heading(p.t("heading", title), font_size="huge", align="center"), paragraph(p.t("text", text), font_size="large", align="center"), buttons(button(p.t("button", label, max=32), link("plan-a-trip")), justify="center"), layout=FLOW, class_name="lw-over"),
                     align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="lw-photo lw-night")

    def faq(p, title, items, bg="surface"):
        p.sec("questions", "Questions")
        return section(columns(column(heading(p.t("heading", title), font_size="xx-large"), width="40%", class_name="pm-stick"), column(p.faq(items), width="60%"), gap=sp("70")), bg=bg)

    # ---------------------------------------------------------------- frame
    head = header(s, "Ask for a place", "plan-a-trip", size="x-large", weight="900", cls="lw-head")
    s.group("site/footer", "site", "Footer")
    foot = group(
        columns(
            column(site_title(font_size="xx-large", weight="900"), paragraph(s.text("footer.about", "Small groups, slow trains, good lunches. We have never once hurried.", label="About text")), width="38%"),
            column(heading(s.text("footer.trips_heading", "Trips", max=40, label="Trips heading"), 3, font_size="large", text="base"), paragraph("<br>".join(a(d["page"], d["name"]) for d in trip.values()), class_name="pm-menu")),
            column(heading(s.text("footer.more_heading", "Longway", max=40, label="Links heading"), 3, font_size="large", text="base"),
                   paragraph("<br>".join(a(k, s.text("footer.link_" + k.replace("-", "_"), t, max=40, label="Link: " + t)) for k, t in [("how-we-travel", "How we travel"), ("guides", "Guides"), ("good-to-know", "Good to know"), ("plan-a-trip", "Ask for a place")]), class_name="pm-menu")),
            column(heading(s.text("footer.contact_heading", "The office", max=40, label="Contact heading"), 3, font_size="large", text="base"), paragraph(biz["address"] + "<br>" + biz["phone"] + "<br>" + biz["email"]), paragraph(biz["hours"]), width="26%"),
            gap=sp("50"), class_name="pm-foot"),
        paragraph("© " + biz["name"] + ". " + s.text("footer.legal", "The long way is the nice way.", max=120, label="Small print"), font_size="small", class_name="lw-legal"),
        align="full", bg="contrast", text="base", padding={"top": sp("80"), "bottom": sp("50")}, layout=WIDE, class_name="lw-foot")

    # ----------------------------------------------------------------- home
    p = Page(s, "home")
    p.sec("hero", "Opening")
    hero = group(
        heading(p.t("heading", "Take the long way", max=26, hint="Three or four short words. They stand behind the mountain."), 1, font_size="huge", align="center"),
        p.pic("picture", "mountain", "A snowy peak behind a hillside of red autumn forest", "Mountain picture", aspect="1720/897", radius="0px", size="full", hint="A picture with the sky cut away (see-through), so the words show behind it. PNG or WebP, at least 1700 pixels.", cls="lw-peak"),
        group(paragraph(p.t("subheading", "Small trips by train, boat and foot, for people who look out of the window.", max=140), font_size="large"), buttons(button(p.t("cta_primary", "See the trips", max=28), link("trips"))), layout=FLOW, class_name="lw-hero-text"),
        align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="lw-hero")
    p.sec("trips", "Trips")
    trips = section(group(heading(p.t("heading", "Six ways to be late"), font_size="huge"), text_link("trips", p.t("link", "All trips", max=40)), align="wide", layout={"type": "flex", "flexWrap": "wrap", "justifyContent": "space-between", "verticalAlignment": "bottom"}, margin={"bottom": sp("60")}), *posters(("tea", "desert", "cabins"), ("high", "boats", "engine")))
    p.sec("day", "One day on the way")
    stops = [("6:10", "The first train", "Coffee from a flask. The guard knows our names by now.", "window", "River and hills seen through a train window"), ("9:40", "On foot", "The path starts behind the station. It always does.", "tea-road", "A road winding through green tea hills"), ("13:00", "Lunch, two hours of it", "A blanket, a view, and somebody's grandmother's recipe.", "tea-cup", "A hand holding up a glass of tea in front of the mountains"),
             ("19:45", "The sun does its thing", "Nobody talks. Somebody always claps.", "sun", "The sun going down over a calm sea"), ("22:30", "Lamps out", "Then you see how many there really are.", "stars", "The milky way above dark trees")]
    day = group(heading(p.t("heading", "One day, start to stars"), font_size="huge", align="center"),
                group(*[group(p.pic("stop%d" % i, f, al, "Stop %d picture" % i, aspect="4/5", radius="22px"),
                              group(paragraph(p.t("stop%d_time" % i, tm, label="Time %d" % i, max=12), font_size="huge", class_name="lw-time"), heading(p.t("stop%d_title" % i, t, label="Stop %d" % i, max=50), 3, font_size="x-large"), paragraph(p.t("stop%d_text" % i, x, label="Stop %d text" % i, max=160), font_size="large"), layout=FLOW, class_name="lw-say"),
                              layout=FLOW, class_name="lw-stop") for i, (tm, t, x, f, al) in enumerate(stops, 1)], layout=FLOW, class_name="lw-route"),
                align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="lw-day")
    p.sec("why", "Why slow")
    why = section(heading(p.t("heading", "What you get for going slow"), font_size="xx-large"), columns(*[column(paragraph(p.t("item%d_value" % i, v, label="Big word %d" % i, max=14), font_size="huge", class_name="lw-big"), paragraph(p.t("item%d_text" % i, x, label="Text %d" % i, max=140), font_size="large")) for i, (v, x) in enumerate([
        ("12", "People at most. You will know everyone by the second soup."), ("0", "Flights between stops. The way there is the trip."), ("1 bag", "Per person. If you cannot carry it, you do not need it.")], 1)], gap=sp("60"), class_name="pm-stagger"), layout=WIDE)
    p.sec("quote", "What people say")
    quote = section(columns(column(p.pic("picture", "boots", "Walking boots on golden grass in front of a snowy mountain", aspect="4/5", radius="22px", cls="pm-zoom"), width="40%", vcenter=True), column(paragraph(p.t("quote", "I took eleven books. I read four pages. I looked out of the window for eight days.", label="Quote", max=220), font_size="xx-large", class_name="lw-quote"), paragraph(p.t("name", "Henrik, The Tea Train", label="Name", max=60), font_size="large"), width="60%", vcenter=True), vcenter=True, gap=sp("80")), bg="surface")
    pages["home"] = [hero, trips, day, why, quote, cta(p, "Come along", "Twelve seats a trip. Tell us which window you want.")]

    # ---------------------------------------------------------------- trips
    p = Page(s, "trips")
    intro = top(p, "Pick a window", "Six trips, four to nine days. All of them small, all of them slow, all of them with proper lunches.")
    p.sec("list", "All trips")
    pages["trips"] = [intro, section(*posters(("tea", "desert", "cabins"), ("high", "boats", "engine")), pad="50"), faq(p, "Which one is for me?", [("I am not very fit", "The Tea Train and The Old Engine. The hardest part is the stairs to the platform."), ("I want to be alone", "Three Red Cabins, in September. Eight people come, and you will see them at dinner."), ("I am bringing a teenager", "Two Small Boats. They complain on day one and cry on day five.")]), cta(p, "Still looking?", "Tell us what you liked last time. We are good at guessing.")]

    for idx, T in enumerate(TRIPS):
        key, page, name, _d, _b, _p, _l, _a, wide, wide_alt, lead, plan, f1, a1, f2, a2, _w = T
        d = trip[key]
        p = Page(s, page)
        p.sec("trip", "The trip")
        main = group(p.pic("picture", wide, wide_alt, "Wide picture", aspect="2/1", radius="0px", size="full", hint="A wide picture, at least 1800 pixels.", cls="lw-back"), group(heading(d["name"], 1, font_size="huge", align="center"), layout=FLOW, class_name="lw-over"), align="full", margin={"top": "0", "bottom": "0"}, layout=FLOW, class_name="lw-photo")
        p.sec("facts", "In short")
        facts = section(group(*[group(paragraph(p.t(k + "_label", l, label=l + " label", max=30), text="muted"), paragraph(v, font_size="x-large", class_name="lw-slab"), layout=FLOW) for k, l, v in (("days", "How long", d["days"]), ("by", "How", d["by"]), ("when", "When", d["when"]), ("price", "From", d["price"]))], align="wide", layout=FLOW, class_name="lw-facts"),
                        columns(column(paragraph(p.t("lead", lead, label="Intro text", max=320), font_size="xx-large", class_name="lw-quote"), width="68%"), column(buttons(button(p.t("button", "Ask for a place", max=28), link("plan-a-trip")))), gap=sp("70"), class_name="lw-lead"), pad="60")
        p.sec("days", "Day by day")
        dd = section(columns(column(heading(p.t("heading", "Day by day"), font_size="xx-large"), p.pic("picture1", f1, a1, "Picture", aspect="4/5", radius="22px", cls="lw-side"), width="42%", class_name="pm-stick"),
                             column(group(*[group(paragraph(p.t("day%d" % i, n, label="Day %d" % i, max=24), class_name="lw-tag"), heading(p.t("day%d_title" % i, t, label="Day %d title" % i, max=50), 3, font_size="x-large"), paragraph(p.t("day%d_text" % i, x, label="Day %d text" % i, max=200), font_size="large", text="muted"), layout=FLOW, class_name="lw-leg") for i, (n, t, x) in enumerate(plan, 1)], layout=FLOW, class_name="lw-legs"), width="58%"), gap=sp("80")), bg="surface", layout=WIDE)
        p.sec("inside", "What is in the price")
        ins = section(columns(column(p.pic("picture", f2, a2, aspect="4/5", radius="22px", cls="pm-zoom"), width="42%", vcenter=True),
                              column(heading(p.t("heading", "It is all in there"), font_size="xx-large"), group(*[paragraph(p.t("item%d" % i, x, label="Included %d" % i, max=100), font_size="large", class_name="lw-tick") for i, x in enumerate(["Every bed, every train, every boat", "Breakfast, lunch, and dinner on most nights", "A guide who has done it at least twenty times", "Tea at strange hours"], 1)], layout=FLOW, class_name="lw-ticks"), paragraph(p.t("not", "Not in the price: getting to the start, insurance, and the third dessert.", label="Not included", max=160), text="muted"), width="58%", vcenter=True), vcenter=True, gap=sp("80")))
        p.sec("more", "Other trips")
        more = section(heading(p.t("heading", "Or go somewhere else"), font_size="xx-large"), *posters([TRIPS[(idx + n) % 6][0] for n in (1, 2, 3)]), layout=WIDE, pad="70")
        pages[page] = [main, facts, dd, ins, more]

    # -------------------------------------------------------- how we travel
    p = Page(s, "how-we-travel")
    intro = top(p, "The way there is the trip", "We started because of a missed plane. The train took two days longer and was the best part.")
    p.sec("ways", "Three ways")
    ways = section(*[columns(column(p.pic("item%d" % i, f, al, "Picture %d" % i, aspect="4/5", radius="22px", cls="pm-zoom"), width="44%", vcenter=True), column(heading(p.t("item%d_title" % i, t, label="Way %d" % i, max=40), 2, font_size="huge"), paragraph(p.t("item%d_text" % i, x, label="Way %d text" % i, max=300), font_size="large"), width="56%", vcenter=True), vcenter=True, gap=sp("80"), class_name="lw-way") for i, (t, x, f, al) in enumerate([
        ("By train", "You can stand up, eat an egg, and meet a stranger. We book window seats, all of them, and swap at lunch.", "engine", "A steam train with red wagons in a green valley"), ("By boat", "Small ones, that know the harbour master. If the weather says no, we play cards and go tomorrow.", "boats", "Two wooden rowing boats on a blue lake"), ("On foot", "Ten miles on a big day, four on a small one. A car takes the bags, so you only carry the biscuits.", "ridge", "A walker with a red backpack on a snowy ridge")], 1)], pad="50")
    pages["how-we-travel"] = [intro, ways, faq(p, "But is it not...", [("Slow?", "Yes. That is what you are paying for."), ("Uncomfortable?", "Beds are real beds. Two nights a trip are simpler, and they are the ones people talk about later."), ("Better for the planet?", "Much better than flying, though not perfect. We count it for each trip and tell you the number if you ask.")]), cta(p, "Miss a plane with us", "On purpose, this time.")]

    # --------------------------------------------------------------- guides
    p = Page(s, "guides")
    intro = top(p, "They know a shortcut", "And they will not tell you. Four guides, all of whom came along as guests first.")
    p.sec("list", "The guides")
    lst = section(group(*[group(heading(p.t("name%d" % i, n, label="Name %d" % i, max=40), 2, font_size="xx-large"), group(paragraph(p.t("role%d" % i, r, label="Trips %d" % i, max=70), font_size="large", class_name="lw-tag"), paragraph(p.t("about%d" % i, x, label="About %d" % i, max=320), font_size="large", text="muted"), layout=FLOW), layout=FLOW, class_name="lw-person") for i, (n, r, x) in enumerate([
        ("Noor Haddad", "The Desert Road", "Noor can find north with a teaspoon. She packs one spare scarf for whoever forgot theirs, and someone always did."),
        ("Tomasz Zielny", "The Tea Train, The Old Engine", "Tomasz has a timetable from 1974 and believes it still applies. So far he is mostly right."),
        ("Ingrid Moe", "Three Red Cabins, Two Small Boats", "Ingrid grew up on a boat and finds land a bit stiff. Her soup is the reason people come back."),
        ("Pasang Lama", "The High Path", "Pasang walks at the back, always. He says the front is for people who are not looking.")], 1)], align="wide", layout=FLOW, class_name="lw-people"), pad="50", layout=WIDE)
    p.sec("join", "Become a guide")
    jb = section(columns(column(p.pic("picture", "street", "A steep old street with yellow houses", aspect="4/5", radius="22px", cls="pm-zoom"), width="42%", vcenter=True), column(heading(p.t("heading", "We need one more"), font_size="xx-large"), paragraph(p.t("text", "Somebody who likes people before coffee, knows a few songs, and never says: hurry up. Come on a trip first, on us.", max=300), font_size="large"), text_link("plan-a-trip", p.t("link", "Write to us", max=40)), width="58%", vcenter=True), vcenter=True, gap=sp("80")), bg="surface")
    pages["guides"] = [intro, lst, jb, cta(p, "Walk with them", "They are nicer than the map.")]

    # --------------------------------------------------------- good to know
    p = Page(s, "good-to-know")
    intro = top(p, "Before you pack", "The short version: bring good shoes, one bag, and a book you will not read.")
    p.sec("pack", "What to pack")
    pack = section(columns(*[column(group(heading(p.t("item%d_title" % i, t, label="Card %d title" % i), 2, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Card %d text" % i), font_size="large"), bg="surface", radius=CARD % "22px", padding=box("60"), min_height="100%", layout=FLOW, class_name="lw-card")) for i, (t, x) in enumerate([
        ("In the bag", "Shoes you have already argued with. A warm layer, a rain layer, a swimsuit. A cup."), ("Not in the bag", "A hair dryer, a drone, and more than two pairs of trousers. You will wear one."), ("In your pocket", "Your passport, some small coins, and biscuits for the guard.")], 1)], gap=sp("40"), class_name="pm-stagger"), pad="40")
    p.sec("money", "Money")
    money = section(columns(column(heading(p.t("heading", "How paying works"), font_size="xx-large"), width="40%", class_name="pm-stick"), column(group(*[group(paragraph(p.t("item%d" % i, n, label="Step %d" % i, max=24), class_name="lw-tag"), heading(p.t("item%d_title" % i, t, label="Step %d title" % i, max=60), 3, font_size="x-large"), paragraph(p.t("item%d_text" % i, x, label="Step %d text" % i, max=200), font_size="large", text="muted"), layout=FLOW, class_name="lw-leg") for i, (n, t, x) in enumerate([
        ("Today", "You ask for a place", "It costs nothing. We hold it for a week."), ("This week", "You pay a fifth", "That is when the window seat is yours."), ("Two months before", "You pay the rest", "In one go or in three parts, as you like."), ("If you cannot come", "We are kind about it", "Until two months before, you get everything back. After that, you can give your place to a friend.")], 1)], layout=FLOW, class_name="lw-legs"), width="60%"), gap=sp("80")), bg="surface")
    pages["good-to-know"] = [intro, pack, money, faq(p, "People also ask", [("I am coming alone. Is that strange?", "Half of every group comes alone. By lunch nobody remembers who."), ("I do not eat meat, or fish, or nuts", "Tell us when you book and we cook for you. Properly, not a sad salad."), ("Do I need insurance?", "Yes, one that covers illness and getting home. We do not sell it, but we can tell you what to look for."), ("What if it rains?", "Then it rains. We know the good cafes.")], None), cta(p, "Ready when you are", "The next train leaves soon. There is always a next train.")]

    # --------------------------------------------------------- plan a trip
    p = Page(s, "plan-a-trip")
    p.sec("form", "Ask for a place")
    pf = section(columns(
        column(heading(p.t("heading", "Window or aisle?"), 1, font_size="huge"), paragraph(p.t("lead", "Tell us which trip, which month and how many of you. We write back within two days, and we hold your place for a week.", max=280), font_size="large"),
               group(*[group(paragraph(p.t(k + "_label", l, label=l + " label", max=30)), paragraph(v), layout=FLOW, class_name="lw-fact") for k, l, v in [("phone", "Call", biz["phone"]), ("email", "Write", biz["email"]), ("address", "Find us", biz["address"]), ("hours", "Open", biz["hours"])]], layout=FLOW, class_name="lw-contact"), width="52%"),
        column(group(p.form("Ask for a place", "Got it. Put the kettle on, we write back within two days."), bg="base", radius=CARD % "22px", padding=box("60"), layout=FLOW, class_name="lw-form"), width="48%"), gap=sp("80")), pad="70", class_name="lw-dawn")
    p.sec("list", "The trips")
    ls = section(group(*[group(heading(a(d["page"], d["name"]), 2, font_size="xx-large"), paragraph(d["when"], text="muted", font_size="large"), paragraph(d["price"], font_size="x-large", class_name="lw-slab"), layout=FLOW, class_name="lw-row pm-hit") for d in trip.values()], align="wide", layout=FLOW, class_name="lw-rows"))
    pages["plan-a-trip"] = [pf, ls]

    return built(pages, [("home", "Home"), ("trips", "Trips")] + [(T[1], T[2]) for T in TRIPS] + [("how-we-travel", "How we travel"), ("guides", "Guides"), ("good-to-know", "Good to know"), ("plan-a-trip", "Ask for a place")], head, foot)

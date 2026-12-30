"""
Shared section library: sections a user (or AI) can add to any page of any
starter site. Dev tooling only; build.py writes /starter-sites/_library/.

Every section is built on the placeholder page "s" with section id "x", so
all its slot ids start with "s.x" (or "image:s.x"). The plugin rewrites that
prefix per instance, e.g. "home.x3.heading", when a section is added.

Sections only use the shared preset slugs (base, surface, primary...), so they
take on each starter site's palette, fonts and corners automatically.
"""

from blocks import card, column, columns, group, heading, paragraph, section, void
from kit import faq, features, image_text, pricing, stats, steps, team, testimonial
from sections import cta_band

PAGE = "s"
SID = "x"


def text_block(s):
    s.group("s/x", "s", "Text")
    return section(
        group(
            heading(s.text("s.x.heading", "A few words about us")),
            paragraph(s.rich("s.x.body", "Tell visitors what makes you different, in your own words. <strong>Keep it short and specific.</strong>", label="Text")),
            layout={"type": "constrained", "contentSize": "760px"},
        ),
    )


def late(kind, **attrs):
    """A piece the plugin draws once its values are known (Section_Elements)."""
    return void("msh/el", dict({"type": kind}, **attrs))


def page_title(s):
    s.group("s/x", "s", "Page title")
    return section(
        group(
            heading(s.text("s.x.heading", "Page title"), 1, font_size="xx-large"),
            paragraph(s.text("s.x.lead", "One or two sentences that say what this page is about."), text="muted", font_size="large"),
            align="wide", layout={"type": "constrained", "contentSize": "760px", "justifyContent": "left"},
        ),
        bg="surface", pad="70",
    )


def headed(s, head, text, inner, width="960px"):
    return section(
        group(
            heading(s.text("s.x.heading", head), align="center"),
            paragraph(s.text("s.x.intro", text), align="center", text="muted", font_size="large"),
            layout={"type": "constrained", "contentSize": "680px"},
        ),
        group(inner, align="wide", layout={"type": "constrained", "contentSize": width}),
    )


def video(s):
    s.group("s/x", "s", "Video")
    return headed(s, "See it for yourself", "A short film says more than a page of text.",
                  late("video", url=s.slot("s.x.video", "", type="url", label="Video", hint="A YouTube or Vimeo address, or a video file.")))


def gallery(s):
    s.group("s/x", "s", "Gallery")
    return headed(s, "A look around", "A few pictures of our work.",
                  late("gallery", images=s.slot("s.x.pictures", "", type="images", label="Pictures")), "1200px")


def map_section(s):
    s.group("s/x", "s", "Map")
    return headed(s, "Find us", "Come and say hello.",
                  late("map", address=s.text("s.x.address", "", max=120, label="Map address", hint="Leave empty to use the address in your business details."),
                       **{"or": "{{biz.address}}"}), "1200px")


def contact_form(s):
    s.group("s/x", "s", "Contact form")
    return section(columns(
        column(
            heading(s.text("s.x.heading", "Send us a message")),
            paragraph(s.text("s.x.body", "Tell us what you need and we will get back to you."), text="muted", font_size="large"),
            paragraph("{{biz.phone}}<br>{{biz.email}}<br>{{biz.address}}"),
            width="40%",
        ),
        column(card(
            late("form",
                 to=s.text("s.x.to", "", max=100, label="Send messages to", hint="An email address. Leave empty to use the one WordPress has for your site."),
                 button=s.text("s.x.button", "Send message", max=40, label="Form button"),
                 thanks=s.text("s.x.thanks", "Thank you. Your message is on its way and we will reply soon.", max=200, label="Message after sending")),
            bg="surface",
        ), width="60%"),
        gap="var:preset|spacing|60",
    ))


LIBRARY = [
    ("page_title", "Page title", "A large title with a short text, for the top of a page.", page_title),
    ("features", "Three features", "Three cards with a heading and a short text.",
     lambda s: features(s, PAGE, SID, "Three features", "Why choose us", "What makes us different",
                        "A short line that sums up why people pick you.",
                        [("Friendly experts", "Real people who know their work and explain it clearly."),
                         ("Fair prices", "Clear prices up front, with no surprises later."),
                         ("Here for you", "Quick replies and help whenever you need it.")])),
    ("steps", "How it works", "Three numbered steps.",
     lambda s: steps(s, PAGE, SID, "How it works", "How it works",
                     [("Get in touch", "Tell us what you need. We reply within one working day."),
                      ("Make a plan", "We agree what happens next, when, and what it costs."),
                      ("Done", "We do the work and check that you are happy with it.")])),
    ("stats", "Numbers", "Four big numbers with captions.",
     lambda s: stats(s, PAGE, SID, [("10+", "years in business"), ("500+", "happy customers"),
                                    ("4.9/5", "average review"), ("24h", "reply time")], label="Numbers")),
    ("testimonial", "Testimonial", "A customer quote.",
     lambda s: testimonial(s, PAGE, "Friendly, quick and great value. I would recommend them to anyone.",
                           "A happy customer", sid=SID)),
    ("faq", "Questions", "Four questions and answers that open and close.",
     lambda s: faq(s, PAGE, SID, "Frequently asked questions",
                   [("How do I get started?", "Get in touch by phone or email and we will take it from there."),
                    ("How much does it cost?", "Prices depend on what you need. <strong>Ask us for a free quote.</strong>"),
                    ("How long does it take?", "Most work starts within a week. We give you a clear timeline up front."),
                    ("Can I change my mind?", "Yes. Talk to us and we will find a fair solution.")])),
    ("pricing", "Pricing", "Three plans with prices; one can be highlighted.",
     lambda s: pricing(s, PAGE, SID, "Pricing", "Pricing", "Simple, honest prices",
                       "Choose the option that fits you best.",
                       [("Basic", "$49", "per month", "The essentials<br>Email support", "Choose Basic", False),
                        ("Standard", "$99", "per month", "Everything in Basic<br>Priority support<br>Monthly review", "Choose Standard", True),
                        ("Premium", "$199", "per month", "Everything in Standard<br>Dedicated contact", "Choose Premium", False)],
                       cta_page="-last")),
    ("team", "Team", "Three people with a role and a short bio.",
     lambda s: team(s, PAGE, SID, "Meet the team", "The people behind the work.",
                    [("Alex Morgan", "Founder", "Started the business and still looks after every customer personally."),
                     ("Sam Lee", "Team lead", "Keeps everything running smoothly and on time."),
                     ("Jordan Kay", "Specialist", "Brings years of experience and a lot of patience.")])),
    ("image_text", "Image and text", "An image beside a heading, text and a button.",
     lambda s: image_text(s, PAGE, SID, "Image and text", "Our story", "Built on care and good work",
                          "A short paragraph about you, your story or one thing you do especially well. <strong>Make it personal.</strong>",
                          ("lib:assets/feature.webp", "Illustration of abstract shapes, a plant and a sunny window"),
                          btn=("Get in touch", "-last"))),
    ("cta", "Call to action", "A full-width coloured band with a button.",
     lambda s: cta_band(s, "s.x", "Ready to get started?", "Get in touch today. We would love to hear from you.", "Contact us", "-last")),
    ("text", "Text", "A heading and a paragraph.", text_block),
    ("video", "Video", "A YouTube, Vimeo or uploaded video.", video),
    ("gallery", "Gallery", "Several pictures in a grid.", gallery),
    ("map", "Map", "A Google map of the business address.", map_section),
    ("contact_form", "Contact form", "Name, email and message, next to the contact details.", contact_form),
]

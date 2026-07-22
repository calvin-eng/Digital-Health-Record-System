"""Generate DHRS Brand Guidelines PDF."""
from reportlab.lib.pagesizes import A4
from reportlab.lib.units import mm, cm
from reportlab.lib.colors import HexColor, white, black
from reportlab.platypus import (
    SimpleDocTemplate, Paragraph, Spacer, Image as RLImage,
    Table, TableStyle, PageBreak, Flowable
)
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.enums import TA_LEFT, TA_CENTER
import os

OUTPUT = os.path.join(os.path.dirname(__file__), "brand-guidelines.pdf")
LOGO_DIR = os.path.join(os.path.dirname(__file__), "logo")

# Colors
PURPLE = HexColor("#7C3AED")
PURPLE_DARK = HexColor("#5B21B6")
TEAL = HexColor("#0D9488")
AMBER = HexColor("#F59E0B")
GRAY50 = HexColor("#F9FAFB")
GRAY900 = HexColor("#111827")
GRAY500 = HexColor("#6B7280")
WHITE = white
SUCCESS = HexColor("#10B981")
DANGER = HexColor("#EF4444")
INFO = HexColor("#3B82F6")

class ColorSwatch(Flowable):
    """A colored rectangle with label."""
    def __init__(self, width, height, color, label, hex_val):
        Flowable.__init__(self)
        self.width = width
        self.height = height
        self.color = color
        self.label = label
        self.hex_val = hex_val

    def draw(self):
        self.canv.setFillColor(self.color)
        self.canv.roundRect(0, 20, self.width, self.height - 20, 4, fill=1, stroke=0)
        self.canv.setFillColor(GRAY900)
        self.canv.setFont("Helvetica-Bold", 9)
        self.canv.drawString(4, 6, self.label)
        self.canv.setFont("Helvetica", 8)
        self.canv.drawString(4, 0, self.hex_val)

def build_pdf():
    doc = SimpleDocTemplate(
        OUTPUT,
        pagesize=A4,
        leftMargin=20*mm,
        rightMargin=20*mm,
        topMargin=20*mm,
        bottomMargin=20*mm
    )

    styles = getSampleStyleSheet()
    styles.add(ParagraphStyle(
        "Title1", fontName="Helvetica-Bold", fontSize=28,
        textColor=PURPLE, spaceAfter=6, spaceBefore=0
    ))
    styles.add(ParagraphStyle(
        "Subtitle", fontName="Helvetica", fontSize=14,
        textColor=TEAL, spaceAfter=20, spaceBefore=0
    ))
    styles.add(ParagraphStyle(
        "H2", fontName="Helvetica-Bold", fontSize=18,
        textColor=PURPLE_DARK, spaceAfter=10, spaceBefore=20,
        borderWidth=0, borderPadding=0,
    ))
    styles.add(ParagraphStyle(
        "H3", fontName="Helvetica-Bold", fontSize=13,
        textColor=GRAY900, spaceAfter=6, spaceBefore=14
    ))
    styles.add(ParagraphStyle(
        "Body", fontName="Helvetica", fontSize=10,
        textColor=GRAY900, leading=15, spaceAfter=6
    ))
    styles.add(ParagraphStyle(
        "BodyBold", fontName="Helvetica-Bold", fontSize=10,
        textColor=GRAY900, leading=15, spaceAfter=6
    ))
    styles.add(ParagraphStyle(
        "BulletItem", fontName="Helvetica", fontSize=10,
        textColor=GRAY900, leading=15, leftIndent=15,
        spaceAfter=3, bulletIndent=5
    ))
    styles.add(ParagraphStyle(
        "Caption", fontName="Helvetica-Oblique", fontSize=8,
        textColor=GRAY500, spaceAfter=8, spaceBefore=2
    ))

    elements = []

    # ── Cover Page ──
    elements.append(Spacer(1, 80*mm))
    elements.append(Paragraph("DHRS", styles["Title1"]))
    elements.append(Paragraph("Digital Health Record System", styles["Subtitle"]))
    elements.append(Spacer(1, 10*mm))
    elements.append(Paragraph("Brand Guidelines", ParagraphStyle(
        "CoverBig", fontName="Helvetica-Bold", fontSize=36, textColor=PURPLE
    )))
    elements.append(Spacer(1, 8*mm))
    elements.append(Paragraph("Version 1.0", styles["Body"]))
    elements.append(Spacer(1, 30*mm))

    # Try to add logo image
    logo_png = os.path.join(LOGO_DIR, "dhrs-logo-icon.png")
    if os.path.exists(logo_png):
        elements.append(RLImage(logo_png, width=80*mm, height=80*mm))

    elements.append(PageBreak())

    # ── Table of Contents ──
    elements.append(Paragraph("Table of Contents", styles["H2"]))
    toc_items = [
        "1. Brand Overview",
        "2. Logo & Variations",
        "3. Color Palette",
        "4. Typography",
        "5. Iconography",
        "6. Logo Usage Guidelines",
        "7. Application in Context",
        "8. Dark Mode",
        "9. Accessibility",
    ]
    for item in toc_items:
        elements.append(Paragraph(item, styles["Body"]))
    elements.append(PageBreak())

    # ── 1. Brand Overview ──
    elements.append(Paragraph("1. Brand Overview", styles["H2"]))
    elements.append(Paragraph(
        "DHRS (Digital Health Record System) is a comprehensive healthcare platform focused on "
        "Maternal and Child Health (MCH). It serves hospitals, clinics, and community health workers "
        "in managing antenatal care, delivery, postnatal care, immunization, child growth monitoring, "
        "nutrition, and overall maternal-child healthcare records.",
        styles["Body"]
    ))
    elements.append(Spacer(1, 4*mm))
    elements.append(Paragraph("Brand Values", styles["H3"]))
    values = [
        "<b>Trust</b> – Secure, reliable health data management",
        "<b>Compassion</b> – Caring for mothers and children",
        "<b>Modern Healthcare</b> – Evidence-based digital health tools",
        "<b>Digital Innovation</b> – Cutting-edge technology for health workers",
        "<b>Simplicity</b> – Easy to use, designed for real-world workflows",
        "<b>Security</b> – Data protection and patient privacy",
        "<b>Family Care</b> – Holistic family-centered health management",
    ]
    for v in values:
        elements.append(Paragraph(f"• {v}", styles["BulletItem"]))
    elements.append(PageBreak())

    # ── 2. Logo & Variations ──
    elements.append(Paragraph("2. Logo & Variations", styles["H2"]))
    elements.append(Paragraph(
        "The DHRS logo combines a protective shield, medical cross, mother-and-child silhouette, "
        "and a heart with an ECG pulse to represent trusted, compassionate digital maternal-child healthcare. "
        "The purple primary conveys professionalism and trust; the teal secondary represents health and vitality.",
        styles["Body"]
    ))

    elements.append(Paragraph("Logo Variations", styles["H3"]))
    logo_variants = [
        ("Full Logo", "dhrs-logo-full.png"),
        ("Icon Only", "dhrs-logo-icon.png"),
        ("Horizontal", "dhrs-logo-horizontal.png"),
        ("Vertical", "dhrs-logo-vertical.png"),
        ("Monochrome", "dhrs-logo-monochrome.png"),
        ("White", "dhrs-logo-white.png"),
        ("Dark", "dhrs-logo-dark.png"),
    ]
    for label, fname in logo_variants:
        path = os.path.join(LOGO_DIR, fname)
        if os.path.exists(path):
            elements.append(Paragraph(label, styles["BodyBold"]))
            try:
                elements.append(RLImage(path, width=100*mm, height=100*mm))
            except Exception:
                elements.append(Paragraph(f"  ({fname})", styles["Caption"]))
            elements.append(Spacer(1, 2*mm))

    elements.append(PageBreak())

    # ── 3. Color Palette ──
    elements.append(Paragraph("3. Color Palette", styles["H2"]))
    elements.append(Paragraph("Primary Colors", styles["H3"]))

    swatches_data = [
        [ColorSwatch(38*mm, 25*mm, PURPLE, "Primary Purple", "#7C3AED"),
         ColorSwatch(38*mm, 25*mm, PURPLE_DARK, "Primary Dark", "#5B21B6"),
         ColorSwatch(38*mm, 25*mm, TEAL, "Secondary Teal", "#0D9488")],
    ]
    swatch_table = Table(swatches_data, colWidths=[42*mm, 42*mm, 42*mm])
    swatch_table.setStyle(TableStyle([
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("LEFTPADDING", (0, 0), (-1, -1), 0),
        ("RIGHTPADDING", (0, 0), (-1, -1), 4*mm),
    ]))
    elements.append(swatch_table)
    elements.append(Spacer(1, 4*mm))

    elements.append(Paragraph("Semantic Colors", styles["H3"]))
    sem_swatches = [
        [ColorSwatch(28*mm, 25*mm, SUCCESS, "Success", "#10B981"),
         ColorSwatch(28*mm, 25*mm, AMBER, "Warning", "#F59E0B"),
         ColorSwatch(28*mm, 25*mm, DANGER, "Danger", "#EF4444"),
         ColorSwatch(28*mm, 25*mm, INFO, "Info", "#3B82F6")],
    ]
    sem_table = Table(sem_swatches, colWidths=[32*mm, 32*mm, 32*mm, 32*mm])
    sem_table.setStyle(TableStyle([
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("LEFTPADDING", (0, 0), (-1, -1), 0),
        ("RIGHTPADDING", (0, 0), (-1, -1), 3*mm),
    ]))
    elements.append(sem_table)
    elements.append(Spacer(1, 4*mm))

    elements.append(Paragraph("Neutral Colors", styles["H3"]))
    neut_swatches = [
        [ColorSwatch(28*mm, 25*mm, GRAY50, "Background", "#F9FAFB"),
         ColorSwatch(28*mm, 25*mm, WHITE, "Surface", "#FFFFFF"),
         ColorSwatch(28*mm, 25*mm, GRAY500, "Text Sec.", "#6B7280"),
         ColorSwatch(28*mm, 25*mm, GRAY900, "Text Prim.", "#111827")],
    ]
    neut_table = Table(neut_swatches, colWidths=[32*mm, 32*mm, 32*mm, 32*mm])
    neut_table.setStyle(TableStyle([
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("LEFTPADDING", (0, 0), (-1, -1), 0),
        ("RIGHTPADDING", (0, 0), (-1, -1), 3*mm),
    ]))
    elements.append(neut_table)

    elements.append(PageBreak())

    # ── 4. Typography ──
    elements.append(Paragraph("4. Typography", styles["H2"]))
    elements.append(Paragraph("Primary Typeface: Inter", styles["H3"]))
    elements.append(Paragraph(
        "Inter is a variable font designed for computer screens. It features excellent legibility "
        "at small sizes with a clean, modern appearance suitable for healthcare applications.",
        styles["Body"]
    ))
    elements.append(Paragraph(
        "<b>Google Fonts:</b> Inter (300, 400, 500, 600, 700)",
        styles["Body"]
    ))
    elements.append(Spacer(1, 3*mm))
    elements.append(Paragraph("Monospace: JetBrains Mono", styles["H3"]))
    elements.append(Paragraph(
        "Used for medical codes, patient IDs, and data tables where monospaced alignment is required.",
        styles["Body"]
    ))
    elements.append(Spacer(1, 3*mm))

    type_data = [
        [Paragraph("<b>Element</b>", styles["BodyBold"]),
         Paragraph("<b>Size</b>", styles["BodyBold"]),
         Paragraph("<b>Weight</b>", styles["BodyBold"]),
         Paragraph("<b>Usage</b>", styles["BodyBold"])],
        ["Logo", "48px / 3rem", "Bold 700", "Brand wordmark"],
        ["H1", "32px / 2rem", "Bold 700", "Page titles"],
        ["H2", "24px / 1.5rem", "Semibold 600", "Section headings"],
        ["H3", "20px / 1.25rem", "Semibold 600", "Card titles"],
        ["Body", "16px / 1rem", "Regular 400", "Paragraphs"],
        ["Body Small", "14px / 0.875rem", "Regular 400", "Secondary text"],
        ["Caption", "12px / 0.75rem", "Regular 400", "Labels, timestamps"],
        ["Button", "14px / 0.875rem", "Medium 500", "All buttons"],
        ["Form Label", "14px / 0.875rem", "Medium 500", "Field labels"],
    ]
    type_table = Table(type_data, colWidths=[30*mm, 30*mm, 30*mm, 55*mm])
    type_table.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (-1, 0), PURPLE),
        ("TEXTCOLOR", (0, 0), (-1, 0), WHITE),
        ("FONTNAME", (0, 0), (-1, 0), "Helvetica-Bold"),
        ("FONTSIZE", (0, 0), (-1, -1), 9),
        ("ALIGN", (0, 0), (-1, -1), "LEFT"),
        ("VALIGN", (0, 0), (-1, -1), "MIDDLE"),
        ("GRID", (0, 0), (-1, -1), 0.5, GRAY500),
        ("ROWBACKGROUNDS", (0, 1), (-1, -1), [WHITE, GRAY50]),
        ("TOPPADDING", (0, 0), (-1, -1), 4),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 4),
        ("LEFTPADDING", (0, 0), (-1, -1), 6),
    ]))
    elements.append(type_table)

    elements.append(PageBreak())

    # ── 5. Iconography ──
    elements.append(Paragraph("5. Iconography", styles["H2"]))
    elements.append(Paragraph(
        "Use Material Design Icons (Material Community) throughout the application for consistency. "
        "Icons should be outlined (not filled) except for active navigation states.",
        styles["Body"]
    ))
    elements.append(Paragraph("• Use 24dp icons for standard UI", styles["BulletItem"]))
    elements.append(Paragraph("• Use 20dp for inline/action icons", styles["BulletItem"]))
    elements.append(Paragraph("• Use 40dp for avatar and profile placeholders", styles["BulletItem"]))
    elements.append(Paragraph("• Icon color should match surrounding text color", styles["BulletItem"]))
    elements.append(Paragraph("• Navigation icons use primary purple for active state", styles["BulletItem"]))

    elements.append(PageBreak())

    # ── 6. Logo Usage Guidelines ──
    elements.append(Paragraph("6. Logo Usage Guidelines", styles["H2"]))

    elements.append(Paragraph("Minimum Size", styles["H3"]))
    elements.append(Paragraph("• Digital: 32px minimum width for icon, 120px for horizontal logo", styles["BulletItem"]))
    elements.append(Paragraph("• Print: 15mm minimum for icon, 50mm for horizontal logo", styles["BulletItem"]))

    elements.append(Spacer(1, 3*mm))
    elements.append(Paragraph("Clear Space / Safe Zone", styles["H3"]))
    elements.append(Paragraph(
        "Maintain clear space equal to the height of the 'D' in DHRS on all sides of the logo. "
        "No text, graphics, or other elements should intrude into this space.",
        styles["Body"]
    ))

    elements.append(Spacer(1, 3*mm))
    elements.append(Paragraph("Incorrect Usage", styles["H3"]))
    incorrect = [
        "Do not stretch or distort the logo",
        "Do not change the logo colors",
        "Do not add drop shadows or effects",
        "Do not place on low-contrast backgrounds",
        "Do not rearrange logo elements",
        "Do not rotate the logo",
        "Do not use the icon without the wordmark in formal contexts",
        "Do not add outlines or borders to the logo",
    ]
    for i in incorrect:
        elements.append(Paragraph(f"✗ {i}", styles["BulletItem"]))

    elements.append(Spacer(1, 3*mm))
    elements.append(Paragraph("Background Recommendations", styles["H3"]))
    elements.append(Paragraph("• Full-color logo: Use on white, light gray (#F9FAFB), or dark purple (#1E1B4B)", styles["BulletItem"]))
    elements.append(Paragraph("• White logo: Use on purple (#7C3AED), dark (#1F2937), or photo backgrounds", styles["BulletItem"]))
    elements.append(Paragraph("• Monochrome logo: Use on colored backgrounds, social media, favicon", styles["BulletItem"]))

    elements.append(PageBreak())

    # ── 7. Application in Context ──
    elements.append(Paragraph("7. Application in Context", styles["H2"]))

    elements.append(Paragraph("Web Application", styles["H3"]))
    elements.append(Paragraph("• Navbar: Use the icon-only version at 32px height", styles["BulletItem"]))
    elements.append(Paragraph("• Login page: Use the horizontal logo centered above the form", styles["BulletItem"]))
    elements.append(Paragraph("• Sidebar: Use the icon-only version at 36px", styles["BulletItem"]))
    elements.append(Paragraph("• Footer: Use the full logo or horizontal version", styles["BulletItem"]))
    elements.append(Paragraph("• Reports: Use the icon as a watermark on PDF exports", styles["BulletItem"]))

    elements.append(Spacer(1, 3*mm))
    elements.append(Paragraph("Android Application", styles["H3"]))
    elements.append(Paragraph("• App bar: Use the icon-only version at 40dp", styles["BulletItem"]))
    elements.append(Paragraph("• Login screen: Use the horizontal logo", styles["BulletItem"]))
    elements.append(Paragraph("• Launcher icon: Use the dedicated Android icon set", styles["BulletItem"]))
    elements.append(Paragraph("• Splash screen: Centered icon on white background", styles["BulletItem"]))

    elements.append(PageBreak())

    # ── 8. Dark Mode ──
    elements.append(Paragraph("8. Dark Mode", styles["H2"]))
    elements.append(Paragraph(
        "In dark mode environments, use the dark version of the logo (teal and lighter purple on dark background).",
        styles["Body"]
    ))
    elements.append(Paragraph("Dark Mode Color Adjustments", styles["H3"]))
    dark_colors = [
        "Background: #0F172A (Slate 900)",
        "Surface: #1E293B (Slate 800)",
        "Primary: #8B5CF6 (Violet 500) – lighter for contrast",
        "Secondary: #2DD4BF (Teal 400) – lighter for contrast",
        "Text Primary: #F1F5F9 (Slate 100)",
        "Text Secondary: #94A3B8 (Slate 400)",
        "Border: #334155 (Slate 700)",
    ]
    for c in dark_colors:
        elements.append(Paragraph(f"• {c}", styles["BulletItem"]))

    elements.append(PageBreak())

    # ── 9. Accessibility ──
    elements.append(Paragraph("9. Accessibility", styles["H2"]))
    elements.append(Paragraph(
        "DHRS is committed to WCAG 2.1 AA compliance across all interfaces.",
        styles["Body"]
    ))
    elements.append(Paragraph("Color Contrast", styles["H3"]))
    elements.append(Paragraph("• Primary Purple (#7C3AED) on white: Contrast ratio 6.5:1 – AA pass", styles["BulletItem"]))
    elements.append(Paragraph("• Primary Purple (#7C3AED) on light gray: Contrast ratio 5.8:1 – AA pass", styles["BulletItem"]))
    elements.append(Paragraph("• Teal (#0D9488) on white: Contrast ratio 3.5:1 – AA pass for large text", styles["BulletItem"]))
    elements.append(Paragraph("• Body text (#111827) on white: Contrast ratio 15.3:1 – AAA pass", styles["BulletItem"]))

    elements.append(Spacer(1, 3*mm))
    elements.append(Paragraph("Typography", styles["H3"]))
    elements.append(Paragraph("• Minimum font size 12px for captions, 14px for body text", styles["BulletItem"]))
    elements.append(Paragraph("• Line height minimum 1.5 for body text", styles["BulletItem"]))
    elements.append(Paragraph("• Do not use color alone to convey information", styles["BulletItem"]))
    elements.append(Paragraph("• Provide visible focus indicators on all interactive elements", styles["BulletItem"]))

    elements.append(Spacer(1, 3*mm))
    elements.append(Paragraph("Touch Targets", styles["H3"]))
    elements.append(Paragraph("• All interactive elements must have minimum 44x44px touch target", styles["BulletItem"]))
    elements.append(Paragraph("• Maintain 8px minimum spacing between touch targets", styles["BulletItem"]))

    # ── Build PDF ──
    doc.build(elements)
    print(f"Brand guidelines PDF generated: {OUTPUT}")

if __name__ == "__main__":
    build_pdf()

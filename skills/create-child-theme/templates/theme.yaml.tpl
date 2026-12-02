name: '{{NAME}}'
description: '{{DESCRIPTION}}'
author: '{{AUTHOR}}'
homepage: '{{HOMEPAGE}}'
code: {{SLUG}}
# The parent's DIRECTORY name (dusk here, renick-dusk on a Marketplace or Composer install), never its code.
parent: {{DUSK_DIR}}

require:
    - 'Renick.Content'

# Customizer fields are not inherited from the parent; this is Dusk's form with the child's defaults.
form:
    fields:
        brand_name:
            tab: Branding
            label: Brand name
            comment: Shown in the header, footer and page titles.
            type: text
            span: left
            default: '{{NAME}}'
        brand_logo:
            tab: Branding
            label: Logo
            comment: Replaces the leaf mark and brand name in header and footer. The brand name stays the accessible label.
            type: mediafinder
            mode: image
            span: right
        primary_color:
            tab: Look
            label: Primary color
            commentAbove: Buttons, links and accents. Shades and readable text colors are derived from it.
            type: colorpicker
            span: left
            default: '{{PRIMARY}}'
        corner_style:
            tab: Look
            label: Corners
            type: balloon-selector
            span: right
            default: {{CORNERS}}
            options:
                sharp: Sharp
                soft: Soft
                round: Round
        font_pair:
            tab: Look
            label: Typefaces
            type: dropdown
            span: left
            default: {{FONT}}
            options:
                jakarta: 'Plus Jakarta Sans'
                fraunces: 'Fraunces + Figtree'
                instrument: 'Instrument Sans'
        color_mode:
            tab: Look
            label: Default color mode
            comment: Visitors can still switch with the toggle in the header.
            type: balloon-selector
            span: right
            default: {{MODE}}
            options:
                system: Follow system
                light: Light
                dark: Dark
        view_transitions:
            tab: Behavior
            label: Page view transitions
            comment: Cross-fade between pages in browsers that support the View Transitions API.
            type: checkbox
            default: true

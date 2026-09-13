# POSPro UI/UX Refresh Design

Date: 2026-09-13
Status: Revised and approved in conversation; awaiting written-spec review

## Context

POSPro is a server-rendered PHP point-of-sale application used by store managers, cashiers, and stock associates. Its blue visual identity is recognizable, but the interface has accumulated conflicting presentation rules across `base.css`, `app.css`, and `readability.css`. The same controls are assigned different font sizes, spacing, borders, gradients, and responsive behavior depending on cascade order. The new checkout scanner controls expose this problem through weak grouping and cramped vertical rhythm.

The refresh will preserve the existing brand and server-authoritative PHP interaction model while establishing one coherent, responsive, accessible interface across the complete application. Its checkout and payment-success experience will draw visual inspiration from [Logic8's Philippine POS demonstration](https://www.tiktok.com/@logic8corp/video/7623527130881641748): image-led product browsing, soft layered surfaces, a focused success summary, and a receipt that visually feeds from a printer slot. POSPro will adapt those ideas for general merchandise rather than reproduce Logic8 branding or restaurant-specific workflows.

## Goals

- Retain the blue POSPro identity, sidebar, logo, and professional retail character.
- Make checkout fast and legible for cashiers, especially scanning and current-order review.
- Standardize typography, spacing, color, depth, controls, and feedback across every screen.
- Optimize desktop terminals, tablets, phones, and phone landscape layouts.
- Meet practical WCAG 2.2 AA expectations for contrast, focus, semantics, and pointer targets.
- Preserve all existing business workflows, URLs, permissions, and server-rendered behavior.
- Replace conflicting CSS overrides with clear ownership and reusable component rules.
- Add a polished payment-success workspace with an accessible receipt-feed animation and automatic browser print-dialog handoff.

## Non-goals

- Replacing PHP views with a JavaScript framework.
- Changing checkout, payment, inventory, reporting, authentication, or authorization logic.
- Adding dark mode, a JavaScript application framework, or a third-party component library.
- Adding restaurant concepts such as tables, kitchen tickets, ingredients, takeout modes, or food modifiers.
- Adding direct ESC/POS, USB, or network-printer communication before the client selects supported printer hardware.
- Adding email receipt delivery before an email provider, sender identity, and delivery policy are configured.
- Redesigning the POSPro logo or replacing the established blue brand direction.
- Changing stored business data or database schemas.

## Design Direction

The visual style is a modern operational dashboard: clean light surfaces, strong navy text, restrained blue accents, subtle elevation, crisp outline SVG icons, and compact-but-comfortable information density. Decorative gradients are reduced. Color communicates hierarchy and status but is always supported by text or icons.

The interface uses one primary call to action per task area. Secondary actions use neutral or outlined treatments; destructive actions use a consistent danger treatment and remain spatially separated from primary actions.

Checkout uses image-led merchandise cards and an emphasized order panel. Payment success shifts to a softer, celebratory layer over a visually subdued catalog, with a green print action and an animated thermal-receipt preview. This reference-inspired state remains recognizably POSPro through its blue foundation, typography, icon language, and retail terminology.

## CSS Architecture

### `base.css`

Owns:

- design tokens;
- reset and document typography;
- application shell, sidebar, top bar, and navigation;
- shared buttons, icon buttons, form controls, panels, badges, notices, tables, tabs, empty states, and focus states;
- shared responsive behavior and print-safe primitives.

### `app.css`

Owns:

- checkout and payment layouts;
- dashboard, reporting, inventory, products, orders, staff, settings, login, receipt, and print-specific composition;
- screen-specific responsive adaptations that cannot be expressed by shared components.

### `assets/js/receipt-print.js`

This is the only required client-side behavior introduced by the refresh. It loads only on the newly completed payment-success receipt state and owns:

- starting and pausing the receipt-feed presentation;
- waiting for animation completion before calling `window.print()`;
- skipping the motion delay when `prefers-reduced-motion` is active;
- restoring controls after the print dialog closes or is cancelled;
- leaving the existing print link usable when script execution is unavailable.

It does not calculate totals, mutate an order, generate receipt content, or determine whether payment succeeded. Those responsibilities remain server-side.

### `readability.css`

Its valid improvements will be merged into the appropriate owner above. It will then be removed from the document layout and deleted, leaving two production stylesheets with unambiguous ownership.

No view-specific inline presentation should be introduced except data-driven values that cannot be known in CSS, such as a chart's generated conic-gradient segments.

## Design Tokens

Tokens will cover:

- semantic colors: canvas, surface, surface-subtle, text, text-muted, border, primary, primary-hover, success, warning, danger, and focus;
- typography: 12, 14, 16, 18, 20, 24, and 32 pixel roles with consistent line heights and weights;
- spacing: a 4-pixel base rhythm, primarily 4, 8, 12, 16, 24, 32, and 40 pixels;
- radii: small controls, standard controls, cards, and rounded status elements;
- elevation: flat, raised, and overlay levels only;
- control heights: at least 44 pixels for primary interactive controls;
- icon sizes: 16, 20, and 24 pixels with consistent stroke treatment;
- z-index: content, sticky header, sidebar/drawer, scrim, dropdown, and notification layers;
- motion: short color, opacity, and shadow transitions, disabled under `prefers-reduced-motion`.

Tabular numerals will be used for currency, totals, quantities, order numbers, and report figures.

## Shared Components

### Page headings

Every main screen uses the same title, subtitle, action alignment, spacing, and mobile wrapping. Period controls remain associated with the heading but wrap below it when horizontal space is limited.

### Buttons and icon buttons

Primary, secondary, outline, danger, compact, wide, and disabled states share one geometry and interaction model. Icon-only buttons have at least a 44-by-44-pixel target and retain an accessible name. Pressed states do not shift surrounding layout.

### Forms

All inputs have visible labels. Placeholder text is supplemental rather than the only label. Complex fields include persistent helper text. Inputs, selects, and textareas use the same height, border, focus ring, typography, and disabled treatment. Forms use two columns where useful and collapse to one column on narrow screens.

### Panels and statistics

Panels share padding, border, radius, and elevation. Panel headings use one icon container, title scale, subtitle scale, and action position. Statistic cards share number, label, supporting text, icon placement, and responsive behavior.

### Filters and tables

Search, filters, and submit actions read as one toolbar, wrap predictably, and maintain 44-pixel targets. Tables use consistent cell padding, header contrast, numeric alignment, row actions, and empty states. On narrow screens, the table container scrolls horizontally without creating page-level overflow.

### Feedback and status

Success, error, informational, disabled, active, low-stock, inactive, and refunded states use semantic styling with text labels. Flash messages keep `status` or `alert` semantics. Destructive actions retain confirmation flows.

## Checkout Design

### Quick Add

The scanner workflow is presented as one compact, clearly bounded Quick Add panel containing:

- a small scanner/product-code heading and brief status cue;
- a visible label;
- the autofocus product-code input;
- the primary Add to Order button;
- one concise helper line explaining that scanner Enter submits the code.

The input and action stay on one row on desktop and large tablets. They stack on narrow phones. Successful submission returns focus to the scanner field through the existing page-load autofocus behavior. Errors explain the cause and recovery without retaining a stale invalid code in the field.

### Catalog discovery

Catalog search is visually secondary to Quick Add and remains available for name, product-code, and category discovery. Category tabs wrap or scroll without truncating essential labels. Product cards use a consistent image area, product name, stock/code metadata, price, and add action.

### Current Order

On wide desktop screens, Current Order uses `clamp(380px, 38%, 560px)` and remains sticky below the top bar. Each row presents product image, name, product code, line total, and editable quantity with clear alignment. Totals and Proceed to Payment remain visually prominent.

On tablets, checkout uses a balanced split when enough width remains for both catalog and order. Below that threshold it becomes a single column. On phones, the order is placed after Quick Add and before the product catalog so scanning, verification, and payment remain the primary workflow.

### General-merchandise language

Product cards and order lines use product image, item name, product code or barcode, price, quantity, and stock status. Category examples include apparel, electronics, household goods, stationery, and general merchandise. Receipts use item code, quantity, unit price, subtotal, tax, payment method, amount received, change, cashier, and customer. Food modifiers, kitchen routing, table numbers, ingredients, and takeout labels are excluded.

## Payment-success and Printing Experience

### Composition

After PHP saves a completed payment, POSPro redirects to a dedicated success state for that receipt. The product catalog remains visible as a softly blurred and subdued background, while an opaque foreground workspace protects text contrast and focus clarity.

The foreground contains:

- a left confirmation panel with Payment Successful, order/invoice number, total paid, amount received, change, New Order, and the primary green Print Receipt action;
- a right receipt stage with a horizontal printer slot and the fully rendered retail receipt emerging below it;
- a compact pause/replay control for the presentation.

Email Receipt is not shown because no email-delivery service exists. The interface must not contain nonfunctional controls merely to match the reference.

### Data and interaction flow

1. PHP validates and commits the payment transaction.
2. PHP clears the session cart and redirects with the completed order identifier.
3. PHP loads and renders the authoritative receipt and success summary.
4. Pressing Print Receipt starts the receipt-feed animation.
5. `receipt-print.js` responds to animation completion, with a timeout fallback, and opens `window.print()`.
6. Closing or cancelling the system dialog restores the success controls and leaves the receipt visible.
7. Pressing New Order returns to checkout with an empty cart.

The receipt animation never represents transaction progress. It occurs only after a saved sale and therefore cannot create a false success state.

### Animation and printing behavior

The receipt begins clipped behind the printer slot and moves downward using `transform` and opacity only, avoiding layout reflow. Motion is short, purposeful, and interruptible. Pause stops only the visual feed; it cannot interrupt or reverse a completed sale. Replay repeats the presentation without opening the print dialog unless the cashier uses Print Receipt again.

For `prefers-reduced-motion: reduce`, the receipt appears fully extended and printing opens immediately after the print action. Print media rules hide the success workspace, background, slot, controls, and animation artifacts, leaving only the existing black-on-white receipt at the configured 58mm, 80mm, or A4 dimensions.

If JavaScript is blocked, the visible Print Receipt control follows the existing server-rendered print-preview route, from which the cashier can invoke browser printing manually. Direct printer access remains outside this release.

## Screen-specific Treatment

- Dashboard: consistent statistic cards, report period controls, chart panels, and recent-order table.
- Products: unified filters, readable product/code rows, consistent selection and edit actions, and responsive editor form.
- Orders: shared period toolbar, search/filter group, status badges, and order table.
- Inventory: shared statistics and chart treatment, inventory search/filter toolbar, stock statuses, and adjustment form.
- Reports: consistent chart framing, accessible legend text, data-table alternatives, and export action placement.
- Staff: shared search, staff identity rows, statuses, and editor form.
- Settings: stable section navigation, consistent panel forms and switches, readable helper text, and a clear final Save Changes action.
- Payment: balanced order summary and payment method panels, clear amount hierarchy, consistent payment controls, and a dominant Complete Payment action.
- Payment success: subdued catalog backdrop, focused confirmation panel, animated receipt stage, accessible print controls, and a clear New Order exit.
- Login: same type, color, control, focus, and spacing system while retaining its distinct entry-screen composition.
- Receipt and print: screen previews use shared presentation rules; print dimensions and black-on-white output remain unchanged.

## Responsive Model

The implementation will use a small, consistent breakpoint set rather than overlapping one-off exceptions:

- phone: up to 700 pixels;
- tablet/compact desktop: 701–1023 pixels;
- desktop: 1024–1439 pixels;
- wide desktop: 1440 pixels and above.

Required behavior:

- no page-level horizontal scrolling at 375 pixels;
- readable phone landscape layouts;
- desktop sidebar and mobile drawer use the same navigation order and active state;
- statistics collapse from four columns to two and then one where content requires it;
- two-column forms collapse to one column;
- primary actions remain visible without overlapping sticky UI;
- content and controls tolerate larger browser text without clipping essential information.

## Accessibility

- Text contrast meets 4.5:1 for normal text; meaningful control boundaries and icons meet 3:1.
- Keyboard focus is visible, consistent, and not obscured by the sticky top bar or cart.
- Visual order and keyboard order remain aligned.
- Icon-only controls have descriptive accessible names; decorative SVG icons stay hidden from assistive technology.
- Current page, selected period, active payment method, and disabled controls expose semantic state.
- Form fields use associated labels and helper/error relationships where applicable.
- Information is never communicated by color alone.
- Pointer targets are at least 44 by 44 pixels for primary controls and icon actions.
- Motion is restrained and removed when reduced motion is requested.
- Charts retain text/table alternatives and readable legends.

## Error Handling and State Preservation

Existing server-side validation remains authoritative. Errors must state what happened and what the user should do next. Submitted safe values continue to be preserved through the current old-input mechanism, except the scanner field, which clears to prevent accidental code concatenation. Search filters, reporting periods, cart contents, and checkout customer data continue to survive their existing navigation flows.

The payment-success UI renders only for an order that the signed-in cashier is authorized to view. Reloading the page or replaying the animation does not resubmit payment. Print cancellation is a normal UI outcome rather than a transaction error; the cashier remains on the completed receipt and may print again or start a new order.

## Verification

Implementation is complete only when:

- the existing PHP integration suite passes;
- tests prove all workflows remain server-rendered and only the completed payment-success receipt loads the scoped printing enhancement;
- scanner success, repeated scan, unknown code, inactive product, out-of-stock product, and manual entry remain covered;
- all main routes render with one page heading and no PHP warnings;
- desktop, tablet, 375-pixel phone, and phone landscape layouts are inspected;
- no page-level horizontal overflow appears on phone layouts;
- keyboard navigation reaches all controls in logical order with visible focus;
- responsive tables, mobile navigation, forms, checkout, payment, and print preview remain usable;
- `prefers-reduced-motion` removes nonessential transitions;
- Print Receipt animates once per activation, invokes the system print dialog after the feed completes, and remains repeatable after dialog cancellation;
- the no-script fallback reaches a printable server-rendered receipt;
- printed output excludes the catalog backdrop, success panels, printer slot, and controls;
- CSS no longer relies on cascade conflicts from `readability.css`.

## Rollout Strategy

The work should be implemented from shared foundations outward:

1. establish tokens and shared components;
2. consolidate the application shell and remove the override dependency;
3. refine Quick Add, merchandise cards, and checkout composition;
4. build the payment-success workspace and isolated receipt-print enhancement;
5. align remaining data, form, settings, payment, login, and receipt screens;
6. verify responsive, animation, print, and accessibility requirements;
7. run the complete regression suite and resolve visual regressions without changing transaction behavior.

This order keeps each stage reviewable and ensures screen-specific work consumes stable shared components.

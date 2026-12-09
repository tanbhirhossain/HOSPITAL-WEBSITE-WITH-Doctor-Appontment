# Doctor Profile — reference spec

Extracted from the Figma HTML export the user supplied (19 Sep 2026).
Page height 2758px, content column 1216px at x=112.

## Structure, top to bottom

1. **Breadcrumb** — `text-sm leading-5`, neutral-500, current page neutral-950 medium. Separator is a 1×1.5 dot outline.
2. **Big image card** — full 1216px wide, `h-[607.50px]`, `rounded-3xl`, `shadow-[0px_1px_2px_-1px_rgba(0,0,0,0.10)] shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)] outline outline-1 outline-offset-[-1px] outline-neutral-200`.
3. **Details block** `py-14`, `gap-6`:
   - kicker `AMZ HOSPITAL` — `text-xs font-semibold uppercase leading-4 tracking-[3.20px] text-neutral-900`
   - name — `text-6xl font-semibold leading-[63px] text-neutral-950`
   - `Consultant — Cardiology` — `text-lg font-medium leading-7`
   - `Department of Cardiology, AMZ Hospital Ltd.` — `text-base leading-6 text-neutral-500`
   - bio — `max-w-[576px] text-lg leading-7 text-neutral-500`
   - rating — **five OUTLINE (stroke) stars**, `outline outline-[1.33px] outline-neutral-500`, plus `Verified reviews shown if available` at `text-sm leading-5`
   - three info cards — `flex-1 p-4 bg-gray-50 rounded-2xl outline outline-1 outline-offset-[-1px] outline-neutral-200`, icon `rose-400`, label **UPPERCASE** `text-xs font-medium tracking-tight text-neutral-500`, value `text-sm font-medium leading-5`
   - actions — BOOK APPOINTMENT `h-12 px-3 py-3.5 bg-red-600 rounded-full` `text-sm font-semibold uppercase tracking-tight`; VIEW SCHEDULE same shape, outline, red-600 icon; then a `size-12` round outline button
4. **Socials** — four `size-12` rounded squares, brand-coloured, absolutely positioned at `left-[932px] top-0`, i.e. overlaying the top-right of the hero image, `gap-8`.
5. **Is This the Right Doctor for You?** — `text-4xl leading-10`; four condition cards `h-28 p-6 rounded-2xl` with a `size-11 bg-gray-50 rounded-full` icon tile; then `View Full Expertise` link.
6. **Before You Book** — `rounded-3xl p-6`, rows `p-3 bg-gray-50 rounded-xl`, each with a 20px icon, an uppercase `text-xs` label and a `text-sm font-medium` value. Rows: SPECIALTY / CONSULTATION / LOCATION / NEXT AVAILABLE. Then a full-width red BOOK APPOINTMENT button.
7. **Choose a Convenient Time** — full-bleed `bg-gray-50` band, `px-20 py-16`, heading `text-4xl leading-10`. Four numbered steps (`size-7 bg-neutral-900 rounded-full` badges): consultation type, five date pills `h-16`, time pills, patient fields, then CONFIRM APPOINTMENT.
8. **Before You Visit** — checklist card + `View Appointment Guide` link.
9. **Consultation Schedule** — rows `p-5 rounded-2xl`, weekday `text-sm font-semibold`, time `text-sm text-neutral-500`, `Available` / `Limited` pill, `Book This Time` red button.

## Fixes applied

- breadcrumb `text-xs leading-6` → `text-sm leading-5`
- info-card labels kept UPPERCASE (was `lg:normal-case`, which stripped it)
- rating stars changed from filled to outline, matching the reference
- hero image given the reference double shadow
- socials moved to overlay the top-right of the hero image

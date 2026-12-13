# Doctor roster import

Two one-off scripts used to load `Doctor.csv` into the `doctors` table.
Kept in the repo because the ordering rules and the expertise splitter are
non-obvious and were both wrong on the first two attempts.

## Usage

```bash
python3 build_doctor_roster.py     # reads Doctor.csv -> doctor_data.json
php import_doctor_roster.php --dry-run
php import_doctor_roster.php
```

## What each decides

**Order** — one `sort_order` per doctor, grouped by the department the row
already has. Seniority is the rank of the *current* post (Professor /
Chief Consultant > Associate Professor > Assistant Professor > Senior
Consultant > Consultant > Registrar), then the CSV's own row order, then
years. Former posts are skipped when reading the title block.

**Expertise** — one row per area. The source column has three shapes and all
three are handled: one item per line, a comma list of short items, and prose
with an embedded list after "such as". A comma is only a separator when every
piece is five words or fewer, otherwise "…Training at Siriraj Hospital,
Bangkok, Thailand" becomes three expertises.

Cells that are malformed in the source (unclosed brackets, a title mashed onto
a list) are fixed in `EXPERTISE_OVERRIDES` so the correction is reviewable
rather than buried in a regex.

## Safe to re-run

The importer matches existing doctors by name, then slug, before inserting.
Re-running updates in place; it does not duplicate. This was a real bug: the
first version matched only on payload id and produced three copies of every
new consultant.

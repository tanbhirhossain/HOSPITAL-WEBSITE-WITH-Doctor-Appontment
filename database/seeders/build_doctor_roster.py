#!/usr/bin/env python3
"""
Builds tools/import_doctors.php's payload from uploads/Doctor.csv.

Decisions taken from the user, recorded here so the mapping is auditable:
  * one sort_order column per doctor (not order_by_all + order_by_department)
  * seniority = current-post rank, then the CSV's own Sl order, then years
  * add doctors missing from the DB, deactivate the 7 the CSV omits
  * Radiologists are skipped: no Radiology & Imaging department, none to be created
  * "Dr. Anwar/Anowar Hossain" are one person; "Md. Asaduzzaman" Sl 30 is the
    existing record, the Sl 75 namesake is a radiologist and is skipped
"""
import csv, json, re, unicodedata, difflib

CSV = 'uploads/Doctor.csv'
DB  = 'tools/db_doctors.txt'

# --- specialty text in the CSV -> department title in the database -----------
DEPT = {
 'Internal Medicine':'Medicine', 'Cardiology':'Cardiology', 'Cardiology & Medicine':'Cardiology',
 'Oncology':'Oncology', 'Medical Oncology':'Oncology',
 'Surgical Oncology':'Surgical Oncology', 'Colorectal Surgery':'Colorectal Surgery',
 'Cardiothoracic and Vascular Surgeon':'Thoracic Surgery', 'Thoracic Surgery':'Thoracic Surgery',
 'ENT':'ENT', 'Hepatology':'Hepatology & Gastroenterology',
 'Advanced Laparoscopic & Laser Proctology Surgeon':'General, Laparoscopic & Laser Surgery',
 'Surgery':'General, Laparoscopic & Laser Surgery',
 'Specialist in Laparoscopic & General Surgeon':'General, Laparoscopic & Laser Surgery',
 'General, Laparoscopic, Breast & Colorectal surgery':'General, Laparoscopic & Laser Surgery',
 'General, Laparoscopic, Breast & Colorectal Surgery':'General, Laparoscopic & Laser Surgery',
 'General, Laparoscopic & Hepatobiliary Surgery Specialist':'General, Laparoscopic & Laser Surgery',
 'Gynecology & Obstetrics':'Gynecology & Obstetrics', 'Gynae & Obs':'Gynecology & Obstetrics',
 'Obs & Gynae':'Gynecology & Obstetrics', 'OBs Gyn. Infertility- Laparoscopy':'Gynecology & Obstetrics',
 'Gynae & Obs, Gynae Oncology':'Gynecology & Obstetrics',
 'Haematology':'Hematology', 'Hematology':'Hematology',
 'Hepatobiliary, Pancreatic  & Laparoscopic Surgeon':'Hepatobiliary & Pancreatic Surgery',
 'Hepatobiliary Surgery':'Hepatobiliary & Pancreatic Surgery',
 'Interventional Pain management (Acute & Chronic pain Specialist)':'Interventional Pain Medicine',
 'Nephrology':'Nephrology', 'Neurosurgery':'Neurosurgery',
 'Orthopaedic':'Orthopedics', 'Orthopedic Surgery':'Orthopedics',
 'Paediatrics':'Pediatrics', 'Neonate and Child Specialist':'Pediatrics',
 'Newborn & Child Specialist':'Pediatrics',
 'Pediatric Surgeon':'Pediatric Surgery', 'Pediatric surgeon':'Pediatric Surgery',
 'Pediatric Urology':'Pediatric Surgery',
 'Physical Medicine & Rehabilitation':'Physical Medicine & Rehabilitation',
 'Plastic & Aesthetic Surgery':'Plastic, Aesthetic & Laser Surgery',
 'Plastic Surgery':'Plastic, Aesthetic & Laser Surgery',
 'Urology':'Urology',
 'Urology (Kidneys, Ureters, Prostate) Specialist & Surgeon':'Urology',
 'Neurology':'Neuro Medicine',
 'Diabetes, Hormone, Obesity & Nutrithon':'Diabetes, Hormone & Nutrition',
 'Endovascular Surgeons':'Vascular Surgery', 'Endovascular & Vascular Surgeon':'Vascular Surgery',
 'Psychiatrist & Psychotherapist.':'Psychiatry',
 'Pediatric Hematology & Oncology':'Pediatric Hematology and Oncology',
 'Pediatric Hematology and Oncology':'Pediatric Hematology and Oncology',
 'Surgical Gastro-Enterology':'Hepatology & Gastroenterology',
 'Dermatology & Venereology':'Dermatology & Venereology',
}
# rows whose Specialty cell is blank: take the department they already hold,
# or this explicit value where the CSV itself gives no clue
DEPT_FORCE = {'13':'Dermatology & Venereology', '67':'Dermatology & Venereology',
              '68':'Dermatology & Venereology'}
# no department will be created for these, by the user's instruction
SKIP_SPECIALTY = {'Radiology & Imaging'}

# --- explicit fixes for the roster, agreed with the user --------------------
FORCE_DB_ID = {'2': 2, '30': 43, '34': 47, '5': 5}
DROP_SL     = {'51': 'same person as Sl 5 (Dr. Anwar Hossain)',
               '58': 'empty row - name only, no data',
               '75': 'radiologist - no Radiology & Imaging department',
               '74': 'radiologist - no Radiology & Imaging department',
               '76': 'radiologist - no Radiology & Imaging department'}


def norm(s):
    s = unicodedata.normalize('NFKD', s or '').replace('&', 'and')
    s = re.sub(r'[^a-z0-9 ]', ' ', s.lower())
    for t in ('dr prof professor asst assistant asso associate lt col brigadier general md mrs ms sk').split():
        s = re.sub(r'\b' + t + r'\b', ' ', s)
    return re.sub(r'\s+', ' ', s).strip()


def current_post(title):
    lines = [l.strip().strip(',').strip() for l in (title or '').splitlines()]
    lines = [l for l in lines if l and not re.match(r'^(ex\b|ex\.|ex\)|former)', l, re.I)]
    return lines[0] if lines else ''


# Most specific first. "professor" is a substring of "assistant professor",
# so a naive first-match loop silently ranks every assistant professor as a
# professor - which is exactly what it did before this ordering was fixed.
RANKS = [
    ('chief consultant', 1),
    ('assistant professor', 3), ('asst. prof', 3), ('asst prof', 3),
    ('associate professor', 2), ('asso. prof', 2), ('asso prof', 2),
    ('professor', 1),
    ('senior consultant', 4), ('sr. consultant', 4), ('sr consultant', 4),
    ('junior consultant', 6),
    ('associate consultant', 5),
    ('consultant', 5),
    ('registrar', 6), ('register', 6),
]


def rank_of(designation):
    d = (designation or '').lower()
    for k, v in RANKS:
        if k in d:
            return v
    return 5


def years_of(s):
    m = re.search(r'(\d+)', s or '')
    return int(m.group(1)) if m else -1


def clean(v):
    v = (v or '').strip()
    return re.sub(r'\s*\n\s*', ' ', v) if v else None


def keep_lines(v):
    """Trim but keep newlines: needed for cells whose line breaks are meaning."""
    if not v:
        return None
    return '\n'.join(l.strip() for l in v.strip().splitlines() if l.strip()) or None




LEAD = r'^(training and expertise in|expertise in|speciali[sz]ed in|specialist in|specialist|including)\s*:?\s*'
TAIL = r'\s*,?\s*(specialist|consultant)\s*\.?\s*$'
# a bare adjective is a fragment of the phrase that follows it, not an item
ADJECTIVE = {'plastic', 'cancer', 'general', 'paediatric', 'pediatric', 'child', 'newborn',
             'pain', 'specialist', 'surgery', 'medicine', 'care', 'and', 'other'}


# Cells whose source text is malformed beyond what a rule can recover:
# an unclosed bracket, a title mashed onto a list, a list with no separator.
# Listed explicitly so the correction is visible instead of hidden in a regex.
EXPERTISE_OVERRIDES = {
    '24': ['Gynae & Obstetrics', 'Fellow in Infertility & Reproductive Medicine',
           'Laparoscopic Surgery'],
    '26': ['Liver', 'Gall Bladder', 'Biliary Tree', 'Pancreas',
           'Advanced Laparoscopic Surgery'],
    '38': ['Clinical & Interventional Physiatry', 'Pain', 'Arthritis', 'Paralysis',
           'Sports Injury', 'Rehabilitation Medicine'],
    '61': ['Plastic Surgery', 'Breast Surgery', 'Aesthetic Surgery',
           'Burn & Cosmetic Surgery'],
    '65': ['Newborn & Child-Adolescent Hematology', 'Thalassemia', 'Hemophilia',
           'Tumor', 'Cancer', 'Pediatric Palliative Care'],
    '66': ['Newborn & Child-Adolescent Hematology', 'Thalassemia', 'Hemophilia',
           'Tumor', 'Cancer', 'Pediatric Palliative Care'],
    '63': ['Anaemia', 'Thalassemia', 'Hemophilia', 'Abnormal Bleeding Disorders',
           'Leukaemia', 'Multiple Myeloma & Other Haematological Disorders'],
    '64': ['Peripheral endovascular interventions', 'Peripheral bypass surgery',
           'Radiofrequency ablation', 'Endovenous laser ablation (EVLA)',
           'Mechanochemical ablation of the great saphenous vein (GSV)',
           'Thoracic outlet syndrome (TOS)', 'Dialysis access surgery'],
    '56': ['Vascular diseases', 'Varicose veins', 'Peripheral artery disease',
           'Aortic aneurysms', 'Diabetic foot', 'Deep vein thrombosis (DVT)',
           'Carotid artery disease'],
    # One run-on sentence covering nine separate areas. Splitting on commas
    # alone would leave a dangling clause, so the areas are named explicitly.
    '27': ['Interventional pain medicine', 'Endoscopic spine surgery',
           'Vertebroplasty', 'MSK ultrasound', 'Chronic back pain',
           'Prolapsed lumbar intervertebral disc (PLID)', 'Sciatica',
           'Neuropathic pain', 'Joint pain', 'Cancer-related pain'],
}


def split_expertise(text, overrides=None):
    """One CSV cell -> one row per distinct area of expertise.

    The column is unstructured. Three shapes occur, and all three must survive:
      * one item per line (Hannan, Tanjila)
      * a comma list of procedures (Angiogram, Angioplasty, ...)
      * a sentence with the list embedded ("vascular diseases such as X, Y, Z")

    Splitting on newlines FIRST matters: collapsing them (which an earlier
    version did) turns a dozen procedures into one blob that the column then
    truncates. Splitting too eagerly is the other failure — a bare "Plastic"
    or "Newborn" is a fragment of the next item, not an expertise.
    """
    if not text:
        return []
    t = text.replace('\u2022', '\n').replace('\u2713', '\n').replace('* ', '\n')
    lines = [re.sub(r'\s+', ' ', l).strip(' .,:-') for l in re.split(r'[\r\n;]+', t)]

    out = []
    for line in [l for l in lines if l]:
        line = re.sub(LEAD, '', line, flags=re.I).strip(' .,:-')
        if not line:
            continue

        # "vascular diseases such as varicose veins, ..." -> heading + list
        m = re.search(r'^(.*?)\bsuch as\b\s*(.+)$', line, re.I)
        if m:
            head = m.group(1).strip(' .,:-')
            if head:
                out.append(head[0].upper() + head[1:])
            line = m.group(2)

        line = re.sub(TAIL, '', line, flags=re.I).strip(' .,:-')
        parts = [p.strip(' .,:-') for p in line.split(',') if p.strip(' .,:-')]

        # A comma list is only a list when the pieces are short. "Advanced
        # Endoscopy Training at Siriraj Hospital, Bangkok, Thailand" is one
        # sentence about one thing, not three expertises.
        is_list = len(parts) >= 2 and max(len(x.split()) for x in parts) <= 5
        if is_list:
            merged, carry = [], ''
            for p in parts:
                if carry:
                    p, carry = carry + ' ' + p, ''
                # a lone adjective starts the next phrase, not its own entry
                if len(p.split()) == 1 and p.lower() in ADJECTIVE:
                    carry = p
                    continue
                merged.append(p)
            if carry:
                merged.append(carry)
            out.extend(merged if len(merged) >= 2 else [line])
        elif len(parts) >= 2 or len(line) > 160:
            out.extend(s.strip(' .,') for s in re.split(r'(?<=[a-z0-9\)])\.\s+(?=[A-Z])', line) if s.strip(' .,'))
        else:
            out.append(line)

    seen, res = set(), []
    out = overrides or out
    for p in out:
        p = p.strip(' .,:-') or p.strip()
        if p.count(')') > p.count('('):
            p = p.rstrip(')').strip()
        p = re.sub(r'^(and|&)\s+', '', p)
        if len(p) < 3:
            continue
        k = re.sub(r'[^a-z0-9]', '', p.lower())
        if not k or k in seen:
            continue
        seen.add(k)
        res.append(p[0].upper() + p[1:] if p[0].islower() else p)

    # the title column is TEXT, but keep it sane for the admin editor
    final = []
    for p in res:
        while len(p) > 240:
            cut = p.rfind(' ', 0, 240)
            if cut < 60:
                cut = 240
            final.append(p[:cut].strip(' ,'))
            p = p[cut:].strip(' ,')
        if p:
            final.append(p)
    return final


rows = [r for r in csv.DictReader(open(CSV, encoding='utf-8-sig')) if r['Consultant Name'].strip()]

db = []
for line in open(DB):
    p = line.rstrip('\n').split('\t')
    if len(p) >= 4:
        db.append({'id': int(p[0]), 'name': p[1], 'slug': p[2], 'dept': int(p[3])})

# department id -> title, for rows the CSV leaves blank
DEPT_BY_ID = {1:'Medicine',2:'Oncology',3:'Cardiology',4:'Colorectal Surgery',
 5:'Dermatology & Venereology',6:'ENT',7:'Hepatology & Gastroenterology',
 8:'General, Laparoscopic & Laser Surgery',9:'Gynecology & Obstetrics',10:'Hematology',
 11:'Hepatobiliary & Pancreatic Surgery',12:'Interventional Pain Medicine',13:'Nephrology',
 14:'Neuro Medicine',15:'Neurosurgery',16:'Orthopedics',17:'Pediatrics',18:'Pediatric Surgery',
 19:'Physical Medicine & Rehabilitation',20:'Plastic, Aesthetic & Laser Surgery',21:'Psychiatry',
 22:'Respiratory Medicine',23:'Thoracic Surgery',24:'Vascular Surgery',25:'Urology',
 26:'Diabetes, Hormone & Nutrition',27:'Surgical Oncology',28:'Pediatric Hematology and Oncology',
 29:'Liver & Gastroenterology'}

# --- match each CSV row to an existing doctor ------------------------------
pairs = []
for r in rows:
    for d in db:
        pairs.append((difflib.SequenceMatcher(None, norm(r['Consultant Name']), norm(d['name'])).ratio(),
                      r['Sl'], d['id']))
pairs.sort(reverse=True)
used_row, used_db, assign = set(), set(), {}
for score, sl, did in pairs:
    if score < 0.90:
        break
    if sl in used_row or did in used_db:
        continue
    used_row.add(sl); used_db.add(did); assign[sl] = did
for sl, did in FORCE_DB_ID.items():
    assign[sl] = did
    used_row.add(sl); used_db.add(did)

# --- assemble the payload --------------------------------------------------
updates, creates, skipped = [], [], []

for r in rows:
    sl = r['Sl']
    spec = r['Specialty/Sub Specialty'].replace('\n', ' ').strip()
    dept = DEPT.get(spec) or DEPT_FORCE.get(sl)
    if dept is None and sl in assign:
        # blank Specialty cell: keep the department the record already has
        current = next((d['dept'] for d in db if d['id'] == assign[sl]), None)
        dept = DEPT_BY_ID.get(current)

    if sl in DROP_SL:
        skipped.append({'sl': sl, 'name': r['Consultant Name'].strip(), 'reason': DROP_SL[sl]})
        continue
    if spec in SKIP_SPECIALTY or dept is None:
        skipped.append({'sl': sl, 'name': r['Consultant Name'].strip(),
                        'reason': f'no department for specialty {spec!r}'})
        continue

    post   = current_post(r['Title & Current Position'])
    record = {
        'sl': sl,
        'name': r['Consultant Name'].strip(),
        'department': dept,
        'specialty': dept,
        'sort_rank': rank_of(post),
        'years': years_of(r['Years of Experiences']),
        'designation': post or None,
        'qualification': clean(r['Professional Degree']),
        'experience_years': None if years_of(r['Years of Experiences']) < 0 else years_of(r['Years of Experiences']),
        'hospital_name': (post or None) and None,   # filled below from the title block
        'bmdc': clean(r['BMDC Reg No']),
        'expertise': keep_lines(r['Expertise']),
        'expertise_list': split_expertise(r['Expertise'], EXPERTISE_OVERRIDES.get(r['Sl'])),
    }
    # deepest line of the title block that is an institution, excluding former posts
    inst = [l.strip().strip(',') for l in (r['Title & Current Position'] or '').splitlines()]
    inst = [l for l in inst if l and not re.match(r'^(ex\b|ex\.|ex\)|former)', l, re.I)]
    record['hospital_name'] = inst[-1] if len(inst) > 1 else None

    if sl in assign:
        record['db_id'] = assign[sl]
        record['action'] = 'update'
        # The CSV's Specialty cell is free text and disagrees with the real
        # department for a few people (e.g. Sonia Rahman reads "Surgery" but
        # sits in Surgical Oncology). Existing departments are authoritative,
        # so the sort number is grouped by the department the DB already has.
        existing = next((d['dept'] for d in db if d['id'] == assign[sl]), None)
        record['dept_key'] = DEPT_BY_ID.get(existing, dept)
        updates.append(record)
    else:
        record['action'] = 'create'
        record['dept_key'] = dept
        creates.append(record)

# --- department position: rank, then the CSV's own order -------------------
by_dept = {}
for rec in updates + creates:
    by_dept.setdefault(rec['dept_key'], []).append(rec)
for dept, group in by_dept.items():
    group.sort(key=lambda x: (x['sort_rank'], int(x['sl']), -x['years'], x['name']))
    for i, rec in enumerate(group):
        rec['sort_order'] = (i + 1) * 10

matched_ids = {r['db_id'] for r in updates}
deactivate = [d for d in db if d['id'] not in matched_ids]

payload = {'updates': updates, 'creates': creates, 'skipped': skipped,
           'deactivate_ids': [d['id'] for d in deactivate]}
json.dump(payload, open('v7/data.json', 'w'), indent=1, ensure_ascii=False)



print(f"CSV rows usable : {len(updates) + len(creates)}")
print(f"  update existing: {len(updates)}")
print(f"  create new     : {len(creates)}")
print(f"  skipped        : {len(skipped)}")
print(f"deactivate (in DB, absent from CSV): {len(deactivate)}")
for d in deactivate:
    print(f"   - {d['name']}")
print("\nnew doctors to create:")
for c in creates:
    print(f"   Sl {c['sl']:>3} {c['name'][:44]:<44} -> {c['department']}")
print("\nskipped:")
for s in skipped:
    print(f"   Sl {s['sl']:>3} {s['name'][:44]:<44} {s['reason']}")

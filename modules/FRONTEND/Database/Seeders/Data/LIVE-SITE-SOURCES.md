# Data collected from amzhospitalbd.com

Source of truth for the seeders. Everything below is copied from the live
site — nothing is generated.

Collected: 2026-09-15.

---

## Hospital

| Field | Value |
|---|---|
| Name | AMZ Hospital Ltd. |
| Address | Cha- 80/3, Shadhinota Sarani, Progati Sarani Rd, Uttar Badda, Dhaka-1212 |
| Emergency | +8801847331047 |
| Ambulance | +8801409961020 |
| Hotline | 10699 |
| Email | info@amzhospitalbd.com |
| Beds | 100 |
| Departments | 28 |
| Consultants | 70+ |
| Centres of excellence | 8 (about copy) / 15 (homepage copy) |

Note: the homepage "Our Progress in Numbers" counters read 5,363 appointments /
2 beds / 2 doctors / 1 department. Those are live counters against their
published records and are clearly not the real figures, so the seeder uses the
figures stated in the About copy: 100 beds, 28 departments, 70+ consultants.

## Centres of excellence (from homepage)

1. Fertility & Research Center
2. Hypospadias center
3. Laser & Proctology Surgery Center
4. Plastic, Aesthetic & Laser Surgery Center
5. Primary Care Center
6. Stroke & Neuro Rehabilitation Center
7. Cancer Care Center
8. Hepatobiliary & Pancreatic Surgery Center

## Corporate partners (from homepage footer)

icon, huawei, first security bank ltd, ekushe etv, Brac University, AB Bank PLC.

## Leadership

- Prof. Dr. Ahmedul Kabir — CHAIRMAN — MBBS, FCPS, FACP, FRCP (Internal Medicine)
- Md. Zulfiquear Ali Babul — MANAGING DIRECTOR — Legal Practitioner (LLB, ITP)
- Dr. Lima Rahman — CHIEF EXECUTIVE OFFICER (CEO) — MBBS, Masters in Population & Reproductive Health Research

## Departments (29 listed)

medicine, oncology, cardiology, colorectal-surgery, dermatology-&-venereology,
ent, hepatology-&-gastroenterology, general-laparoscopic-&-laser-surgery,
gynecology-&-obstetrics, haematology, hepatobiliary-&-pancreatic-surgery,
interventional-pain-medicine, nephrology, neuro-medicine, neurosurgery,
orthopedic, pediatric, pediatric-surgeon, physical-medicine-&-rehabilitation,
plastic-aesthetic-&-laser-surgery, psychiatrist, respiratory-and-medicine,
thoracic-surgery, vascular-surgeon, urology, diabetics-hormone-&-nutrition,
surgical-oncology, pediatric-hematology-and-oncology, liver-&-gastroenterology

Note: `orthopedic` links to `/departments/orthopedics` and `neurosurgery` links
to `/departments/neuro-surgery` on the live site — the slug does not match the
title. The seeder uses clean slugs generated from the title.

## Doctors (69)

See `modules/DOCTOR/Database/Seeders/DoctorSeeder.php` — the full list with
name, designation, qualification and department is seeded there verbatim.

## Client reviews (from homepage)

- Md. Firozur Rahman — SATISFIED CLIENT
- Hashib Islam — SATISFIED CLIENT
- Abu Sufian — SATISFIED CLIENT
- Arif Sobhan — SATISFIED CLIENT

## News (from homepage "Special News")

"Another Success Story from AMZ IVF & Research Center"

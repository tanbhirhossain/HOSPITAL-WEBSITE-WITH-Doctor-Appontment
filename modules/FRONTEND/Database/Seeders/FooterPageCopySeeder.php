<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\DOCTOR\Models\PageSection;
use Modules\FRONTEND\Support\PageContent;

/**
 * Copy for the §8 footer-linked pages: Services hub, Contact, Bed and Cabin
 * Charges, and the nine service pages (Diagnostics, Home Sample Collection,
 * Online Report, Blood Bank, Dialysis, Cath Lab, Operation Theatres,
 * Pharmacy, Ambulance).
 *
 * The text is transcribed from the approved content document §8.1–§8.11.
 * Anything the document marked `[CONFIRM]` is deliberately left out rather
 * than invented — a missing figure the hospital still has to supply should
 * not be replaced with a guess on a public page.
 *
 * Safe to re-run: keyed on department_id + section_key, like PageCopySeeder.
 */
class FooterPageCopySeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->sections() as $section) {
            $key = $section['section_key'];
            unset($section['section_key']);

            PageSection::query()->updateOrCreate(
                ['department_id' => null, 'section_key' => $key],
                [...$section, 'is_active' => true],
            );
        }

        PageContent::forget();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sections(): array
    {
        return array_merge(
            $this->servicesHub(),
            $this->contact(),
            $this->bedCharges(),
            $this->diagnostics(),
            $this->homeCollection(),
            $this->onlineReport(),
            $this->bloodBank(),
            $this->dialysis(),
            $this->cathLab(),
            $this->operationTheatres(),
            $this->pharmacy(),
            $this->ambulance(),
        );
    }

    /** §8.1 Services hub — one card per service, each with its own page. */
    private function servicesHub(): array
    {
        return [
            $this->row('services.hero', [
                'badge' => 'Our Services',
                'title' => 'Everything you need for diagnosis, treatment and recovery, in one building.',
                'subtitle' => 'Start with the service you need. Each one has its own page with practical details.',
            ]),
            $this->row('services.grid', [
                'badge' => 'All services',
                'title' => 'Our Services',
                'items' => [
                    ['title' => 'Emergency', 'line' => 'Doctors, nurses and ambulance ready day and night.', 'url' => '/emergency', 'icon' => 'heart-pulse'],
                    ['title' => 'Critical Care', 'line' => 'ICU, CCU, HDU, NICU and Surgical HDU.', 'url' => '/critical-care', 'icon' => 'activity'],
                    ['title' => 'Diagnostics & Lab', 'line' => 'Blood tests, imaging and reports, mostly the same day.', 'url' => '/services/diagnostics', 'icon' => 'flask'],
                    ['title' => 'Home Sample Collection', 'line' => 'We collect your sample from home.', 'url' => '/services/home-sample-collection', 'icon' => 'drops'],
                    ['title' => 'Online Report', 'line' => 'Download your lab report from anywhere.', 'url' => '/services/online-report', 'icon' => 'download'],
                    ['title' => 'Blood Bank', 'line' => 'Screened blood and blood components.', 'url' => '/services/blood-bank', 'icon' => 'drops'],
                    ['title' => 'Dialysis', 'line' => 'Hemodialysis with kidney specialist care.', 'url' => '/services/dialysis', 'icon' => 'waves'],
                    ['title' => 'Cath Lab', 'line' => 'Angiogram, stenting and pacemaker.', 'url' => '/services/cath-lab', 'icon' => 'heart-pulse'],
                    ['title' => 'Operation Theatres', 'line' => 'Planned and emergency surgery with recovery care.', 'url' => '/services/operation-theatres', 'icon' => 'scan'],
                    ['title' => 'Pharmacy (24 hours)', 'line' => 'Genuine medicines, open round the clock.', 'url' => '/services/pharmacy', 'icon' => 'pill'],
                    ['title' => 'Ambulance', 'line' => 'AC ambulance across Dhaka, on call 24/7.', 'url' => '/services/ambulance', 'icon' => 'navigation'],
                    ['title' => 'Health Packages', 'line' => 'Check-up packages for individuals and companies.', 'url' => '/health-packages', 'icon' => 'clipboard-check'],
                ],
            ]),
            $this->row('services.cta', [
                'title' => 'Not sure which service you need?',
                'subtitle' => 'Call 10699 and our team will point you to the right desk.',
                'primary_button_text' => 'Call 10699',
                'primary_button_url' => 'tel:10699',
                'secondary_button_text' => 'Book Appointment',
                'secondary_button_url' => '/appointments/book',
            ]),
        ];
    }

    /** §8.16 Contact Us. */
    private function contact(): array
    {
        return [
            $this->row('contact.hero', [
                'badge' => 'Contact Us',
                'title' => 'We are here 24 hours a day. Call, write or visit us.',
                'subtitle' => 'Hotline, emergency, ambulance, email and the hospital address — all in one place.',
                'payload' => ['details' => [
                    ['label' => 'Hotline (24/7)', 'value' => '10699', 'href' => 'tel:10699', 'icon' => 'phone'],
                    ['label' => 'Emergency', 'value' => '+880 1847-331047', 'href' => 'tel:+8801847331047', 'icon' => 'heart-pulse'],
                    ['label' => 'Ambulance', 'value' => '+880 1409-961020', 'href' => 'tel:+8801409961020', 'icon' => 'navigation'],
                    ['label' => 'Email', 'value' => 'info@amzhospitalbd.com', 'href' => 'mailto:info@amzhospitalbd.com', 'icon' => 'mail'],
                    ['label' => 'Address', 'value' => 'Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212', 'href' => null, 'icon' => 'map-pin'],
                    ['label' => 'How to reach', 'value' => 'On Progati Sarani, near Uttar Badda bus stand', 'href' => null, 'icon' => 'map-pin'],
                ]],
            ]),
            $this->row('contact.form', [
                'badge' => 'Send a message',
                'title' => 'Write to us',
                'subtitle' => 'Fill in the form and our team will contact you within one working day.',
                'payload' => ['success' => 'Thank you. Our team will contact you within one working day.'],
            ]),
            $this->row('contact.map', [
                'badge' => 'Find us',
                'title' => 'AMZ Hospital Ltd.',
                'subtitle' => 'Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212',
                'payload' => ['directions_url' => 'https://www.google.com/maps/search/?api=1&query=AMZ+Hospital+Ltd+Uttar+Badda+Dhaka'],
            ]),
        ];
    }

    /** §8.11 Bed and Cabin Charges — the document supplies these figures. */
    private function bedCharges(): array
    {
        return [
            $this->row('bedcharges.hero', [
                'badge' => 'Admission charges',
                'title' => 'Bed and Cabin Charges',
                'subtitle' => "Daily bed charge covers the bed, nursing care and basic room services. Doctor's fees, medicines, tests, procedures and OT charges are billed separately.",
                'payload' => [
                    'note' => 'Charges may change. Please confirm at the admission desk or call 10699.',
                    'table' => [
                        ['group' => 'Critical care', 'type' => 'ICU', 'price' => '9,500'],
                        ['group' => 'Critical care', 'type' => 'CCU', 'price' => '7,000'],
                        ['group' => 'Critical care', 'type' => 'HDU', 'price' => '4,000'],
                        ['group' => 'Critical care', 'type' => 'NICU', 'price' => '2,500'],
                        ['group' => 'Ward', 'type' => 'General ward (Main and New Building)', 'price' => '2,200'],
                        ['group' => 'Ward', 'type' => 'Male / Female ward (New Building)', 'price' => '2,200'],
                        ['group' => 'Cabin', 'type' => 'Single cabin', 'price' => '3,000'],
                        ['group' => 'Cabin', 'type' => 'Single cabin (New Building)', 'price' => '3,500 – 4,000'],
                        ['group' => 'Cabin', 'type' => 'Shared cabin', 'price' => '3,000 – 4,500'],
                        ['group' => 'Cabin', 'type' => 'Double cabin', 'price' => '4,000 – 6,000'],
                        ['group' => 'Cabin', 'type' => 'Semi-double cabin (New Building)', 'price' => '5,000'],
                        ['group' => 'Cabin', 'type' => 'VIP double cabin', 'price' => '7,000'],
                        ['group' => 'Cabin', 'type' => 'VVIP cabin', 'price' => '8,000'],
                    ],
                ],
            ]),
        ];
    }

    /** §8.2 Diagnostics & Laboratory. */
    private function diagnostics(): array
    {
        return [
            $this->row('service.diagnostics.hero', [
                'badge' => 'Diagnostics & Laboratory',
                'title' => 'Accurate Tests. Timely Reports.',
                'subtitle' => 'Our in-house laboratory and imaging unit support every department, so most tests are done in the same building and reports reach your doctor quickly.',
                'primary_button_text' => 'Book a Test',
                'primary_button_url' => '/appointments/book',
                'secondary_button_text' => 'Download Report',
                'secondary_button_url' => '/services/online-report',
                'payload' => ['blocks' => [
                    ['kind' => 'list', 'heading' => 'Laboratory', 'items' => ['Biochemistry', 'Hematology', 'Microbiology and culture', 'Immunology and hormone tests', 'Serology (dengue, hepatitis and others)', 'Histopathology and cytology', 'Urine and stool tests']],
                    ['kind' => 'list', 'heading' => 'Imaging', 'items' => ['Digital X-ray', 'Ultrasound (USG) and Doppler', 'CT scan', 'ECG and echocardiography', 'ETT', 'Endoscopy and colonoscopy']],
                    ['kind' => 'list', 'heading' => 'Other tests', 'items' => ['USG-guided FNAC', 'Spirometry']],
                    ['kind' => 'prose', 'heading' => 'Report delivery', 'text' => 'Most routine reports are ready the same day; culture and biopsy take longer. Reports are also available online.'],
                    ['kind' => 'note', 'text' => 'For fasting blood sugar and lipid profile, do not eat for 8–12 hours before the test. Water is allowed.'],
                ]],
            ]),
        ];
    }

    /** §8.3 Home Sample Collection. */
    private function homeCollection(): array
    {
        return [
            $this->row('service.home-sample-collection.hero', [
                'badge' => 'Home Sample Collection',
                'title' => 'Give Your Sample at Home.',
                'subtitle' => 'Elderly, sick or busy? Our trained staff will come to your home, collect your blood or urine sample safely and bring it to the AMZ lab. You get the report online or at the hospital.',
                'primary_button_text' => 'Book Home Sample Collection',
                'primary_button_url' => '/appointments/book',
                'secondary_button_text' => 'Call 10699',
                'secondary_button_url' => 'tel:10699',
                'payload' => ['blocks' => [
                    ['kind' => 'steps', 'heading' => 'How it works', 'items' => ['Book online or call 10699', 'Choose date, time and tests', 'Our phlebotomist visits with sealed, single-use kits', 'Pay at home or online', 'Get your report online']],
                    ['kind' => 'prose', 'heading' => 'Areas covered', 'text' => 'Badda, Rampura, Banasree, Aftabnagar, Gulshan, Baridhara, Bashundhara, Notun Bazar and nearby.'],
                    ['kind' => 'prose', 'heading' => 'Charge and timing', 'text' => 'A home collection fee applies on top of the test cost. Our team confirms the fee and your time slot when you book.'],
                    ['kind' => 'faq', 'heading' => 'Common questions', 'items' => [
                        ['q' => 'Is it safe?', 'a' => 'Yes. Staff use new, single-use needles and sealed tubes for every patient.'],
                        ['q' => 'Can I give a fasting sample at home?', 'a' => 'Yes. Book an early-morning slot and stay fasting until the visit.'],
                    ]],
                ]],
            ]),
        ];
    }

    /** §8.4 Online Report. */
    private function onlineReport(): array
    {
        return [
            $this->row('service.online-report.hero', [
                'badge' => 'Online Report',
                'title' => 'Download Your Report',
                'subtitle' => 'Enter your Patient ID or Invoice number and mobile number to view and download your lab report.',
                'payload' => [
                    'form' => ['fields' => ['Patient ID or Invoice No.', 'Mobile number'], 'button' => 'Get Report'],
                    'help' => 'Report not found? Some tests take longer. Call 10699 with your invoice number.',
                    'note' => 'Imaging films and CDs are collected from the report delivery counter.',
                ],
            ]),
        ];
    }

    /** §8.5 Blood Bank. */
    private function bloodBank(): array
    {
        return [
            $this->row('service.blood-bank.hero', [
                'badge' => 'Blood Bank',
                'title' => 'Safe Blood, When It Matters.',
                'subtitle' => 'Our blood bank supports surgery, delivery, dialysis, critical care and patients with blood diseases. All blood is screened for infections before use.',
                'primary_button_text' => 'Call 10699',
                'primary_button_url' => 'tel:10699',
                'payload' => ['blocks' => [
                    ['kind' => 'list', 'heading' => 'What we offer', 'items' => ['Blood grouping and cross-matching', 'Screening for HIV, hepatitis B and C, syphilis and malaria', 'Whole blood and components (packed red cells, platelets, plasma)', 'Voluntary donor program']],
                    ['kind' => 'prose', 'heading' => 'Donate blood', 'text' => 'Healthy adults aged 18–60, weighing over 45 kg, can donate every 4 months. Come with a light meal and your NID.'],
                    ['kind' => 'faq', 'heading' => 'Common questions', 'items' => [
                        ['q' => 'Do I need to bring a donor?', 'a' => 'It depends on stock. Please speak to the blood bank in advance.'],
                        ['q' => 'Is donating blood safe?', 'a' => 'Yes. A new, sterile kit is used for every donor.'],
                    ]],
                    ['kind' => 'note', 'text' => 'Blood bank is open 24 hours. Call 10699.'],
                ]],
            ]),
        ];
    }

    /** §8.6 Dialysis Unit. */
    private function dialysis(): array
    {
        return [
            $this->row('service.dialysis.hero', [
                'badge' => 'Dialysis Unit',
                'title' => 'Regular Dialysis With Comfort and Care.',
                'subtitle' => 'Our dialysis unit offers hemodialysis for patients with kidney failure, supervised by kidney specialists, with trained dialysis nurses and the ICU close by if needed.',
                'primary_button_text' => 'Call 10699',
                'primary_button_url' => 'tel:10699',
                'secondary_button_text' => 'Nephrology',
                'secondary_button_url' => '/departments/nephrology',
                'payload' => ['blocks' => [
                    ['kind' => 'list', 'heading' => 'What we offer', 'items' => ['Maintenance hemodialysis (2–3 sessions a week)', 'Emergency dialysis', 'Dialysis for ICU patients', 'AV fistula creation by vascular surgeons', 'Regular review by nephrologist']],
                    ['kind' => 'prose', 'heading' => 'Session', 'text' => 'About 4 hours per session. Booking: call 10699 to fix your regular shift.'],
                ]],
            ]),
        ];
    }

    /** §8.7 Cath Lab. */
    private function cathLab(): array
    {
        return [
            $this->row('service.cath-lab.hero', [
                'badge' => 'Cath Lab',
                'title' => 'Heart Procedures, Close at Hand.',
                'subtitle' => "AMZ's cardiac cath lab lets our cardiologists see inside the heart's blood vessels and open blockages, with the CCU on the same floor for care after the procedure.",
                'primary_button_text' => 'Book Appointment',
                'primary_button_url' => '/appointments/book',
                'secondary_button_text' => 'Cardiology',
                'secondary_button_url' => '/departments/cardiology',
                'payload' => ['blocks' => [
                    ['kind' => 'list', 'heading' => 'Procedures', 'items' => ['Coronary angiogram', 'Angioplasty and stenting (PCI)', 'Primary PCI for heart attack', 'Temporary and permanent pacemaker']],
                    ['kind' => 'faq', 'heading' => 'Common questions', 'items' => [
                        ['q' => 'How long does an angiogram take?', 'a' => 'Usually 20–30 minutes; most patients go home the next day.'],
                        ['q' => 'Is it done through the hand or groin?', 'a' => 'Usually through the wrist (radial), sometimes the groin. Your cardiologist will decide.'],
                    ]],
                ]],
            ]),
        ];
    }

    /** §8.8 Operation Theatres. */
    private function operationTheatres(): array
    {
        return [
            $this->row('service.operation-theatres.hero', [
                'badge' => 'Operation Theatres',
                'title' => 'Safe Surgery, From Theatre to Recovery.',
                'subtitle' => 'AMZ has modern operation theatres for planned and emergency surgery, with anesthesia, a recovery area and Surgical HDU and ICU close by.',
                'primary_button_text' => 'Book Appointment',
                'primary_button_url' => '/appointments/book',
                'secondary_button_text' => 'Critical Care',
                'secondary_button_url' => '/critical-care',
                'payload' => ['blocks' => [
                    ['kind' => 'list', 'heading' => 'Surgery done', 'items' => ['General and laparoscopic', 'Laser proctology', 'Gynae and cesarean', 'Orthopedic', 'Urology', 'ENT', 'Neuro and spine', 'Pediatric', 'Plastic', 'HPB, thoracic and vascular']],
                    ['kind' => 'list', 'heading' => 'Before surgery', 'items' => ['Pre-operative tests and anesthesia check-up', 'Fasting as advised', 'Consent form signed by patient and attendant', 'Advance deposit at admission']],
                    ['kind' => 'faq', 'heading' => 'Common questions', 'items' => [
                        ['q' => 'Can family wait near the OT?', 'a' => 'Yes, one attendant may wait in the OT waiting area.'],
                        ['q' => 'Do you have surgery packages?', 'a' => 'Yes, for common operations. Ask at the help desk.'],
                    ]],
                ]],
            ]),
        ];
    }

    /** §8.9 Pharmacy. */
    private function pharmacy(): array
    {
        return [
            $this->row('service.pharmacy.hero', [
                'badge' => 'Pharmacy',
                'title' => 'Pharmacy — Open 24 Hours',
                'subtitle' => 'Our hospital pharmacy stays open day and night, with genuine medicines stored at the correct temperature, including cold-chain items such as insulin and vaccines.',
                'primary_button_text' => 'Call 10699',
                'primary_button_url' => 'tel:10699',
                'payload' => ['blocks' => [
                    ['kind' => 'list', 'heading' => 'What we stock', 'items' => ['Medicines for OPD and admitted patients', 'Surgical items and consumables', 'Pharmacist advice on how to take medicines']],
                ]],
            ]),
        ];
    }

    /** §8.10 Ambulance Service. */
    private function ambulance(): array
    {
        return [
            $this->row('service.ambulance.hero', [
                'badge' => 'Ambulance Service',
                'title' => 'Need an Ambulance? Call Now.',
                'subtitle' => 'Our ambulance team reaches your address quickly, anywhere in Dhaka, at a fair cost. Call +880 1409-961020 or 10699, 24 hours a day.',
                'primary_button_text' => 'Call Ambulance',
                'primary_button_url' => 'tel:+8801409961020',
                'secondary_button_text' => 'Call 10699',
                'secondary_button_url' => 'tel:10699',
                'payload' => ['blocks' => [
                    ['kind' => 'list', 'heading' => 'What we offer', 'items' => ['AC ambulance with oxygen', 'Patient transfer to and from AMZ', 'Inter-hospital transfer', 'ICU ambulance with trained staff', 'Outside-Dhaka trips on request']],
                    ['kind' => 'list', 'heading' => 'When you call, tell us', 'items' => ["Patient's condition", 'Exact address and a nearby landmark', 'A contact number']],
                    ['kind' => 'prose', 'heading' => 'Charge', 'text' => 'Depends on distance and ambulance type. Our team tells you the cost when you call.'],
                ]],
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function row(string $key, array $data): array
    {
        // A flat `items` list belongs in the payload, matching PageCopySeeder —
        // the Vue pages read `section.items` / `payload.items`, never a column.
        $items = $data['items'] ?? [];
        unset($data['items']);

        $payload = $data['payload'] ?? [];
        if ($items !== []) {
            $payload['items'] = $items;
        }

        return [
            'section_key' => $key,
            'badge' => $data['badge'] ?? null,
            'title' => $data['title'] ?? $key,
            'subtitle' => $data['subtitle'] ?? null,
            'primary_button_text' => $data['primary_button_text'] ?? null,
            'primary_button_url' => $data['primary_button_url'] ?? null,
            'secondary_button_text' => $data['secondary_button_text'] ?? null,
            'secondary_button_url' => $data['secondary_button_url'] ?? null,
            'image' => $data['image'] ?? null,
            'payload' => $payload === [] ? null : $payload,
        ];
    }
}

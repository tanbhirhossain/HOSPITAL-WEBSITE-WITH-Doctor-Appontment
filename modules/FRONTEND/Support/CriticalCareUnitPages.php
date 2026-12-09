<?php

namespace Modules\FRONTEND\Support;

/**
 * Extra blocks for each critical-care unit page.
 *
 * Copy is transcribed from AMZ Critical Care_image_Content 151026.docx.
 */
class CriticalCareUnitPages
{
    /**
     * @return array<string, mixed>
     */
    public static function meta(string $slug): array
    {
        return match ($slug) {
            'icu' => self::icu(),
            'ccu' => self::ccu(),
            'hdu' => self::hdu(),
            'nicu', 'nsu' => self::nicu(),
            'post-operative-care' => self::postOperative(),
            default => [],
        };
    }

    /** @return array<string, mixed> */
    private static function icu(): array
    {
        return [
            'hero_title' => 'Every Breath. Every Beat. Every Hour.',
            'hero_lead' => 'When an illness becomes life-threatening, our Intensive Care Unit provides ventilator support, continuous monitoring and specialist-led care day and night, while keeping your family informed at every step.',
            'pills' => ['Specialist-Led, 24/7', 'Ventilator-Ready Beds', 'Daily Family Updates'],
            'overlay' => [
                'kicker' => 'Intensive Care Unit',
                'title' => 'Specialist-Led Care',
                'lead' => 'Day and night',
                'checks' => ['Ventilator-Ready Beds', '24/7 Consultant Team', 'Daily Family Updates'],
            ],
            'features' => [
                ['number' => '01', 'title' => 'Ventilator-Ready Beds', 'icon' => 'activity'],
                ['number' => '02', 'title' => '24/7 Consultant-led Care Team', 'icon' => 'users'],
                ['number' => '03', 'title' => 'Standard Clinical Protocol', 'icon' => 'clipboard-check'],
                ['number' => '04', 'title' => 'Clear Family Updates', 'icon' => 'message-circle'],
            ],
            'understanding' => [
                'kicker' => 'Understanding ICU',
                'title' => 'What Is Intensive Care?',
                'headline' => 'Intensive care is for patients whose vital organs need constant watching and support that a regular ward cannot safely provide.',
                'paragraphs' => [
                    'Our ICU is a closely controlled unit. Every bed has a multi-parameter monitor, piped oxygen, suction and access to a mechanical ventilator, so everything the patient may need is within reach.',
                    'Critical Care Consultants lead the care, with trained in-house doctors and nurses in the unit around the clock. Internal medicine, cardiologists, surgeons, nephrologists and other specialists join whenever the patient\'s condition calls for it. Point-of-care lab tests and bedside imaging help the team act without delay. As the patient recovers, we plan a safe step-down to the HDU or ward and explain every decision to the family.',
                ],
            ],
            'environment' => [
                'image' => '/assets/images/pages/cc-hero-main.jpg',
                'caption' => 'Built for close observation, quick decisions and steady recovery.',
                'points' => [
                    ['title' => 'Continuous Monitoring', 'body' => 'Heart rhythm, oxygen, blood pressure and breathing tracked at every bed.', 'icon' => 'activity'],
                    ['title' => 'Organ Support', 'body' => 'Ventilators, infusion pumps and dialysis backup when the body needs help.', 'icon' => 'heart-pulse'],
                    ['title' => 'Team Decisions', 'body' => 'Specialists review and adjust the treatment plan together.', 'icon' => 'users'],
                ],
            ],
            'journey' => [
                'kicker' => 'Your Journey, Step by Step',
                'title' => 'What Happens in the ICU?',
                'steps' => [
                    ['number' => '01', 'title' => 'Admission & Stabilization', 'body' => 'Breathing, circulation and urgent needs are secured first.', 'icon' => 'scan'],
                    ['number' => '02', 'title' => 'Round-the-Clock Monitoring', 'body' => 'Vital signs are watched continuously and recorded regularly.', 'icon' => 'activity'],
                    ['number' => '03', 'title' => 'Targeted Treatment', 'body' => 'Ventilation, medicines and fluids are tailored to the care plan.', 'icon' => 'heart-pulse'],
                    ['number' => '04', 'title' => 'Daily Specialist Review', 'body' => 'Consultants assess progress and agree the next steps.', 'icon' => 'clipboard-check'],
                    ['number' => '05', 'title' => 'Step-Down & Recovery', 'body' => 'Safe transfer to the HDU or ward when the patient is ready.', 'icon' => 'arrow-right'],
                ],
            ],
            'team' => [
                'kicker' => 'The People Behind the Care',
                'title' => 'One Team, Focused on One Single Goal',
                'roles' => ['ICU Consultants', 'Critical Care Doctors', 'ICU Nurses', 'Consulting Specialists'],
                'cards' => [
                    ['initials' => 'CC', 'title' => 'AMZ Critical Care Team', 'lead' => 'ICU consultants & duty doctors', 'action' => 'View Profiles'],
                    ['initials' => 'RN', 'title' => 'AMZ ICU Nursing Team', 'lead' => 'Trained critical care nurses', 'action' => 'Meet the Team'],
                ],
            ],
            'gallery' => [
                ['image' => '/assets/images/pages/cc-hero-main.jpg', 'label' => 'ICU bay', 'featured' => true],
                ['image' => '/assets/images/pages/cc-hero-nurse.jpg', 'label' => 'Nursing care'],
                ['image' => '/assets/images/pages/cc-hero-station.jpg', 'label' => 'Nursing station'],
            ],
            'family' => [
                'image' => '/assets/images/pages/cc-hero-nurse.jpg',
                'title' => 'When your near & dear ones is in the ICU',
                'items' => [
                    ['title' => 'What should families expect?', 'body' => 'The ICU can feel overwhelming, with machines, tubes and alarms around each bed. This is normal. The doctor will explain your loved one\'s condition, the treatment plan and what each device is doing.'],
                    ['title' => 'How will we receive updates?', 'body' => 'A doctor briefs the family once a day at a set time, and contacts you sooner if anything important changes. Please choose one family member as the main contact so information stays clear and consistent.'],
                    ['title' => 'What should we bring?', 'body' => 'Previous prescriptions, test reports and discharge papers, a list of current medicines and allergies, and the national ID of the patient and the main contact. Please leave valuables at home.'],
                    ['title' => 'What are the visiting rules?', 'body' => 'Visiting hours are 11:00 AM–12:00 PM and 4:00–5:00 PM, one visitor at a time. Wash your hands and wear the gown, cap and shoe covers provided. Children and anyone with a cough, cold or fever should not visit.'],
                ],
            ],
            'faq_title' => 'Your ICU Questions, Answered',
            'faqs' => [
                ['title' => 'What is an ICU?', 'body' => 'A specialized unit for critically ill patients who need constant monitoring, organ support such as a ventilator, and frequent review by specialist doctors.'],
                ['title' => 'When does a patient need ICU care?', 'body' => 'Severe infection or sepsis, breathing failure, stroke, serious heart or kidney complications, major injury, poisoning, or recovery after major surgery: whenever vital organs need close support.'],
                ['title' => 'What does a ventilator do?', 'body' => 'It helps the lungs breathe when the patient cannot breathe well enough alone. It is usually temporary, and the team reduces support step by step as the lungs recover.'],
                ['title' => 'How is the patient monitored?', 'body' => 'Monitoring is tailored to each patient. It usually includes heart rhythm, oxygen level, breathing, blood pressure and temperature, with regular blood tests and bedside imaging when needed.'],
                ['title' => 'How are ICU charges calculated?', 'body' => 'Charges depend on the bed, medicines, tests and procedures the patient needs. Our billing desk will give you an estimate and keep you updated on the running bill.'],
                ['title' => 'How long will the ICU stay be?', 'body' => 'It depends on the illness and how the patient responds. Some patients need a day or two; others need longer. The doctor will guide you as recovery progresses.'],
            ],
            'cta' => [
                'kicker' => 'ICU at AMZ',
                'title' => 'Questions About ICU Admission?',
                'lead' => 'Talk to our team about admission, transfer or what to expect. We are available 24/7 on 10699.',
                'secondary_text' => 'Find a Specialist',
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function ccu(): array
    {
        return [
            'hero_title' => 'Heart Care, Where Minutes Matter.',
            'hero_lead' => 'For heart attacks, heart failure and dangerous rhythm problems, our Coronary Care Unit gives continuous cardiac monitoring and rapid treatment, with the Cath Lab under the same roof.',
            'pills' => ['24/7 Cardiac Monitoring', 'Cath Lab Next Door', 'Cardiology-Led Care'],
            'overlay' => [
                'kicker' => 'Coronary Care Unit',
                'title' => 'Rapid Cardiac Response',
                'checks' => ['Central Monitoring', 'Primary PCI Support', 'Defibrillation & Pacing'],
            ],
            'features' => [
                ['number' => '01', 'title' => 'Every Heartbeat Monitored', 'icon' => 'activity'],
                ['number' => '02', 'title' => 'Cardiology-Led Team', 'icon' => 'users'],
                ['number' => '03', 'title' => 'Cath Lab on the Same Floor', 'icon' => 'heart-pulse'],
                ['number' => '04', 'title' => 'Emergency-Ready, 24/7', 'icon' => 'phone'],
            ],
            'understanding' => [
                'kicker' => 'Understanding CCU',
                'title' => 'What Is Coronary Care?',
                'headline' => 'Coronary care is intensive care for the heart: constant rhythm monitoring and fast treatment when every minute protects heart muscle.',
                'paragraphs' => [
                    'Our CCU shares a floor with the AMZ Cardiac Cath Lab. A patient with a heart attack can move from Emergency to the CCU or Cath Lab quickly for an angiogram, stenting (primary PCI) or clot-dissolving treatment.',
                    'Every bed has a cardiac monitor linked to a central monitoring station, with piped oxygen and suction. Defibrillators, a temporary pacemaker, 12-lead ECG, ventilator support and bedside X-ray are always on hand.',
                    'A resident doctor is in the unit 24/7, with cardiologists and interventional cardiologists on call. ECG, cardiac blood tests and echocardiography guide each decision, followed by a clear recovery and rehabilitation plan.',
                ],
            ],
            'environment' => [
                'image' => '/assets/images/pages/cc-hero-station.jpg',
                'caption' => 'Continuous cardiac care, with the Cath Lab just steps away.',
                'points' => [
                    ['title' => 'Rhythm Monitoring', 'body' => 'Every heartbeat watched at the bedside and from the central station.', 'icon' => 'heart-pulse'],
                    ['title' => 'Rapid Intervention', 'body' => 'Cath Lab, defibrillation and temporary pacing ready around the clock.', 'icon' => 'activity'],
                    ['title' => 'Heart Recovery', 'body' => 'Medicines, lifestyle guidance and cardiac follow-up after discharge.', 'icon' => 'users'],
                ],
            ],
            'journey' => [
                'kicker' => 'Your Journey, Step by Step',
                'title' => 'What Happens in the CCU?',
                'steps' => [
                    ['number' => '01', 'title' => 'Rapid Assessment', 'body' => 'ECG and blood tests confirm what the heart needs.', 'icon' => 'scan'],
                    ['number' => '02', 'title' => 'Urgent Treatment', 'body' => 'Angiogram and stenting, or clot-dissolving medicine, as advised.', 'icon' => 'heart-pulse'],
                    ['number' => '03', 'title' => 'Continuous Monitoring', 'body' => 'Rhythm, blood pressure and oxygen watched day and night.', 'icon' => 'activity'],
                    ['number' => '04', 'title' => 'Daily Cardiology Review', 'body' => 'The team reviews progress and adjusts heart medicines.', 'icon' => 'clipboard-check'],
                    ['number' => '05', 'title' => 'Recovery & Follow-Up', 'body' => 'Safe discharge with a follow-up and rehabilitation plan.', 'icon' => 'arrow-right'],
                ],
            ],
            'team' => [
                'kicker' => 'The People Behind the Care',
                'title' => 'One Team, Focused on Every Heartbeat.',
                'roles' => ['Cardiologists', 'Interventional Cardiologists', 'CCU Nurses', 'Resident Doctors', 'Cath Lab Team', 'Lab & Imaging', 'Cardiac Rehab', 'Family Counseling'],
                'cards' => [
                    ['initials' => 'CD', 'title' => 'AMZ Cardiology Team', 'lead' => 'Cardiologists & interventional specialists', 'action' => 'View Profiles'],
                    ['initials' => 'RN', 'title' => 'AMZ CCU Nursing Team', 'lead' => 'Cardiac-trained nurses, 24/7', 'action' => 'Meet the Team'],
                    ['initials' => 'CL', 'title' => 'AMZ Cardiac Centre', 'lead' => 'Cath Lab, echo, ECG and ETT', 'action' => 'View Services', 'url' => '/centres'],
                ],
            ],
            'gallery' => [
                ['image' => '/assets/images/pages/cc-hero-main.jpg', 'label' => 'CCU', 'featured' => true],
                ['image' => '/assets/images/pages/cc-hero-nurse.jpg', 'label' => 'Cardiac nursing'],
                ['image' => '/assets/images/pages/cc-hero-station.jpg', 'label' => 'Monitoring'],
            ],
            'family' => [
                'image' => '/assets/images/pages/cc-hero-nurse.jpg',
                'title' => 'When Someone You Love Is in the CCU',
                'items' => [
                    ['title' => 'What should families expect?', 'body' => 'Your relative will be connected to a heart monitor and may have a drip and oxygen. The doctor will explain the diagnosis, any procedure planned and how you will be kept informed.'],
                    ['title' => 'How will we receive updates?', 'body' => 'A doctor briefs the family at a set time every day. When needed, we also share updates by video call, provide written progress notes in Bangla, and use a private counseling room for important conversations.'],
                    ['title' => 'What should we bring?', 'body' => 'Previous ECGs, echo and angiogram reports, the current medicine list, and the national ID of the main contact. Please tell the team about any allergies or blood thinners the patient takes.'],
                    ['title' => 'What are the visiting rules?', 'body' => 'Visiting hours are 11:00 AM–12:00 PM and 4:00–5:00 PM, one visitor at a time. A short briefing point at the entrance explains hand hygiene, gowns and shoe covers before you go in.'],
                ],
            ],
            'faq_title' => 'Your CCU Questions, Answered',
            'faqs' => [
                ['title' => 'What is a CCU?', 'body' => 'A Coronary Care Unit is an intensive care unit for heart conditions, with continuous rhythm monitoring and staff trained to act on cardiac emergencies.'],
                ['title' => 'When does a patient need CCU care?', 'body' => 'For a heart attack, unstable chest pain, heart failure, dangerous rhythm problems, or monitoring after an angiogram, stenting or pacemaker procedure.'],
                ['title' => 'How is the CCU different from the ICU?', 'body' => 'The CCU focuses on the heart and sits beside the Cath Lab. The ICU supports patients whose lungs, kidneys or several organs need help.'],
                ['title' => 'What warning signs should never be ignored?', 'body' => 'Chest pain or pressure, pain spreading to the arm, jaw or back, sudden breathlessness, sweating or fainting. Call 10699 or come to Emergency immediately.'],
                ['title' => 'How is the patient monitored?', 'body' => 'Each bed has a cardiac monitor linked to a central station, with alarms watched 24/7. Regular ECGs and blood tests show how the heart is recovering.'],
                ['title' => 'How long will the CCU stay be?', 'body' => 'Many patients stay one to two days before moving to a ward or cabin. The cardiologist will advise based on the patient\'s condition.'],
            ],
            'cta' => [
                'kicker' => 'CCU at AMZ',
                'title' => 'Questions About Heart Care?',
                'lead' => 'Talk to our cardiac team about coronary care, Cath Lab procedures and next steps. Available 24/7 on 10699.',
                'secondary_text' => 'Find a Cardiologist',
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function hdu(): array
    {
        return [
            'hero_title' => 'Closer Watch. Safer Path to Recovery.',
            'hero_lead' => 'For patients who need more attention than a ward but not full intensive care, our High Dependency Unit provides 24-hour monitoring, breathing support and dedicated nursing.',
            'pills' => ['24-Hour Close Monitoring', 'Step-Down From ICU', 'Dedicated Nursing'],
            'overlay' => [
                'kicker' => 'High Dependency Unit',
                'title' => 'Step-Down Care',
                'checks' => ['Monitor at Every Bed', 'Breathing Support', 'Early Mobilization'],
            ],
            'features' => [
                ['number' => '01', 'title' => 'Monitor at Every Bed', 'icon' => 'activity'],
                ['number' => '02', 'title' => 'Safe Step-Down From ICU', 'icon' => 'arrow-right'],
                ['number' => '03', 'title' => 'Breathing Support', 'icon' => 'heart-pulse'],
                ['number' => '04', 'title' => 'Early Mobilization', 'icon' => 'users'],
            ],
            'understanding' => [
                'kicker' => 'Understanding HDU',
                'title' => 'What Is High Dependency Care?',
                'headline' => 'High dependency care is for patients who need closer watching than a ward can offer, but do not need a ventilator.',
                'paragraphs' => [
                    'The HDU bridges intensive care and the ward. It suits patients stepping down from the ICU, those recovering from surgery, and anyone whose condition could change quickly and needs to be caught early.',
                    'Every bed has a multi-parameter monitor and piped oxygen. Non-invasive breathing support (BiPAP), infusion pumps and pressure-relief mattresses are in the unit, with a resident doctor present 24/7 under consultant supervision.',
                    'If a patient needs more support, the move to ICU is quick. Patients receive the right level of care for their condition.',
                ],
            ],
            'environment' => [
                'image' => '/assets/images/pages/cc-hero-station.jpg',
                'caption' => 'Closer watching between intensive care and the ward.',
                'points' => [
                    ['title' => 'Close Monitoring', 'body' => 'Monitors and nurses track vital signs around the clock.', 'icon' => 'activity'],
                    ['title' => 'Breathing Support', 'body' => 'Oxygen and BiPAP when a patient needs help without a ventilator.', 'icon' => 'heart-pulse'],
                    ['title' => 'Daily Team Round', 'body' => 'Doctors from several specialties review progress together.', 'icon' => 'users'],
                ],
            ],
            'journey' => [
                'kicker' => 'Your Journey, Step by Step',
                'title' => 'What Happens in the HDU?',
                'steps' => [
                    ['number' => '01', 'title' => 'Assessment & Care Plan', 'body' => 'The team reviews the patient on arrival and sets clear goals.', 'icon' => 'scan'],
                    ['number' => '02', 'title' => 'Close Monitoring', 'body' => 'Monitors and nurses track vital signs around the clock.', 'icon' => 'activity'],
                    ['number' => '03', 'title' => 'Treatment & Support', 'body' => 'Oxygen, BiPAP, medicines and fluids adjusted as needed.', 'icon' => 'heart-pulse'],
                    ['number' => '04', 'title' => 'Daily Team Round', 'body' => 'Doctors from several specialties review progress together.', 'icon' => 'clipboard-check'],
                    ['number' => '05', 'title' => 'Ward or ICU, as Needed', 'body' => 'Step down to the ward when ready, or up to ICU if required.', 'icon' => 'arrow-right'],
                ],
            ],
            'team' => [
                'kicker' => 'The People Behind the Care',
                'title' => 'One Team, Focused on One Patient.',
                'roles' => ['Supervising Consultants', 'Resident Doctors', 'HDU Nurses', 'Consulting Specialists', 'Physiotherapy', 'Family Counseling'],
                'cards' => [
                    ['initials' => 'MD', 'title' => 'AMZ Medical Board', 'lead' => 'Consultants across departments', 'action' => 'View Profiles'],
                    ['initials' => 'RN', 'title' => 'AMZ HDU Nursing Team', 'lead' => 'Specialized nursing, 24/7', 'action' => 'Meet the Team'],
                    ['initials' => 'SC', 'title' => 'Supporting Clinical Services', 'lead' => 'Lab, pharmacy, blood bank, dialysis', 'action' => 'View Services', 'url' => '/departments'],
                ],
            ],
            'gallery' => [
                ['image' => '/assets/images/pages/cc-hero-station.jpg', 'label' => 'HDU', 'featured' => true],
                ['image' => '/assets/images/pages/cc-hero-nurse.jpg', 'label' => 'Nursing'],
                ['image' => '/assets/images/pages/cc-hero-main.jpg', 'label' => 'Monitoring'],
            ],
            'family' => [
                'image' => '/assets/images/pages/cc-hero-nurse.jpg',
                'title' => 'When Someone You Love Is in the HDU',
                'items' => [
                    ['title' => 'What should families expect?', 'body' => 'Your relative will be on a monitor with nurses close by at all times. Moving to the HDU is often a sign of progress, a step toward the ward and home.'],
                    ['title' => 'How will we receive updates?', 'body' => 'A doctor briefs the family at a set time each day. Before discharge, the team counsels you on medicines, diet, mobility and follow-up visits.'],
                    ['title' => 'What should we bring?', 'body' => 'Previous prescriptions and reports, comfortable clothes for discharge day, and the national ID of the main contact. Please leave valuables at home.'],
                    ['title' => 'What are the visiting rules?', 'body' => 'Visiting hours are 11:00 AM–12:00 PM and 4:00–5:00 PM, one visitor at a time. Please wear the gown, cap and shoe covers provided and wash your hands before and after your visit.'],
                ],
            ],
            'faq_title' => 'Your HDU Questions, Answered',
            'faqs' => [
                ['title' => 'What is an HDU?', 'body' => 'A High Dependency Unit is a level of care between the ICU and the general ward, for patients who need close monitoring and frequent nursing attention.'],
                ['title' => 'When does a patient need HDU care?', 'body' => 'After stepping down from the ICU, after major surgery, or with conditions such as severe infection, breathing difficulty or unstable blood sugar that need close watching.'],
                ['title' => 'How is HDU different from ICU?', 'body' => 'HDU patients do not need a ventilator or full organ support. Each nurse looks after more patients than in the ICU.'],
                ['title' => 'How is the patient monitored?', 'body' => 'Each bed has a multi-parameter monitor, and nurses record observations regularly. Doctors review the patient daily, or sooner if anything changes.'],
                ['title' => 'What if the condition gets worse?', 'body' => 'The team watches for early warning signs. If more support is needed, the patient is moved to the ICU without delay and the family is informed.'],
                ['title' => 'How long will the HDU stay be?', 'body' => 'Usually a few days, until the patient is stable enough for the ward. The doctor will keep you updated.'],
            ],
            'cta' => [
                'kicker' => 'HDU at AMZ',
                'title' => 'Questions About HDU Care?',
                'lead' => 'Talk to our team about high dependency care and next steps. Available 24/7 on 10699.',
                'secondary_text' => 'Find a Specialist',
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function nicu(): array
    {
        return [
            'hero_title' => 'Expert Care for the Tiniest Newcomers.',
            'hero_lead' => 'When a newborn arrives early, small or unwell, our Neonatal Intensive Care Unit provides warmth, breathing support and specialist care from the very first moments, with parents close at every step.',
            'pills' => ['Warmth & Incubator Care', 'Dedicated Neonatologist', 'Parents as Partners'],
            'overlay' => [
                'kicker' => 'Newborn Intensive Care',
                'title' => 'Gentle, Watchful Care',
                'checks' => ['Incubators & Warmers', 'Neonatal Monitoring', 'Kangaroo Mother Care'],
            ],
            'features' => [
                ['number' => '01', 'title' => 'Warmth & Incubator Care', 'icon' => 'heart-pulse'],
                ['number' => '02', 'title' => 'Dedicated Neonatologist', 'icon' => 'users'],
                ['number' => '03', 'title' => 'Gentle Breathing Support', 'icon' => 'activity'],
                ['number' => '04', 'title' => 'Parents as Partners', 'icon' => 'users'],
            ],
            'understanding' => [
                'kicker' => 'Understanding NICU',
                'title' => 'What Is Neonatal Intensive Care?',
                'headline' => 'Neonatal intensive care is for newborns who need more help than a normal nursery can give, from breathing and warmth to feeding and infection control.',
                'paragraphs' => [
                    'Our NICU cares for babies born early or small, and babies with breathing difficulty, infection, jaundice or low blood sugar. It also cares for newborns needing close watching after surgery. The doctor\'s assessment decides whether a baby needs NICU care.',
                    'The unit has radiant warmers, incubators, neonatal ventilators, bubble CPAP, phototherapy and a neonatal monitor at every bed, linked to central monitoring. A dedicated neonatologist leads care, with a resident doctor present 24/7.',
                    'Our nurses are trained in neonatal resuscitation and guide parents through feeding, Kangaroo Mother Care and their first steps in caring for their baby. After discharge, babies return to our developmental follow-up clinic.',
                ],
            ],
            'environment' => [
                'image' => '/assets/images/pages/cc-hero-nurse.jpg',
                'caption' => 'A warm, watchful space where every newborn can grow stronger.',
                'points' => [
                    ['title' => 'Newborn Monitoring', 'body' => 'Heart rate, breathing, oxygen and temperature tracked around the clock.', 'icon' => 'activity'],
                    ['title' => 'Breathing Support', 'body' => 'Oxygen, bubble CPAP and ventilators when a baby needs help.', 'icon' => 'heart-pulse'],
                    ['title' => 'Growing Stronger', 'body' => 'Feeding support, nutrition and skin-to-skin care with parents.', 'icon' => 'users'],
                ],
            ],
            'journey' => [
                'kicker' => 'Your Baby\'s Journey, Step by Step',
                'title' => 'What Happens in the NICU?',
                'steps' => [
                    ['number' => '01', 'title' => 'Assessment & Stabilization', 'body' => 'Breathing, warmth and blood sugar are secured first.', 'icon' => 'scan'],
                    ['number' => '02', 'title' => 'Continuous Monitoring', 'body' => 'Monitors and nurses watch the baby day and night.', 'icon' => 'activity'],
                    ['number' => '03', 'title' => 'Treatment & Support', 'body' => 'Breathing support, phototherapy, nutrition and medicines as needed.', 'icon' => 'heart-pulse'],
                    ['number' => '04', 'title' => 'Daily Review With Parents', 'body' => 'The neonatologist reviews progress and updates you each morning.', 'icon' => 'clipboard-check'],
                    ['number' => '05', 'title' => 'Going Home & Follow-Up', 'body' => 'Discharge counseling and a follow-up clinic visit.', 'icon' => 'arrow-right'],
                ],
            ],
            'team' => [
                'kicker' => 'The People Behind the Care',
                'title' => 'Our Dedicated trained expert is Caring for Your Baby.',
                'roles' => ['Neonatologist', 'Resident Doctors', 'NICU Nurses', 'Pediatric Specialists', 'Feeding Support', 'Counseling'],
                'cards' => [
                    ['initials' => 'NN', 'title' => 'AMZ Neonatal Team', 'lead' => 'Neonatologist & pediatric specialists', 'action' => 'View Profiles'],
                    ['initials' => 'RN', 'title' => 'AMZ NICU Nursing Team', 'lead' => 'Neonatal resuscitation-trained nurses', 'action' => 'Meet the Team'],
                    ['initials' => 'MN', 'title' => 'Mother & Newborn Centre', 'lead' => 'Delivery, pediatrics and NICU', 'action' => 'View Services', 'url' => '/departments'],
                ],
            ],
            'gallery' => [
                ['image' => '/assets/images/pages/cc-hero-nurse.jpg', 'label' => 'NICU', 'featured' => true],
                ['image' => '/assets/images/pages/cc-hero-main.jpg', 'label' => 'Monitoring'],
                ['image' => '/assets/images/pages/cc-hero-station.jpg', 'label' => 'Station'],
            ],
            'family' => [
                'image' => '/assets/images/pages/cc-hero-nurse.jpg',
                'title' => 'When Your Baby Is in the NICU',
                'items' => [
                    ['title' => 'What should parents expect?', 'body' => 'Your baby may be in an incubator or under a warmer, with small sensors and tubes. It can look overwhelming at first. The team will explain what each device does and how your baby is doing.'],
                    ['title' => 'How will we receive updates?', 'body' => 'The doctor briefs parents every morning at 8:30 AM, and sooner if anything changes. You also receive written progress updates in Bangla and counseling before discharge.'],
                    ['title' => 'What should we bring?', 'body' => 'Clean baby clothes, soft wrap cloths, and the mother\'s antenatal and delivery records. If the mother can express breast milk, the nurses will guide you on how to bring it.'],
                    ['title' => 'What are the visiting rules?', 'body' => 'Parents may visit 10:00 AM–1:00 PM and 4:00–5:00 PM. Wash your hands, wear the gown, cap and shoe covers provided, and please stay away if you have a cough, cold or fever.'],
                ],
            ],
            'faq_title' => 'Your NICU Questions, Answered',
            'faqs' => [
                ['title' => 'What is a NICU?', 'body' => 'A Neonatal Intensive Care Unit is a specialized unit for newborns who are premature, small or unwell and need close monitoring and treatment.'],
                ['title' => 'When does a baby need NICU care?', 'body' => 'Premature birth, low birth weight, breathing difficulty, need for oxygen, infection, jaundice, unstable blood sugar or temperature, birth defects, or care after surgery. Babies of mothers with diabetes, high blood pressure or a difficult delivery may also need observation.'],
                ['title' => 'Who looks after my baby?', 'body' => 'A dedicated neonatologist leads a team of resident doctors and NICU nurses trained in neonatal resuscitation, with pediatric specialists joining as needed.'],
                ['title' => 'How is my baby monitored?', 'body' => 'Each bed has a neonatal monitor tracking heart rate, breathing and oxygen, linked to a central station and watched 24/7.'],
                ['title' => 'Can I hold my baby?', 'body' => 'Once your baby is stable, nurses will help you with skin-to-skin Kangaroo Mother Care, which keeps babies warm, supports breastfeeding and helps them grow.'],
                ['title' => 'How long will my baby stay?', 'body' => 'It depends on how early or unwell the baby is. Some stay a few days; premature babies usually stay until they are feeding well and gaining weight.'],
            ],
            'cta' => [
                'kicker' => 'NICU at AMZ',
                'title' => 'Questions About Newborn Care?',
                'lead' => 'Talk to our neonatal team about NICU care and what to expect. Available 24/7 on 10699.',
                'secondary_text' => 'Find a Pediatrician',
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function postOperative(): array
    {
        return [
            'hero_title' => 'Safe Hands After Major Surgery.',
            'hero_lead' => 'The first hours and days after a major operation matter most. Our Surgical High Dependency Unit provides close monitoring, effective pain control and attentive nursing until you are ready for the ward.',
            'pills' => ['Post-Operative Monitoring', 'Surgeon-Led Care', 'Fast ICU Access'],
            'overlay' => [
                'kicker' => 'Surgical High Dependency Unit',
                'title' => 'Post-Operative Recovery',
                'checks' => ['Pain Control', 'Wound & Fluid Care', 'Surgical Team'],
            ],
            'features' => [
                ['number' => '01', 'title' => 'Close Post-Op Monitoring', 'icon' => 'activity'],
                ['number' => '02', 'title' => 'Surgeon & Anesthesia Team', 'icon' => 'users'],
                ['number' => '03', 'title' => 'Effective Pain Control', 'icon' => 'heart-pulse'],
                ['number' => '04', 'title' => 'Early, Safe Mobilization', 'icon' => 'arrow-right'],
            ],
            'understanding' => [
                'kicker' => 'Understanding Surgical HDU',
                'title' => 'What Is a Surgical HDU?',
                'headline' => 'A Surgical HDU is for patients who need closer watching in the first hours and days after a major operation than a ward can offer.',
                'paragraphs' => [
                    'After major abdominal, colorectal, hepatobiliary, vascular, thoracic, urological or gynecological surgery, some patients need extra attention. Older patients and those with heart, lung, kidney or diabetic conditions benefit most from this added layer of safety.',
                    'Nurses closely monitor vital signs, pain, wounds, drains, fluid balance and urine output. The operating surgeon and the anesthesia team review the patient regularly and adjust treatment as recovery progresses.',
                    'Early movement, breathing exercises and nutrition speed up recovery. If more support is needed, the ICU team takes over without delay. Once stable, the patient moves to a ward or cabin.',
                ],
            ],
            'environment' => [
                'image' => '/assets/images/pages/cc-hero-station.jpg',
                'caption' => 'Close watching in the critical first hours after surgery.',
                'points' => [
                    ['title' => 'Vital Sign Monitoring', 'body' => 'Heart, breathing, blood pressure and oxygen tracked closely.', 'icon' => 'activity'],
                    ['title' => 'Pain & Wound Care', 'body' => 'Pain relief, wound and drain care by trained nurses.', 'icon' => 'heart-pulse'],
                    ['title' => 'Coordinated Recovery', 'body' => 'Surgeons, anesthetists and nurses plan each step together.', 'icon' => 'users'],
                ],
            ],
            'journey' => [
                'kicker' => 'Your Recovery, Step by Step',
                'title' => 'What Happens in the Surgical HDU?',
                'steps' => [
                    ['number' => '01', 'title' => 'Handover From Theater', 'body' => 'The surgical and anesthesia teams hand over the care plan.', 'icon' => 'scan'],
                    ['number' => '02', 'title' => 'Close Monitoring', 'body' => 'Vital signs, pain, wounds and fluids checked regularly.', 'icon' => 'activity'],
                    ['number' => '03', 'title' => 'Treatment & Support', 'body' => 'Pain relief, fluids, antibiotics and oxygen as prescribed.', 'icon' => 'heart-pulse'],
                    ['number' => '04', 'title' => 'Surgical Review', 'body' => 'The surgeon checks recovery and agrees the next steps.', 'icon' => 'clipboard-check'],
                    ['number' => '05', 'title' => 'Transfer to Ward', 'body' => 'The patient moves to a ward or cabin once stable.', 'icon' => 'arrow-right'],
                ],
            ],
            'team' => [
                'kicker' => 'The People Behind the Care',
                'title' => 'One Team, From Theater to Recovery.',
                'roles' => ['Operating Surgeons', 'Anesthesia Team', 'Surgical HDU Nurses', 'Resident Doctors', 'ICU Team', 'Physiotherapy', 'Lab & Pharmacy', 'Family Counseling'],
                'cards' => [
                    ['initials' => 'SG', 'title' => 'AMZ Surgical Team', 'lead' => 'Surgeons across specialties', 'action' => 'View Profiles'],
                    ['initials' => 'RN', 'title' => 'AMZ Surgical Nursing Team', 'lead' => 'Post-operative nursing, 24/7', 'action' => 'Meet the Team'],
                    ['initials' => 'SD', 'title' => 'AMZ Surgical Departments', 'lead' => 'General, colorectal, vascular & more', 'action' => 'View Services', 'url' => '/departments'],
                ],
            ],
            'gallery' => [
                ['image' => '/assets/images/pages/cc-hero-station.jpg', 'label' => 'Surgical HDU', 'featured' => true],
                ['image' => '/assets/images/pages/cc-hero-nurse.jpg', 'label' => 'Nursing'],
                ['image' => '/assets/images/pages/cc-hero-main.jpg', 'label' => 'Recovery'],
            ],
            'family' => [
                'image' => '/assets/images/pages/cc-hero-nurse.jpg',
                'title' => 'When Someone You Love Is in the Surgical HDU',
                'items' => [
                    ['title' => 'What should families expect?', 'body' => 'After surgery your relative may be drowsy and have drips, drains or a catheter. This is normal. The surgeon will explain how the operation went and what recovery will look like.'],
                    ['title' => 'How will we receive updates?', 'body' => 'The surgeon or duty doctor updates the family after the operation and during daily rounds. Please choose one family member as the main contact.'],
                    ['title' => 'What should we bring?', 'body' => 'Comfortable loose clothes, toiletries and the patient\'s regular medicine list. Please do not bring food unless the team advises it.'],
                    ['title' => 'What are the visiting rules?', 'body' => 'Post-operative visiting is 10:00–11:00 AM, one visitor at a time. Clean hands and the gown and shoe covers provided protect the patient\'s wound from infection.'],
                ],
            ],
            'faq_title' => 'Your Surgical HDU Questions, Answered',
            'faqs' => [
                ['title' => 'What is a Surgical HDU?', 'body' => 'A high dependency unit for patients recovering from major surgery who need closer monitoring than a general ward provides.'],
                ['title' => 'Who needs Surgical HDU care?', 'body' => 'Patients after major or long operations, older patients, and those with heart, lung, kidney or diabetic conditions that raise the risk after surgery.'],
                ['title' => 'How is it different from the ICU?', 'body' => 'Surgical HDU patients are generally stable and do not need a ventilator. If that changes, the ICU team takes over quickly.'],
                ['title' => 'Will my pain be controlled?', 'body' => 'Yes. Pain is checked regularly and treated with the right medicines, so the patient can rest, breathe deeply and start moving early.'],
                ['title' => 'How is the patient monitored?', 'body' => 'Vital signs, pain score, wound, drains and urine output are checked and recorded regularly, with a doctor available at all times.'],
                ['title' => 'How long will the stay be?', 'body' => 'Usually one to three days, depending on the operation and recovery. The surgeon will advise.'],
            ],
            'cta' => [
                'kicker' => 'Surgical care at AMZ',
                'title' => 'Planning a Major Surgery?',
                'lead' => 'Talk to our surgical team about your operation, recovery and what to expect. Available 24/7 on 10699.',
                'secondary_text' => 'Find a Surgeon',
            ],
        ];
    }
}

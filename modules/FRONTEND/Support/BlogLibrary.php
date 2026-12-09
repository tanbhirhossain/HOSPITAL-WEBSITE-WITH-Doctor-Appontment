<?php

namespace Modules\FRONTEND\Support;

/**
 * Seed payloads for the /blogs hub: topic guides and short videos.
 *
 * These are stored as `articles` (kind = blog) with `meta.format` set, so
 * the listing is CMS-driven and the homepage can skip them.
 */
class BlogLibrary
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function guides(): array
    {
        return [
            [
                'title' => 'Symptoms Guide',
                'excerpt' => 'Understand common warning signs and when to seek care.',
                'category' => 'Symptoms',
                'image' => null,
                'meta' => ['format' => 'guide', 'icon' => 'clipboard'],
                'body' => "Some symptoms are a reason to book a routine appointment. Others need same-day review. This guide is a starting point, not a diagnosis.\n\n## Common warning signs\nChest discomfort, sudden shortness of breath, one-sided weakness, fainting, or heavy bleeding are reasons to seek urgent care rather than waiting for a booked slot.\n\nFever that lasts, unexplained weight loss, a new lump, or a cough that does not settle are worth raising with a physician even when they feel mild.\n\n## When to seek care\nIf you are unsure, call the hospital hotline or attend emergency services. The treating team decides the appropriate next step.\n\nThis content is for educational purposes and should not replace professional medical advice.",
            ],
            [
                'title' => 'Treatment Guide',
                'excerpt' => 'Learn about care pathways, procedures, and recovery basics.',
                'category' => 'Treatment',
                'image' => null,
                'meta' => ['format' => 'guide', 'icon' => 'stethoscope'],
                'body' => "Treatment at AMZ is planned around the patient, the condition and what the clinical team finds on review. Pathways differ between specialties.\n\n## Care pathways\nMany conditions start with a consultation, then investigations, then a plan that may include medicine, a procedure, or watchful waiting. The sequence is decided by the treating doctor.\n\n## Procedures and recovery\nIf a procedure is advised, the team explains preparation, what happens on the day, and what recovery usually involves. Individual recovery times vary.\n\nThis content is for educational purposes and should not replace professional medical advice.",
            ],
            [
                'title' => 'Health Checkup Guide',
                'excerpt' => 'See what routine screenings may be relevant for you.',
                'category' => 'Checkups',
                'image' => null,
                'meta' => ['format' => 'guide', 'icon' => 'calendar'],
                'body' => "Routine checks can find conditions that develop without obvious symptoms, including high blood pressure and diabetes.\n\n## What a checkup may include\nA typical review looks at blood pressure, blood sugar, weight and, where relevant, cholesterol. Extra tests depend on age, history and what the physician finds.\n\n## How often to come\nThere is no single schedule for everyone. Adults with no known risk factors generally benefit from a periodic check; those with a family history or an existing condition should follow the plan their doctor sets.\n\nThis content is for educational purposes and should not replace professional medical advice.",
            ],
            [
                'title' => 'Patient Guide',
                'excerpt' => 'Helpful information for appointments, visits, and care.',
                'category' => 'Visits',
                'image' => null,
                'meta' => ['format' => 'guide', 'icon' => 'users'],
                'body' => "A little preparation makes an appointment smoother for you and for the clinical team.\n\n## Before you arrive\nBring a national ID, a current medicine list, and any recent reports or scans. Arrive a few minutes early so registration is not rushed.\n\n## During the visit\nShare symptoms in the order they started, and mention every medicine you take, including those bought without a prescription. Ask if anything about the plan is unclear.\n\nThis content is for educational purposes and should not replace professional medical advice.",
            ],
            [
                'title' => 'Emergency Guide',
                'excerpt' => 'Know what to do in urgent situations and emergencies.',
                'category' => 'Emergency',
                'image' => null,
                'meta' => ['format' => 'guide', 'icon' => 'activity'],
                'body' => "Emergency services at AMZ run at all hours and do not need an appointment.\n\n## When to come in\nSevere chest pain, difficulty breathing, stroke symptoms, uncontrolled bleeding, a seizure, or a sudden collapse are reasons to come in immediately or to call for an ambulance.\n\n## What to bring if you can\nA national ID and a list of medicines help the team, but do not delay arrival to collect them.\n\nIf this is an emergency, contact AMZ Hospital's emergency service or call the hotline.\n\nThis content is for educational purposes and should not replace professional medical advice.",
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function videos(): array
    {
        return [
            [
                'title' => 'Understanding Common Symptoms',
                'excerpt' => 'A short explainer on which symptoms need a booked review and which need same-day care.',
                'category' => 'Doctor Explainer',
                'image' => '/assets/images/pages/blog-thumb-1.jpg',
                'meta' => [
                    'format' => 'video',
                    'kicker' => 'Doctor Explainer',
                    'duration' => '6 min',
                ],
                'body' => "This short film walks through common symptoms and how the hospital triages them.\n\n## What the film covers\nWarning signs that need urgent care, symptoms that can wait for a booked appointment, and how to describe what you are feeling when you arrive.\n\nThere is no substitute for an individual assessment. If you are unsure, call the hotline.\n\nThis content is for educational purposes and should not replace professional medical advice.",
            ],
            [
                'title' => 'Healthy Habits for Everyday Life',
                'excerpt' => 'Practical habits that support blood pressure, sleep and long-term wellbeing.',
                'category' => 'Health Awareness',
                'image' => '/assets/images/pages/blog-video-health.jpg',
                'meta' => [
                    'format' => 'video',
                    'kicker' => 'Health Awareness',
                    'duration' => '4 min',
                ],
                'body' => "Small, regular habits often matter more than short bursts of effort.\n\n## What the film covers\nSleep, movement, salt, and why one-off diets rarely hold. The film is general information, not a personal plan.\n\nThis content is for educational purposes and should not replace professional medical advice.",
            ],
            [
                'title' => 'Preparing for Your Appointment',
                'excerpt' => 'What to bring, what to mention, and how to make a consultation more useful.',
                'category' => 'Patient Education',
                'image' => '/assets/images/pages/blog-video-patient.jpg',
                'meta' => [
                    'format' => 'video',
                    'kicker' => 'Patient Education',
                    'duration' => '5 min',
                ],
                'body' => "A prepared visit is usually a shorter, clearer visit.\n\n## What the film covers\nID and reports to bring, how to list medicines, and the questions that help a specialist understand the problem quickly.\n\nThis content is for educational purposes and should not replace professional medical advice.",
            ],
            [
                'title' => 'Inside Our Care Experience',
                'excerpt' => 'A look at how patients move from arrival through consultation and follow-up.',
                'category' => 'Hospital Updates',
                'image' => '/assets/images/pages/blog-video-updates.jpg',
                'meta' => [
                    'format' => 'video',
                    'kicker' => 'Hospital Updates',
                    'duration' => '3 min',
                ],
                'body' => "This film is a walk-through of a typical outpatient visit at AMZ, from registration to follow-up.\n\n## What the film covers\nArrival, waiting, the consultation, and how results are shared afterwards. Emergency care follows a different path and does not require an appointment.\n\nThis content is for educational purposes and should not replace professional medical advice.",
            ],
        ];
    }
}

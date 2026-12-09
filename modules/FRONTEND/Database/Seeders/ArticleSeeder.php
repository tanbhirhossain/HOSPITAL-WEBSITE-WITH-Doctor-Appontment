<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\FRONTEND\Models\Article;
use Modules\FRONTEND\Support\BlogLibrary;

/**
 * News and blog posts.
 *
 * These replace the six rows PageContentSeeder used to write, which all
 * carried the same title, the same excerpt and no body at all - so the
 * /news and /blogs pages showed identical cards linking to empty articles.
 *
 * The copy below is authored demonstration content, not reporting about
 * real events. Replace it before the site goes live.
 */
class ArticleSeeder extends Seeder
{
    public const NEWS = [
        [
            'title' => 'Free Health Checkup Camp Held in Gulshan',
            'excerpt' => 'Residents received physician consultations, blood sugar and blood pressure screening, and ECG at a one-day camp.',
            'image' => '/assets/images/news-corridor.jpg',
            'author' => 'AMZ Hospital',
            'body' => "A one-day free health checkup camp offered general physician consultations and basic screening to residents of Gulshan and the surrounding neighbourhoods.\n\nAttendees were seen by general physicians and had blood pressure, blood sugar and ECG checks carried out on site. Anyone whose results needed a closer look was advised on the appropriate next step and referred for follow-up where necessary.\n\nScreening camps are one of the ways the hospital supports early detection of conditions that often develop without obvious symptoms, particularly high blood pressure and diabetes. Early identification usually means simpler treatment and better long-term outcomes.\n\nDetails of future camps are published on this page and at the hospital's reception desk.",
        ],
        [
            'title' => 'Expanded Diagnostic Services Now Available',
            'excerpt' => 'Additional laboratory and imaging capacity has been added to shorten waiting times for routine investigations.',
            'image' => '/assets/images/news-bed.jpg',
            'author' => 'AMZ Hospital',
            'body' => "The hospital has added capacity to its diagnostic services, covering both laboratory testing and imaging.\n\nThe change is intended to reduce the time patients wait for routine investigations and to make same-day results available for a wider range of tests. Where a result is needed before a consultation, the requesting doctor can now usually receive it in time to discuss it during the appointment.\n\nPatients are advised to bring any previous reports and imaging to their appointment so the clinical team can compare results over time rather than reading a single snapshot.\n\nFasting requirements still apply to certain blood tests. Reception can confirm whether an individual test requires fasting when the appointment is booked.",
        ],
        [
            'title' => 'World Heart Day: Know Your Numbers',
            'excerpt' => 'A reminder of the four measurements that say the most about cardiovascular risk, and how often to check them.',
            'image' => '/assets/images/news-theatre.jpg',
            'author' => 'AMZ Hospital',
            'body' => "Marking World Heart Day, the hospital is encouraging adults to know four numbers: blood pressure, blood sugar, cholesterol and body mass index.\n\nEach of these can be measured quickly, and each can be abnormal for years without causing noticeable symptoms. High blood pressure in particular rarely produces warning signs, which is why it is often found only when something else prompts a check.\n\nHow often to check depends on age, existing conditions and family history. Adults with no known risk factors generally benefit from a periodic check, while those with a family history of heart disease or diabetes should discuss a more frequent schedule with their physician.\n\nA cardiac consultation can be booked directly, or through a general physician who can advise whether specialist review is needed.",
        ],
        [
            'title' => 'Maternity Services Extended with Antenatal Classes',
            'excerpt' => 'Structured antenatal sessions now run alongside routine pregnancy care for expectant parents.',
            'image' => '/assets/images/news-corridor.jpg',
            'author' => 'AMZ Hospital',
            'body' => "Antenatal classes now run alongside routine pregnancy care, giving expectant parents structured preparation for labour, delivery and the early weeks with a newborn.\n\nSessions cover what to expect during labour, pain relief options, recognising the signs that labour has begun, and newborn feeding and care. Partners are welcome to attend.\n\nThe classes are designed to sit alongside clinical care rather than replace it. Any question specific to an individual pregnancy is answered by the obstetric team directly.\n\nPlaces are limited so that each group stays small enough for individual questions. Booking in advance is recommended.",
        ],
        [
            'title' => 'Hospital Introduces Extended Evening Consulting Hours',
            'excerpt' => 'Selected specialties now offer late afternoon and evening appointments for patients who cannot attend during the working day.',
            'image' => '/assets/images/news-bed.jpg',
            'author' => 'AMZ Hospital',
            'body' => "Extended evening consulting hours have been introduced for a number of specialties, so patients who cannot take time away from work during the day can still be seen.\n\nAppointments in the extended hours are the same length as daytime consultations and include access to the same diagnostic services where the result is needed the same day.\n\nAvailability varies by specialty, and not every consultant holds evening clinics. The booking form shows only the slots that are genuinely open, so an appointment made through it does not need to be confirmed separately.\n\nEmergency care remains available at all hours and does not require an appointment.",
        ],
        [
            'title' => 'Infection Prevention Training Completed Across Wards',
            'excerpt' => 'Clinical and support staff completed a refresher programme covering hand hygiene, sterilisation and isolation practice.',
            'image' => '/assets/images/news-theatre.jpg',
            'author' => 'AMZ Hospital',
            'body' => "Clinical and support teams across the hospital have completed a refresher programme on infection prevention and control.\n\nThe programme covered hand hygiene, sterilisation of instruments, safe handling of linen and waste, and isolation practice for patients with transmissible infections.\n\nRefresher training is repeated at regular intervals rather than once, because consistency in these routines is what determines whether they hold up under pressure. New staff complete it as part of induction.\n\nPatients and visitors can support the same effort by using the hand rub provided at ward entrances and by following any isolation guidance the nursing team explains.",
        ],
    ];

    public const BLOGS = [
        [
            'title' => 'Understanding Your Blood Pressure Reading',
            'excerpt' => 'What the two numbers in a blood pressure reading mean, and why one measurement on its own rarely tells the whole story.',
            'image' => '/assets/images/blog-doctor.jpg',
            'author' => 'AMZ Hospital',
            'body' => "A blood pressure reading is written as two numbers, such as 120 over 80. The first is the systolic pressure, the force as the heart contracts. The second is the diastolic pressure, the force as the heart relaxes between beats.\n\n## What the two numbers mean
Both matter. A raised systolic reading is common in older adults, while a raised diastolic reading is more often seen in younger people. Either can indicate that treatment or closer monitoring is worth discussing.\n\n## Why one reading is not a diagnosis
One reading is not a diagnosis. Blood pressure changes through the day, rises with exertion and stress, and is often higher in a clinic than at home. A single high reading is a reason to measure again, not a reason to start treatment.\n\nIf several readings taken over days or weeks are consistently above the range your doctor considers appropriate, they may suggest ambulatory monitoring, which records pressure across a full day and night.\n\n## When to speak to a physician
This article is general information and does not replace individual medical advice. Speak to a physician about your own readings.",
        ],
        [
            'title' => 'Why Sleep Matters More Than You Think',
            'excerpt' => 'Sleep affects blood sugar, blood pressure, immune function and mood. Here is what reasonable sleep hygiene looks like in practice.',
            'image' => '/assets/images/blog-room.jpg',
            'author' => 'AMZ Hospital',
            'body' => "Sleep is often treated as the first thing to sacrifice when life gets busy, but it underpins a surprising amount of physical health. Habitual short sleep is associated with higher blood pressure, poorer blood sugar control, reduced immune function and low mood.\n\n## How much sleep is enough
Most adults need somewhere between seven and nine hours. What matters as much as total hours is regularity: going to bed and waking at roughly consistent times helps the body's internal clock settle, which makes falling asleep easier.\n\nPractical changes that tend to help include keeping the room dark and cool, avoiding caffeine late in the afternoon, and putting screens away in the last hour before bed. Alcohol can make falling asleep easier but fragments sleep later in the night.\n\n## When to raise it with a doctor
Persistent difficulty falling or staying asleep, loud snoring, or waking unrefreshed despite adequate hours are worth raising with a doctor. Each can have a treatable underlying cause.",
        ],
        [
            'title' => 'Reading a Lab Report Without Panicking',
            'excerpt' => 'Reference ranges, flagged values and why a single out-of-range result is usually a prompt for discussion rather than alarm.',
            'image' => '/assets/images/blog-ward.jpg',
            'author' => 'AMZ Hospital',
            'body' => "A laboratory report can be intimidating, particularly when a value is marked high or low. Understanding how the report is built removes most of the worry.\n\nEach result sits next to a reference range, which is the interval within which most healthy people fall. It is a statistical range, not a threshold between sick and well, so a value slightly outside it is common and often insignificant.\n\nResults also have to be read together. A single slightly abnormal value rarely means much on its own, while a pattern across several related values is what prompts further investigation. This is why doctors ask about symptoms and examine before ordering follow-up tests.\n\nBring previous reports to your appointment. Whether a value has changed over months is frequently more informative than whether it sits just outside the range today.\n\nNever start, stop or change a medicine on the basis of a report alone. Discuss the results with the doctor who requested them.",
        ],
        [
            'title' => 'Preparing for a Surgical Procedure',
            'excerpt' => 'The practical steps that make admission smoother, from fasting rules to what to bring and who to tell.',
            'image' => '/assets/images/blog-doctor.jpg',
            'author' => 'AMZ Hospital',
            'body' => "Good preparation makes the day of a procedure calmer and reduces the chance of a delay on the day.\n\nFasting is the instruction most often misunderstood. For many procedures, food must be stopped several hours beforehand, while water may be permitted until closer to the time. The exact rule depends on the procedure and the type of anaesthesia, so follow the instruction you are given rather than a general rule.\n\nTell the surgical team about every medicine you take, including over-the-counter drugs and supplements. Some affect bleeding or interact with anaesthesia, and a few need to be paused beforehand. Do not stop a prescribed medicine without being told to.\n\nArrange transport home and an adult to stay with you for the first day if you are having sedation or a general anaesthetic. Bring loose, comfortable clothing and any imaging or reports you already have.\n\nIf you develop a fever, cough or any new illness in the days beforehand, call the hospital. It may be safer to reschedule.",
        ],
        [
            'title' => 'Diabetes in Bangladesh: What to Watch For',
            'excerpt' => 'Common early signs, who is most at risk, and the checks that find it early enough to make a difference.',
            'image' => '/assets/images/blog-room.jpg',
            'author' => 'AMZ Hospital',
            'body' => "Type 2 diabetes is common in Bangladesh and frequently goes undiagnosed for years, because early symptoms are easy to attribute to a busy life.\n\nThe signs worth noticing are increased thirst, passing urine more often than usual, unexplained tiredness, blurred vision, and cuts or wounds that heal slowly. Some people notice recurrent infections first.\n\nRisk is higher with a family history of diabetes, in people who are overweight, and in those with high blood pressure. Risk also rises with age, though type 2 diabetes is increasingly diagnosed in younger adults.\n\nA fasting blood sugar test or an HbA1c test will usually settle the question. HbA1c reflects average blood sugar over roughly the past three months, so it is less affected by what you ate the day before.\n\nFound early, type 2 diabetes is very manageable, and in some cases changes to diet, activity and weight bring blood sugar back into the normal range. Found late, it can affect the eyes, kidneys, nerves and heart before any symptom appears.",
        ],
        [
            'title' => 'Antibiotics: When They Help and When They Do Not',
            'excerpt' => 'Antibiotics treat bacterial infections, not viral ones. Understanding the difference protects both you and the medicine.',
            'image' => '/assets/images/blog-ward.jpg',
            'author' => 'AMZ Hospital',
            'body' => "Antibiotics treat bacterial infections. They do nothing for viral illnesses, which include the common cold, most sore throats, most sinus congestion and influenza.\n\nThis matters because a viral illness will run its course whether or not an antibiotic is taken, while the antibiotic carries a real risk of side effects and disrupts the bacteria that normally live in the gut.\n\nThe wider problem is antibiotic resistance. Every course gives bacteria an opportunity to adapt. Where resistant strains become common, ordinary infections become much harder to treat, including in surgical care where antibiotics are relied on to prevent complications.\n\nIf you are prescribed an antibiotic, take the full course as directed, even once you feel better, and never take one left over from a previous illness or belonging to someone else.\n\nTrust your doctor's judgement if they advise waiting rather than prescribing. Watchful waiting with review is an active decision, not inaction.",
        ],
    ];

    /** @var array<int, string> */
    public const NEWS_CATEGORIES = [
        'Hospital News',
        'New Services',
        'Health Awareness',
        'Maternity Care',
        'Hospital Updates',
        'Staff Training',
    ];

    /** @var array<int, string> */
    public const BLOG_CATEGORIES = [
        'Cardiology',
        'Wellbeing',
        'Diagnostics',
        'Surgery',
        'Diabetes',
        'Medicines',
    ];

    public function run(): void
    {
        foreach ([Article::NEWS => self::NEWS, Article::BLOG => self::BLOGS] as $kind => $rows) {
            $categories = $kind === Article::NEWS ? self::NEWS_CATEGORIES : self::BLOG_CATEGORIES;

            foreach ($rows as $index => $row) {
                $this->store($kind, $row, [
                    'category' => $categories[$index] ?? null,
                    'published_at' => now()->subDays(($index * 9) + ($kind === Article::NEWS ? 3 : 6)),
                    'sort_order' => $index + 1,
                ]);
            }
        }

        foreach (BlogLibrary::guides() as $index => $row) {
            $this->store(Article::BLOG, $row, [
                'author' => 'AMZ Hospital',
                'published_at' => now()->subDays(80 + $index),
                'sort_order' => $index + 1,
            ]);
        }

        foreach (BlogLibrary::videos() as $index => $row) {
            $this->store(Article::BLOG, $row, [
                'author' => 'AMZ Hospital',
                'published_at' => now()->subDays(40 + $index),
                'sort_order' => $index + 1,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $extra
     */
    private function store(string $kind, array $row, array $extra = []): void
    {
        $slug = Str::slug($row['title']);

        Article::query()->updateOrCreate(
            ['kind' => $kind, 'slug' => $slug],
            array_merge([
                'kind' => $kind,
                'title' => $row['title'],
                'slug' => $slug,
                'excerpt' => $row['excerpt'] ?? null,
                'body' => $row['body'] ?? null,
                'image' => $row['image'] ?? null,
                'author' => $row['author'] ?? 'AMZ Hospital',
                'category' => $row['category'] ?? null,
                'meta' => $row['meta'] ?? null,
                'is_active' => true,
            ], $extra),
        );
    }
}

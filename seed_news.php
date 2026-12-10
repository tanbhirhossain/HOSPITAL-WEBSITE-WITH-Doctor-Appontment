<?php
/**
 * Step 9b - News (content doc 7.4, section 5).
 *
 * The template news posts were samples ("Free Health Checkup Camp Held in
 * Gulshan", "World Heart Day", "Maternity Services ...") with invented
 * announcements. They are replaced with the doc's six suggested articles.
 *
 * Only copy is written: title, excerpt, body, category and the date the row
 * already carried. No new claims, no photographs, no invented authors.
 */
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

$now = now();

$NOTE = "This information is for general awareness only. It does not replace a doctor's advice.";

$ARTICLES = [
    [
        "title" => "Dengue: Warning Signs and When to Come to Hospital",
        "category" => "Health Awareness",
        "excerpt" => "Most people recover at home with rest and fluids. A few become seriously ill within a day. These are the signs that mean you should not wait.",
        "body" => "Dengue usually starts with high fever, severe headache, pain behind the eyes, and aching muscles and joints. Many people also feel sick or develop a rash. Most recover at home with rest, plenty of fluids and paracetamol for the fever. Do not take aspirin or ibuprofen.\n\nThe dangerous part is often not the first days of fever but the days after it starts to settle. Around day three to day seven, some patients develop warning signs. Come to hospital if the fever drops but the patient becomes worse, if there is severe stomach pain, persistent vomiting, bleeding gums or nose, blood in vomit or stool, black stool, extreme weakness, restlessness, or difficulty breathing. Cold hands and feet, or not passing urine for many hours, are also serious.\n\nAt AMZ, dengue tests (NS1, IgG, IgM) are done in our own laboratory, and platelet counts can be repeated as your doctor advises. Patients who need it are admitted and monitored with fluid and platelet checks, with ICU support if the illness becomes severe.\n\nIf you are unsure, do not wait for a scheduled serial. Call 10699 and describe the symptoms.",
    ],
    [
        "title" => "Chest Pain: When It Is an Emergency",
        "category" => "Emergency Care",
        "excerpt" => "Chest pain has many causes. A few of them are life-threatening and every minute matters. Learn the pattern that should send you straight to emergency.",
        "body" => "Chest pain can come from the muscles, the stomach, the lungs or the heart. Most causes are not dangerous. But when the pain comes from a narrowed or blocked artery in the heart, the risk rises with every minute that passes.\n\nTreat it as an emergency if the pain is in the centre of the chest, feels like pressure, tightness or heaviness, lasts more than a few minutes, or spreads to the arm, jaw, neck or back. Sweating, nausea, breathlessness and a feeling of doom often come with it. In older people, in women and in people with diabetes, the warning can be milder: unusual breathlessness, tiredness or discomfort that is hard to describe.\n\nIf these signs are present, do not drive yourself to a clinic and do not wait to see whether it settles. Call 10699 or come straight to AMZ Emergency. Our emergency room can do an ECG and cardiac tests immediately, and our cardiology team works in the same building.\n\nIf the pain is sharp and worse when you press the spot, or clearly follows a heavy meal and improves with antacids, it may be something else. It still deserves a check-up if it repeats. Only a doctor can tell the difference safely.",
    ],
    [
        "title" => "Diabetes: What Your HbA1c Means",
        "category" => "Health Awareness",
        "excerpt" => "A single blood sugar reading is a photograph. HbA1c is more like a record of the last three months. Here is how to read it.",
        "body" => "Blood sugar measured at home or in a clinic tells you what the sugar level is at that moment. HbA1c is different. It reflects the average sugar level over the previous two to three months, which is why doctors rely on it to see how well diabetes is being controlled.\n\nThe result is given as a percentage. For most adults living with diabetes, the usual target is below 7 percent, though your doctor may set a different target depending on your age, other illnesses and how often you have low sugars. A result between 5.7 and 6.4 percent usually suggests prediabetes. Two results of 6.5 percent or above, on separate occasions, generally confirm diabetes.\n\nA high HbA1c does not mean you have failed. It means the plan needs adjusting: medicine, food, activity or all three. A very low HbA1c with frequent sweating, shakiness or confusion can be a sign of low blood sugar, which also needs attention.\n\nHbA1c is one part of the picture. Blood pressure, kidney function, cholesterol, eyes and feet also need checking. At AMZ, HbA1c and these related tests are done in our own laboratory, so they can be reviewed together in one visit.",
    ],
    [
        "title" => "High Blood Pressure: The Silent Risk",
        "category" => "Health Awareness",
        "excerpt" => "High blood pressure rarely announces itself. Left alone, it quietly damages the heart, brain and kidneys. A few minutes can tell you where you stand.",
        "body" => "High blood pressure is called silent because most people with it feel completely normal. There is no reliable feeling that tells you your pressure is high. The only way to know is to measure it.\n\nA reading has two numbers. The first is the pressure when the heart beats, the second when it relaxes. For most adults, a reading of 140 over 90 or higher, confirmed on more than one occasion, means high blood pressure. Readings between 120 over 80 and 139 over 89 are in the raised range and worth watching.\n\nUntreated, high pressure strains the heart, damages the small vessels in the brain and kidneys, and increases the risk of stroke, heart attack, heart failure and kidney disease. The damage happens quietly over years, which is why a yearly check matters even when you feel well.\n\nCutting salt, walking regularly, losing extra weight, stopping smoking and limiting alcohol all help. Many people also need medicine, and that is not a failure: it is how the risk is kept under control. Do not stop medicine because the readings look normal, as the readings are normal because of the medicine.\n\nIf you have not had your pressure checked in the last year, book a consultation. It takes a few minutes and it is the simplest screening there is.",
    ],
    [
        "title" => "Stroke: The BE FAST Signs",
        "category" => "Emergency Care",
        "excerpt" => "In a stroke, the treatment window is measured in minutes. Knowing four letters can be the difference between recovery and long-term disability.",
        "body" => "A stroke happens when blood stops reaching part of the brain, either because a vessel is blocked or because it bleeds. Brain cells begin to be lost within minutes, and the treatments that can limit the damage work best when they are given early.\n\nThe warning signs can be remembered with BE FAST. Balance: sudden loss of balance or coordination. Eyes: sudden loss of vision in one or both eyes. Face: one side of the face droops. Arm: one arm or leg is weak or numb, often on one side. Speech: slurred or confused speech, or trouble understanding. Time: if any of these appear, it is time to act at once.\n\nCall 10699 or come straight to AMZ Emergency. Note the time the symptoms started, as it decides which treatments are possible. Do not give food or drink, and do not wait to see if it passes. A short episode that improves within minutes is still a warning and needs the same urgent assessment.\n\nAfter the first hours, recovery depends on rehabilitation. Our Stroke & Neuro Rehabilitation Center brings neurology, neurosurgery, physiotherapy and speech therapy together, so a care plan starts early and continues after discharge.",
    ],
    [
        "title" => "Preparing for Your Health Check-up",
        "category" => "Patient Guide",
        "excerpt" => "A check-up gives clearer answers when you arrive prepared. A little planning the night before saves repeat tests and extra visits.",
        "body" => "A health check-up is more useful when the results reflect your normal state and when the doctor can see the whole picture. A few simple steps make that happen.\n\nFasting matters for several tests. Many check-ups ask for eight to twelve hours without food, so a morning appointment works best: finish eating by about nine or ten the night before. Plain water is allowed and is in fact helpful. Ask us beforehand if any of your regular medicines should be held on the morning of the test; never stop a medicine on your own.\n\nBring what helps the doctor understand you: old prescriptions, recent reports from other hospitals, X-ray, CT or MRI films and CDs, and your NID or birth certificate for identification. A written list of the medicines you take now, with doses, saves time and prevents mistakes.\n\nOn the day, arrive about fifteen minutes early with your appointment SMS so registration and sample collection are not rushed. Wear comfortable clothing, as some tests need you to change. Blood tests, ECG, X-ray and ultrasound are usually done the same day in our laboratory, and most patients finish in a single visit.\n\nBring your questions. A check-up is not just a set of reports; it is a conversation about what the numbers mean for you.",
    ],
];

$stats = ["retired" => 0, "published" => 0];

/* Retire the template news samples but keep the dates they carried, so the
   six new articles follow the same publishing rhythm the page already had. */
$dates = DB::table("articles")->where("kind", "news")->orderByDesc("published_at")->pluck("published_at");
$stats["retired"] = DB::table("articles")->where("kind", "news")->where("is_active", 1)
    ->update(["is_active" => 0, "updated_at" => $now]);

$sort = 10;
foreach ($ARTICLES as $i => $a) {
    $date = $dates[$i] ?? $now->copy()->subDays($i * 9);

    DB::table("articles")->insert([
        "kind"         => "news",
        "title"        => $a["title"],
        "slug"         => Str::slug($a["title"]),
        "excerpt"      => $a["excerpt"],
        "body"         => $a["body"]."\n\n".$NOTE,
        "category"     => $a["category"],
        "author"       => null,
        "published_at" => $date,
        "sort_order"   => $sort,
        "is_active"    => 1,
        "created_at"   => $now,
        "updated_at"   => $now,
    ]);
    $sort += 10;
    $stats["published"]++;
}

echo "News written:\n";
foreach ($stats as $k => $v) echo "  $k = $v\n";
echo "active news: ".DB::table("articles")->where("kind","news")->where("is_active",1)->count()."\n";

Cache::flush();

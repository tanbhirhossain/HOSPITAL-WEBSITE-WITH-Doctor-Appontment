<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\CORE\Support\MediaCollection;
use Modules\FRONTEND\Models\CareTeam;
use Modules\FRONTEND\Models\CareTeamMember;
use Modules\FRONTEND\Models\CareUnit;

/**
 * Teams named in AMZ Critical Care_image_Content 151026.docx.
 *
 * Each unit gets the people-teams from the doc (consultants + nursing).
 * “View Services” cards stay on the unit page as links, not member lists.
 *
 * Idempotent: teams are upserted by slug; members are inserted only when
 * a team has none yet, so CMS edits are kept.
 */
class CareTeamSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('care_teams') || ! Schema::hasTable('care_team_members')) {
            return;
        }

        $this->renameLegacySlugs();

        foreach ($this->catalog() as $unitSlug => $teams) {
            $unit = CareUnit::query()->where('slug', $unitSlug)->first();
            if ($unit === null) {
                continue;
            }

            foreach ($teams as $index => $team) {
                $record = CareTeam::query()->updateOrCreate(
                    [
                        'care_unit_id' => $unit->id,
                        'slug' => $team['slug'],
                    ],
                    [
                        'title' => $team['title'],
                        'lead' => $team['lead'],
                        'initials' => $team['initials'],
                        'action_label' => $team['action'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                    ],
                );

                if ($record->members()->exists()) {
                    continue;
                }

                foreach ($team['members'] as $memberIndex => $row) {
                    $member = CareTeamMember::query()->create([
                        'care_team_id' => $record->id,
                        'name' => $row['name'],
                        'role' => $row['role'],
                        'qualification' => $row['qualification'],
                        'bio' => $row['bio'],
                        'sort_order' => $memberIndex + 1,
                        'is_active' => true,
                    ]);

                    $this->attachPortrait($member, $row['photo']);
                }
            }
        }
    }

    private function renameLegacySlugs(): void
    {
        $nicu = CareUnit::query()->where('slug', 'nicu')->first();
        if ($nicu === null) {
            return;
        }

        if (CareTeam::query()->where('care_unit_id', $nicu->id)->where('slug', 'nicu-care-team')->exists()) {
            return;
        }

        CareTeam::query()
            ->where('care_unit_id', $nicu->id)
            ->where('slug', 'nsu-care-team')
            ->update([
                'slug' => 'nicu-care-team',
                'title' => 'AMZ Neonatal Team',
                'lead' => 'Neonatologist & pediatric specialists',
                'initials' => 'NN',
            ]);
    }

    private function attachPortrait(CareTeamMember $member, string $file): void
    {
        $path = __DIR__.'/Data/care-teams/'.$file;
        if (! is_file($path)) {
            return;
        }

        $member->addMedia($path)
            ->preservingOriginal()
            ->usingName($member->name)
            ->usingFileName($file)
            ->toMediaCollection(MediaCollection::PHOTO);
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function catalog(): array
    {
        return [
            'icu' => [
                [
                    'slug' => 'icu-care-team',
                    'title' => 'AMZ Critical Care Team',
                    'lead' => 'ICU consultants & duty doctors',
                    'initials' => 'CC',
                    'action' => 'View Profiles',
                    'members' => [
                        [
                            'name' => 'Dr. Farhana Rahman',
                            'role' => 'ICU Consultant',
                            'qualification' => 'MBBS, MD (Critical Care)',
                            'bio' => 'Leads the ICU round and coordinates support when a patient needs close observation. Families hear the plan from her team at agreed times.',
                            'photo' => 'icu-consultant.jpg',
                        ],
                        [
                            'name' => 'Dr. Arif Hasan',
                            'role' => 'Critical Care Doctor',
                            'qualification' => 'MBBS, FCPS (Medicine)',
                            'bio' => 'Reviews ventilation, medicines and daily goals with the nursing team. He explains changes in the care plan in plain language.',
                            'photo' => 'icu-specialist.jpg',
                        ],
                        [
                            'name' => 'Dr. Laila Sultana',
                            'role' => 'Duty Doctor',
                            'qualification' => 'MBBS, MD (Medicine)',
                            'bio' => 'Present in the unit around the clock. She is the first doctor families meet when something changes overnight.',
                            'photo' => 'hdu-consultant.jpg',
                        ],
                    ],
                ],
                [
                    'slug' => 'icu-nursing-team',
                    'title' => 'AMZ ICU Nursing Team',
                    'lead' => 'Trained critical care nurses',
                    'initials' => 'RN',
                    'action' => 'Meet the Team',
                    'members' => [
                        [
                            'name' => 'Nargis Akter',
                            'role' => 'Senior ICU Nurse',
                            'qualification' => 'BSc Nursing, Critical Care Diploma',
                            'bio' => 'Charge nurse for the unit. She is the first point of contact for visiting hours, belongings and when the next update is planned.',
                            'photo' => 'icu-nurse.jpg',
                        ],
                        [
                            'name' => 'Roksana Khatun',
                            'role' => 'ICU Staff Nurse',
                            'qualification' => 'BSc Nursing',
                            'bio' => 'Stays at the bedside for monitoring, medicines and the small questions families ask between rounds.',
                            'photo' => 'ccu-nurse.jpg',
                        ],
                    ],
                ],
            ],
            'ccu' => [
                [
                    'slug' => 'ccu-care-team',
                    'title' => 'AMZ Cardiology Team',
                    'lead' => 'Cardiologists & interventional specialists',
                    'initials' => 'CD',
                    'action' => 'View Profiles',
                    'members' => [
                        [
                            'name' => 'Dr. Sharmin Chowdhury',
                            'role' => 'Consultant Cardiologist',
                            'qualification' => 'MBBS, MD (Cardiology)',
                            'bio' => 'Leads coronary-care decisions after a heart event. She explains monitoring, medicines and the likely next step of care.',
                            'photo' => 'ccu-cardiologist.jpg',
                        ],
                        [
                            'name' => 'Dr. Rezaul Karim',
                            'role' => 'Interventional Cardiologist',
                            'qualification' => 'MBBS, MD (Cardiology)',
                            'bio' => 'Works with the Cath Lab team when a patient needs an angiogram, stenting or pacing, and reviews the heart as it recovers.',
                            'photo' => 'icu-specialist.jpg',
                        ],
                    ],
                ],
                [
                    'slug' => 'ccu-nursing-team',
                    'title' => 'AMZ CCU Nursing Team',
                    'lead' => 'Cardiac-trained nurses, 24/7',
                    'initials' => 'RN',
                    'action' => 'Meet the Team',
                    'members' => [
                        [
                            'name' => 'Fahmida Begum',
                            'role' => 'CCU Charge Nurse',
                            'qualification' => 'BSc Nursing',
                            'bio' => 'Coordinates visiting, telemetry alerts and family conversations on the coronary-care ward.',
                            'photo' => 'ccu-nurse.jpg',
                        ],
                        [
                            'name' => 'Parvin Akter',
                            'role' => 'Cardiac Nurse',
                            'qualification' => 'BSc Nursing, Cardiac Care Diploma',
                            'bio' => 'Watches the central monitor with the duty doctor and helps families settle in during visiting hours.',
                            'photo' => 'icu-nurse.jpg',
                        ],
                    ],
                ],
            ],
            'hdu' => [
                [
                    'slug' => 'hdu-care-team',
                    'title' => 'AMZ Medical Board',
                    'lead' => 'Consultants across departments',
                    'initials' => 'MD',
                    'action' => 'View Profiles',
                    'members' => [
                        [
                            'name' => 'Dr. Mahbub Alam',
                            'role' => 'Supervising Consultant',
                            'qualification' => 'MBBS, FCPS (Medicine)',
                            'bio' => 'Decides when high-dependency care is the right setting and when a patient is ready for the ward.',
                            'photo' => 'hdu-consultant.jpg',
                        ],
                        [
                            'name' => 'Dr. Nusrat Jahan',
                            'role' => 'Consulting Specialist',
                            'qualification' => 'MBBS, MD (Medicine)',
                            'bio' => 'Joins the daily board round so medicine, surgery and critical care stay aligned on one plan.',
                            'photo' => 'icu-consultant.jpg',
                        ],
                    ],
                ],
                [
                    'slug' => 'hdu-nursing-team',
                    'title' => 'AMZ HDU Nursing Team',
                    'lead' => 'Specialized nursing, 24/7',
                    'initials' => 'RN',
                    'action' => 'Meet the Team',
                    'members' => [
                        [
                            'name' => 'Roksana Khatun',
                            'role' => 'Senior HDU Nurse',
                            'qualification' => 'BSc Nursing',
                            'bio' => 'Leads nursing observation on the high-dependency unit and explains visiting guidance for the day.',
                            'photo' => 'icu-nurse.jpg',
                        ],
                        [
                            'name' => 'Moushumi Rahman',
                            'role' => 'HDU Staff Nurse',
                            'qualification' => 'BSc Nursing',
                            'bio' => 'Records vital signs, helps with mobilisation and keeps the family desk informed between rounds.',
                            'photo' => 'ccu-nurse.jpg',
                        ],
                    ],
                ],
            ],
            'nicu' => [
                [
                    'slug' => 'nicu-care-team',
                    'title' => 'AMZ Neonatal Team',
                    'lead' => 'Neonatologist & pediatric specialists',
                    'initials' => 'NN',
                    'action' => 'View Profiles',
                    'members' => [
                        [
                            'name' => 'Dr. Sazzad Hossain',
                            'role' => 'Consultant Neonatologist',
                            'qualification' => 'MBBS, MD (Neonatology)',
                            'bio' => 'Leads NICU care for premature and unwell newborns and explains the plan to parents each morning.',
                            'photo' => 'nsu-surgeon.jpg',
                        ],
                        [
                            'name' => 'Dr. Ayesha Siddika',
                            'role' => 'Pediatric Specialist',
                            'qualification' => 'MBBS, MD (Paediatrics)',
                            'bio' => 'Joins the neonatologist when a baby needs extra pediatric review, and talks parents through the next step.',
                            'photo' => 'icu-consultant.jpg',
                        ],
                    ],
                ],
                [
                    'slug' => 'nicu-nursing-team',
                    'title' => 'AMZ NICU Nursing Team',
                    'lead' => 'Neonatal resuscitation-trained nurses',
                    'initials' => 'RN',
                    'action' => 'Meet the Team',
                    'members' => [
                        [
                            'name' => 'Moushumi Rahman',
                            'role' => 'NICU Charge Nurse',
                            'qualification' => 'BSc Nursing, Neonatal Resuscitation',
                            'bio' => 'Coordinates warmth, feeding and visiting, and helps parents with Kangaroo Mother Care when the baby is ready.',
                            'photo' => 'icu-nurse.jpg',
                        ],
                        [
                            'name' => 'Fahmida Begum',
                            'role' => 'Neonatal Nurse',
                            'qualification' => 'BSc Nursing',
                            'bio' => 'Stays with the baby at the warmer or incubator and guides parents on expressing milk and holding their newborn.',
                            'photo' => 'ccu-nurse.jpg',
                        ],
                    ],
                ],
            ],
            'post-operative-care' => [
                [
                    'slug' => 'post-operative-care-team',
                    'title' => 'AMZ Surgical Team',
                    'lead' => 'Surgeons across specialties',
                    'initials' => 'SG',
                    'action' => 'View Profiles',
                    'members' => [
                        [
                            'name' => 'Dr. Imran Hossain',
                            'role' => 'Operating Surgeon',
                            'qualification' => 'MBBS, MS (Surgery)',
                            'bio' => 'Hands over the operation plan to the Surgical HDU and reviews wounds, drains and recovery on daily rounds.',
                            'photo' => 'nsu-surgeon.jpg',
                        ],
                        [
                            'name' => 'Dr. Nusrat Jahan',
                            'role' => 'Consultant Anaesthetist',
                            'qualification' => 'MBBS, DA, FCPS (Anaesthesia)',
                            'bio' => 'Leads recovery after surgery: pain control, breathing and when it is safe to move to the ward.',
                            'photo' => 'ccu-cardiologist.jpg',
                        ],
                    ],
                ],
                [
                    'slug' => 'surgical-nursing-team',
                    'title' => 'AMZ Surgical Nursing Team',
                    'lead' => 'Post-operative nursing, 24/7',
                    'initials' => 'RN',
                    'action' => 'Meet the Team',
                    'members' => [
                        [
                            'name' => 'Parvin Akter',
                            'role' => 'Surgical HDU Charge Nurse',
                            'qualification' => 'BSc Nursing, Recovery Diploma',
                            'bio' => 'Charge nurse after theatre. Families hear from her when the patient is ready for visitors.',
                            'photo' => 'ccu-nurse.jpg',
                        ],
                        [
                            'name' => 'Nargis Akter',
                            'role' => 'Post-Operative Nurse',
                            'qualification' => 'BSc Nursing',
                            'bio' => 'Watches pain, wounds, drains and fluids in the first hours, and helps the patient sit and breathe deeply.',
                            'photo' => 'icu-nurse.jpg',
                        ],
                    ],
                ],
            ],
        ];
    }
}

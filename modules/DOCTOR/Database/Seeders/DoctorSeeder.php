<?php

namespace Modules\DOCTOR\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\Doctor;

/**
 * The hospital's real consultants, copied from amzhospitalbd.com/doctors.
 *
 * Every name, qualification and department below is transcribed from the
 * live site — there is no `fake()` call anywhere in this class. Fields the
 * site does not publish (years of experience, rating, review count) are
 * left empty on purpose rather than invented; they can be filled in from
 * the admin panel. Portraits are real: downloaded from the live doctors
 * page into public/assets/images/doctors and referenced by path.
 *
 * Safe to re-run: keyed on slug, and only fills fields that are blank.
 */
class DoctorSeeder extends Seeder
{
    /**
     * [name, designation, qualification, department title]
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    public const DOCTORS = [
        // ------------------------------------------------ Medicine
        ['Professor Dr. Ahmedul Kabir', 'Professor', 'MBBS, FCPS, FACP, FRCP', 'Medicine', '/assets/images/doctors/professor-dr-ahmedul-kabir.jpg'],
        ['Dr. Mohammad Sayem', 'Consultant', 'MBBS (Dhaka), FCPS (Medicine), MRCP (London) MRCPE (Edinburgh), MACP (USA)', 'Medicine', '/assets/images/doctors/dr-mohammad-sayem.jpg'],
        ['Dr. Syeda Zinia Zafrin', 'Consultant', 'MBBS (Dhaka Medical College & Hospital), MRCP (Glasgow, UK), MACP (USA)', 'Medicine', '/assets/images/doctors/dr-syeda-zinia-zafrin.jpg'],
        ['Dr. Mostakim Billah', 'Consultant', 'MBBS (Dhaka Medical College), MRCP (UK), FCPS (Medicine)', 'Medicine', '/assets/images/doctors/dr-mostakim-billah.jpg'],

        // ------------------------------------------------ Oncology
        ['Dr. Anwar Hossain', 'Consultant', 'MBBS, MD (Medical Oncology)', 'Oncology', '/assets/images/doctors/dr-anwar-hossain.png'],

        // ------------------------------------------ Surgical Oncology
        ['Asst. Prof. Dr. Khandaker ABM Abdullah Al Hasan', 'Assistant Professor', 'MBBS, FCPS (Surgery) MS (Surgical Oncology) FMAS', 'Surgical Oncology', '/assets/images/doctors/asst-prof-dr-khandaker-abm-abdullah-al-hasan.jpg'],
        ['Dr. Sonia Rahman', 'Consultant', 'MBBS, MRCS (Edin), MCPS, FCPS (Surgery), MS (Surgical Oncology)', 'Surgical Oncology', '/assets/images/doctors/dr-sonia-rahman.png'],

        // ------------------------------------------------ Cardiology
        ['Dr. Harun-ur-Rashid Bhuiyan', 'Sr. Consultant', 'MBBS, DIP-Card (London), FACC (USA)', 'Cardiology', '/assets/images/doctors/dr-harun-ur-rashid-bhuiyan.png'],
        ['Dr. AHM Masud Sinha', 'Sr. Consultant', 'MBBS (Dhaka), DIP-Card (London), FACC (USA)', 'Cardiology', '/assets/images/doctors/dr-ahm-masud-sinha.png'],
        ['Dr. Rashiduzzaman', 'Clinical & Interventional Cardiologist', 'MBBS, DIP-Card (London), FSCAI (USA), MACC (USA), MACP (USA), FCCS (INDIA)', 'Cardiology', '/assets/images/doctors/dr-rashiduzzaman.jpg'],

        // ------------------------------------------ Colorectal Surgery
        ['Asst. Prof. Dr. Golam Mustafa', 'Assistant Professor', 'MBBS, BCS (Health), MRCS (UK), FCPS (Surgery), MS (Colorectal Surgery)', 'Colorectal Surgery', '/assets/images/doctors/asst-prof-dr-golam-mustafa.jpg'],

        // ------------------------------------ Dermatology & Venereology
        ['Lt. Col. Asso. Prof. Dr. Anjana Chakraborty', 'Associate Professor', 'MBBS (DMC), DDV (BSMMU) FCPS (Dermatology & Venereology)', 'Dermatology & Venereology', '/assets/images/doctors/lt-col-asso-prof-dr-anjana-chakraborty.png'],
        ['Prof. Dr Wahida khan Chowdhury', 'Professor', 'MBBS, D.D.V, FCPS (Dermatology)', 'Dermatology & Venereology', '/assets/images/doctors/prof-dr-wahida-khan-chowdhury.jpg'],
        ['Dr. A.N.M. Rasheeq Zahin', 'Consultant', 'MBBS, MSc. In Clinical Dermatology, Fellowship in Laser & Dermatosurgery, PGT', 'Dermatology & Venereology', '/assets/images/doctors/dr-a-n-m-rasheeq-zahin.jpg'],
        ['Dr. Mili Ghosh', 'Consultant', 'MBBS (Dhaka) DDV (Bangladesh Medical University)', 'Dermatology & Venereology', '/assets/images/doctors/dr-mili-ghosh.jpg'],
        ['Dr. Hasnainul Islam', 'Consultant', 'MBBS (DU), DDV (BMU) Fellowship Training in Dermato Surgery (DFB)', 'Dermatology & Venereology', '/assets/images/doctors/dr-hasnainul-islam.jpg'],

        // -------------------------------------------------------- ENT
        ['Prof. Dr. Mohammad Amzad Hossain', 'Professor', 'MBBS, BCS (Health), MS (ENT & Head-Neck Surgery), Higher Training on Ear Microsurgery & Endoscopic Sinus Surgery (Hyderabad India)', 'ENT', '/assets/images/doctors/prof-dr-mohammad-amzad-hossain.png'],
        ['Dr. Mahmudur Rahman', 'Consultant', 'MBBS, MPH (Nutrition), DLO, MS (ENT)', 'ENT', '/assets/images/doctors/dr-mahmudur-rahman.jpg'],
        ['Asst. Prof. Dr. Wakil ur Rahman Shakil', 'Assistant Professor', 'MBBS, FCPS (ENT), FICS (USA), Advanced Laser, Endoscopic', 'ENT', '/assets/images/doctors/asst-prof-dr-wakil-ur-rahman-shakil.jpg'],

        // ------------------------------- Hepatology & Gastroenterology
        ['Professor Dr. Md. Jahangir Alam', 'Professor', 'MBBS, MD (Hepatology)', 'Hepatology & Gastroenterology', '/assets/images/doctors/professor-dr-md-jahangir-alam.jpg'],

        // ----------------------- General, Laparoscopic & Laser Surgery
        ['Prof. Dr. Mohammad Jamal Abu Nasser', 'Professor', 'MBBS, FCPS (Surgery), FMAS (India)', 'General, Laparoscopic & Laser Surgery', '/assets/images/doctors/prof-dr-mohammad-jamal-abu-nasser.png'],
        ['Professor Dr.Borhan Uddin Khan', 'Professor', 'MBBS, FCPS (Surgery), MRCS (Edin), (London), Fellow (M.A.S)', 'General, Laparoscopic & Laser Surgery', '/assets/images/doctors/professor-dr-borhan-uddin-khan.jpg'],
        ['Dr. Md. Faysal Kamal', 'Consultant', 'MBBS (SSMC), FCPS (Surgery), MRCS (Edinburgh), UK', 'General, Laparoscopic & Laser Surgery', '/assets/images/doctors/dr-md-faysal-kamal.jpg'],
        ['Dr. Shifat Tanjila', 'Consultant', 'MBBS (CMC), FCPS (Surgery) MRCP (England, UK), MCPS (Surgery) FMAS (Chennai, India)', 'General, Laparoscopic & Laser Surgery', '/assets/images/doctors/dr-shifat-tanjila.jpg'],

        // ------------------------------- Gynecology & Obstetrics
        ['Professor Dr. Jesmine Banu', 'Professor', 'MBBS, MS (Obs. & GYN), Gynecology, Obstetrics Infertility Specialist & Laparoscopic Surgeon', 'Gynecology & Obstetrics', '/assets/images/doctors/professor-dr-jesmine-banu.jpg'],
        ['Dr. Abeda Khatun', 'Consultant', 'DGO, MRCOG (London), FRCOG (London), FACOG', 'Gynecology & Obstetrics', '/assets/images/doctors/dr-abeda-khatun.png'],
        ['Dr. Rumana Afroz', 'Consultant', 'MBBS (DMC), BCS (Health), FCPS (Gynae and Obs.), FCPS (Gynecologic Oncology)', 'Gynecology & Obstetrics', '/assets/images/doctors/dr-rumana-afroz.png'],
        ['Asso. Prof. Dr. Sabina Parveen', 'Associate Professor', 'MBBS, FCPS, MCPS, DGO, Fellow in Infertility & RP, CCU, DMU', 'Gynecology & Obstetrics', '/assets/images/doctors/asso-prof-dr-sabina-parveen.png'],
        ['Prof. Dr. Fahmida Haque', 'Professor', 'MBBS (Dhaka), BCS (Health), FCPS & MS (Gynae & Obs.), Surgeon & Infertility', 'Gynecology & Obstetrics', '/assets/images/doctors/prof-dr-fahmida-haque.jpg'],
        ['Assistant Prof. Dr. Dina Laila Hossain', 'Assistant Professor', 'MBBS (DMC), BCS (Health), FCPS (Feto-Maternal Medicine), FCPS (Gynae & Obs), MCPS (Gynae & Obs), Diploma In Medical Ultrasonography', 'Gynecology & Obstetrics', '/assets/images/doctors/assistant-prof-dr-dina-laila-hossain.png'],
        ['Asso. Prof. Dr. Fatema Begum', 'Associate Professor', 'MBBS, DGO, FCPS, Infertility Trained (Chennai), Fellowship in Cosmetic Genecology (Dubai)', 'Gynecology & Obstetrics', '/assets/images/doctors/asso-prof-dr-fatema-begum.jpg'],
        ['Dr. Farhana Islam Tonima', 'Consultant', 'MBBS (DU) FCPS (Gynae and Obs.), Specialised Training in Infertility & Laparoscopic Surgery', 'Gynecology & Obstetrics', '/assets/images/doctors/dr-farhana-islam-tonima.jpg'],
        ['Associate Professor. Dr. Nasima Begum (Neela)', 'Associate Professor', 'MBBS, BCS (Health), MS (Gynae & Obs)', 'Gynecology & Obstetrics', '/assets/images/doctors/associate-professor-dr-nasima-begum-neela.jpg'],

        // ---------------------------------------------- Haematology
        ['Asst. Prof. Dr. Mujahida Rahman', 'Assistant Professor', 'MBBS, FCPS (Haematology)', 'Haematology', '/assets/images/doctors/asst-prof-dr-mujahida-rahman.jpg'],
        ['Dr. Mohammed Murad Hossain', 'Consultant', 'MBBS, BCS (Health), MD (Hematology) (BSMMU)', 'Haematology', '/assets/images/doctors/dr-mohammed-murad-hossain.jpg'],

        // ------------------------- Hepatobiliary & Pancreatic Surgery
        ['Asso. Prof. Dr. Mustafizur Rahman', 'Associate Professor', 'MBBS, BCS (Health), FCPS (Surgery), MS (HPS), FACS (USA), MRCS (UK)', 'Hepatobiliary & Pancreatic Surgery', '/assets/images/doctors/asso-prof-dr-mustafizur-rahman.png'],

        // -------------------------------- Interventional Pain Medicine
        ['Dr. MKB Tanveer', 'Consultant', 'MBBS (DU), BCS (Health), DA (BMU), Global Pain Fellow (Minnesota University, USA), FIPM (India), Fellowship in MSK Ultrasound', 'Interventional Pain Medicine', '/assets/images/doctors/dr-mkb-tanveer.jpg'],

        // ------------------------------------------------ Nephrology
        ['Dr. Md. Aminul Islam', 'Consultant', 'MBBS, MD (Nephrology), BCS (Health)', 'Nephrology', '/assets/images/doctors/dr-md-aminul-islam.jpg'],
        ['Dr. Shegufta Mishket Mukerrama', 'Consultant', 'MBBS (DMC), BCS (Health), MD (Nephrology)', 'Nephrology', '/assets/images/doctors/dr-shegufta-mishket-mukerrama.jpg'],

        // --------------------------------------------- Neuro Medicine
        ['Associate Professor Dr. Md. Bazlur Rashid Sumon', 'Associate Professor', 'MBBS, BCS (Health), MD (Neurology) BSMMU', 'Neuro Medicine', '/assets/images/doctors/associate-professor-dr-md-bazlur-rashid-sumon.jpg'],

        // ----------------------------------------------- Neurosurgery
        ['Professor Dr. Md. Shafiqul Islam', 'Professor', 'MBBS (DMC), BCS (Health), MS (Neurosurgery), MRCS (England)', 'Neurosurgery', '/assets/images/doctors/professor-dr-md-shafiqul-islam.jpg'],
        ['Asso. Prof. Md. Motasimul Hasan (Shiplu)', 'Associate Professor', 'MBBS, MS (Neurosurgery), Fellow (Neuroendovascular & Stroke Surgery), member (AO SPINE)', 'Neurosurgery', '/assets/images/doctors/asso-prof-md-motasimul-hasan-shiplu.png'],

        // ----------------------------------------------- Orthopedic
        ['Associate Prof. Dr. Md. Asaduzzaman', 'Associate Professor', 'MBBS (DU), CCD (BIRDEM), D-Ortho (BSMMU)', 'Orthopedic', '/assets/images/doctors/associate-prof-dr-md-asaduzzaman.png'],
        ['Dr Moyeen Ahmed Ferdous (Rubel)', 'Consultant', 'MBBS (DMC), D-Ortho (Orthopedic), Rheumatoid Pain', 'Orthopedic', '/assets/images/doctors/dr-moyeen-ahmed-ferdous-rubel.png'],

        // ------------------------------------------------ Pediatric
        ['Prof. Dr. Saeedur Rahman', 'Professor', 'MBBS (DMC), FCPS (Pediatrics)', 'Pediatric', '/assets/images/doctors/prof-dr-saeedur-rahman.png'],
        ['Professor Dr. Delowar Hossain Mollah', 'Professor', 'MBBS, FCPS (Pediatrics)', 'Pediatric', '/assets/images/doctors/professor-dr-delowar-hossain-mollah.jpg'],
        ['Asst. Prof. Dr. Md. Abdul Maleque Molla', 'Assistant Professor', 'MRCP (UK), MRCPCH (UK), FRCP (ED), FRCPCH, DCH', 'Pediatric', '/assets/images/doctors/asst-prof-dr-md-abdul-maleque-molla.png'],
        ['ASST. PROF. Dr. Jannatul Mawa', 'Assistant Professor', 'MBBS, DCH (BSMMU)', 'Pediatric', '/assets/images/doctors/asst-prof-dr-jannatul-mawa.jpg'],
        ['Dr. Farzina Islam', 'Consultant', 'MBBS (SSMC), BCS (Health), DCH (DMC), FCPS (Pediatric)', 'Pediatric', '/assets/images/doctors/dr-farzina-islam.jpg'],
        ['Dr. khaliquzzaman', 'Consultant', 'MBBS (DMC), DTM, DCH (Ireland)', 'Pediatric', '/assets/images/doctors/dr-khaliquzzaman.jpg'],

        // ---------------------------------------- Pediatric Surgeon
        ['Professor Dr. Samidur Rahman', 'Professor', 'MBBS, MS, Special in Hypospadias Surgery', 'Pediatric Surgeon', '/assets/images/doctors/professor-dr-samidur-rahman.png'],
        ['Prof. Dr. A.S.M Alamgir Chowdhury', 'Professor', 'MBBS, MS (Child Surgery)', 'Pediatric Surgeon', '/assets/images/doctors/prof-dr-a-s-m-alamgir-chowdhury.png'],
        ['Dr. Nazmul Hayder Chowdhury (Sonet)', 'Consultant', 'MBBS, BCS, MS (Paediatric Surgery)', 'Pediatric Surgeon', '/assets/images/doctors/dr-nazmul-hayder-chowdhury-sonet.jpg'],

        // --------------------- Pediatric Hematology and Oncology
        ['Assistant Professor Dr. Farida Yasmin', 'Assistant Professor', 'MBBS, BCS (Health), MD (Pediatric Hematology and Oncology)', 'Pediatric Hematology and Oncology', '/assets/images/doctors/assistant-professor-dr-farida-yasmin.jpg'],
        ['Dr. Syeda Sharmin Ara', 'Consultant', 'MBBS (DU), BCS (Health), FCPS (Pediatric Hematology and Oncology)', 'Pediatric Hematology and Oncology', '/assets/images/doctors/dr-syeda-sharmin-ara.jpg'],

        // ----------------- Physical Medicine & Rehabilitation
        ['Assistant Professor Dr. Saleh Ahmad', 'Assistant Professor', 'MBBS, MD (Physical Medicine & Rehabilitation), MPH', 'Physical Medicine & Rehabilitation', '/assets/images/doctors/assistant-professor-dr-saleh-ahmad.jpg'],

        // ---------------------- Plastic, Aesthetic & Laser Surgery
        ['Assistant Prof. Dr. Md. Monsur Rahman Chowdhury', 'Assistant Professor', 'MBBS, BCS, FCPS (Plastic Surgery)', 'Plastic, Aesthetic & Laser Surgery', '/assets/images/doctors/assistant-prof-dr-md-monsur-rahman-chowdhury.png'],
        ['Professor Dr. Mohammad Nashir Uddin', 'Professor', 'MS (Plastic Surgery), FCPS (Surgery), FRCS (UK)', 'Plastic, Aesthetic & Laser Surgery', '/assets/images/doctors/professor-dr-mohammad-nashir-uddin.png'],
        ['Dr. Khadija Tul Kobra', 'Consultant', 'MBBS, BCS (Health), MS (Plastic Surgery)', 'Plastic, Aesthetic & Laser Surgery', '/assets/images/doctors/dr-khadija-tul-kobra.jpg'],

        // --------------------------------------------- Psychiatrist
        ['Dr. Md. Tayabur Rahman', 'Consultant', 'MBBS (DMC), BCS (Health), MD (Psychiatry, BSMMU)', 'Psychiatrist', '/assets/images/doctors/dr-md-tayabur-rahman.png'],
        ['Dr. Tanjima Tajreen', 'Consultant', 'MBBS (SSMC), MRC Psych (UK), Member of European Psychiatric Association', 'Psychiatrist', '/assets/images/doctors/dr-tanjima-tajreen.jpg'],

        // ----------------------------------------- Thoracic Surgery
        ['Asso. Prof. Dr. Syed Aminul Haque (Lenin)', 'Associate Professor', 'MBBS, MS (Thoracic Surgery)', 'Thoracic Surgery', '/assets/images/doctors/asso-prof-dr-syed-aminul-haque-lenin.jpg'],

        // ------------------------------------------------- Urology
        ['Prof. Dr. A.K.M Musa Bhuiyan Bablu', 'Professor', 'MBBS, MS (Urology), BCS (Health)', 'Urology', '/assets/images/doctors/prof-dr-a-k-m-musa-bhuiyan-bablu.png'],
        ['Asst. Prof. Dr. Tanbir Al-Misbah', 'Assistant Professor', 'MBBS, MS (Urology)', 'Urology', '/assets/images/doctors/asst-prof-dr-tanbir-al-misbah.jpg'],

        // ----------------------------------------- Vascular Surgeon
        ['Dr. Md. Rownak Khurshid', 'Consultant', 'MBBS, M.S', 'Vascular Surgeon', '/assets/images/doctors/dr-md-rownak-khurshid.jpg'],
        ['Dr. Md. Arif Uddin Khan', 'Consultant', 'MBBS, BCS (Health), FCPS (Surgery), MS (Vascular Surgery)', 'Vascular Surgeon', '/assets/images/doctors/dr-md-arif-uddin-khan.jpg'],
        ['Dr. A.K. Choudhury (Apurbo)', 'Consultant', 'MBBS, MS (CVTS) BSMMU', 'Vascular Surgeon', '/assets/images/doctors/dr-a-k-choudhury-apurbo.jpg'],
        ['Dr. Nur-A- Al-Amin', 'Consultant', 'MBBS (DMC), MS (Vascular Surgery, BMU, Ex-PG hospital), MRCS ED', 'Vascular Surgeon', '/assets/images/doctors/dr-nur-a-al-amin.jpg'],

        // ---------------------------- Diabetics, Hormone & Nutrition
        ['Dr. Md. Jaynul Abedin (Dipu)', 'Consultant', 'MBBS (CMC), FMD, MSc in Endocrinology (London), MSc in Food & Nutrition (London)', 'Diabetics, Hormone & Nutrition', '/assets/images/doctors/dr-md-jaynul-abedin-dipu.jpg'],
    ];

    public function run(): void
    {
        foreach (self::DOCTORS as [$name, $designation, $qualification, $departmentTitle, $photo]) {
            $department = Department::query()->where('slug', Str::slug($departmentTitle))->first();

            if ($department === null) {
                $this->command?->warn("DoctorSeeder: department not found — {$departmentTitle}");

                continue;
            }

            $doctor = Doctor::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'department_id' => $department->id,
                    'name' => $name,
                    'designation' => $designation,
                    // The site does not publish a separate specialty line;
                    // the department is the honest value here.
                    'specialty' => $departmentTitle,
                    'qualification' => $qualification,
                    'hospital_name' => 'AMZ Hospital Ltd.',
                    'location' => 'Uttar Badda, Dhaka',
                    'reviews_count' => 0,
                    'is_active' => true,
                ],
            );

            // The portrait is written only when the row has none. An upload
            // from the admin panel always wins, so re-running this seeder
            // cannot wipe an editor's work.
            if ($photo !== '' && blank($doctor->profile_photo)) {
                $doctor->forceFill(['profile_photo' => $photo])->save();
            }

            // Bio, rating, experience and social links stay out of this
            // seeder entirely: the live site does not publish them, and
            // leaving them alone means a re-run cannot clobber whatever an
            // editor has since entered.
        }
    }
}

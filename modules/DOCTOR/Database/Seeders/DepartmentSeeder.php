<?php

namespace Modules\DOCTOR\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\DepartmentCategory;

/**
 * The hospital's real clinical departments, copied from amzhospitalbd.com.
 *
 * Titles and slugs are the live ones; descriptions are the intro paragraph
 * each department page renders. Where the live listing truncates the intro
 * with "…" the text is stored as published and flagged with a `@todo` in
 * `docs/live-site-data.md` so the full copy can be filled in from the
 * department page later — nothing here is invented to pad it out.
 *
 * Safe to re-run: keyed on slug.
 */
class DepartmentSeeder extends Seeder
{
    /**
     * [title, category, description, popular, featured]
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: bool, 4: bool}>
     */
    public const DEPARTMENTS = [
        ['Medicine', 'Medicine', 'The Medicine Department at AMZ Hospital Ltd. provides comprehensive, patient-centered care for a wide range of acute and chronic medical conditions. Our experienced physicians specialize in the prevention, diagnosis, and treatment of diseases affecting multiple organ systems, ensuring a holistic approach to patient well-being.', true, true],
        ['Oncology', 'Oncology', 'The Oncology Department offers comprehensive cancer care, from early detection and diagnosis to treatment and long-term follow-up. Multidisciplinary teams design personalized care plans using advanced therapies.', true, true],
        ['Cardiology', 'Medicine', 'The Cardiology Department at AMZ Hospital Ltd. provides comprehensive heart care—from prevention and diagnosis to advanced treatment of cardiovascular diseases. Our skilled cardiologists manage conditions such as hypertension, coronary artery disease, heart failure, arrhythmias, and valvular disorders.', true, true],
        ['Colorectal Surgery', 'Surgery', 'The Colorectal Surgery Department at AMZ Hospital Ltd. specializes in the surgical management of diseases affecting the colon, rectum, and anus. Our team treats conditions such as colorectal cancer, inflammatory bowel disease, hemorrhoids, fistulas, and diverticular disease using advanced techniques.', false, false],
        ['Dermatology & Venereology', 'Medicine', 'The Dermatology Department diagnoses and treats skin, hair, and nail disorders, offering both medical and cosmetic dermatology services.', false, false],
        ['ENT', 'Dental & ENT', 'The ENT Department specializes in diagnosing and treating disorders of the ear, nose, and throat—including surgical interventions and outpatient care.', true, false],
        ['Hepatology & Gastroenterology', 'Medicine', 'The Hepatology & Gastroenterology Department provides the diagnosis, treatment and management of liver, stomach and intestinal disorders, with advanced endoscopic and minimally invasive procedures.', false, false],
        ['General, Laparoscopic & Laser Surgery', 'Surgery', 'The General, Laparoscopic & Laser Surgery Department at AMZ Hospital Ltd. provides surgical solutions for a wide range of conditions, using minimally invasive and laser techniques for faster recovery.', true, true],
        ['Gynecology & Obstetrics', 'Mother & Child', 'The Gynecology & Obstetrics Department at AMZ Hospital Ltd. is dedicated to delivering comprehensive, compassionate, and evidence-based care for women across every stage of life.', true, true],
        ['Haematology', 'Medicine', 'The Hematology Department at AMZ Hospital provides comprehensive diagnosis, treatment, and long-term management of blood disorders in both adults and children.', false, false],
        ['Hepatobiliary & Pancreatic Surgery', 'Surgery', 'The Hepatobiliary & Pancreatic Surgery Department at AMZ Hospital provides advanced, comprehensive surgical care for complex diseases of the liver, pancreas and biliary system.', false, true],
        ['Interventional Pain Medicine', 'Medicine', 'The Pain Medicine Department at AMZ Hospital Ltd. focuses on diagnosing and treating chronic pain conditions through advanced, minimally invasive techniques.', false, false],
        ['Nephrology', 'Medicine', 'The Nephrology Department manages kidney-related conditions, offering both medical and dialysis services for acute and chronic kidney disease.', false, false],
        ['Neuro Medicine', 'Medicine', 'The Neurology Department diagnoses and manages disorders of the brain, spinal cord, peripheral nerves, and muscles.', true, true],
        ['Neurosurgery', 'Surgery', 'The Neurosurgery Department at AMZ Hospital provides advanced surgical care for disorders affecting the brain, spine, and peripheral nerves.', false, true],
        ['Orthopedic', 'Surgery', 'The Orthopedic Surgery Department at AMZ Hospital Ltd. provides comprehensive care for musculoskeletal conditions, including fractures, joint disorders and sports injuries.', true, true],
        ['Pediatric', 'Mother & Child', 'The Pediatrics Department at AMZ Hospital Ltd. is dedicated to the health and well-being of infants, children, and adolescents.', true, true],
        ['Pediatric Surgeon', 'Surgery', 'The Pediatric Surgery Department provides surgical care tailored to infants, children, and adolescents, with a focus on safety and precision.', false, false],
        ['Physical Medicine & Rehabilitation', 'Medicine', 'The Physical Medicine & Rehabilitation Department combines therapeutic exercises and advanced rehabilitation technologies to maximize recovery outcomes, integrating physicians, physiotherapists, occupational therapists and speech therapists.', false, false],
        ['Plastic, Aesthetic & Laser Surgery', 'Surgery', 'The Plastic, Aesthetic & Laser Surgery Department at AMZ Hospital offers advanced surgical and non-surgical solutions delivered with precision, safety and a personalized touch.', false, true],
        ['Psychiatrist', 'Medicine', 'The Psychiatry Department provides mental health evaluation, therapy, and medication management for a wide range of psychiatric conditions.', false, false],
        ['Respiratory And Medicine', 'Medicine', 'The Pulmonology Department diagnoses and treats diseases of the lungs and respiratory system, offering both inpatient and outpatient care.', false, false],
        ['Thoracic Surgery', 'Surgery', 'The Thoracic Surgery Department specializes in surgical treatment of diseases affecting the lungs, esophagus, chest wall, and mediastinum.', false, false],
        ['Vascular Surgeon', 'Surgery', 'The Vascular Surgery Department at AMZ Hospital specializes in diagnosing, treating, and managing diseases affecting the arteries, veins, and lymphatic system.', false, false],
        ['Urology', 'Surgery', 'The Urology Department provides surgical and medical care for urinary tract disorders in men and women, as well as male reproductive health.', true, false],
        ['Diabetics, Hormone & Nutrition', 'Medicine', 'The department diagnoses and treats hormone-related disorders, including diabetes, thyroid, and metabolic diseases, as well as related nutritional issues.', false, false],
        ['Surgical Oncology', 'Oncology', 'The Surgical Oncology Department focuses on surgical management of cancers, combining precision surgery with multidisciplinary care.', false, false],
        ['Pediatric Hematology and Oncology', 'Mother & Child', 'The Pediatric Hematology and Oncology Department provides chemotherapy and targeted therapies in children, with child-friendly care pathways.', false, false],
        ['Liver & Gastroenterology', 'Medicine', 'The Liver & Gastroenterology Department provides the diagnosis, treatment, and management of liver, stomach, and intestinal disorders, with advanced endoscopic and minimally invasive procedures.', false, false],
    ];

    public function run(): void
    {
        foreach (self::DEPARTMENTS as $index => [$title, $categoryName, $description, $popular, $featured]) {
            $category = DepartmentCategory::query()->where('slug', Str::slug($categoryName))->first();

            Department::query()->updateOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'department_category_id' => $category?->id,
                    'title' => $title,
                    'short_description' => $description,
                    'is_popular_search' => $popular,
                    'is_featured' => $featured,
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ],
            );
        }
    }
}

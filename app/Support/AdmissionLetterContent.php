<?php

namespace App\Support;

class AdmissionLetterContent
{
    /**
     * Built-in default letter templates (used until admin customizes them).
     */
    public static function defaults(): array
    {
        return [
            'header_university_name' => 'DELEXES UNIVERSITY COLLEGE, GHANA',
            'header_address' => 'P.O.Box Co 3538,Tema | Peace Bee Junction C25 Tema-Aflao Road, Ningo-Prampram, Greater Accra, Ghana',
            'header_contact' => 'Tel: +233 (0) 55 1126 448 +233 (0) 55 1198 100 GPS: GN-0603-8481',

            'offer_titles' => [
                'regular' => 'OFFER OF ADMISSION FOR {course_title} DEGREE',
                'conditional' => 'CONDITIONAL OFFER OF ADMISSION FOR {course_title} DEGREE',
                'mature' => 'OFFER OF ADMISSION FOR {course_title} DEGREE',
                'top-up' => 'OFFER OF ADMISSION FOR {course_title} DEGREE',
                'access' => 'OFFER OF ADMISSION TO DO ACCESS COURSE',
            ],

            'offer_bodies' => [
                'regular' => 'The Admissions Committee has considered your application and is delighted to offer you admission to <strong>level {level}</strong> of the <strong>BACHELOR OF SCIENCE</strong> {course_title} degree programme commencing {admission_date}. Other details of your admission are as follows:',
                'conditional' => 'The Admissions Committee has considered your application and is delighted to offer you <strong>Conditional Admission</strong> to <strong>level {level}</strong> of a 4-Year {course_title} degree programme, commencing <strong>{programme_start_date}</strong>. You are required to re-sit the WASSCE in <strong>{conditional_subject}</strong> within a year of being admitted to the programme. Failure to meet this requirement would result in withdrawal. Other details of your admission are as follows:',
                'mature' => 'The Admissions Committee has considered your application and is delighted to offer you admission to <strong>level {level}</strong> of a 4-Year {course_title} degree programme as a <strong>Mature Student</strong>. Kindly note that {academic_year} academic year starts in <strong>{programme_start_date}</strong>. Other details of your admission are as follows:',
                'top-up' => 'The Admissions Committee has considered your application and is delighted to offer you admission to a {program_duration} BSc. Degree programme in {course_title}, starting from <strong>level {level}</strong>. Kindly note that the <strong>{academic_year}</strong> academic year starts on <strong>{programme_start_date}</strong>. Other details of your admission are as follows:',
                'access' => 'The Admissions Committee has considered your application and is delighted to offer you admission to do a <strong>six week Access Course</strong> in {course_title}. You will be admitted into {level} of the programme upon successful completion of the access course. Kindly note that {academic_year} academic year starts in <strong>{programme_start_date}</strong>. Other details of your admission are as follows:',
            ],

            'fees_section_title' => 'The fees per semester are stated here-below (subject to review):',
            'fees_paragraph' => 'Kindly note that your fees per semester is <strong>GHS {total_fees}</strong>. However, you can pay a minimum of <strong>{minimum_fee_percentage}</strong> of the fees (<strong>GHS {minimum_fee_amount}</strong>) before Registration, and the remaining <strong>{balance_percentage} (GHS {balance_amount})</strong> before end-of-semester exams{bank_payment}. Note that Fees paid are <strong>NOT REFUNDABLE</strong>.',

            'dates_section_title' => 'Arrangements for the semester are as follows:',
            'date_label_registration' => 'Registration (Online):',
            'date_label_orientation' => 'Orientation (General):',
            'date_label_faculty_orientation' => 'Faculty Orientation:',
            'date_label_lectures_begin' => 'Lectures begin:',

            'terms' => [
                'You are obliged to undergo medical examination at a facility of your choice. Submit the report to your faculty during registration.',
                'Kindly note that accommodation is not in any way linked to the offer of admission. However, there are hostels available to which you may request for hostel accommodation to be arranged on your behalf.',
                'You will be required to adhere to ALL University rules and regulations as contained in the <strong>Student Handbook</strong>, a copy of which will be made available to you during orientation.',
                'Should the University at any time discover that information you have provided to gain admission into your programme of study is false, your admission will be withdrawn.',
            ],

            'footer_text' => 'This is an official document from Delexes University College.',
        ];
    }

    public static function merge(?array $stored): array
    {
        $defaults = self::defaults();
        if (empty($stored) || !is_array($stored)) {
            return $defaults;
        }

        $merged = array_replace_recursive($defaults, $stored);

        // Ensure offer maps keep all keys
        foreach (['offer_titles', 'offer_bodies'] as $mapKey) {
            $merged[$mapKey] = array_merge($defaults[$mapKey], $stored[$mapKey] ?? []);
        }

        if (!empty($stored['terms']) && is_array($stored['terms'])) {
            $merged['terms'] = array_values($stored['terms']);
            // Keep 4 slots for the admin form
            while (count($merged['terms']) < 4) {
                $merged['terms'][] = '';
            }
        }

        return $merged;
    }

    /**
     * Replace {placeholders}. Values are HTML-escaped except keys listed in $rawHtmlKeys.
     */
    public static function render(?string $template, array $vars, array $rawHtmlKeys = []): string
    {
        $template = (string) $template;

        foreach ($vars as $key => $value) {
            $replacement = in_array($key, $rawHtmlKeys, true)
                ? (string) $value
                : e((string) $value);
            $template = str_replace('{' . $key . '}', $replacement, $template);
        }

        return $template;
    }
}

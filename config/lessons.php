<?php

return [

    // The seven CBC core competencies
    'competencies' => [
        'communication'     => 'Communication and collaboration',
        'critical_thinking' => 'Critical thinking and problem solving',
        'creativity'        => 'Creativity and imagination',
        'citizenship'       => 'Citizenship',
        'digital_literacy'  => 'Digital literacy',
        'learning_to_learn' => 'Learning to learn',
        'self_efficacy'     => 'Self-efficacy',
    ],

    // Edit these to match the KICD designs you follow
    'values' => [
        'love'           => 'Love',
        'responsibility' => 'Responsibility',
        'respect'        => 'Respect',
        'unity'          => 'Unity',
        'peace'          => 'Peace',
        'patriotism'     => 'Patriotism',
        'social_justice' => 'Social justice',
        'integrity'      => 'Integrity',
    ],

    'pcis' => [
        'citizenship'             => 'Citizenship',
        'health_education'        => 'Health education',
        'life_skills'             => 'Life skills and values education',
        'financial_literacy'      => 'Financial literacy',
        'sustainable_development' => 'Education for sustainable development',
        'environment'             => 'Environmental education',
        'safety'                  => 'Safety and security',
        'peace_education'         => 'Peace education',
        'gender'                  => 'Gender issues in education',
        'child_rights'            => 'Child rights and protection',
        'drugs'                   => 'Drug and substance abuse',
        'community_service'       => 'Community service learning',
        'learner_support'         => 'Learner support programmes',
        'parental_engagement'     => 'Parental engagement',
        'disaster_risk'           => 'Disaster risk reduction',
    ],

    'reasons' => [
        'teacher_absent'  => 'Teacher was away',
        'public_holiday'  => 'Public holiday or school closed',
        'exam'            => 'Examination or assessment week',
        'school_event'    => 'School event or assembly',
        'weather'         => 'Bad weather',
        'learners_absent' => 'Too few learners present',
        'other'           => 'Other reason',
    ],

    'evidence_types' => [
        'work_sample' => 'Work sample',
        'photo'       => 'Photo of an activity',
        'observation' => 'Teacher observation',
        'project'     => 'Project',
        'performance' => 'Oral or practical performance',
        'portfolio'   => 'Portfolio piece',
    ],

    // Evidence uploads
    'max_file_mb' => 5,
    'max_files'   => 6,

    // true: a teacher submits plans and the headteacher approves or returns them
    'require_approval' => (bool) env('LESSON_PLAN_APPROVAL', true),
    
    // Report card: the "learning evidence and extra support" section
    'report' => [
        'show'        => (bool) env('REPORT_SHOW_EVIDENCE', true),
        // true: only evidence the teacher has shared with parents is printed.
        // Parents and learners always see shared evidence only, whatever this says.
        'shared_only' => (bool) env('REPORT_EVIDENCE_SHARED_ONLY', true),
        // Most highlights printed for one learner
        'highlights'  => 3,
    ],
];
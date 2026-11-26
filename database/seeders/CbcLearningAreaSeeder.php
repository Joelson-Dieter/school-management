<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class CbcLearningAreaSeeder extends Seeder
{
    public function run(): void
    {
        // [name, code, pathway (senior only), core, lessons per week]
        $areas = [
            'pre_primary' => [
                ['Language Activities', 'LAN-PP', null, true, 5],
                ['Mathematical Activities', 'MAT-PP', null, true, 5],
                ['Environmental Activities', 'ENV-PP', null, true, 4],
                ['Psychomotor and Creative Activities', 'PSY-PP', null, true, 5],
                ['Religious Education Activities', 'REL-PP', null, true, 2],
            ],
            'lower_primary' => [
                ['English Language Activities', 'ENG-LP', null, true, 5],
                ['Kiswahili Language Activities', 'KIS-LP', null, true, 4],
                ['Mathematical Activities', 'MAT-LP', null, true, 5],
                ['Religious Education Activities', 'REL-LP', null, true, 3],
                ['Environmental Activities', 'ENV-LP', null, true, 4],
                ['Creative Activities', 'CRE-LP', null, true, 5],
            ],
            'upper_primary' => [
                ['English', 'ENG-UP', null, true, 5],
                ['Kiswahili', 'KIS-UP', null, true, 4],
                ['Mathematics', 'MAT-UP', null, true, 5],
                ['Religious Education', 'REL-UP', null, true, 3],
                ['Science and Technology', 'SCT-UP', null, true, 4],
                ['Social Studies', 'SOC-UP', null, true, 3],
                ['Agriculture and Nutrition', 'AGN-UP', null, true, 3],
                ['Creative Arts', 'CAR-UP', null, true, 5],
            ],
            'junior' => [
                ['English', 'ENG-JS', null, true, 5],
                ['Kiswahili', 'KIS-JS', null, true, 4],
                ['Mathematics', 'MAT-JS', null, true, 5],
                ['Religious Education', 'REL-JS', null, true, 3],
                ['Social Studies', 'SOC-JS', null, true, 4],
                ['Integrated Science', 'INS-JS', null, true, 5],
                ['Agriculture and Nutrition', 'AGN-JS', null, true, 4],
                ['Pre-Technical Studies', 'PTS-JS', null, true, 4],
                ['Creative Arts and Sports', 'CAS-JS', null, true, 5],
            ],
            'senior' => [
                // Common to all pathways
                ['English', 'ENG-SS', null, true, 5],
                ['Kiswahili', 'KIS-SS', null, true, 4],
                ['Community Service Learning', 'CSL-SS', null, true, 2],
                ['Physical Education', 'PE-SS', null, true, 2],
                // STEM
                ['Mathematics', 'MAT-SS', 'stem', false, 5],
                ['Biology', 'BIO-SS', 'stem', false, 5],
                ['Chemistry', 'CHE-SS', 'stem', false, 5],
                ['Physics', 'PHY-SS', 'stem', false, 5],
                ['Computer Science', 'CMP-SS', 'stem', false, 5],
                // Social Sciences
                ['History and Citizenship', 'HIS-SS', 'social_sciences', false, 5],
                ['Geography', 'GEO-SS', 'social_sciences', false, 5],
                ['Business Studies', 'BUS-SS', 'social_sciences', false, 5],
                ['Christian Religious Education', 'CRE-SS', 'social_sciences', false, 5],
                // Arts and Sports Science
                ['Music and Dance', 'MUS-SS', 'arts_sports', false, 5],
                ['Fine Arts', 'ART-SS', 'arts_sports', false, 5],
                ['Theatre and Film', 'THF-SS', 'arts_sports', false, 5],
                ['Sports and Recreation', 'SPR-SS', 'arts_sports', false, 5],
            ],
        ];

        foreach ($areas as $level => $rows) {
            foreach ($rows as [$name, $code, $pathway, $core, $lessons]) {
                Subject::updateOrCreate(
                    ['code' => $code],
                    [
                        'name'             => $name,
                        'level'            => $level,
                        'pathway'          => $pathway,
                        'is_core'          => $core,
                        'lessons_per_week' => $lessons,
                    ]
                );
            }
        }
    }
}
<?php

namespace Database\Seeders;

use App\Models\TrailerQuestionChoice;
use App\Models\TraillerQuestion;
use App\Models\TraillerQuestionChoice;
use App\Models\TraillerTitleQuestion;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TrailerQuestionSeeder extends Seeder
{


    /**
     * DONT CHANGE THIS CODE
     * DONT CHANGE THIS CODE
     * DONT CHANGE THIS CODE
     * DONT CHANGE THIS CODE
     * DONT CHANGE THIS CODE
     * DONT CHANGE THIS CODE
     * DONT CHANGE THIS CODE
     */


    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $titles = [
            [
                'id' => 1,
                'name' => 'Akesesoris Kereta',
                'field_name' => 'accessories',
                'created_at' => now(),
                'updated_at' => now(),
                'questions' => [
                    [
                        'id' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Pengait J-Hook',
                        'field_name' => 'condition_jhook',
                        'choices' => [
                            [
                                'id' => 1,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Jhook fleksibel & tidak aus',
                                'value' => true,
                                'field_name' => 'jhook_flexible_not_worn'
                            ],
                            [
                                'id' => 2,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan Putus, dll',
                                'value' => false,
                                'field_name' => 'found_broken'
                            ]
                        ]
                    ],
                    [
                        'id' => 2,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Seling',
                        'field_name' => 'condition_seling',
                        'choices' => [
                            [
                                'id' => 3,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Tidak berserabut',
                                'value' => true,
                                'field_name' => 'not_tangled'
                            ],
                            [
                                'id' => 4,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Berserabut, kering dll',
                                'value' => false,
                                'field_name' => 'tangled_dry'
                            ]
                        ]
                    ],
                    [
                        'id' => 3,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Roll U, dll.',
                        'field_name' => 'condition_roll',
                        'choices' => [
                            [
                                'id' => 5,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Tidak aus & fleksibel',
                                'value' => true,
                                'field_name' => 'not_worn_flexible'
                            ],
                            [
                                'id' => 6,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Aus & tidak fleksibel',
                                'value' => false,
                                'field_name' => 'worn_not_flexible'
                            ]
                        ]
                    ]
                ]
            ],
            [
                'id' => 2,
                'name' => 'Panel Kereta',
                'field_name' => 'panel',
                'created_at' => now(),
                'updated_at' => now(),
                'questions' => [
                    [
                        'id' => 4,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Side Cover',
                        'field_name' => 'condition_side_cover',
                        'choices' => [
                            [
                                'id' => 7,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Dapat menutupi keseluruhan',
                                'value' => true,
                                'field_name' => 'can_cover_all'
                            ],
                            [
                                'id' => 8,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan robek, jahitan retas, dll',
                                'value' => false,
                                'field_name' => 'found_torn'
                            ]
                        ]
                    ],
                    [
                        'id' => 5,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Cover Ban',
                        'field_name' => 'condition_tire_cover',
                        'choices' => [
                            [
                                'id' => 9,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Dapat menutupi keseluruhan',
                                'value' => true,
                                'field_name' => 'can_cover_all'
                            ],
                            [
                                'id' => 10,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan robek, jahitan retas, dll',
                                'value' => false,
                                'field_name' => 'found_torn'
                            ]
                        ]
                    ],
                    [
                        'id' => 6,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Pilar Kereta',
                        'field_name' => 'condition_pillar',
                        'choices' => [
                            [
                                'id' => 11,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Tidak terdapat retakan',
                                'value' => true,
                                'field_name' => 'no_cracks'
                            ],
                            [
                                'id' => 12,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan retak, dll.',
                                'value' => false,
                                'field_name' => 'found_cracks'
                            ]
                        ]
                    ],
                    [
                        'id' => 7,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Pin Stopper',
                        'field_name' => 'condition_pin_stopper',
                        'choices' => [
                            [
                                'id' => 13,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Tidak terdapat bengkok, dll.',
                                'value' => true,
                                'field_name' => 'no_bent'
                            ],
                            [
                                'id' => 14,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan bengkok, dll',
                                'value' => false,
                                'field_name' => 'found_bent'
                            ]
                        ]
                    ],
                    [
                        'id' => 8,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Stopper Rack',
                        'field_name' => 'condition_stopper_rack',
                        'choices' => [
                            [
                                'id' => 15,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Stopper dapat dipergunakan',
                                'value' => true,
                                'field_name' => 'stopper_can_be_used'
                            ],
                            [
                                'id' => 16,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan aus, sulit di geser, dll',
                                'value' => false,
                                'field_name' => 'found_worn'
                            ]
                        ]
                    ]
                ]
            ],
            [
                'id' => 3,
                'name' => 'Lantai Kereta',
                'field_name' => 'floor',
                'created_at' => now(),
                'updated_at' => now(),
                'questions' => [
                    [
                        'id' => 9,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Ramp Lantai',
                        'field_name' => 'condition_floor_ramp',
                        'choices' => [
                            [
                                'id' => 17,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Tidak Ada Ramp lantai putus',
                                'value' => true,
                                'field_name' => 'no_broken_ramp'
                            ],
                            [
                                'id' => 18,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan ramp putus, dll',
                                'value' => false,
                                'field_name' => 'found_broken'
                            ]
                        ]
                    ],
                    [
                        'id' => 10,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Cover Ban',
                        'field_name' => 'condition_tire_cover',
                        'choices' => [
                            [
                                'id' => 19,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Dapat menutupi keseluruhan',
                                'value' => true,
                                'field_name' => 'can_cover_all'
                            ],
                            [
                                'id' => 20,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan robek, jahitan retas, dll',
                                'value' => false,
                                'field_name' => 'found_torn'
                            ]
                        ]
                    ],
                    [
                        'id' => 11,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Garis Pandu',
                        'field_name' => 'condition_guide_line',
                        'choices' => [
                            [
                                'id' => 21,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Warna garis pandu jelas',
                                'value' => true,
                                'field_name' => 'clear_guide_line'
                            ],
                            [
                                'id' => 22,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan sudah tidak jelas, dll',
                                'value' => false,
                                'field_name' => 'found_unclear'
                            ]
                        ]
                    ],
                    [
                        'id' => 12,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Tangga Kereta',
                        'field_name' => 'condition_ladder',
                        'choices' => [
                            [
                                'id' => 23,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Tangga tidak terdapat retakan',
                                'value' => true,
                                'field_name' => 'no_cracks'
                            ],
                            [
                                'id' => 24,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan retak, dll',
                                'value' => false,
                                'field_name' => 'found_cracks'
                            ]
                        ]
                    ],

                ]
            ],
            [
                'id' => 4,
                'name' => 'Lain-Lain',
                'field_name' => 'others',
                'created_at' => now(),
                'updated_at' => now(),
                'questions' => [
                    [
                        'id' => 13,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Ban Kereta',
                        'field_name' => 'condition_tire',
                        'choices' => [
                            [
                                'id' => 25,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Ban rata, diatas 3,00 mm (TWI)',
                                'value' => true,
                                'field_name' => 'tire_flat_above_160'
                            ],
                            [
                                'id' => 26,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan, robek, aus, bergelombang',
                                'value' => false,
                                'field_name' => 'found_torn'
                            ]
                        ]
                    ],
                    [
                        'id' => 14,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Ban Head',
                        'field_name' => 'condition_tire_head',
                        'choices' => [
                            [
                                'id' => 27,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Ban rata, diatas 3,00 mm (TWI)',
                                'value' => true,
                                'field_name' => 'tire_flat_above_160'
                            ],
                            [
                                'id' => 28,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan, robek, aus, bergelombang',
                                'value' => false,
                                'field_name' => 'found_torn'
                            ]
                        ]
                    ],
                    [
                        'id' => 15,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Stopper Ban',
                        'field_name' => 'condition_tire_stopper',
                        'choices' => [
                            [
                                'id' => 29,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Terdapat ganggang stopper ban',
                                'value' => true,
                                'field_name' => 'tire_stopper_algae'
                            ],
                            [
                                'id' => 30,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan ganggang tidak ada',
                                'value' => false,
                                'field_name' => 'found_no_algae'
                            ]
                        ]
                    ],
                    [
                        'id' => 16,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Tuas Hidrolis',
                        'field_name' => 'condition_hydraulic_lever',
                        'choices' => [
                            [
                                'id' => 31,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Dapat berfungsi dengan normal',
                                'value' => true,
                                'field_name' => 'can_work_normally'
                            ],
                            [
                                'id' => 32,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan Oli rembes, sulit di gunakan',
                                'value' => false,
                                'field_name' => 'found_leaking'
                            ]
                        ]
                    ],
                    [
                        'id' => 17,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'question' => 'Kondisi Hidrolis',
                        'field_name' => 'condition_hydraulic',
                        'choices' => [
                            [
                                'id' => 33,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Dapat berfungsi dengan normal',
                                'value' => true,
                                'field_name' => 'can_work_normally'
                            ],
                            [
                                'id' => 34,
                                'created_at' => now(),
                                'updated_at' => now(),
                                'choice' => 'Temuan Oli rembes, sulit di gunakan',
                                'value' => false,
                                'field_name' => 'found_leaking'
                            ]
                        ]
                    ],

                ]
            ],
        ];

        foreach ($titles as $title) {
            $newTitle = TraillerTitleQuestion::updateOrCreate(
                ['name' => $title['name']],
                ['field_name' => $title['field_name']]
            );

            foreach ($title['questions'] as $question) {
                $newQuestion = TraillerQuestion::updateOrCreate(
                    [
                        'question' => $question['question'],
                        'trailler_title_question_id' => $newTitle->id
                    ],
                    ['field_name' => $question['field_name']]
                );

                foreach ($question['choices'] as $choice) {
                    TraillerQuestionChoice::updateOrCreate(
                        [
                            'text' => $choice['choice'],
                            'trailler_question_id' => $newQuestion->id
                        ],
                        [
                            'field_name' => $choice['field_name'],
                            'value' => $choice['value']
                        ]
                    );
                }
            }
        }
    }

    // this code is deprecated
    private function transformString($string)
    {
        $string = str_replace(' ', '_', $string); // Replace spaces with underscores
        $string = str_replace('-', '_', $string); // Replace hyphens with underscores
        $string = str_replace(['.', ','], '', $string); // Remove commas and periods
        $string = str_replace(['/', '\\', '{', '}', '[', ']', ';', "'", ':', '"', '<', '>', '^', '%', ')', '(', '*', '&', '^', '%', '$', '#', '@', '!'], '', $string); // Remove special characters
        return strtolower($string); // Convert to lowercase
    }
}

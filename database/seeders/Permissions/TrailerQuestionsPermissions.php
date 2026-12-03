<?php

namespace Database\Seeders\Permissions;

class TrailerQuestionsPermissions
{
    public const DATA = [
        'group' => 'trailer_question',
        'sub_group' => [
            [
                'name' => 'trailer_question_title',
                'permission' => [
                    [
                        'name' => 'view_trailer_question_title',
                        'label' => 'View Trailer Question Title',
                    ]
                ]
            ],
            [
                'name' => 'trailer_question',
                'permission' => [
                    [
                        'name' => 'view_trailer_question',
                        'label' => 'View Trailer Question',
                    ]
                ]
            ]
        ]
    ];
}

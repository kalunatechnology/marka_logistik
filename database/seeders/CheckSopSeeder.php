<?php

namespace Database\Seeders;

use App\Models\SopParameter;
use App\Models\SopQuestion;
use App\Models\SopQuestionParameter;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CheckSopSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Seeder Dataset for SOP Questions and Parameters
     *
    6     * @return void
     */
    public function run()
    {
        try {
            DB::beginTransaction();

            $sopQuestions = [
                [
                    "id" => 1,
                    "field_name" => "uniform_driver",
                    "name" => "Seragam / Perlengkapan",
                ],
                [
                    "id" => 2,
                    "field_name" => "process_loading_unloading",
                    "name" => "Proses Loading / Unloading",
                ],
                [
                    "id" => 3,
                    "field_name" => "comuniation_with_operator",
                    "name" => "Komunikatif kepada petugas koordinator area",
                ],
                [
                    "id" => 4,
                    "field_name" => "quality_unit_concern",
                    "name" => "Kepedulian quality Unit yang dibawa",
                ],
                [
                    "id" => 5,
                    "field_name" => "sop_in_loading_unloading_area",
                    "name" => "SOP dalam area lingkup tempat Loading & Unloading",
                ],
            ];
            foreach ($sopQuestions as $sopQuestion) {
                SopQuestion::updateOrCreate(
                    [
                        "id" => $sopQuestion["id"]
                    ],
                    [
                        "field_name" => $sopQuestion["field_name"],
                        "name" => $sopQuestion["name"],
                    ]
                );
            }

            $sopParams = [
                [
                    "id" => 1,
                    "field_name" => "helmed_dirty_broken_strap_not_installed",
                    "name" => "Helm kotor/pecah/tali tidak terpasang",
                ],
                [
                    "id" => 2,
                    "field_name" => "uniform_dirty_broken",
                    "name" => "Seragam kotor/sobek",
                ],
                [
                    "id" => 3,
                    "field_name" => "gloves_dirty_broken",
                    "name" => "Kaus tangan kotor/sobek",
                ],
                [
                    "id" => 4,
                    "field_name" => "shoes_dirty_broken",
                    "name" => "Sepatu kotor/sobek",
                ],
                [
                    "id" => 5,
                    "field_name" => "use_accessories_not_needed",
                    "name" => "Memakai aksesoris tidak perlu"
                ],
                [
                    "id" => 6,
                    "field_name" => "parking_cc_not_straight",
                    "name" => "Parkir CC pada stall CC tidak lurus"
                ],
                [
                    "id" => 7,
                    "field_name" => "no_guide_parking_cc",
                    "name" => "Tidak memandu parkir CC pada stall CC"
                ],
                [
                    "id" => 8,
                    "field_name" => "no_doing_flow_proper_sop",
                    "name" => "Tidak melakukan urutan SOP yang baik / tidak pararel"
                ],
                [
                    "id" => 9,
                    "field_name" => "no_guide_process_manuver_unit_loading_unloading",
                    "name" => "Tidak memandu proses manuver unit Loading/Unloading"
                ],
                [
                    "id" => 10,
                    "field_name" => "take_put_unit_not_in_order",
                    "name" => "Mengambil (congkel unit) / menaruh unit tidak berurutan"
                ],
                [
                    "id" => 11,
                    "field_name" => "working_with_driver",
                    "name" => "Pekerjaan dibantu oleh Driver (Pararel)"
                ],
                [
                    "id" => 12,
                    "field_name" => "no_use_floor_mats",
                    "name" => "Tidak menggunakan floor mats"
                ],
                [
                    "id" => 13,
                    "field_name" => "rush_in_operational",
                    "name" => "Tergesa-gesa dalam melakukan operasional"
                ],
                [
                    "id" => 14,
                    "field_name" => "ignore_unit_manuver_guide_from_assistant",
                    "name" => "Menghiraukan panduan manuver unit dari assisten"
                ],
                [
                    "id" => 15,
                    "field_name" => "no_doing_double_check_finger_point_check_confirmation_ok",
                    "name" => "Tidak melakukan double check / finger point check / konfirmasi OK"
                ],
                [
                    "id" => 16,
                    "field_name" => "no_communication_about_unit_take_receive_plan",
                    "name" => "Tidak komunikatif tentang rencana pengambilan/penerimaan unit"
                ],
                [
                    "id" => 17,
                    "field_name" => "no_doing_swc_to_coordinator_when_abnormal_cc_process_loading_unloading",
                    "name" => "Tidak melakukan SCW terhadap koordinator ketika terdapat abnormal CC proses loading/unloading"
                ],
                [
                    "id" => 18,
                    "field_name" => "no_doing_stop_behind_cc_check_unit",
                    "name" => "Tidak melakukan pemberhentian di belakang CC untuk melakukan pengecekan unit"
                ],
                [
                    "id" => 19,
                    "field_name" => "no_swc_to_coordinator_when_find_defect_unit",
                    "name" => "Tidak SCW kepada Koordinator area ketika menemukan cacat pada unit, (berpacu pada 3M : tidak meneruskan, menerima, membuat)"
                ],
                [
                    "id" => 20,
                    "field_name" => "no_walking_in_walking_zone",
                    "name" => "Tidak berjalan pada walking zone"
                ],
                [
                    "id" => 21,
                    "field_name" => "parking_unit_not_in_pokoyoke_stall",
                    "name" => "Parkir unit tidak sesuai dengan pokoyoke stall parkir"
                ],
            ];

            foreach ($sopParams as $sopParam) {
                SopParameter::updateOrCreate(
                    [
                        "id" => $sopParam["id"],
                    ],
                    [
                        "field_name" => $sopParam["field_name"],
                        "name" => $sopParam["name"],
                    ]
                );
            }

            $sopQuestionParamsDriver = [
                [
                    "type" => "driver",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 1,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 2,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 3,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 4,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 5,
                ],


                // ID 2
                [
                    "type" => "driver",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 6,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 8,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 10,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 12,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 14,
                ],

                // ID 3
                [
                    "type" => "driver",
                    "sop_question_id" => 3,
                    "sop_parameter_id" => 16,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 3,
                    "sop_parameter_id" => 17,
                ],

                // ID 4
                [
                    "type" => "driver",
                    "sop_question_id" => 4,
                    "sop_parameter_id" => 18,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 4,
                    "sop_parameter_id" => 19,
                ],

                // ID 5
                [
                    "type" => "driver",
                    "sop_question_id" => 5,
                    "sop_parameter_id" => 20,
                ],
                [
                    "type" => "driver",
                    "sop_question_id" => 5,
                    "sop_parameter_id" => 21,
                ],
            ];

            foreach ($sopQuestionParamsDriver as $sopQuestionParam) {
                SopQuestionParameter::updateOrCreate(
                    [
                        "type" => $sopQuestionParam["type"],
                        "sop_question_id" => $sopQuestionParam["sop_question_id"],
                        "sop_parameter_id" => $sopQuestionParam["sop_parameter_id"],
                    ],
                    $sopQuestionParam
                );
            }

            $sopQuestionParamsAssistant = [
                [
                    "type" => "assistant",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 1,
                ],
                [
                    "type" => "assistant",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 2,
                ],
                [
                    "type" => "assistant",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 3,
                ],
                [
                    "type" => "assistant",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 4,
                ],
                [
                    "type" => "assistant",
                    "sop_question_id" => 1,
                    "sop_parameter_id" => 5,
                ],

                // ID 2
                [
                    "type" => "assistant",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 7,
                ],
                [
                    "type" => "assistant",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 9,
                ],
                [
                    "type" => "assistant",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 11,
                ],
                [
                    "type" => "assistant",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 13,
                ],
                [
                    "type" => "assistant",
                    "sop_question_id" => 2,
                    "sop_parameter_id" => 15,
                ],

                // ID 3 
                [
                    "type" => "assistant",
                    "sop_question_id" => 3,
                    "sop_parameter_id" => 16,
                ],
                [
                    "type" => "assistant",
                    "sop_question_id" => 3,
                    "sop_parameter_id" => 17,
                ],

                // ID 4
                [
                    "type" => "assistant",
                    "sop_question_id" => 4,
                    "sop_parameter_id" => 19,
                ],

                // ID 5
                [
                    "type" => "assistant",
                    "sop_question_id" => 5,
                    "sop_parameter_id" => 20,
                ],

            ];

            foreach ($sopQuestionParamsAssistant as $sopQuestionParam) {
                SopQuestionParameter::updateOrCreate(
                    [
                        "type" => $sopQuestionParam["type"],
                        "sop_question_id" => $sopQuestionParam["sop_question_id"],
                        "sop_parameter_id" => $sopQuestionParam["sop_parameter_id"],
                    ],
                    $sopQuestionParam
                );
            }
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}

<?php

namespace App\Services\Data;

use App\Models\Delivery;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WACTrailerCheckService
{
    public function getData($request)
    {
        $search = $request->search;
        $start_delivery_date = $request->start_delivery_date;
        $end_delivery_date = $request->end_delivery_date;
        $driver = $request->driver;
        $assistant_driver = $request->assistant_driver;
        $perPage = $request->per_page ?? 10;

        // Subquery untuk filter delivery yang memiliki failed checks
        $query = Delivery::query()
            ->whereNotNull('log_trailer_check_id')
            ->where(function ($q) {
                // Check 1: Failed di logTrailerCheck (keberangkatan)
                $q->whereExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('trailer_check_questions as tcq')
                        ->join('trailer_check_answers as tca', 'tcq.id', '=', 'tca.trailer_check_question_id')
                        ->join('trailler_question_choices as tqc', 'tca.trailer_question_choice_id', '=', 'tqc.id')
                        ->whereColumn('tcq.trailer_check_id', 'deliveries.log_trailer_check_id')
                        ->where('tqc.value', '=', 0)
                        ->limit(1);
                })
                // Check 2: Failed di deliveryTrailerCheck (pool)
                ->orWhereExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('delivery_pools as dp')
                        ->join('delivery_trailer_checks as dtc', 'dp.id', '=', 'dtc.delivery_pool_id')
                        ->join('delivery_trailer_check_questions as dtcq', 'dtc.id', '=', 'dtcq.delivery_trailer_check_id')
                        ->join('delivery_trailer_check_answers as dtca', 'dtcq.id', '=', 'dtca.delivery_trailer_check_question_id')
                        ->join('trailler_question_choices as tqc', 'dtca.trailer_question_choice_id', '=', 'tqc.id')
                        ->whereColumn('dp.delivery_id', 'deliveries.id')
                        ->where('tqc.value', '=', 0)
                        ->limit(1);
                });
            })
            ->with([
                'driver',
                'assistantDriver',
                'trailer',
                'logTrailerCheck.trailerCheckQuestions.trailerTitleQuestion',
                'logTrailerCheck.trailerCheckQuestions.trailerCheckAnswers.trailerQuestion',
                'logTrailerCheck.trailerCheckQuestions.trailerCheckAnswers.trailerQuestionChoice',
                'deliveryPools.locationPool',
                'deliveryPools.deliveryTrailerCheck.deliveryTrailerCheckQuestions.trailerTitleQuestion',
                'deliveryPools.deliveryTrailerCheck.deliveryTrailerCheckQuestions.deliveryTrailerCheckAnswer.trailerQuestion',
                'deliveryPools.deliveryTrailerCheck.deliveryTrailerCheckQuestions.deliveryTrailerCheckAnswer.trailerQuestionChoice',
            ]);

        if ($search) {
            $query->where('delivery_number', 'like', '%' . $search . '%');
        }

        if ($start_delivery_date && $end_delivery_date) {
            $query->whereBetween('delivery_date', [$start_delivery_date, $end_delivery_date]);
        }

        if ($driver) {
            $query->where('driver_id', $driver);
        }

        if ($assistant_driver) {
            $query->where('assistant_driver_id', $assistant_driver);
        }

        // Sekarang bisa pakai paginate langsung karena filter sudah di database level
        return $query->paginate($perPage);
    }

    /**
     * Get data untuk export dengan filter hanya delivery yang memiliki pengecekan gagal
     *
     * @param  mixed  $request
     */
    public function getDataForExport($request): Collection
    {
        $search = $request->search;
        $start_delivery_date = $request->start_delivery_date;
        $end_delivery_date = $request->end_delivery_date;
        $driver = $request->driver;
        $assistant_driver = $request->assistant_driver;

        $query = Delivery::query()
            ->where('log_trailer_check_id', '!=', null);

        if ($search) {
            $query->where('delivery_number', 'like', '%' . $search . '%');
        }

        if ($start_delivery_date && $end_delivery_date) {
            $query->whereBetween('delivery_date', [$start_delivery_date, $end_delivery_date]);
        }

        if ($driver) {
            $query->where('driver_id', $driver);
        }

        if ($assistant_driver) {
            $query->where('assistant_driver_id', $assistant_driver);
        }

        // Collection untuk menyimpan hasil yang sudah difilter
        $filteredDeliveries = collect();

        // Gunakan chunking untuk efisiensi memory (proses 100 records per batch)
        $query->with([
            'driver',
            'assistantDriver',
            'trailer',
            'logTrailerCheck.trailerCheckQuestions.trailerTitleQuestion',
            'logTrailerCheck.trailerCheckQuestions.trailerCheckAnswers.trailerQuestion',
            'logTrailerCheck.trailerCheckQuestions.trailerCheckAnswers.trailerQuestionChoice',
            'deliveryPools.locationPool',
            'deliveryPools.deliveryTrailerCheck.deliveryTrailerCheckQuestions.trailerTitleQuestion',
            'deliveryPools.deliveryTrailerCheck.deliveryTrailerCheckQuestions.deliveryTrailerCheckAnswer.trailerQuestion',
            'deliveryPools.deliveryTrailerCheck.deliveryTrailerCheckQuestions.deliveryTrailerCheckAnswer.trailerQuestionChoice',
        ])->chunk(100, function ($deliveries) use (&$filteredDeliveries) {
            // Filter setiap chunk hanya untuk delivery dengan pengecekan gagal
            $failedDeliveries = $deliveries->filter(function ($delivery) {
                return $this->hasFailedChecks($delivery);
            });

            // Merge hasil filter ke collection utama
            $filteredDeliveries = $filteredDeliveries->merge($failedDeliveries);
        });

        return $filteredDeliveries;
    }

    /**
     * Check apakah delivery memiliki pengecekan gagal
     */
    private function hasFailedChecks(Delivery $delivery): bool
    {
        // Check pengecekan keberangkatan (logTrailerCheck)
        if ($delivery->logTrailerCheck && $delivery->logTrailerCheck->trailerCheckQuestions) {
            foreach ($delivery->logTrailerCheck->trailerCheckQuestions as $question) {
                foreach ($question->trailerCheckAnswers as $answer) {
                    // Jika ada jawaban dengan value = false/0, berarti ada yang gagal
                    if (! $answer->trailerQuestionChoice->value) {
                        return true;
                    }
                }
            }
        }

        // Check pengecekan di setiap delivery pool
        foreach ($delivery->deliveryPools as $pool) {
            if ($pool->deliveryTrailerCheck != null) {
                foreach ($pool->deliveryTrailerCheck->deliveryTrailerCheckQuestions as $question) {
                    foreach ($question->deliveryTrailerCheckAnswer as $answer) {
                        // Jika ada jawaban dengan value = false/0, berarti ada yang gagal
                        if (! $answer->trailerQuestionChoice->value) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }
}

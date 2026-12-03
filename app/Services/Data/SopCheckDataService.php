<?php

namespace App\Services\Data;

use App\Models\Delivery;
use App\Models\DeliveryCheckSop;
use App\Models\DeliveryPool;

class SopCheckDataService
{
    public function getData($request)
    {
        $search = $request->search ?? null;
        $start_delivery_date = $request->start_delivery_date ?? null;
        $end_delivery_date = $request->end_delivery_date ?? null;
        $driver = $request->driver ?? null;
        $assistant_driver = $request->assistant_driver ?? null;
        $perPage = $request->per_page ?? 10; // Tentukan jumlah item per halaman (default 10)

        $deliveries = Delivery::query()
            ->when($search, function ($query, $search) {
            $query->where('delivery_number', 'like', '%' . $search . '%')
                    ->orWhereHas('driver', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('assistantDriver', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
                    });
            })
            ->when($start_delivery_date && $end_delivery_date, function ($query) use ($start_delivery_date, $end_delivery_date) {
                $query->whereBetween('delivery_date', [$start_delivery_date, $end_delivery_date]);
            })
            ->when($driver, function ($query, $driver) {
                $query->where('driver_id', $driver);
            })
            ->when($assistant_driver, function ($query, $assistant_driver) {
                $query->where('assistant_driver_id', $assistant_driver);
            })
            ->paginate($perPage); // Gunakan paginate untuk mendapatkan data dengan pagination

        $result = [];

        foreach ($deliveries as $delivery) {
            $deliveryData = [];
            $data['delivery_number'] = $delivery->delivery_number;
            $data['id'] = $delivery->id;
            $data['driver'] = [
                'name' => $delivery->driver?->name ?? '-',
                'type' => 'Driver',
                'loading' => [],
                'unloading0' => [],
                'unloading1' => [],
            ];
            $data['assistant'] = [
                'name' => $delivery->assistantDriver?->name ?? '-',
                'type' => 'Asisten Driver',
                'loading' => [],
                'unloading0' => [],
                'unloading1' => [],
            ];

            // ambil data loading pool
            $loadingPool = DeliveryPool::where('delivery_id', $delivery->id)->where('pool_type', 'loading')->first();
            if ($loadingPool) {
                $data['driver']['loading']['location'] = $loadingPool->locationPool?->name ?? '-';
                $deliverySop = DeliveryCheckSop::with(['deliveryCheckSopPeople'])
                    ->where('checkable_type', 'DeliveryPool')
                    ->where('checkable_id', $loadingPool->id)->first();

                if ($deliverySop) {
                    $sopDriver = $deliverySop->deliveryCheckSopPeople()
                        ->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])
                        ->where('type', 'driver')->first();
                    if ($sopDriver) {
                        foreach ($sopDriver->deliveryCheckSopQuestions as $question) {
                            $data['driver']['loading'][$question->sopQuestion?->field_name ?? 'unknown'] = [
                                'answer' => (bool) $question->status,
                                'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                                    return [$item->sopParameter?->field_name ?? '' => (bool) $item->answer];
                                }),

                                'answerFalseValue' => $question->deliveryCheckSopAnswers->filter(function ($item) {
                                    return $item->answer == 1;
                                })->map(function ($item) {
                                    return $item->sopParameter?->name ?? '';
                                })->values()->toArray(),

                            ];
                        }
                    }

                    $sopAssistant = $deliverySop->deliveryCheckSopPeople()
                        ->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])
                        ->where('type', 'assistant')->first();
                    if ($sopAssistant) {
                        foreach ($sopAssistant->deliveryCheckSopQuestions as $question) {
                            $data['assistant']['loading'][$question->sopQuestion?->field_name ?? 'unknown'] = [
                                'answer' => (bool) $question->status,
                                'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                                    return [$item->sopParameter?->field_name ?? '' => (bool) $item->answer];
                                }),

                                'answerFalseValue' => $question->deliveryCheckSopAnswers->filter(function ($item) {
                                    return $item->answer == 1;
                                })->map(function ($item) {
                                    return $item->sopParameter?->name ?? '';
                                })->values()->toArray(),
                            ];
                        }
                    }
                }
            }
            // ambil unloadinpoool
            $unloadingPools = DeliveryPool::where('delivery_id', $delivery->id)->where('pool_type', 'unloading')->get();
            if ($unloadingPools->count()) {
                foreach ($unloadingPools as $indexUnloading => $pool) {
                    $data['driver']['unloading' . $indexUnloading]['location'] = $pool->locationPool?->name ?? '-';

                    $unloadinSop = DeliveryCheckSop::with(['deliveryCheckSopPeople'])
                        ->where('checkable_type', 'DeliveryPool')
                        ->where('checkable_id', $pool->id)->first();

                    if ($unloadinSop) {
                        $sopUnloadingDriver = $unloadinSop->deliveryCheckSopPeople()
                            ->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])
                            ->where('type', 'driver')->first();
                        if ($sopUnloadingDriver) {
                            foreach ($sopUnloadingDriver->deliveryCheckSopQuestions as $question) {
                                $data['driver']['unloading' . $indexUnloading][$question->sopQuestion?->field_name ?? 'unknown'] = [
                                    'answer' => (bool) $question->status,
                                    'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                                        return [$item->sopParameter?->field_name ?? '' => (bool) $item->answer];
                                    }),

                                    'answerFalseValue' => $question->deliveryCheckSopAnswers->filter(function ($item) {
                                        return $item->answer == 1;
                                    })->map(function ($item) {
                                        return $item->sopParameter?->name ?? '';
                                    })->values()->toArray(),
                                ];
                            }
                        }

                        $sopUnloadingAssistant = $unloadinSop->deliveryCheckSopPeople()
                            ->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])
                            ->where('type', 'assistant')->first();
                        if ($sopUnloadingAssistant) {
                            foreach ($sopUnloadingAssistant->deliveryCheckSopQuestions as $question) {
                                $data['assistant']['unloading' . $indexUnloading][$question->sopQuestion?->field_name ?? 'unknown'] = [
                                    'answer' => (bool) $question->status,
                                    'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                                        return [$item->sopParameter?->field_name ?? '' => (bool) $item->answer];
                                    }),

                                    'answerFalseValue' => $question->deliveryCheckSopAnswers->filter(function ($item) {
                                        return $item->answer == 1;
                                    })->map(function ($item) {
                                        return $item->sopParameter?->name ?? '';
                                    })->values()->toArray(),
                                ];
                            }
                        }
                    }
                }
            }

            // $deliveryData = $data;
            $result[] = $data;
        }

        // Format respons untuk pagination
        return [
            'data' => $result,
            'meta' => [
                'success' => true,
                'message' => 'Success get delivery lists',
                'pagination' => [
                    'total' => $deliveries->total(),
                    'count' => $deliveries->count(),
                    'per_page' => $deliveries->perPage(),
                    'current_page' => $deliveries->currentPage(),
                    'total_pages' => $deliveries->lastPage(),
                    'links' => [
                        'next' => $deliveries->nextPageUrl(),
                    ],
                ],
            ],
        ];
    }

    public function getDataExport($request)
    {
        $search = $request->search ?? null;
        $start_delivery_date = $request->start_delivery_date ?? null;
        $end_delivery_date = $request->end_delivery_date ?? null;
        $driver = $request->driver ?? null;
        $assistant_driver = $request->assistant_driver ?? null;

        $deliveries = Delivery::query()
            ->when($search, function ($query, $search) {
            $query->where('delivery_number', 'like', '%' . $search . '%')
                    ->orWhereHas('driver', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('assistantDriver', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
                    });
            })
            ->when($start_delivery_date && $end_delivery_date, function ($query) use ($start_delivery_date, $end_delivery_date) {
                $query->whereBetween('delivery_date', [$start_delivery_date, $end_delivery_date]);
            })
            ->when($driver, function ($query, $driver) {
                $query->where('driver_id', $driver);
            })
            ->when($assistant_driver, function ($query, $assistant_driver) {
                $query->where('assistant_driver_id', $assistant_driver);
            })->get();

        $result = [];

        foreach ($deliveries as $delivery) {
            $deliveryData = [];
            $data['delivery_number'] = $delivery->delivery_number;
            $data['id'] = $delivery->id;
            $data['driver'] = [
                'name' => $delivery->driver?->name ?? '-',
                'type' => 'Driver',
                'loading' => [],
                'unloading0' => [],
                'unloading1' => [],
            ];
            $data['assistant'] = [
                'name' => $delivery->assistantDriver?->name ?? '-',
                'type' => 'Asisten Driver',
                'loading' => [],
                'unloading0' => [],
                'unloading1' => [],
            ];

            // ambil data loading pool
            $loadingPool = DeliveryPool::where('delivery_id', $delivery->id)->where('pool_type', 'loading')->first();
            if ($loadingPool) {
                $data['driver']['loading']['location'] = $loadingPool->locationPool?->name ?? '-';
                $deliverySop = DeliveryCheckSop::with(['deliveryCheckSopPeople'])
                    ->where('checkable_type', 'DeliveryPool')
                    ->where('checkable_id', $loadingPool->id)->first();

                if ($deliverySop) {
                    $sopDriver = $deliverySop->deliveryCheckSopPeople()
                        ->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])
                        ->where('type', 'driver')->first();
                    if ($sopDriver) {
                        foreach ($sopDriver->deliveryCheckSopQuestions as $question) {
                            $data['driver']['loading'][$question->sopQuestion?->field_name ?? 'unknown'] = [
                                'answer' => (bool) $question->status,
                                'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                                    return [$item->sopParameter?->field_name ?? '' => (bool) $item->answer];
                                }),

                                'answerFalseValue' => $question->deliveryCheckSopAnswers->filter(function ($item) {
                                    return $item->answer == 1;
                                })->map(function ($item) {
                                    return $item->sopParameter?->name ?? '';
                                })->values()->toArray(),

                            ];
                        }
                    }

                    $sopAssistant = $deliverySop->deliveryCheckSopPeople()
                        ->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])
                        ->where('type', 'assistant')->first();
                    if ($sopAssistant) {
                        foreach ($sopAssistant->deliveryCheckSopQuestions as $question) {
                            $data['assistant']['loading'][$question->sopQuestion?->field_name ?? 'unknown'] = [
                                'answer' => (bool) $question->status,
                                'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                                    return [$item->sopParameter?->field_name ?? '' => (bool) $item->answer];
                                }),

                                'answerFalseValue' => $question->deliveryCheckSopAnswers->filter(function ($item) {
                                    return $item->answer == 1;
                                })->map(function ($item) {
                                    return $item->sopParameter?->name ?? '';
                                })->values()->toArray(),
                            ];
                        }
                    }
                }
            }
            // ambil unloadinpoool
            $unloadingPools = DeliveryPool::where('delivery_id', $delivery->id)->where('pool_type', 'unloading')->get();
            if ($unloadingPools->count()) {
                foreach ($unloadingPools as $indexUnloading => $pool) {
                    $data['driver']['unloading' . $indexUnloading]['location'] = $pool->locationPool?->name ?? '-';

                    $unloadinSop = DeliveryCheckSop::with(['deliveryCheckSopPeople'])
                        ->where('checkable_type', 'DeliveryPool')
                        ->where('checkable_id', $pool->id)->first();

                    if ($unloadinSop) {
                        $sopUnloadingDriver = $unloadinSop->deliveryCheckSopPeople()
                            ->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])
                            ->where('type', 'driver')->first();
                        if ($sopUnloadingDriver) {
                            foreach ($sopUnloadingDriver->deliveryCheckSopQuestions as $question) {
                                $data['driver']['unloading' . $indexUnloading][$question->sopQuestion?->field_name ?? 'unknown'] = [
                                    'answer' => (bool) $question->status,
                                    'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                                        return [$item->sopParameter?->field_name ?? '' => (bool) $item->answer];
                                    }),

                                    'answerFalseValue' => $question->deliveryCheckSopAnswers->filter(function ($item) {
                                        return $item->answer == 1;
                                    })->map(function ($item) {
                                        return $item->sopParameter?->name ?? '';
                                    })->values()->toArray(),
                                ];
                            }
                        }

                        $sopUnloadingAssistant = $unloadinSop->deliveryCheckSopPeople()
                            ->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])
                            ->where('type', 'assistant')->first();
                        if ($sopUnloadingAssistant) {
                            foreach ($sopUnloadingAssistant->deliveryCheckSopQuestions as $question) {
                                $data['assistant']['unloading' . $indexUnloading][$question->sopQuestion?->field_name ?? 'unknown'] = [
                                    'answer' => (bool) $question->status,
                                    'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                                        return [$item->sopParameter?->field_name ?? '' => (bool) $item->answer];
                                    }),

                                    'answerFalseValue' => $question->deliveryCheckSopAnswers->filter(function ($item) {
                                        return $item->answer == 1;
                                    })->map(function ($item) {
                                        return $item->sopParameter?->name ?? '';
                                    })->values()->toArray(),
                                ];
                            }
                        }
                    }
                }
            }

            // $deliveryData = $data;
            $result[] = $data;
        }

        // Format respons untuk pagination
        return [
            'data' => $result,
        ];
    }


    /**
     * Chunked version - Best for very large datasets (10,000+ records)
     * Processes data in batches to prevent memory exhaustion
     * Recommended chunk size: 500-1000 records
     */
    public function getDataExportV2Chunked($request, int $chunkSize = 100)
    {
        $search = $request->search ?? null;
        $start_delivery_date = $request->start_delivery_date ?? null;
        $end_delivery_date = $request->end_delivery_date ?? null;
        $driver = $request->driver ?? null;
        $assistant_driver = $request->assistant_driver ?? null;

        $result = [];

        // Build base query
        $query = Delivery::query()
            ->when($search, function ($query, $search) {
                $query->where('delivery_number', 'like', '%' . $search . '%')
                    ->orWhereHas('driver', function ($q) use ($search) {
                        $q->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('assistantDriver', function ($q) use ($search) {
                        $q->where('name', 'like', '%' . $search . '%');
                    });
            })
            ->when($start_delivery_date && $end_delivery_date, function ($query) use ($start_delivery_date, $end_delivery_date) {
                $query->whereBetween('delivery_date', [$start_delivery_date, $end_delivery_date]);
            })
            ->when($driver, function ($query, $driver) {
                $query->where('driver_id', $driver);
            })
            ->when($assistant_driver, function ($query, $assistant_driver) {
                $query->where('assistant_driver_id', $assistant_driver);
            });

        // Process in chunks with eager loading
        $query->with([
            'driver:id,name',
            'assistantDriver:id,name',
            'deliveryPools' => function ($query) {
                $query->with([
                    'locationPool:id,name',
                    'deliveryCheckSop.deliveryCheckSopPeople' => function ($q) {
                        $q->with([
                            'deliveryCheckSopQuestions.sopQuestion:id,field_name',
                            'deliveryCheckSopQuestions.deliveryCheckSopAnswers.sopParameter:id,field_name,name',
                        ]);
                    },
                ]);
            },
        ])->chunk($chunkSize, function ($deliveries) use (&$result) {
            foreach ($deliveries as $delivery) {
                $data = [
                    'delivery_number' => $delivery->delivery_number,
                    'id' => $delivery->id,
                    'driver' => [
                        'name' => $delivery->driver?->name ?? '-',
                        'type' => 'Driver',
                        'loading' => [],
                        'unloading0' => [],
                        'unloading1' => [],
                    ],
                    'assistant' => [
                        'name' => $delivery->assistantDriver?->name ?? '-',
                        'type' => 'Asisten Driver',
                        'loading' => [],
                        'unloading0' => [],
                        'unloading1' => [],
                    ],
                ];

                // Group pools by type for easier processing
                $loadingPools = $delivery->deliveryPools->where('pool_type', 'loading');
                $unloadingPools = $delivery->deliveryPools->where('pool_type', 'unloading')->values();

                // Process loading pool
                if ($loadingPools->isNotEmpty()) {
                    $loadingPool = $loadingPools->first();
                    $data['driver']['loading']['location'] = $loadingPool->locationPool?->name ?? '-';

                    if ($loadingPool->deliveryCheckSop) {
                        $this->processSopData($loadingPool->deliveryCheckSop, $data, 'loading');
                    }
                }

                // Process unloading pools
                foreach ($unloadingPools as $index => $unloadingPool) {
                    $unloadingKey = 'unloading' . $index;
                    $data['driver'][$unloadingKey]['location'] = $unloadingPool->locationPool?->name ?? '-';

                    if ($unloadingPool->deliveryCheckSop) {
                        $this->processSopData($unloadingPool->deliveryCheckSop, $data, $unloadingKey);
                    }
                }

                $result[] = $data;
            }
        });

        return [
            'data' => $result,
        ];
    }

    /**
     * Helper method to process SOP data for both driver and assistant
     * Reduces code duplication and improves maintainability
     */
    private function processSopData($deliveryCheckSop, array &$data, string $poolKey): void
    {
        // Process driver SOP
        $sopDriver = $deliveryCheckSop->deliveryCheckSopPeople
            ->where('type', 'driver')
            ->first();

        if ($sopDriver && $sopDriver->deliveryCheckSopQuestions) {
            foreach ($sopDriver->deliveryCheckSopQuestions as $question) {
                if (! $question->sopQuestion) {
                    continue;
                }

                $fieldName = $question->sopQuestion?->field_name ?? 'unknown';
                $data['driver'][$poolKey][$fieldName] = $this->formatQuestionData($question);
            }
        }

        // Process assistant SOP
        $sopAssistant = $deliveryCheckSop->deliveryCheckSopPeople
            ->where('type', 'assistant')
            ->first();

        if ($sopAssistant && $sopAssistant->deliveryCheckSopQuestions) {
            foreach ($sopAssistant->deliveryCheckSopQuestions as $question) {
                if (! $question->sopQuestion) {
                    continue;
                }

                $fieldName = $question->sopQuestion?->field_name ?? 'unknown';
                $data['assistant'][$poolKey][$fieldName] = $this->formatQuestionData($question);
            }
        }
    }

    /**
     * Helper method to format question data consistently
     * Improves code readability and maintainability
     */
    private function formatQuestionData($question): array
    {
        return [
            'answer' => (bool) $question->status,
            'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                return [$item->sopParameter?->field_name ?? '' => (bool) $item->answer];
            }),
            'answerFalseValue' => $question->deliveryCheckSopAnswers->filter(function ($item) {
                return $item->answer == 1;
            })->map(function ($item) {
                return $item->sopParameter?->name ?? '';
            })->values()->toArray(),
        ];
    }
}

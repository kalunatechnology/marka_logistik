<?php

namespace Maatwebsite\Excel\Concerns {
    interface FromCollection
    {
        public function collection();
    }

    interface FromView
    {
        public function view(): \Illuminate\Contracts\View\View;
    }
}

namespace Maatwebsite\Excel\Facades {
    use Maatwebsite\Excel\Concerns\FromView;
    use Maatwebsite\Excel\Concerns\FromCollection;

    class Excel
    {
        public static function download($export, string $fileName, string $writerType = null, array $headers = [])
        {
            if ($export instanceof FromView) {
                $html = $export->view()->render();
                return response($html, 200, array_merge([
                    'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
                    'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                ], $headers));
            }

            if ($export instanceof FromCollection) {
                $rows = $export->collection();
                return response()->streamDownload(function () use ($rows) {
                    $out = fopen('php://output', 'w');
                    foreach ($rows as $row) {
                        fputcsv($out, is_array($row) ? $row : (method_exists($row, 'toArray') ? $row->toArray() : (array) $row));
                    }
                    fclose($out);
                }, str_replace('.xlsx', '.csv', $fileName), [
                    'Content-Type' => 'text/csv; charset=utf-8',
                ]);
            }

            return response('', 204);
        }
    }
}


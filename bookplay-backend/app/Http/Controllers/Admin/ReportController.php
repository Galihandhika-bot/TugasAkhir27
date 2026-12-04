<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Room;
use App\Services\ReportSummary;
use App\Support\BranchContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly BranchContext $branch,
        private readonly ReportSummary $reports
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Report::class);

        [$startDate, $endDate, $roomId, $status] = $this->reports->filters($request);
        $data = $this->reports->data($startDate, $endDate, $roomId, $status);

        $rooms = $this->branch->scope(Room::query())->orderBy('name')->get();

        return view('admin.reports.index', $data + compact(
            'startDate', 'endDate', 'roomId', 'status', 'rooms'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('export', Report::class);

        [$startDate, $endDate, $roomId, $status] = $this->reports->filters($request);
        $rows = $this->reports->csvRows($startDate, $endDate, $roomId, $status);

        $filename = 'laporan-'.$startDate->format('Y-m-d').'_'.$endDate->format('Y-m-d').'.csv';

        return new StreamedResponse(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fputs($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        Gate::authorize('export', Report::class);

        [$startDate, $endDate, $roomId, $status] = $this->reports->filters($request);
        $data = $this->reports->pdfData($startDate, $endDate, $roomId, $status);

        $pdf = Pdf::loadView('admin.reports.pdf', $data);

        return $pdf->download('laporan-'.$startDate->format('Y-m-d').'_'.$endDate->format('Y-m-d').'.pdf');
    }
}

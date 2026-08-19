<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Services\ChildHealthSummaryService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ClinicDueController extends Controller
{
    public function index(Request $request)
    {
        $all = app(ChildHealthSummaryService::class)->childrenDueForClinic();

        $filtered = collect($all)
            ->when(
                $request->filled('category') && $request->category !== 'all',
                fn ($rows) => $rows->where('category', $request->category)
            )
            ->when(
                $request->filled('status') && $request->status !== 'all',
                fn ($rows) => $rows->where('overdue', $request->status === 'overdue')
            )
            ->when($request->filled('q'), function ($rows) use ($request) {
                $needle = strtolower(trim($request->q));

                return $rows->filter(fn ($row) => str_contains(
                    strtolower($row['child_name'].' '.$row['patient_name'].' '.$row['patient_reg_number']),
                    $needle
                ));
            })
            ->values();

        $page = max(1, (int) $request->query('page', 1));
        $rows = new LengthAwarePaginator(
            $filtered->forPage($page, 15),
            $filtered->count(),
            15,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        $counts = [
            'due' => count($all),
            'overdue' => collect($all)->where('overdue', true)->count(),
        ];

        return view('secretary.clinic-due.index', compact('rows', 'counts'));
    }
}

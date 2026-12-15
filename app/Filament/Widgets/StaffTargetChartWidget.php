<?php

namespace App\Filament\Widgets;

use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class StaffTargetChartWidget extends ChartWidget
{
    protected static ?string $heading = "Staff Daily Target vs. Completed (Today)";

    protected static ?int $sort = 2;

    protected static ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $todayCounts = Property::where('is_deleted', false)
            ->whereDate('created_at', Carbon::today())
            ->whereNotNull('created_by_user_id')
            ->select('created_by_user_id', DB::raw('COUNT(*) as total'))
            ->groupBy('created_by_user_id')
            ->pluck('total', 'created_by_user_id');

        $employees = User::whereIn('role', ['Employee', 'employee', 'Staff', 'staff', 'Manager', 'manager', 'Telecaller', 'telecaller', 'Field Executive', 'field executive'])
            ->where('is_blocked', false)
            ->select('id', 'name', 'daily_target')
            ->get();

        $labels = [];
        $completedData = [];
        $targetData = [];

        foreach ($employees as $emp) {
            $labels[] = $emp->name;
            $completedData[] = (int) ($todayCounts[$emp->id] ?? 0);
            $targetData[] = (int) ($emp->daily_target ?: 10);
        }

        if (empty($labels)) {
            $labels = ['No Active Staff'];
            $completedData = [0];
            $targetData = [10];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Completed Today',
                    'data' => $completedData,
                    'backgroundColor' => '#6D28D9',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Daily Target',
                    'data' => $targetData,
                    'backgroundColor' => '#CBD5E1',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}

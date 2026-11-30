<?php

namespace App\Filament\Widgets;

use App\Models\BuyerLead;
use App\Models\Property;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // 1. Total Properties Listed (Regular Real Estate)
        $propertiesListed = Property::where('is_deleted', false)
            ->where('asset_type', 'Property')
            ->where('is_bank_auction', false)
            ->count();

        // 2. Total Vehicles Listed (Regular Vehicles)
        $vehiclesListed = Property::where('is_deleted', false)
            ->where('asset_type', 'Vehicle')
            ->where('is_bank_auction', false)
            ->count();

        // 3. Bank Auction Properties (SARFAESI / Bank Seized Real Estate)
        $bankAuctionProperties = Property::where('is_deleted', false)
            ->where('asset_type', 'Property')
            ->where('is_bank_auction', true)
            ->count();

        // 4. Bank Auction Vehicles (Bank Seized Automobiles / Commercial Vehicles)
        $bankAuctionVehicles = Property::where('is_deleted', false)
            ->where('asset_type', 'Vehicle')
            ->where('is_bank_auction', true)
            ->count();

        // 5. Buyer Inquiries (All direct leads received from mobile app)
        $buyerInquiries = BuyerLead::count();

        // 6. Staff entries breakdown
        // Group properties by created_by_user_id or user_id for employees
        $staffEntriesQuery = Property::where('is_deleted', false)
            ->whereNotNull('created_by_user_id')
            ->select('created_by_user_id', DB::raw('count(*) as total'))
            ->groupBy('created_by_user_id')
            ->get();

        $staffBreakdown = [];
        $totalStaffEntries = 0;

        foreach ($staffEntriesQuery as $entry) {
            $user = User::find($entry->created_by_user_id);
            if ($user) {
                $staffBreakdown[] = "{$user->name} ({$entry->total})";
                $totalStaffEntries += (int) $entry->total;
            }
        }

        // If no created_by_user_id found, check by user_id for users with employee role
        if (empty($staffBreakdown)) {
            $staffUsers = User::whereIn('role', ['Employee', 'employee', 'Staff', 'staff', 'Manager', 'manager'])->get();
            foreach ($staffUsers as $staff) {
                $count = Property::where('is_deleted', false)->where('user_id', $staff->id)->count();
                if ($count > 0) {
                    $staffBreakdown[] = "{$staff->name} ({$count})";
                    $totalStaffEntries += $count;
                }
            }
        }

        $staffDescription = !empty($staffBreakdown)
            ? implode(' • ', $staffBreakdown)
            : 'Rahul Sharma (0) • Awaiting new staff entries';

        return [
            Stat::make('Total Properties Listed', number_format($propertiesListed))
                ->description('Regular Real Estate Listings')
                ->descriptionIcon('heroicon-m-home')
                ->color('primary')
                ->chart([3, 6, 12, 18, 24, 32, $propertiesListed ?: 2]),

            Stat::make('Total Vehicles Listed', number_format($vehiclesListed))
                ->description('Cars, Bikes & Commercial Vehicles')
                ->descriptionIcon('heroicon-m-truck')
                ->color('info')
                ->chart([1, 2, 4, 7, 10, 14, $vehiclesListed ?: 1]),

            Stat::make('Bank Auction Properties', number_format($bankAuctionProperties))
                ->description('SARFAESI Bank Auction Real Estate')
                ->descriptionIcon('heroicon-m-building-library')
                ->color('warning')
                ->chart([1, 3, 5, 8, 12, 16, $bankAuctionProperties ?: 1]),

            Stat::make('Bank Auction Vehicles', number_format($bankAuctionVehicles))
                ->description('Seized Bank Auction Automobiles')
                ->descriptionIcon('heroicon-m-key')
                ->color('danger')
                ->chart([1, 2, 3, 5, 8, 11, $bankAuctionVehicles ?: 1]),

            Stat::make('Buyer Inquiries', number_format($buyerInquiries))
                ->description('Direct Buyer Leads from Mobile App')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color('success')
                ->chart([2, 5, 9, 14, 20, 28, $buyerInquiries ?: 1]),

            Stat::make('Staff Entries', number_format($totalStaffEntries))
                ->description($staffDescription)
                ->descriptionIcon('heroicon-m-users')
                ->color('primary')
                ->chart([1, 4, 8, 13, 19, 25, $totalStaffEntries ?: 1]),
        ];
    }
}

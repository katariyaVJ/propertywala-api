<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BuyerLeadResource;
use App\Filament\Resources\EmployeeResource;
use App\Filament\Resources\ProMembershipResource;
use App\Filament\Resources\PropertyResource;
use App\Models\BuyerLead;
use App\Models\ProMembership;
use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // Single aggregated query for all property counts (Zero N+1)
        $propStats = Property::where('is_deleted', false)
            ->select(
                DB::raw("SUM(CASE WHEN asset_type = 'Property' AND is_bank_auction = 0 THEN 1 ELSE 0 END) as regular_properties"),
                DB::raw("SUM(CASE WHEN asset_type = 'Vehicle' AND is_bank_auction = 0 THEN 1 ELSE 0 END) as regular_vehicles"),
                DB::raw("SUM(CASE WHEN asset_type = 'Property' AND is_bank_auction = 1 THEN 1 ELSE 0 END) as auction_properties"),
                DB::raw("SUM(CASE WHEN asset_type = 'Vehicle' AND is_bank_auction = 1 THEN 1 ELSE 0 END) as auction_vehicles")
            )
            ->first();

        $propertiesListed = (int) ($propStats->regular_properties ?? 0);
        $vehiclesListed = (int) ($propStats->regular_vehicles ?? 0);
        $bankAuctionProperties = (int) ($propStats->auction_properties ?? 0);
        $bankAuctionVehicles = (int) ($propStats->auction_vehicles ?? 0);

        $buyerInquiries = BuyerLead::count();

        // Single GROUP BY query for today's staff entries (Zero N+1)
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

        $todayTotalStaffEntries = 0;
        $staffBreakdown = [];

        foreach ($employees as $emp) {
            $count = (int) ($todayCounts[$emp->id] ?? 0);
            $todayTotalStaffEntries += $count;
            $staffBreakdown[] = "{$emp->name} ({$count})";
        }

        $staffDescription = !empty($staffBreakdown)
            ? implode(' • ', $staffBreakdown)
            : 'No active staff added yet';

        // Subscriptions & Monthly Revenue
        $activeSubscriptions = ProMembership::where('status', 'Active')->count();
        $monthlyRevenue = (float) ProMembership::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('price_paid');

        return [
            Stat::make('Total Properties Listed', number_format($propertiesListed))
                ->description('Regular Real Estate Listings')
                ->descriptionIcon('heroicon-m-home')
                ->color('primary')
                ->url(PropertyResource::getUrl('index'))
                ->chart([3, 6, 12, 18, 24, 32, $propertiesListed ?: 2]),

            Stat::make('Total Vehicles Listed', number_format($vehiclesListed))
                ->description('Cars, Bikes & Commercial Vehicles')
                ->descriptionIcon('heroicon-m-truck')
                ->color('info')
                ->url(PropertyResource::getUrl('index'))
                ->chart([1, 2, 4, 7, 10, 14, $vehiclesListed ?: 1]),

            Stat::make('Bank Auction Properties', number_format($bankAuctionProperties))
                ->description('SARFAESI Bank Auction Real Estate')
                ->descriptionIcon('heroicon-m-building-library')
                ->color('warning')
                ->url(PropertyResource::getUrl('index'))
                ->chart([1, 3, 5, 8, 12, 16, $bankAuctionProperties ?: 1]),

            Stat::make('Bank Auction Vehicles', number_format($bankAuctionVehicles))
                ->description('Seized Bank Auction Automobiles')
                ->descriptionIcon('heroicon-m-key')
                ->color('danger')
                ->url(PropertyResource::getUrl('index'))
                ->chart([1, 2, 3, 5, 8, 11, $bankAuctionVehicles ?: 1]),

            Stat::make('Buyer Inquiries', number_format($buyerInquiries))
                ->description('Direct Buyer Leads from Mobile App')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color('success')
                ->url(BuyerLeadResource::getUrl('index'))
                ->chart([2, 5, 9, 14, 20, 28, $buyerInquiries ?: 1]),

            Stat::make('Today Staff Entries', number_format($todayTotalStaffEntries))
                ->description($staffDescription)
                ->descriptionIcon('heroicon-m-users')
                ->color($todayTotalStaffEntries > 0 ? 'success' : 'primary')
                ->url(EmployeeResource::getUrl('index'))
                ->chart([1, 4, 8, 13, 19, 25, $todayTotalStaffEntries ?: 1]),

            Stat::make('Total Subscriptions', number_format($activeSubscriptions))
                ->description('Active Pro Members (App)')
                ->descriptionIcon('heroicon-m-sparkles')
                ->color('info')
                ->url(ProMembershipResource::getUrl('index'))
                ->chart([1, 3, 5, 8, 12, 16, $activeSubscriptions ?: 1]),

            Stat::make('Monthly Revenue', '₹' . number_format($monthlyRevenue, 0))
                ->description(Carbon::now()->format('F Y') . ' • Click for CA Report')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->url(ProMembershipResource::getUrl('index'))
                ->chart([1000, 2500, 4000, 6500, 9000, 12000, $monthlyRevenue ?: 1000]),
        ];
    }
}

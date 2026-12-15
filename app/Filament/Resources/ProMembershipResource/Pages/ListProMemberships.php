<?php

namespace App\Filament\Resources\ProMembershipResource\Pages;

use App\Filament\Resources\ProMembershipResource;
use App\Models\ProMembership;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListProMemberships extends ListRecords
{
    protected static string $resource = ProMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('exportCsv')
                ->label('Export Excel / CSV (For CA)')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->action(function (): StreamedResponse {
                    $fileName = 'propertywala-revenue-' . now()->format('Y-m-d') . '.csv';

                    return response()->streamDownload(function () {
                        $handle = fopen('php://output', 'w');
                        fputcsv($handle, [
                            'Date',
                            'Customer Name',
                            'Phone',
                            'Plan Name',
                            'Amount (INR)',
                            'Currency',
                            'Store',
                            'Transaction ID',
                            'Status',
                            'Valid Until',
                        ]);

                        ProMembership::with('user')->latest()->chunk(200, function ($rows) use ($handle) {
                            foreach ($rows as $row) {
                                fputcsv($handle, [
                                    $row->created_at?->format('d-m-Y H:i') ?? '',
                                    $row->user?->name ?? 'N/A',
                                    $row->user?->phone ?? 'N/A',
                                    $row->plan_name,
                                    number_format((float) $row->price_paid, 2, '.', ''),
                                    $row->currency ?? 'INR',
                                    $row->store ?? 'PLAY_STORE',
                                    $row->transaction_id ?? '-',
                                    $row->status,
                                    $row->valid_until?->format('d-m-Y') ?? '',
                                ]);
                            }
                        });

                        fclose($handle);
                    }, $fileName, [
                        'Content-Type' => 'text/csv',
                    ]);
                }),

            Actions\Action::make('exportPdf')
                ->label('Print / Save PDF (For CA)')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->url(fn (): string => route('admin.revenue.pdf'), shouldOpenInNewTab: true),
        ];
    }
}

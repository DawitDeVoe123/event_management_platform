<?php

namespace App\Modules\Attendee\Exports;

use App\Modules\Registration\Models\User;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AttendeesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(private readonly array $filters = [])
    {
    }

    public function collection()
    {
        $query = User::query()
            ->whereHas('bookings', function ($q) {
                $q->where('status', 'confirmed');
            })
            ->withCount(['bookings' => function ($q) {
                $q->where('status', 'confirmed');
            }])
            ->withSum(['bookings' => function ($q) {
                $q->where('status', 'confirmed');
            }], 'final_price');

        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'Name',
            'Email',
            'Total Confirmed Bookings',
            'Total Spent',
            'Joined At',
        ];
    }

    public function map($attendee): array
    {
        return [
            $attendee->full_name,
            $attendee->email,
            $attendee->bookings_count ?? 0,
            $attendee->bookings_sum_final_price ?? 0,
            optional($attendee->created_at)->format('Y-m-d H:i:s'),
        ];
    }
}

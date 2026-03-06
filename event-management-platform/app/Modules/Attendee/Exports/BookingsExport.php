<?php

namespace App\Modules\Attendee\Exports;

use App\Modules\Attendee\Models\Booking;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BookingsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(private readonly array $filters = [])
    {
    }

    public function collection()
    {
        $query = Booking::with(['event', 'user', 'ticketType']);

        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function ($builder) use ($search) {
                    $builder->where('booking_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($this->filters['event_id'])) {
            $query->where('event_id', $this->filters['event_id']);
        }

        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (!empty($this->filters['payment_status'])) {
            $query->where('payment_status', $this->filters['payment_status']);
        }

        if (!empty($this->filters['date_from'])) {
            $query->whereDate('created_at', '>=', $this->filters['date_from']);
        }

        if (!empty($this->filters['date_to'])) {
            $query->whereDate('created_at', '<=', $this->filters['date_to']);
        }

        return $query->latest()->get();
    }

    public function headings(): array
    {
        return [
            'Booking Number',
            'Event',
            'Attendee Name',
            'Attendee Email',
            'Ticket Type',
            'Quantity',
            'Final Price',
            'Status',
            'Payment Status',
            'Booked At',
        ];
    }

    public function map($booking): array
    {
        return [
            $booking->booking_number,
            $booking->event?->title,
            $booking->user?->name,
            $booking->user?->email,
            $booking->ticketType?->name,
            $booking->quantity,
            $booking->final_price,
            $booking->status,
            $booking->payment_status,
            optional($booking->created_at)->format('Y-m-d H:i:s'),
        ];
    }
}

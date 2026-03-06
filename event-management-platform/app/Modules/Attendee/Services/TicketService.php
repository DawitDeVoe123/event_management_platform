<?php

namespace App\Modules\Attendee\Services;

use App\Modules\Attendee\Models\Ticket;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Models\AttendeeSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TicketService
{
    /**
     * Generate tickets for a booking
     */
    public function generateTickets(Booking $booking)
    {
        $tickets = [];
        
        for ($i = 0; $i < $booking->quantity; $i++) {
            $tickets[] = $this->generateTicket($booking);
        }
        
        return $tickets;
    }
    
    /**
     * Generate a single ticket
     */
    public function generateTicket(Booking $booking)
    {
        $ticket = Ticket::create([
            'booking_id' => $booking->id,
            'ticket_number' => $this->generateTicketNumber(),
            'qr_code' => $this->generateQrCode(),
            'attendee_name' => $booking->user->name,
            'attendee_email' => $booking->user->email,
            'attendee_phone' => $booking->user->phone ?? null,
            'status' => 'active'
        ]);
        
        // Generate PDF ticket
        if (AttendeeSetting::get('ticket_format', 'pdf') === 'pdf') {
            $this->generatePdfTicket($ticket);
        }
        
        return $ticket;
    }
    
    /**
     * Generate unique ticket number
     */
    protected function generateTicketNumber()
    {
        $prefix = AttendeeSetting::get('ticket_prefix', 'TIC');
        $timestamp = now()->format('YmdHis');
        $random = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        return $prefix . $timestamp . $random;
    }
    
    /**
     * Generate unique QR code
     */
    protected function generateQrCode()
    {
        return md5(uniqid() . time() . rand());
    }
    
    /**
     * Generate PDF ticket
     */
    public function generatePdfTicket(Ticket $ticket)
    {
        $qrCode = QrCode::size(AttendeeSetting::get('qr_size', 200))
            ->generate(route('api.attendee.checkin.scan', ['qr_code' => $ticket->qr_code]));
            
        $pdf = Pdf::loadView('attendee::tickets.pdf', [
            'ticket' => $ticket->load('booking.event', 'booking.user'),
            'qrCode' => $qrCode
        ]);
        
        $path = 'tickets/' . $ticket->ticket_number . '.pdf';
        Storage::disk('public')->put($path, $pdf->output());
        
        return $path;
    }
    
    /**
     * Download ticket PDF
     */
    public function downloadTicket(Ticket $ticket)
    {
        $path = 'tickets/' . $ticket->ticket_number . '.pdf';
        
        if (!Storage::disk('public')->exists($path)) {
            $this->generatePdfTicket($ticket);
        }
        
        return Storage::disk('public')->download($path, 'ticket-' . $ticket->ticket_number . '.pdf');
    }
    
    /**
     * Verify ticket by QR code
     */
    public function verifyTicket($qrCode)
    {
        return Ticket::with(['booking.event', 'booking.user'])
            ->where('qr_code', $qrCode)
            ->first();
    }
    
    /**
     * Get ticket statistics
     */
    public function getTicketStats()
    {
        return [
            'total' => Ticket::count(),
            'active' => Ticket::where('status', 'active')->count(),
            'used' => Ticket::where('status', 'used')->count(),
            'checked_in' => Ticket::whereNotNull('checked_in_at')->count(),
        ];
    }
}
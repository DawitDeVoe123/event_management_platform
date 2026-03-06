@extends('layouts.app')

@section('title', 'Book Tickets - ' . $event->title)

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Book Tickets</h1>
            <p class="text-sm text-slate-600">Complete your booking for {{ $event->title }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('events.show', $event) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Back to Event</a>
            <a href="{{ route('attendee.front.account.bookings') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">My Bookings</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="lg:col-span-2 rounded-xl bg-white p-5 shadow-sm">
            <form method="POST" action="{{ route('attendee.front.bookings.store', $event->id) }}" id="bookingForm" class="space-y-6">
                @csrf

                <div>
                    <h2 class="text-base font-semibold text-slate-900">1. Select Ticket Type</h2>
                    <div class="mt-3 space-y-2">
                        @forelse($ticketTypes as $type)
                            @php
                                $available = $type->available_quantity;
                                $isDisabled = $available === 0;
                                $maxPerOrder = $type->max_per_order ?: 10;
                            @endphp
                            @php
                                $eventBasePrice = (float) ($event->price ?? 0);
                                $ticketAddon = (float) ($type->price ?? 0);
                                $perTicketTotal = $eventBasePrice + $ticketAddon;
                            @endphp
                            <label class="ticket-option block rounded-lg border p-4 {{ $isDisabled ? 'cursor-not-allowed bg-slate-50 opacity-60' : 'cursor-pointer hover:border-blue-400' }}" data-addon="{{ $ticketAddon }}" data-total-per-ticket="{{ $perTicketTotal }}" data-max="{{ $maxPerOrder }}" data-available="{{ $available ?? 9999 }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <input type="radio" name="ticket_type_id" value="{{ $type->id }}" class="mt-1 h-4 w-4" {{ (old('ticket_type_id', $loop->first ? $type->id : null) == $type->id) ? 'checked' : '' }} {{ $isDisabled ? 'disabled' : '' }} required>
                                        <div>
                                            <p class="font-semibold text-slate-900">{{ $type->name }}</p>
                                            <p class="text-sm text-slate-600">{{ $type->description ?: 'Standard access ticket' }}</p>
                                            <p class="text-xs text-slate-500">Event base ${{ number_format($eventBasePrice, 2) }} + {{ $type->name }} add-on ${{ number_format($ticketAddon, 2) }}</p>
                                            @if($available !== null)
                                                <p class="mt-1 text-xs {{ $available > 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $available }} seats left</p>
                                            @endif
                                        </div>
                                    </div>
                                    <p class="text-lg font-semibold text-blue-700">${{ number_format($perTicketTotal, 2) }}</p>
                                </div>
                            </label>
                        @empty
                            <div class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                No active ticket types are available for this event yet.
                            </div>
                        @endforelse
                    </div>
                    @error('ticket_type_id')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="quantity" class="block text-sm font-medium text-slate-700">2. Number of Tickets</label>
                        <input type="number" name="quantity" id="quantity" min="1" max="10" value="{{ old('quantity', 1) }}" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" required>
                        @error('quantity')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="payment_method" class="block text-sm font-medium text-slate-700">3. Payment Method</label>
                        <select name="payment_method" id="payment_method" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" required>
                            <option value="stripe" {{ old('payment_method') === 'stripe' ? 'selected' : '' }}>Credit Card</option>
                            <option value="paypal" {{ old('payment_method') === 'paypal' ? 'selected' : '' }}>PayPal</option>
                            <option value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                        </select>
                        @error('payment_method')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="discount_code" class="block text-sm font-medium text-slate-700">Discount Code</label>
                    <div class="mt-1 flex gap-2">
                        <input type="text" name="discount_code" id="discount_code" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" placeholder="Enter code (optional)">
                        <button type="button" id="applyDiscount" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Apply</button>
                    </div>
                    <p id="discountMessage" class="mt-1 text-sm"></p>
                </div>

                <div>
                    <label for="special_requests" class="block text-sm font-medium text-slate-700">Special Requests</label>
                    <textarea name="special_requests" id="special_requests" rows="3" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" placeholder="Accessibility, dietary, or other notes">{{ old('special_requests') }}</textarea>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-sm font-semibold text-slate-900">Price Summary</h3>
                    <div class="mt-2 space-y-1 text-sm">
                        <div class="flex justify-between"><span>Event Base</span><span>$<span id="eventBaseTotal">0.00</span></span></div>
                        <div class="flex justify-between"><span>Ticket Add-on</span><span>$<span id="ticketAddonTotal">0.00</span></span></div>
                        <div class="flex justify-between"><span>Subtotal</span><span>$<span id="subtotal">0.00</span></span></div>
                        <div class="hidden justify-between text-emerald-700" id="discountRow"><span>Discount</span><span>- $<span id="discountAmount">0.00</span></span></div>
                        <div class="flex justify-between"><span>Service Fee</span><span>$<span id="serviceFee">0.00</span></span></div>
                        <div class="flex justify-between"><span>Tax ({{ $settings['tax_rate'] ?? 0 }}%)</span><span>$<span id="tax">0.00</span></span></div>
                        <div class="mt-2 flex justify-between border-t border-slate-300 pt-2 text-base font-semibold text-slate-900"><span>Total</span><span>$<span id="total">0.00</span></span></div>
                    </div>
                </div>

                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="terms_accepted" value="1" class="mt-0.5 h-4 w-4" {{ old('terms_accepted') ? 'checked' : '' }} required>
                    <span>I accept the terms and conditions.</span>
                </label>
                @error('terms_accepted')
                    <p class="text-sm text-rose-600">{{ $message }}</p>
                @enderror

                <button type="submit" class="w-full rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 {{ $ticketTypes->isEmpty() ? 'cursor-not-allowed opacity-60' : '' }}" {{ $ticketTypes->isEmpty() ? 'disabled' : '' }}>
                    Proceed to Payment
                </button>
            </form>
        </section>

        <aside class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Event Details</h2>
            <div class="mt-3 space-y-3 text-sm text-slate-700">
                <p class="text-lg font-semibold text-slate-900">{{ $event->title }}</p>
                <p>{{ optional($event->start_date)->format('l, F d, Y h:i A') }}</p>
                <p>{{ $event->venue }}</p>
                <p>{{ $event->address }}, {{ $event->city }}</p>
                <div class="rounded-md bg-slate-50 p-3">
                    <p>Capacity: {{ $event->current_attendees ?? 0 }} / {{ $event->max_attendees ?? 'Unlimited' }}</p>
                </div>
            </div>
        </aside>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const eventBasePrice = {{ (float)($event->price ?? 0) }};
    const taxRate = {{ $settings['tax_rate'] ?? 0 }};
    const serviceFee = {{ $settings['service_fee'] ?? 0 }};
    const csrf = '{{ csrf_token() }}';

    const quantityInput = document.getElementById('quantity');
    const discountInput = document.getElementById('discount_code');
    const applyDiscountBtn = document.getElementById('applyDiscount');
    const discountMessage = document.getElementById('discountMessage');

    const eventBaseTotalEl = document.getElementById('eventBaseTotal');
    const ticketAddonTotalEl = document.getElementById('ticketAddonTotal');
    const subtotalEl = document.getElementById('subtotal');
    const discountRow = document.getElementById('discountRow');
    const discountAmountEl = document.getElementById('discountAmount');
    const serviceFeeEl = document.getElementById('serviceFee');
    const taxEl = document.getElementById('tax');
    const totalEl = document.getElementById('total');

    let selectedTicket = null;
    let discountAmount = 0;

    function pickSelectedTicket() {
        const selectedRadio = document.querySelector('input[name="ticket_type_id"]:checked');
        if (!selectedRadio) {
            selectedTicket = null;
            return;
        }
        const card = selectedRadio.closest('.ticket-option');
        selectedTicket = {
            id: selectedRadio.value,
            addon: parseFloat(card?.dataset.addon || '0'),
            totalPerTicket: parseFloat(card?.dataset.totalPerTicket || '0'),
            max: parseInt(card?.dataset.max || '10', 10),
            available: parseInt(card?.dataset.available || '9999', 10),
        };
        document.querySelectorAll('.ticket-option').forEach((el) => el.classList.remove('border-blue-500', 'ring-1', 'ring-blue-200'));
        card?.classList.add('border-blue-500', 'ring-1', 'ring-blue-200');
    }

    function updateTotals() {
        if (!selectedTicket) {
            subtotalEl.textContent = '0.00';
            eventBaseTotalEl.textContent = '0.00';
            ticketAddonTotalEl.textContent = '0.00';
            serviceFeeEl.textContent = '0.00';
            taxEl.textContent = '0.00';
            totalEl.textContent = '0.00';
            return;
        }

        let qty = parseInt(quantityInput.value || '1', 10);
        if (qty < 1) qty = 1;
        if (qty > selectedTicket.max) qty = selectedTicket.max;
        if (qty > selectedTicket.available) qty = selectedTicket.available;
        quantityInput.value = qty;

        const eventBaseTotal = eventBasePrice * qty;
        const ticketAddonTotal = selectedTicket.addon * qty;
        const subtotal = (eventBasePrice + selectedTicket.addon) * qty;
        const taxable = Math.max(0, subtotal - discountAmount);
        const tax = taxable * (taxRate / 100);
        const fee = qty * serviceFee;
        const total = taxable + tax + fee;

        eventBaseTotalEl.textContent = eventBaseTotal.toFixed(2);
        ticketAddonTotalEl.textContent = ticketAddonTotal.toFixed(2);
        subtotalEl.textContent = subtotal.toFixed(2);
        serviceFeeEl.textContent = fee.toFixed(2);
        taxEl.textContent = tax.toFixed(2);
        totalEl.textContent = total.toFixed(2);
    }

    async function applyDiscount() {
        if (!selectedTicket) return;
        const code = (discountInput.value || '').trim();
        if (!code) {
            discountAmount = 0;
            discountRow.classList.add('hidden');
            discountMessage.textContent = 'Enter a code to apply a discount.';
            discountMessage.className = 'mt-1 text-sm text-slate-500';
            updateTotals();
            return;
        }

        const payload = new URLSearchParams({
            code,
            ticket_type_id: selectedTicket.id,
            quantity: quantityInput.value || '1',
            subtotal: ((eventBasePrice + selectedTicket.addon) * parseInt(quantityInput.value || '1', 10)).toFixed(2),
            _token: csrf,
        });

        try {
            const res = await fetch('{{ route('attendee.front.discount.validate') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: payload.toString(),
            });
            const data = await res.json();
            if (data.valid) {
                discountAmount = Number(data.amount || 0);
                discountAmountEl.textContent = discountAmount.toFixed(2);
                discountRow.classList.remove('hidden');
                discountRow.classList.add('flex');
                discountMessage.textContent = data.message || 'Discount applied.';
                discountMessage.className = 'mt-1 text-sm text-emerald-700';
            } else {
                discountAmount = 0;
                discountRow.classList.add('hidden');
                discountMessage.textContent = data.message || 'Invalid code.';
                discountMessage.className = 'mt-1 text-sm text-rose-600';
            }
            updateTotals();
        } catch (e) {
            discountMessage.textContent = 'Could not validate discount right now.';
            discountMessage.className = 'mt-1 text-sm text-rose-600';
        }
    }

    document.querySelectorAll('input[name="ticket_type_id"]').forEach((el) => {
        el.addEventListener('change', () => {
            discountAmount = 0;
            discountRow.classList.add('hidden');
            pickSelectedTicket();
            updateTotals();
        });
    });

    quantityInput?.addEventListener('input', updateTotals);
    applyDiscountBtn?.addEventListener('click', applyDiscount);

    pickSelectedTicket();
    updateTotals();
})();
</script>
@endpush
@endsection

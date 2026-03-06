<div class="event-panel rounded-lg p-6 mb-8">
    <form method="GET" action="{{ route('events.index') }}" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="event-muted block text-sm font-medium mb-1">Category</label>
                <select name="category" 
                        class="event-soft w-full rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ request('category') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="event-muted block text-sm font-medium mb-1">City</label>
                <input type="text" 
                       name="city" 
                       value="{{ request('city') }}"
                       placeholder="Any city"
                       class="event-soft w-full rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div>
                <label class="event-muted block text-sm font-medium mb-1">Date</label>
                <select name="date_range" 
                        class="event-soft w-full rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Any date</option>
                    <option value="today" {{ request('date_range') == 'today' ? 'selected' : '' }}>Today</option>
                    <option value="tomorrow" {{ request('date_range') == 'tomorrow' ? 'selected' : '' }}>Tomorrow</option>
                    <option value="this_week" {{ request('date_range') == 'this_week' ? 'selected' : '' }}>This Week</option>
                    <option value="this_month" {{ request('date_range') == 'this_month' ? 'selected' : '' }}>This Month</option>
                </select>
            </div>

            <div>
                <label class="event-muted block text-sm font-medium mb-1">Price</label>
                <select name="price_range" 
                        class="event-soft w-full rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Any price</option>
                    <option value="free" {{ request('price_range') == 'free' ? 'selected' : '' }}>Free</option>
                    <option value="paid" {{ request('price_range') == 'paid' ? 'selected' : '' }}>Paid</option>
                </select>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <button type="submit" 
                    class="event-btn-primary px-6 py-2 rounded-lg font-medium transition duration-150">
                Apply Filters
            </button>
            <a href="{{ route('events.index') }}" 
               class="event-btn-ghost px-6 py-2 rounded-lg font-medium transition duration-150">
                Clear
            </a>
        </div>
    </form>
</div>

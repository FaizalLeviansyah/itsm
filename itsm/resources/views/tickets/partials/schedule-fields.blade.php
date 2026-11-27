<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-semibold text-indigo-700 uppercase tracking-wide mb-1.5">
            <i class="fas fa-play-circle mr-1"></i> Start Date & Time *
        </label>
        <input type="datetime-local" name="scheduled_date" id="scheduled_date" value="{{ old('scheduled_date') }}"
            class="w-full border-2 border-indigo-200 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 bg-white">
        @error('scheduled_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="block text-xs font-semibold text-indigo-700 uppercase tracking-wide mb-1.5">
            <i class="fas fa-stop-circle mr-1"></i> End Date & Time (Optional)
        </label>
        <input type="datetime-local" name="scheduled_end_date" id="scheduled_end_date" value="{{ old('scheduled_end_date') }}"
            class="w-full border-2 border-indigo-200 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 bg-white">
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-semibold text-indigo-700 uppercase tracking-wide mb-1.5">
            <i class="fas fa-redo mr-1"></i> Schedule Type
        </label>
        <select name="schedule_type" id="schedule_type" class="w-full border-2 border-indigo-200 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 bg-white">
            <option value="one_time" {{ old('schedule_type') == 'one_time' ? 'selected' : '' }}>🔹 One-Time</option>
            <option value="daily" {{ old('schedule_type') == 'daily' ? 'selected' : '' }}>📅 Daily</option>
            <option value="weekly" {{ old('schedule_type') == 'weekly' ? 'selected' : '' }}>📆 Weekly</option>
            <option value="monthly" {{ old('schedule_type') == 'monthly' ? 'selected' : '' }}>🗓️ Monthly</option>
            <option value="yearly" {{ old('schedule_type') == 'yearly' ? 'selected' : '' }}>📅 Yearly</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-indigo-700 uppercase tracking-wide mb-1.5">
            <i class="fas fa-bell mr-1"></i> Reminder (Days Before)
        </label>
        <select name="reminder_days_before" id="reminder_days_before" class="w-full border-2 border-indigo-200 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 bg-white">
            <option value="0" {{ old('reminder_days_before') == '0' ? 'selected' : '' }}>No reminder needed</option>
            <option value="1" {{ old('reminder_days_before', '1') == '1' ? 'selected' : '' }}>D-1 (1 day before)</option>
            <option value="2" {{ old('reminder_days_before') == '2' ? 'selected' : '' }}>D-2 (2 days before)</option>
            <option value="3" {{ old('reminder_days_before') == '3' ? 'selected' : '' }}>D-3 (3 days before)</option>
            <option value="7" {{ old('reminder_days_before') == '7' ? 'selected' : '' }}>D-7 (1 week before)</option>
        </select>
    </div>
</div>

<div>
    <label class="block text-xs font-semibold text-indigo-700 uppercase tracking-wide mb-1.5">
        <i class="fas fa-sticky-note mr-1"></i> Schedule Notes (Optional)
    </label>
    <input type="text" name="schedule_notes" value="{{ old('schedule_notes') }}"
        class="w-full border-2 border-indigo-200 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 bg-white"
        placeholder="e.g. MS Excel Training for Finance Dept, Meeting Room 3rd Floor">
</div>

<div class="p-3 bg-indigo-100 rounded-lg">
    <p class="text-xs text-indigo-800">
        <i class="fas fa-info-circle mr-1"></i>
        <strong>Info:</strong> Scheduled tickets will automatically send reminders to requester and technicians based on the selected D- setting via WhatsApp and Email.
    </p>
</div>

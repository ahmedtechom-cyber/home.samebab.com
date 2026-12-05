@php($dayNames = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'])
@php($selectedDays = old('days', isset($shift) ? ($shift->days ?? []) : []))
<div class="row g-3">
    <div class="col-md-4">
        <label class="input-label">{{ translate('Shift name') }} <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" required maxlength="191" value="{{ old('name', $shift->name ?? '') }}" placeholder="{{ translate('Morning shift') }}">
    </div>
    <div class="col-md-2 col-6">
        <label class="input-label">{{ translate('Start time') }} <span class="text-danger">*</span></label>
        <input type="time" name="start_time" class="form-control" required value="{{ old('start_time', isset($shift) ? substr($shift->start_time, 0, 5) : '') }}">
    </div>
    <div class="col-md-2 col-6">
        <label class="input-label">{{ translate('End time') }} <span class="text-danger">*</span></label>
        <input type="time" name="end_time" class="form-control" required value="{{ old('end_time', isset($shift) ? substr($shift->end_time, 0, 5) : '') }}">
    </div>
    <div class="col-md-4">
        <label class="input-label">{{ translate('Status') }}</label>
        <select name="status" class="form-control">
            <option value="1" {{ old('status', $shift->status ?? 1) == 1 ? 'selected' : '' }}>{{ translate('messages.active') }}</option>
            <option value="0" {{ old('status', $shift->status ?? 1) == 0 ? 'selected' : '' }}>{{ translate('messages.inactive') }}</option>
        </select>
    </div>
    <div class="col-12">
        <label class="input-label d-block">{{ translate('Days') }} <small class="text-muted">({{ translate('leave all unticked for every day') }})</small></label>
        @foreach ($dayNames as $n => $label)
            <label class="mr-3 mb-1"><input type="checkbox" name="days[]" value="{{ $n }}" {{ in_array($n, array_map('intval', (array) $selectedDays), true) ? 'checked' : '' }}> {{ translate($label) }}</label>
        @endforeach
        <div class="text-muted fz-12 mt-1">{{ translate('An end time earlier than the start time means an overnight shift (for example 22:00 to 06:00).') }}</div>
    </div>
</div>

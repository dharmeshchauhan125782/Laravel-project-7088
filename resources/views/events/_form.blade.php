@php
    $isCreate = ! $event->exists;
    $field = fn ($name) => 'form-control' . ($errors->has($name) ? ' is-invalid' : '');
    $select = fn ($name) => 'form-select' . ($errors->has($name) ? ' is-invalid' : '');
@endphp

<div class="row g-3">
    <div class="col-md-8">
        <label for="event_name" class="form-label">Event name <span class="text-danger">*</span></label>
        <input type="text" id="event_name" name="event_name" class="{{ $field('event_name') }}" maxlength="150"
               placeholder="e.g. Navratri Garba Festival" value="{{ old('event_name', $event->event_name) }}" required>
        @error('event_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
        <select id="category" name="category" class="{{ $select('category') }}" required>
            <option value="">Select a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(old('category', $event->category) === $category)>{{ $category }}</option>
            @endforeach
        </select>
        @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="4" class="{{ $field('description') }}"
                  placeholder="What will happen at this event?">{{ old('description', $event->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="poster" class="form-label">Event poster <span class="text-muted fw-normal">(optional &middot; Any raster image format &middot; up to {{ round((int) config('events.poster_max_kb', 51200) / 1024) }} MB)</span></label>
        <div class="poster-dropzone" id="posterDropzone">
            <div class="row g-3 align-items-center">
                <div class="col-md-8">
                    <input type="file" id="poster" name="poster" accept="image/*,.heic,.heif,.avif,.tiff,.bmp,.ico"
                           class="{{ $field('poster') }}">
                    <div class="form-text mt-2">
                        Supports portrait, landscape, square &amp; high-resolution JPG, JPEG, PNG, WEBP, GIF, BMP, TIFF, AVIF, HEIC, and ICO images.
                        @if ($event->exists && $event->hasPoster())
                            Selecting a new image will safely replace the current poster. Leave blank to keep it.
                        @endif
                    </div>
                    @error('poster') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

                    @if ($event->exists && $event->hasPoster())
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" value="1" id="remove_poster" name="remove_poster">
                            <label class="form-check-label text-danger" for="remove_poster">Remove current poster when saving</label>
                        </div>
                    @endif
                </div>
                <div class="col-md-4 text-center">
                    <div id="posterPreviewWrap" class="{{ ($event->exists && $event->hasPoster()) ? '' : 'd-none' }}">
                        <img id="posterPreviewImg"
                             src="{{ ($event->exists && $event->hasPoster()) ? $event->poster_url : '' }}"
                             alt="Event poster preview" class="poster-preview-img">
                        <div class="small text-muted mt-1" id="posterPreviewLabel">
                            {{ ($event->exists && $event->hasPoster()) ? 'Current poster' : 'New poster preview' }}
                        </div>
                    </div>
                    <div id="posterEmptyHint" class="{{ ($event->exists && $event->hasPoster()) ? 'd-none' : '' }} text-muted small py-3">
                        <i class="bi bi-image fs-2 d-block mb-1 opacity-50"></i>
                        No poster selected
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <label for="event_date" class="form-label">Event date <span class="text-danger">*</span></label>
        <input type="date" id="event_date" name="event_date" class="{{ $field('event_date') }}"
               @if ($isCreate) min="{{ now()->format('Y-m-d') }}" @endif
               value="{{ old('event_date', $event->event_date?->format('Y-m-d')) }}" required>
        @error('event_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-6 col-md-4">
        <label for="start_time" class="form-label">Start time <span class="text-danger">*</span></label>
        <input type="time" id="start_time" name="start_time" class="{{ $field('start_time') }}"
               value="{{ old('start_time', $event->exists ? $event->start_time_input : '') }}" required>
        @error('start_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-6 col-md-4">
        <label for="end_time" class="form-label">End time <span class="text-danger">*</span></label>
        <input type="time" id="end_time" name="end_time" class="{{ $field('end_time') }}"
               value="{{ old('end_time', $event->exists ? $event->end_time_input : '') }}" required>
        @error('end_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label for="venue" class="form-label">Venue <span class="text-danger">*</span></label>
        <input type="text" id="venue" name="venue" class="{{ $field('venue') }}" maxlength="200"
               placeholder="e.g. Open Air Theatre" value="{{ old('venue', $event->venue) }}" required>
        @error('venue') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="capacity" class="form-label">Capacity (seats) <span class="text-danger">*</span></label>
        <input type="number" id="capacity" name="capacity" class="{{ $field('capacity') }}" min="1" max="100000" step="1"
               value="{{ old('capacity', $event->capacity) }}" required>
        <div class="form-text">When all seats are taken, new students join the waitlist automatically.</div>
        @error('capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
        <select id="status" name="status" class="{{ $select('status') }}" required>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(old('status', $event->status ?? 'Upcoming') === $status)>{{ $status }}</option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="organizer_name" class="form-label">Organizer name <span class="text-danger">*</span></label>
        <input type="text" id="organizer_name" name="organizer_name" class="{{ $field('organizer_name') }}" maxlength="150"
               placeholder="e.g. Prof. Meera Desai" value="{{ old('organizer_name', $event->organizer_name) }}" required>
        @error('organizer_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="contact_email" class="form-label">Contact email <span class="text-danger">*</span></label>
        <input type="email" id="contact_email" name="contact_email" class="{{ $field('contact_email') }}" maxlength="150"
               placeholder="name@college.edu" value="{{ old('contact_email', $event->contact_email) }}" required>
        @error('contact_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="contact_number" class="form-label">Contact number <span class="text-danger">*</span></label>
        <input type="text" id="contact_number" name="contact_number" class="{{ $field('contact_number') }}" maxlength="20"
               placeholder="e.g. 9876543210" value="{{ old('contact_number', $event->contact_number) }}" required>
        @error('contact_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

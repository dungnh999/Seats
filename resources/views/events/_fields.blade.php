            <div class="space-y-6">
                <x-form-field :value="$event->title ?? null" name="title" label="Event title" placeholder="e.g. Design & coffee meetup" maxlength="255" autocomplete="off" />
                <div class="grid gap-6 sm:grid-cols-2"><x-form-field :value="isset($event) ? $event->starts_at->setTimezone(config('app.display_timezone'))->format('Y-m-d') : null" name="date" label="Event date" type="date" /><x-form-field :value="isset($event) ? $event->starts_at->setTimezone(config('app.display_timezone'))->format('H:i') : null" name="time" label="Event time (UTC+7)" type="time" /></div>
                <p class="flex items-start gap-2 rounded-lg bg-slate-50 p-3 text-xs leading-5 text-slate-500"><x-icon name="clock" class="size-4" />Dates and times use Asia/Ho_Chi_Minh (UTC+7).</p>
                <x-form-field :value="$event->capacity ?? null" name="capacity" label="Capacity" type="number" min="1" max="10000" step="1" placeholder="e.g. 20" help="How many people can join? Any additional registrations will enter the waitlist." />
            </div>

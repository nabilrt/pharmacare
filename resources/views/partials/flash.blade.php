@if (session('success') || session('error') || session('warning') || $errors->any())
    <div class="mb-5 space-y-2" x-data="{ show: true }" x-show="show" x-transition>
        @if (session('success'))
            <div class="flex items-start gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3">
                <x-icon name="check-circle" class="w-5 h-5 text-brand-600 shrink-0 mt-0.5" />
                <p class="text-sm text-brand-800 flex-1">{{ session('success') }}</p>
                <button @click="show = false" class="text-brand-500 hover:text-brand-700"><x-icon name="x" class="w-4 h-4" /></button>
            </div>
        @endif
        @if (session('error'))
            <div class="flex items-start gap-3 rounded-xl border border-clay-400/40 bg-clay-500/5 px-4 py-3">
                <x-icon name="alert" class="w-5 h-5 text-clay-600 shrink-0 mt-0.5" />
                <p class="text-sm text-clay-600 flex-1">{{ session('error') }}</p>
                <button @click="show = false" class="text-clay-500 hover:text-clay-700"><x-icon name="x" class="w-4 h-4" /></button>
            </div>
        @endif
        @if (session('warning'))
            <div class="flex items-start gap-3 rounded-xl border border-amber-accent/30 bg-amber-soft/40 px-4 py-3">
                <x-icon name="alert" class="w-5 h-5 text-amber-accent shrink-0 mt-0.5" />
                <p class="text-sm text-[#8a5e12] flex-1">{{ session('warning') }}</p>
                <button @click="show = false" class="text-amber-accent"><x-icon name="x" class="w-4 h-4" /></button>
            </div>
        @endif
        @if ($errors->any() && ! $errors->has('email'))
            <div class="rounded-xl border border-clay-400/40 bg-clay-500/5 px-4 py-3">
                <ul class="text-sm text-clay-600 list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif

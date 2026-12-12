@php
    $editing = isset($greetingTemplate);
    $typeVal = old('type', $editing ? $greetingTemplate->type : 'birthday');
    $titleVal = old('title', $editing ? $greetingTemplate->title : '');
    $messageVal = old('message', $editing ? $greetingTemplate->message : '');
    $statusVal = old('status', $editing ? $greetingTemplate->status : 'active');
@endphp

@if ($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-5 text-sm">
        <strong class="font-semibold">Please fix the following errors:</strong>
        <ul class="list-disc pl-5 mt-1 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-5" x-data="{
    type: @js($typeVal),
    title: @js($titleVal),
    message: @js($messageVal),
    status: @js($statusVal),
    insertToken(token) {
        const textarea = this.$refs.messageBox;
        const start = textarea.selectionStart ?? this.message.length;
        const end = textarea.selectionEnd ?? this.message.length;
        this.message = this.message.slice(0, start) + token + this.message.slice(end);
        this.$nextTick(() => {
            textarea.focus();
            textarea.setSelectionRange(start + token.length, start + token.length);
        });
    },
    applyStarter() {
        if (this.type === 'birthday') {
            if (!this.title) this.title = 'Warm Birthday Wishes';
            this.message = 'Warmest Birthday wishes to {name}! Wishing you good health, happiness, and a wonderful year ahead.';
        } else if (this.type === 'anniversary') {
            if (!this.title) this.title = 'Happy Anniversary Wishes';
            this.message = 'Happy Wedding Anniversary {name}! May your bond continue to grow stronger with love and joy.';
        } else {
            if (!this.title) this.title = 'Special Celebration Wish';
            this.message = 'Warm greetings to {name} on this special day ({date})!';
        }
    },
    previewMessage() {
        let txt = (this.message || '').trim();
        if (!txt) return 'Live preview will appear here...';
        const hadName = /\{\{\s*name\s*\}\}|\{\s*name\s*\}/i.test(txt);
        txt = txt.replace(/\{\{\s*name\s*\}\}|\{\s*name\s*\}/gi, 'Rajesh Jain');
        txt = txt.replace(/\{\{\s*date\s*\}\}|\{\s*date\s*\}/gi, '{{ now()->format("d M Y") }}');
        if (!hadName && txt.toLowerCase().indexOf('rajesh jain') === -1) {
            txt = 'Dear Rajesh Jain, ' + txt;
        }
        return txt;
    }
}">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label for="type" class="block text-sm font-medium text-gray-700 mb-1">Template Category <span class="text-red-500">*</span></label>
            <select id="type" name="type" x-model="type" required
                    class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                <option value="birthday">Birthday</option>
                <option value="anniversary">Anniversary</option>
                <option value="custom">Custom Wish</option>
            </select>
        </div>

        <div>
            <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status <span class="text-red-500">*</span></label>
            <select id="status" name="status" x-model="status" required
                    class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
    </div>

    <div>
        <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Template Title <span class="text-red-500">*</span></label>
        <input type="text" id="title" name="title" x-model="title" required
               placeholder="e.g. Happy Birthday Standard Wish"
               class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
    </div>

    <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
            <label for="message" class="block text-sm font-medium text-gray-700">Template Message <span class="text-red-500">*</span></label>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" @click="insertToken('{name}')"
                        class="px-2 py-0.5 text-xs font-semibold rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200">
                    + Insert {name}
                </button>
                <button type="button" @click="insertToken('{date}')"
                        class="px-2 py-0.5 text-xs font-semibold rounded bg-gray-100 text-gray-700 hover:bg-gray-200 border border-gray-200">
                    + Insert {date}
                </button>
                <button type="button" @click="applyStarter()"
                        class="px-2 py-0.5 text-xs font-semibold rounded bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200">
                    Fill Sample
                </button>
            </div>
        </div>
        <textarea id="message" name="message" rows="4" x-ref="messageBox" x-model="message" required
                  placeholder="Write message here... Use {name} so today's birthday/anniversary member name appears automatically."
                  class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500"></textarea>
        <p class="text-xs text-gray-500 mt-1">Use <code>{name}</code> where you want the celebrant's name inserted automatically (e.g. "Happy Birthday {name}!").</p>
    </div>

    <div class="rounded-lg border border-indigo-100 bg-indigo-50 p-3.5">
        <div class="text-xs font-semibold text-indigo-800 uppercase mb-1">Live Preview (Sample Member: Rajesh Jain)</div>
        <div class="text-sm text-indigo-950" x-text="previewMessage()"></div>
    </div>

    <div class="flex items-center gap-3 pt-2">
        <button type="submit"
                class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
            {{ $editing ? 'Update Template' : 'Create Template' }}
        </button>
        <a href="{{ route('admin.greeting-templates.index') }}"
           class="px-5 py-2.5 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition">
            Cancel
        </a>
    </div>
</div>

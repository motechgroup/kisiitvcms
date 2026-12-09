@extends('layouts.admin')

@section('title', 'Create New Donation Campaign — Kisii TV Newsroom')
@section('page_title', 'Create Donation Campaign')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="bg-white border border-neutral-200 border-t-2 border-t-[#fa9000] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-black font-headline text-[#141414] tracking-tight">
                Create Donation Campaign
            </h1>
            <p class="text-xs text-neutral-600 mt-1">
                Launch a targeted fundraising campaign and generate a shareable link for WhatsApp, social media, and broadcasts.
            </p>
        </div>
        <a href="{{ route('admin.campaigns.index') }}"
            class="px-3.5 py-2 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition shrink-0">
            &larr; Back to Campaigns
        </a>
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 border-l-4 border-l-[#d9252a] text-[#141414] p-4 text-xs space-y-1">
            <div class="font-bold uppercase tracking-wider text-[#d9252a]">Please correct the form errors:</div>
            <ul class="list-disc list-inside text-red-900">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.campaigns.store') }}" class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] p-6 sm:p-8 space-y-6">
        @csrf

        <!-- Title -->
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                Campaign Title *
            </label>
            <input type="text" name="title" value="{{ old('title') }}" required
                placeholder="e.g. Kisii Town Studio Camera Equipment &amp; Mobile Broadcast Kit"
                class="w-full bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] px-4 py-2.5 text-sm text-[#141414] focus:outline-none">
        </div>

        <!-- Target Amount & Currency -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                    Target Goal Amount *
                </label>
                <div class="relative">
                    <span class="absolute left-3.5 top-3 text-neutral-500 font-mono text-xs font-bold">KES</span>
                    <input type="number" name="target_amount" value="{{ old('target_amount', '500000') }}" min="100" step="any" required
                        placeholder="500000"
                        class="w-full bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] pl-14 pr-4 py-2.5 text-sm font-mono font-bold text-[#141414] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                    Currency Code
                </label>
                <input type="text" name="currency" value="{{ old('currency', 'KES') }}"
                    placeholder="KES"
                    class="w-full bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] px-4 py-2.5 text-sm font-mono text-[#141414] focus:outline-none">
            </div>
        </div>

        <!-- Cover Image URL -->
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                Cover Image URL (Optional)
            </label>
            <input type="url" name="cover_image" value="{{ old('cover_image') }}"
                placeholder="https://images.unsplash.com/... or /images/..."
                class="w-full bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] px-4 py-2.5 text-sm text-[#141414] focus:outline-none">
        </div>

        <!-- Timeline: Start & End Date -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                    Start Date (Optional)
                </label>
                <input type="date" name="start_date" value="{{ old('start_date', now()->format('Y-m-d')) }}"
                    class="w-full bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] px-4 py-2.5 text-sm text-[#141414] focus:outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                    End Date / Target Deadline (Optional)
                </label>
                <input type="date" name="end_date" value="{{ old('end_date') }}"
                    class="w-full bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] px-4 py-2.5 text-sm text-[#141414] focus:outline-none">
            </div>
        </div>

        <!-- Summary -->
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                Short Campaign Summary (Shows on previews &amp; social cards)
            </label>
            <textarea name="summary" rows="2" placeholder="Brief summary of why this campaign is vital for Kisii TV and our community..."
                class="w-full bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] px-4 py-2.5 text-sm text-[#141414] focus:outline-none">{{ old('summary') }}</textarea>
        </div>

        <!-- Description -->
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                Full Narrative / Campaign Details
            </label>
            <textarea name="description" rows="5" placeholder="Detailed explanation of the project, how funds will be used, transparency commitments, and goals..."
                class="w-full bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] px-4 py-2.5 text-sm text-[#141414] focus:outline-none">{{ old('description') }}</textarea>
        </div>

        <!-- Toggles -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-neutral-200">
            <label class="flex items-center gap-3 cursor-pointer p-3.5 bg-[#f7f7f7] border border-neutral-200">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }}
                    class="border-neutral-300 text-[#141414] focus:ring-0 w-4 h-4">
                <div>
                    <span class="text-xs font-bold text-[#141414] block">Active &amp; Open for Donations</span>
                    <span class="text-[11px] text-neutral-500">Allows donors to access the public link and contribute.</span>
                </div>
            </label>

            <label class="flex items-center gap-3 cursor-pointer p-3.5 bg-[#f7f7f7] border border-neutral-200">
                <input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }}
                    class="border-neutral-300 text-[#141414] focus:ring-0 w-4 h-4">
                <div>
                    <span class="text-xs font-bold text-[#141414] block">Featured Campaign</span>
                    <span class="text-[11px] text-neutral-500">Showcases prominently at the top of the campaign portal.</span>
                </div>
            </label>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-neutral-200">
            <a href="{{ route('admin.campaigns.index') }}"
                class="px-4 py-2.5 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-xs font-bold transition">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2.5 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] font-bold text-xs uppercase tracking-[0.12em] transition cursor-pointer">
                Launch Campaign &amp; Generate Link &rarr;
            </button>
        </div>
    </form>

</div>
@endsection

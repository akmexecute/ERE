@extends('layouts.app')

@section('content')
<div class="ere-dashboard-theme bg-[var(--bg)] min-h-screen pb-12 text-[var(--ink)]">
    <section class="haven-page-hero">
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1.5">
                <nav class="haven-breadcrumb mb-0">
                    <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
                    <span>/</span>
                    <span class="font-semibold">{{ __('Experiences') }}</span>
                </nav>
                <h1 class="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-white">{{ __('Host Experience Manager') }}</h1>
                <p class="text-xs sm:text-sm text-white/80">{{ __('Manage your cultural tourism experiences, schedules, time slots, and bookings.') }}</p>
            </div>
            <a href="{{ route('host.experiences.create') }}" class="btn btn-primary haven-btn-press text-xs shrink-0">
                + {{ __('Create New Experience') }}
            </a>
        </div>
    </section>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-6">

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--accent)] text-xs font-semibold haven-fade">
                {{ session('success') }}
            </div>
        @endif

        <div class="haven-table-wrap haven-reveal">
            @if($experiences->isEmpty())
                <div class="p-12 text-center space-y-3">
                    <div class="text-3xl">☕</div>
                    <h3 class="font-display text-base font-semibold text-[var(--ink)]">{{ __('No experiences created yet') }}</h3>
                    <p class="text-xs text-[var(--muted)] max-w-sm mx-auto">
                        {{ __('You have not created any tourism experiences. Start hosting coffee ceremonies, historic walking tours, or cultural workshops today.') }}
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('host.experiences.create') }}" class="btn btn-primary haven-btn-press inline-flex text-xs">
                            {{ __('Create Your First Experience') }}
                        </a>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-[var(--muted)]">
                        <thead class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] font-semibold uppercase text-[10px] tracking-wider">
                            <tr>
                                <th class="p-4">{{ __('Experience') }}</th>
                                <th class="p-4">{{ __('Category') }}</th>
                                <th class="p-4">{{ __('Location') }}</th>
                                <th class="p-4">{{ __('Price / Person') }}</th>
                                <th class="p-4">{{ __('Slots') }}</th>
                                <th class="p-4">{{ __('Status') }}</th>
                                <th class="p-4 text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)]">
                            @foreach($experiences as $exp)
                                <tr class="hover:bg-[var(--surface-2)]/60 transition">
                                    <td class="p-4">
                                        <div class="font-semibold text-[var(--ink)]">{{ $exp->title_en }}</div>
                                        <div class="text-[10px] text-[var(--muted)] font-mono">{{ $exp->experience_code }}</div>
                                    </td>
                                    <td class="p-4">
                                        <span class="haven-pill-neutral uppercase text-[10px]">
                                            {{ str_replace('_', ' ', $exp->category) }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-[var(--ink)]">{{ $exp->city }}</td>
                                    <td class="p-4 font-mono font-semibold text-[var(--ink)] tabular-nums">{{ number_format((float) $exp->price_per_person_etb, 2) }} ETB</td>
                                    <td class="p-4 font-mono">{{ $exp->slots_count }}</td>
                                    <td class="p-4">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                            @if($exp->status === 'published') bg-[var(--accent-soft)] text-[var(--accent)]
                                            @elseif($exp->status === 'pending_approval') bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/40
                                            @elseif($exp->status === 'draft') bg-[var(--surface-2)] text-[var(--muted)] border border-[var(--line)]
                                            @else bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800/40
                                            @endif
                                        ">
                                            {{ $exp->status }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right">
                                        <a href="{{ route('host.experiences.edit', $exp) }}" class="inline-flex px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white text-xs font-semibold transition">
                                            {{ __('Manage & Slots') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-[var(--line)]">
                    {{ $experiences->links() }}
                </div>
            @endif
        </div>

    </div>
</div>
@endsection


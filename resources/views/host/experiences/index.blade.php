@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">{{ __('Host Experience Manager') }}</h1>
                <p class="text-xs text-[#6e6e73] mt-1">{{ __('Manage your cultural tourism experiences, schedules, time slots, and bookings.') }}</p>
            </div>
            <a href="{{ route('host.experiences.create') }}" class="px-5 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs rounded-full transition shadow-xs">
                + {{ __('Create New Experience') }}
            </a>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#315c50] text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <div class="ere-table-shell">
            @if($experiences->isEmpty())
                <div class="p-12 text-center space-y-3">
                    <div class="text-3xl">☕</div>
                    <h3 class="text-sm font-semibold text-[#1d1d1f]">{{ __('No experiences created yet') }}</h3>
                    <p class="text-xs text-[#6e6e73] max-w-sm mx-auto">
                        {{ __('You have not created any tourism experiences. Start hosting coffee ceremonies, historic walking tours, or cultural workshops today.') }}
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('host.experiences.create') }}" class="inline-flex px-5 py-2 bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold rounded-full transition">
                            {{ __('Create Your First Experience') }}
                        </a>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-[#6e6e73]">
                        <thead class="bg-[#f5f5f7] border-b border-[#e7e7ea] text-[#6e6e73] font-semibold uppercase text-[10px] tracking-wider">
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
                        <tbody class="divide-y divide-[#e7e7ea]">
                            @foreach($experiences as $exp)
                                <tr class="hover:bg-[#f5f5f7]/60 transition">
                                    <td class="p-4">
                                        <div class="font-semibold text-[#1d1d1f]">{{ $exp->title_en }}</div>
                                        <div class="text-[10px] text-[#6e6e73] font-mono">{{ $exp->experience_code }}</div>
                                    </td>
                                    <td class="p-4">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] uppercase">
                                            {{ str_replace('_', ' ', $exp->category) }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-[#1d1d1f]">{{ $exp->city }}</td>
                                    <td class="p-4 font-mono font-semibold text-[#1d1d1f]">{{ number_format((float) $exp->price_per_person_etb, 2) }} ETB</td>
                                    <td class="p-4 font-mono">{{ $exp->slots_count }}</td>
                                    <td class="p-4">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                            @if($exp->status === 'published') bg-[#dce8e2] text-[#315c50]
                                            @elseif($exp->status === 'pending_approval') bg-amber-50 text-amber-800 border border-amber-200
                                            @elseif($exp->status === 'draft') bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]
                                            @else bg-rose-50 text-rose-800 border border-rose-200
                                            @endif
                                        ">
                                            {{ $exp->status }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right">
                                        <a href="{{ route('host.experiences.edit', $exp) }}" class="inline-flex px-3.5 py-1.5 rounded-full bg-[#dce8e2] text-[#315c50] hover:bg-[#315c50] hover:text-white text-xs font-semibold transition">
                                            {{ __('Manage & Slots') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-[#e7e7ea]">
                    {{ $experiences->links() }}
                </div>
            @endif
        </div>

    </div>
</div>
@endsection


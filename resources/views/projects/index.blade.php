@extends('layouts.app', ['title' => 'Development Projects & New Communities — Ethiopia National Property Platform'])

@section('content')
<div class="bg-[#f5f5f7] min-h-screen">
    <div class="wrap py-10 sm:py-14 space-y-8">
        <div class="ere-panel p-6 sm:p-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div class="max-w-3xl">
                <span class="eyebrow">
                    Off-Plan Developments · M22
                </span>
                <h1 class="text-3xl sm:text-5xl font-semibold tracking-[-0.06em] text-[#1d1d1f] mt-2 mb-3">
                    Masterplanned Developments.
                </h1>
                <p class="text-sm sm:text-base text-[#6e6e73] leading-relaxed">
                    Verified developer projects across Addis Ababa and federal administrative hubs, featuring independent civil engineer construction milestones and direct unit inventory matrices.
                </p>
            </div>
            <div class="shrink-0 flex items-center gap-3">
                <a href="{{ route('projects.create') }}" class="btn">
                    + Create New Project ↗
                </a>
            </div>
        </div>

        @if($projects->isEmpty())
            <div class="ere-panel text-center py-16 px-6 border-dashed">
                <h3 class="text-base font-bold text-[#1d1d1f] mb-1">Featured Development Project</h3>
                <p class="text-xs text-[#6e6e73] mb-5">Explore our flagship Bole luxury residential development.</p>
                <a href="{{ url('/projects/bole-tower-residences') }}" class="btn">
                    View Bole Horizon Residences Matrix ↗
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($projects as $project)
                    <article class="ere-panel overflow-hidden transition-all duration-300 hover:-translate-y-1 hover:shadow-xl flex flex-col justify-between">
                        <div class="p-6">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="px-3 py-1 text-[11px] font-semibold rounded-full bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                    {{ ucfirst(str_replace('_', ' ', $project->project_type)) }}
                                </span>
                                <span class="px-3 py-1 text-[11px] font-bold rounded-full bg-[#dce8e2] text-[#315c50] flex items-center gap-1.5">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#315c50]"></span>
                                    {{ number_format((float) $project->overall_progress_pct, 1) }}% Built
                                </span>
                            </div>

                            <h3 class="text-lg font-bold text-[#1d1d1f] mb-1 tracking-tight">
                                <a href="{{ url('/projects/' . $project->slug) }}" class="hover:text-[#315c50] transition">
                                    {{ $project->title_en }}
                                </a>
                            </h3>
                            @if($project->title_am)
                                <p class="text-xs text-[#315c50] font-['Noto_Sans_Ethiopic'] mb-3 font-medium">
                                    {{ $project->title_am }}
                                </p>
                            @endif

                            <p class="text-xs text-[#6e6e73] line-clamp-2 mb-4 leading-relaxed">
                                {{ $project->description_en }}
                            </p>

                            <div class="text-xs text-[#6e6e73] space-y-2 pt-3 border-t border-[#e7e7ea]">
                                <div class="flex justify-between gap-2">
                                    <span>Location</span>
                                    <span class="font-semibold text-[#1d1d1f] text-right">{{ $project->address_line ?? 'Addis Ababa' }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span>Developer</span>
                                    <span class="font-semibold text-[#1d1d1f] text-right">{{ $project->developer->company->legal_name ?? 'Licensed Developer' }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span>Permit</span>
                                    <span class="font-mono text-[#1d1d1f]">{{ $project->building_permit_number ?? 'Verified' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-[#f5f5f7] border-t border-[#e7e7ea] flex items-center justify-between gap-2">
                            <span class="text-xs text-[#6e6e73]">
                                Delivery <strong class="text-[#1d1d1f]">{{ \Carbon\Carbon::parse($project->expected_completion_date ?? '2027-12-31')->format('M Y') }}</strong>
                            </span>
                            <a href="{{ url('/projects/' . $project->slug) }}" class="text-xs font-bold text-[#315c50] hover:underline inline-flex items-center gap-1">
                                Explore Units ↗
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pt-4">
                {{ $projects->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

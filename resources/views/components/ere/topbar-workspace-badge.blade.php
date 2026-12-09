@props([
    'workspace' => 'personal',
    'workspaceTitle' => 'EthioProperty Workspace',
    'company' => null,
])

<div {{ $attributes->merge(['class' => 'hidden md:flex items-center gap-2.5 pl-4 border-l border-white/15 min-w-0']) }}>
    <span class="inline-flex items-center gap-1.5 text-white/90 font-semibold text-xs truncate">
        <span class="h-1.5 w-1.5 rounded-full bg-[#f15a24] shrink-0"></span>
        {{ $workspaceTitle }}
    </span>
    @if($workspace === 'admin')
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/25 shrink-0">{{ __('Platform Admin') }}</span>
    @elseif($workspace === 'finance')
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/20 text-amber-200 border border-amber-400/25 shrink-0">{{ __('Finance Console') }}</span>
    @elseif($workspace === 'company' || $workspace === 'portfolio')
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/20 text-sky-200 border border-sky-400/25 shrink-0">{{ $company?->legal_name ?? ($workspace === 'portfolio' ? __('Investor Portfolio') : __('Company Org')) }}</span>
    @elseif($workspace === 'agent')
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#f15a24]/20 text-[#ff9c73] border border-[#f15a24]/30 shrink-0">{{ __('Licensed Broker') }}</span>
    @elseif($workspace === 'host')
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/12 text-white border border-white/20 shrink-0">{{ __('Host Stays') }}</span>
    @elseif($workspace === 'seller')
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#f15a24]/20 text-[#ff9c73] border border-[#f15a24]/30 shrink-0">{{ __('Property Seller') }}</span>
    @elseif($workspace === 'tenant')
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/12 text-white/90 border border-white/20 shrink-0">{{ __('Tenant & Leases') }}</span>
    @else
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/12 text-white/90 border border-white/20 shrink-0">{{ __('Personal Account') }}</span>
    @endif
</div>

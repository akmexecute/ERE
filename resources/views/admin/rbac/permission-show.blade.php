<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Back Link & Header -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a
                    href="{{ route('admin.rbac.permissions') }}"
                    class="text-xs font-semibold text-[#6e6e73] hover:text-[#1d1d1f] transition flex items-center gap-1"
                >
                    <span>← Back to Permission Catalog</span>
                </a>
                <span class="text-xs text-[#6e6e73]">Permission Definition #{{ $permission->id }}</span>
            </div>

            <!-- Permission Overview Card -->
            <div class="ere-panel p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]">
                                Module: {{ ucfirst($permission->module) }}
                            </span>
                            @if($is_protected)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-900 border border-rose-200">
                                    🔒 Protected Administrative Permission
                                </span>
                            @endif
                        </div>
                        <h2 class="text-2xl font-mono font-semibold tracking-tight text-[#1d1d1f] mt-1.5 break-all">
                            {{ $permission->slug }}
                        </h2>
                        @if(!empty($permission->description))
                            <p class="text-xs text-[#6e6e73] mt-1">{{ $permission->description }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-6 shrink-0">
                        <div class="text-center">
                            <div class="text-xl font-semibold tracking-tight text-[#1d1d1f]">{{ $granting_roles->count() }}</div>
                            <div class="text-[11px] text-[#6e6e73] uppercase tracking-wider font-semibold">Roles</div>
                        </div>
                        <div class="border-l border-[#e7e7ea] pl-6 text-center">
                            <div class="text-xl font-semibold tracking-tight text-[#1d1d1f]">{{ $direct_users->total() }}</div>
                            <div class="text-[11px] text-[#6e6e73] uppercase tracking-wider font-semibold">Direct Users</div>
                        </div>
                    </div>
                </div>

                @if($is_protected)
                    <div class="p-4 rounded-2xl border border-rose-200 bg-rose-50 text-rose-900 text-xs flex items-start gap-3">
                        <span class="text-base">🛡️</span>
                        <div>
                            <strong class="font-semibold">Protected Capability Limitation:</strong>
                            <p class="mt-0.5 text-[11px] leading-relaxed">
                                This permission controls sensitive platform operations (<code class="font-mono bg-rose-100 px-1 py-0.5 rounded">{{ $permission->slug }}</code>). To prevent privilege escalation, it is reserved for authorized system roles and cannot be granted to staff accounts through standard individual user overrides.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Granting Roles Section -->
            <div class="ere-panel overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e7e7ea]">
                    <h3 class="text-base font-semibold tracking-tight text-[#1d1d1f]">Roles Granting this Permission</h3>
                    <p class="text-xs text-[#6e6e73]">Users with any of these assigned roles automatically inherit this permission</p>
                </div>

                <div class="p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                        @forelse($granting_roles as $r)
                            <div class="border border-[#e7e7ea] rounded-2xl p-3.5 bg-[#f5f5f7] flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <h4 class="font-semibold text-[#1d1d1f] text-xs truncate">{{ $r->name_en }}</h4>
                                    <span class="font-mono text-[10px] text-[#6e6e73]">{{ $r->slug }}</span>
                                </div>
                                @if($r->is_staff_role)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20 shrink-0">Staff</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-white text-[#6e6e73] border border-[#e7e7ea] shrink-0">Customer</span>
                                @endif
                            </div>
                        @empty
                            <div class="col-span-3 py-6 text-center text-[#6e6e73] text-xs">
                                No roles currently grant this permission by default.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Directly Assigned Users Table -->
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e7e7ea]">
                    <h3 class="text-base font-semibold tracking-tight text-[#1d1d1f]">Direct User Grants</h3>
                    <p class="text-xs text-[#6e6e73]">Users who possess an explicit individual user-permission grant for this capability</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-6 font-semibold">User</th>
                                <th class="py-3 px-4 font-semibold">Phone Number</th>
                                <th class="py-3 px-4 font-semibold">Account Status</th>
                                <th class="py-3 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @forelse($direct_users as $usr)
                                <tr class="hover:bg-[#f5f5f7]/60 transition">
                                    <td class="py-3.5 px-6 font-semibold text-[#1d1d1f]">
                                        {{ $usr->name }}
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[11px] text-[#6e6e73]">
                                        {{ $usr->phone }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($usr->status === 'active')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">Active</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-800">{{ $usr->status }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <a
                                            href="{{ route('admin.rbac.staff.show', $usr) }}"
                                            class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition inline-flex items-center whitespace-nowrap"
                                        >
                                            Inspect Access →
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-[#6e6e73]">
                                        No individual direct user grants recorded for this permission.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($direct_users->hasPages())
                    <div class="p-4 border-t border-[#e7e7ea] bg-[#f5f5f7]">
                        {{ $direct_users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

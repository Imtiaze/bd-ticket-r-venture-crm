<x-crm-layout title="bdtickets Call Center CRM">
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <h2 class="text-lg font-bold text-slate-900 mb-2">Welcome, {{ auth()->user()->name }}</h2>
        <p class="text-sm text-slate-600">
            Your role is <span class="font-semibold">{{ auth()->user()->primaryRoleName() }}</span>.
            Phase 1 modules (Auth, RBAC, Admin Setup, Call Entry, Lookup, History &amp; Audit Trail) are active; your role's operational views are scheduled in Phases 2–4.
        </p>
    </div>
</x-crm-layout>

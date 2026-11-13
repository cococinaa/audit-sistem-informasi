<div class="overflow-x-auto">
    <table class="w-full text-xs text-left">
        <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-y border-gray-100">
            <tr>
                <th class="py-2.5 px-4 whitespace-nowrap">Waktu</th>
                <th class="py-2.5 px-4 whitespace-nowrap">Aktor / Peran</th>
                <th class="py-2.5 px-4 whitespace-nowrap">Aksi</th>
                <th class="py-2.5 px-4 whitespace-nowrap">Tipe / Dokumen</th>
                <th class="py-2.5 px-4">Rincian Lengkap</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 text-gray-700">
            @forelse($logs as $log)
            <tr class="hover:bg-gray-50/50 transition">
                <td class="py-3 px-4 font-mono text-[11px] text-gray-500 whitespace-nowrap">
                    {{ $log->created_at->format('d/m/Y') }}<br>
                    <span class="text-gray-400">{{ $log->created_at->format('H:i:s') }}</span>
                </td>
                <td class="py-3 px-4">
                    <div class="font-semibold text-gray-800">{{ $log->actor_name }}</div>
                    <span class="text-[10px] bg-purple-50 text-purple-700 px-1.5 py-0.5 rounded font-bold uppercase tracking-wide">{{ $log->actor_role }}</span>
                </td>
                <td class="py-3 px-4">
                    @php
                        $isError = str_contains($log->action, 'REJECT') || str_contains($log->action, 'FAIL') || str_contains($log->action, 'UNAUTHORIZED');
                        $isWarn  = str_contains($log->action, 'CANCEL') || str_contains($log->action, 'DELETE');
                        $isLogin = str_contains($log->action, 'LOGIN') || str_contains($log->action, 'LOGOUT');
                    @endphp
                    <span class="px-2 py-1 rounded-lg font-mono text-[10px] font-bold
                        {{ $isError ? 'bg-red-50 text-red-700 border border-red-200' :
                           ($isWarn  ? 'bg-amber-50 text-amber-700 border border-amber-200' :
                           ($isLogin ? 'bg-blue-50 text-blue-700 border border-blue-200' :
                                       'bg-emerald-50 text-emerald-700 border border-emerald-200')) }}">
                        {{ $log->action }}
                    </span>
                </td>
                <td class="py-3 px-4">
                    @if($log->document_type)
                    <div class="text-[11px] font-semibold text-gray-600">{{ $log->document_type }}</div>
                    @endif
                    @if($log->document_number)
                    <div class="font-mono text-purple-700 text-[11px] font-bold">{{ $log->document_number }}</div>
                    @else
                    <span class="text-gray-300">—</span>
                    @endif
                </td>
                <td class="py-3 px-4 text-gray-600 text-[11px] leading-relaxed" style="max-width: 320px;">
                    {{ $log->details ?? '—' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="py-10 text-center text-gray-400">
                    <i class="fa-solid fa-inbox text-3xl text-gray-200 mb-2 block"></i>
                    Belum ada riwayat aktivitas.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

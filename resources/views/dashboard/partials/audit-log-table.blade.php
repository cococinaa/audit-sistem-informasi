<div class="overflow-x-auto">
    <table class="w-full text-xs text-left">
        <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-y border-gray-100">
            <tr>
                <th class="py-2.5 px-4">Waktu</th>
                <th class="py-2.5 px-4">Aktor / Peran</th>
                <th class="py-2.5 px-4">Aksi</th>
                <th class="py-2.5 px-4">Dokumen</th>
                <th class="py-2.5 px-4">Rincian</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 text-gray-700">
            @forelse($logs as $log)
            <tr class="hover:bg-gray-50/50 transition">
                <td class="py-2.5 px-4 font-mono text-[11px] text-gray-500 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                <td class="py-2.5 px-4">
                    <span class="font-semibold text-gray-800">{{ $log->actor_name }}</span>
                    <span class="text-[10px] bg-purple-50 text-purple-700 px-1.5 py-0.5 rounded ml-1">{{ $log->actor_role }}</span>
                </td>
                <td class="py-2.5 px-4">
                    <span class="px-2 py-0.5 rounded font-mono text-[10px] font-semibold
                        {{ str_contains($log->action, 'REJECT') || str_contains($log->action, 'FAIL') ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                        {{ $log->action }}
                    </span>
                </td>
                <td class="py-2.5 px-4 font-mono text-gray-600">{{ $log->document_number ?? '—' }}</td>
                <td class="py-2.5 px-4 text-gray-600 max-w-xs truncate">{{ $log->details }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="py-8 text-center text-gray-400">
                    <i class="fa-solid fa-inbox text-2xl text-gray-200 mb-2 block"></i>
                    Belum ada riwayat aktivitas.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

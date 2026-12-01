@extends('layouts.app')

@section('title', 'Jadwal Mingguan')

@section('content')
    <h1 class="text-2xl font-bold mb-1">Jadwal Mingguan Lapangan</h1>
    <p class="text-gray-500 text-sm mb-6">Pilih lapangan untuk melihat ketersediaan slot selama 7 hari.</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
        @foreach ($fields as $field)
            <div class="bg-white rounded-lg border overflow-hidden">
                @if ($field->gambar)
                    <img src="{{ Storage::url($field->gambar) }}" alt="{{ $field->nama }}"
                         class="w-full h-40 object-cover">
                @else
                    <div class="w-full h-40 bg-gray-200 flex items-center justify-center text-gray-400">Tanpa gambar</div>
                @endif
                <div class="p-4">
                    <div class="font-semibold">{{ $field->nama }}</div>
                    <div class="text-sm text-gray-500">{{ $field->jenis?->nama }}</div>
                    <div class="text-xs text-gray-400 mt-1">{{ $field->jam_buka }} - {{ $field->jam_tutup }}</div>
                    <a href="{{ route('jadwal', ['lapangan_id' => $field->id]) }}"
                       class="mt-3 inline-block text-sm text-blue-600 hover:underline">Lihat jadwal &rarr;</a>
                </div>
            </div>
        @endforeach
    </div>

    @if ($selected)
        <div class="bg-white rounded-lg border p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold">{{ $selected->nama }}</h2>
                <div class="flex items-center gap-2">
                    <a href="{{ route('jadwal', ['lapangan_id' => $selected->id, 'tanggal' => $mulai->copy()->subDays(7)->toDateString()]) }}"
                       class="px-3 py-1 border rounded text-sm hover:bg-gray-50">&larr; Minggu lalu</a>
                    <span class="text-sm text-gray-500">{{ $mulai->translatedFormat('d M') }} - {{ $sampai->translatedFormat('d M Y') }}</span>
                    <a href="{{ route('jadwal', ['lapangan_id' => $selected->id, 'tanggal' => $mulai->copy()->addDays(7)->toDateString()]) }}"
                       class="px-3 py-1 border rounded text-sm hover:bg-gray-50">Minggu depan &rarr;</a>
                </div>
            </div>

            @if (empty($days) || empty($days[0]['slots']))
                <p class="text-gray-500 text-sm">Tidak ada slot tersedia pada rentang ini.</p>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr>
                            <th class="border p-2 bg-gray-50 text-left">Jam</th>
                            @foreach ($days as $day)
                                <th class="border p-2 bg-gray-50">{{ $day['hari'] }}<br>{{ \Carbon\Carbon::parse($day['tanggal'])->translatedFormat('d M') }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($days[0]['slots'] as $index => $slot)
                            <tr>
                                <td class="border p-2 whitespace-nowrap">{{ $slot['jam_mulai'] }} - {{ $slot['jam_selesai'] }}</td>
                                @foreach ($days as $day)
                                    @php $cell = $day['slots'][$index] ?? null; @endphp
                                    <td class="border p-2 text-center {{ $cell && $cell['status'] === 'terisi' ? 'bg-red-100 text-red-700' : 'bg-green-50 text-green-700' }}">
                                        {{ $cell ? ($cell['status'] === 'terisi' ? 'Terisi' : 'Kosong') : '-' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    @endif
@endsection

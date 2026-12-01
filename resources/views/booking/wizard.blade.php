@extends('layouts.app')

@section('title', 'Pemesanan Lapangan')

@section('content')
    <div class="max-w-3xl mx-auto" x-data="bookingWizard()" x-init="init()">
        <h1 class="text-2xl font-bold mb-1">Pemesanan Lapangan</h1>
        <p class="text-gray-500 text-sm mb-6">Pilih jadwal, bayar tunai di tempat, tunggu persetujuan petugas, lalu terima tiket.</p>

        <!-- Stepper -->
        <ol class="flex items-center gap-2 text-xs mb-6">
            @foreach (['Pilih Slot', 'Pembayaran', 'Persetujuan', 'Tiket'] as $i => $label)
                <li class="flex items-center gap-2">
                    <span :class="step >= {{ $i }} ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-500'"
                          class="w-6 h-6 rounded-full flex items-center justify-center font-semibold">{{ $i + 1 }}</span>
                    <span :class="step >= {{ $i }} ? 'text-gray-900 font-medium' : 'text-gray-400'">{{ $label }}</span>
                </li>
                @if (!$loop->last)
                    <li class="flex-1 h-px bg-gray-200"></li>
                @endif
            @endforeach
        </ol>

        <!-- Login -->
        <div x-show="!token" class="bg-white rounded-lg border p-6 mb-6">
            <h2 class="font-semibold mb-1">Masuk untuk memesan</h2>
            <p class="text-sm text-gray-500 mb-4">Gunakan akun penyewa (mis. <code>penyewa1</code> / <code>password123</code>).</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <label class="block">
                    <span class="text-sm text-gray-500">Username / Email</span>
                    <input type="text" x-model="login" class="mt-1 w-full border rounded px-3 py-2 text-sm">
                </label>
                <label class="block">
                    <span class="text-sm text-gray-500">Password</span>
                    <input type="password" x-model="password" @keydown.enter="doLogin()" class="mt-1 w-full border rounded px-3 py-2 text-sm">
                </label>
                <button @click="doLogin()" :disabled="loading" class="px-4 py-2 bg-green-700 text-white rounded text-sm disabled:opacity-40">Masuk</button>
            </div>
        </div>

        <!-- Step 1: Pilih slot -->
        <div x-show="step === 0" class="bg-white rounded-lg border p-6">
            <h2 class="font-semibold mb-4">1. Pilih Lapangan & Slot</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                <label class="block">
                    <span class="text-sm text-gray-500">Lapangan</span>
                    <select x-model="lapanganId" @change="loadSlots()" class="mt-1 w-full border rounded px-3 py-2 text-sm">
                        <option value="">-- pilih --</option>
                        <template x-for="f in fields" :key="f.id">
                            <option :value="f.id" x-text="f.nama"></option>
                        </template>
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm text-gray-500">Tanggal</span>
                    <input type="date" x-model="tanggal" @change="loadSlots()" class="mt-1 w-full border rounded px-3 py-2 text-sm">
                </label>
            </div>

            <div x-show="slots.length" class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                <template x-for="(s, idx) in slots" :key="idx">
                    <button @click="toggleSlot(idx)" :disabled="s.status === 'terisi'"
                            :class="selected.includes(idx) ? 'border-green-600 bg-green-50' : (s.status === 'terisi' ? 'border-gray-200 bg-gray-100 text-gray-400' : 'border-gray-300 hover:border-green-500')"
                            class="border rounded px-3 py-2 text-left text-sm">
                        <div x-text="s.jam_mulai + ' - ' + s.jam_selesai"></div>
                        <div class="text-xs" x-text="s.status === 'terisi' ? 'Terisi' : 'Rp ' + format(s.harga_per_jam) + '/jam'"></div>
                    </button>
                </template>
            </div>
            <p x-show="lapanganId && !slots.length" class="text-sm text-gray-500">Tidak ada slot pada tanggal ini.</p>

            <div class="mt-6 flex justify-end">
                <button @click="next()" :disabled="!selected.length" class="px-4 py-2 bg-green-700 text-white rounded text-sm disabled:opacity-40">Lanjut ke Pembayaran</button>
            </div>
        </div>

        <!-- Step 2: Rincian pembayaran -->
        <div x-show="step === 1" class="bg-white rounded-lg border p-6">
            <h2 class="font-semibold mb-4">2. Rincian Pembayaran</h2>
            <div class="border rounded p-4 mb-4">
                <div class="text-xs uppercase tracking-wide text-gray-400 mb-3">Rincian Pembayaran</div>
                <template x-for="(s, idx) in selectedSlots" :key="idx">
                    <div class="flex justify-between text-sm py-1">
                        <span x-text="'Sewa slot (' + s.jam_mulai + ' - ' + s.jam_selesai + ')'"></span>
                        <span class="font-medium" x-text="'Rp ' + format(s.harga_per_jam) + '/jam'"></span>
                    </div>
                </template>
                <div class="border-t mt-3 pt-3 flex justify-between items-center">
                    <span class="text-sm text-gray-500">Estimasi total (dihitung server)</span>
                    <span class="text-2xl font-bold text-green-800" x-text="'Rp ' + format(serverTotal)"></span>
                </div>
                <p class="text-xs text-gray-400 mt-1">Pembayaran tunai (cash) dibayar di tempat kepada petugas.</p>
            </div>

            <div class="mb-4">
                <div class="text-sm font-medium mb-2">Metode Pembayaran</div>
                <label class="flex items-center gap-2 border border-green-600 bg-green-50 rounded px-3 py-2 text-sm">
                    <input type="radio" checked disabled class="accent-green-700">
                    <span>Tunai / Cash</span>
                </label>
                <p class="text-xs text-gray-400 mt-1">Hanya pembayaran tunai yang tersedia. QRIS tidak tersedia.</p>
            </div>

            <div class="flex justify-between">
                <button @click="step = 0" class="px-4 py-2 border rounded text-sm">Kembali</button>
                <button @click="submitBooking()" :disabled="loading" class="px-4 py-2 bg-green-700 text-white rounded text-sm disabled:opacity-40">
                    <span x-text="loading ? 'Memproses...' : 'Buat Booking & Bayar Tunai'"></span>
                </button>
            </div>
        </div>

        <!-- Step 3: Menunggu persetujuan -->
        <div x-show="step === 2" class="bg-white rounded-lg border p-6 text-center">
            <h2 class="font-semibold mb-2">3. Menunggu Persetujuan Petugas</h2>
            <p class="text-sm text-gray-500 mb-4">Booking Anda sudah dibuat. Tunjukkan bukti ini ke petugas dan lakukan pembayaran tunai. Setelah petugas menyetujui, tiket akan terbit.</p>
            <div class="inline-block text-left bg-gray-50 rounded p-4 text-sm mb-4">
                <div>Kode Booking: <span class="font-semibold" x-text="booking?.kode_booking"></span></div>
                <div>Lapangan: <span class="font-semibold" x-text="booking?.lapangan?.nama"></span></div>
                <div>Jadwal: <span class="font-semibold" x-text="booking?.tanggal + ' ' + booking?.jam_mulai + ' - ' + booking?.jam_selesai"></span></div>
                <div>Total: <span class="font-semibold" x-text="'Rp ' + format(booking?.total_biaya)"></span></div>
                <div>Status: <span class="font-semibold" x-text="statusLabel(booking?.status)"></span></div>
            </div>
            <div class="flex justify-center gap-2">
                <button @click="refresh()" :disabled="loading" class="px-4 py-2 bg-green-700 text-white rounded text-sm disabled:opacity-40">Cek Status Persetujuan</button>
                <a :href="booking ? '/booking/' + booking.id + '/bukti' : '#'" class="px-4 py-2 border rounded text-sm">Lihat Bukti</a>
            </div>
        </div>

        <!-- Step 4: Tiket -->
        <div x-show="step === 3" class="bg-white rounded-lg border p-6 text-center">
            <div class="text-green-600 text-4xl mb-2">&#10003;</div>
            <h2 class="font-semibold mb-2">Pembayaran Disetujui</h2>
            <p class="text-sm text-gray-500 mb-4">Tiket booking Anda sudah diterbitkan. Simpan kode tiket berikut.</p>
            <div class="inline-block bg-green-50 border border-green-200 rounded p-4 mb-4">
                <div class="text-xs text-gray-500 mb-1">Kode Tiket</div>
                <div class="text-2xl font-bold text-green-800 tracking-wider" x-text="booking?.kode_tiket"></div>
            </div>
            <div class="flex justify-center gap-2">
                <a :href="booking ? '/booking/' + booking.id + '/bukti' : '#'" class="px-4 py-2 bg-green-700 text-white rounded text-sm">Lihat / Cetak Bukti</a>
                <a href="/" class="px-4 py-2 border rounded text-sm">Kembali ke Jadwal</a>
            </div>
        </div>

        <p x-show="error" class="mt-4 text-sm text-red-600" x-text="error"></p>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script>
        function bookingWizard() {
            return {
                step: 0,
                loading: false,
                error: '',
                fields: [],
                lapanganId: '',
                tanggal: new Date().toISOString().slice(0, 10),
                slots: [],
                selected: [],
                booking: null,
                token: null,
                login: '',
                password: '',
                serverTotal: 0,

                async init() {
                    this.token = localStorage.getItem('sportify_token');
                    if (this.token) {
                        await this.loadFields();
                        if (this.lapanganId) await this.loadSlots();
                    }
                },

                async hitungHarga() {
                    if (!this.lapanganId || !this.selected.length) {
                        this.serverTotal = 0;
                        return;
                    }
                    const first = this.selectedSlots[0];
                    try {
                        const json = await this.api('/lapangan/' + this.lapanganId + '/price', {
                            method: 'POST',
                            body: JSON.stringify({
                                tanggal: this.tanggal,
                                jam_mulai: first.jam_mulai,
                                durasi_jam: this.selected.length,
                            }),
                        });
                        this.serverTotal = json.data.total;
                    } catch (e) {
                        this.serverTotal = this.total;
                    }
                },

                async doLogin() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const json = await this.api('/auth/login', {
                            method: 'POST',
                            body: JSON.stringify({ username: this.login, password: this.password }),
                        });
                        this.token = json.data.token;
                        localStorage.setItem('sportify_token', this.token);
                        await this.loadFields();
                        if (this.lapanganId) await this.loadSlots();
                    } catch (e) {
                        this.error = e.message;
                    } finally {
                        this.loading = false;
                    }
                },

                async api(path, options = {}) {
                    const res = await fetch('/api/v1' + path, {
                        ...options,
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            ...(this.token ? { 'Authorization': 'Bearer ' + this.token } : {}),
                            ...(options.headers || {}),
                        },
                    });
                    const json = await res.json();
                    if (!res.ok) throw new Error(json.message || 'Terjadi kesalahan');
                    return json;
                },

                async loadFields() {
                    try {
                        const json = await this.api('/lapangan?per_page=50');
                        this.fields = json.data;
                        if (this.fields.length && !this.lapanganId) this.lapanganId = this.fields[0].id;
                    } catch (e) {
                        this.error = e.message;
                    }
                },

                async loadSlots() {
                    this.selected = [];
                    if (!this.lapanganId) { this.slots = []; return; }
                    const json = await this.api('/lapangan/' + this.lapanganId + '/availability?tanggal=' + this.tanggal);
                    this.slots = json.data;
                },

                toggleSlot(idx) {
                    const s = this.slots[idx];
                    if (s.status === 'terisi') return;
                    this.selected = this.selected.includes(idx)
                        ? this.selected.filter(i => i !== idx)
                        : [...this.selected, idx].sort((a, b) => a - b);
                },

                get selectedSlots() {
                    return this.selected.map(i => this.slots[i]).filter(Boolean);
                },

                get total() {
                    return this.selectedSlots.reduce((sum, s) => sum + (parseFloat(s.harga_per_jam) || 0), 0);
                },

                format(n) {
                    return Number(n || 0).toLocaleString('id-ID');
                },

                statusLabel(status) {
                    return { menunggu_persetujuan: 'Menunggu persetujuan petugas', dibayar: 'Disetujui', dibatalkan: 'Dibatalkan', selesai: 'Selesai' }[status] || status;
                },

                async next() {
                    if (!this.selected.length) return;
                    await this.hitungHarga();
                    this.step = 1;
                },

                async submitBooking() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const first = this.selectedSlots[0];
                        const last = this.selectedSlots[this.selectedSlots.length - 1];
                        const durasi = this.selected.length;
                        const json = await this.api('/bookings', {
                            method: 'POST',
                            body: JSON.stringify({
                                lapangan_id: this.lapanganId,
                                tanggal: this.tanggal,
                                jam_mulai: first.jam_mulai,
                                durasi_jam: durasi,
                            }),
                        });
                        this.booking = json.data;
                        this.step = 2;
                    } catch (e) {
                        this.error = e.message + (e.message.includes('Unauthenticated') ? ' — silakan login terlebih dahulu.' : '');
                    } finally {
                        this.loading = false;
                    }
                },

                async refresh() {
                    if (!this.booking) return;
                    this.loading = true;
                    this.error = '';
                    try {
                        const json = await this.api('/bookings/' + this.booking.id);
                        this.booking = json.data;
                        if (this.booking.punya_tiket) this.step = 3;
                        else this.error = 'Belum disetujui petugas. Coba lagi setelah pembayaran tunai diterima.';
                    } catch (e) {
                        this.error = e.message;
                    } finally {
                        this.loading = false;
                    }
                },
            };
        }
    </script>
@endpush

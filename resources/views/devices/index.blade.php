<x-app-layout>
    <x-slot name="title">{{ __('ui.my_devices') }} — Manajemen Perangkat IoT & Kolam</x-slot>
    <div class="py-8">
        <div class="max-w-[1280px] mx-auto px-4 sm:px-6">

            {{-- Flash Messages --}}
            @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-[#EAF8E8] border border-[#BBEABE] text-[#088E00] flex items-center justify-between shadow-sm animate-in fade-in duration-200">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-lg"></i>
                    <span class="text-sm font-semibold">{{ session('success') }}</span>
                </div>
                @if(session('device_code'))
                <span class="text-xs bg-white px-2.5 py-1 rounded-md border border-[#BBEABE] font-mono text-gray-700">
                    {{ session('device_code') }}
                </span>
                @endif
            </div>
            @endif

            {{-- Judul halaman --}}
            <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
                <div class="flex items-center gap-4">
                    <span class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-[#0AB600] text-white shadow-sm">
                        <i class="fa-solid fa-microchip text-xl"></i>
                    </span>
                    <div>
                        <h1 class="text-2xl font-bold text-[#111827] leading-tight">
                            {{ __('ui.my_devices') }}
                        </h1>
                        <p class="text-sm text-[#4B5563]">
                            {{ __('ui.devices_subtitle') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[rgba(10,182,0,0.08)] text-[#0AB600] text-sm font-semibold border border-[rgba(10,182,0,0.18)]">
                        <i class="fa-solid fa-circle-nodes"></i>
                        {{ trans_choice('ui.device_count', $devices->count(), ['count' => $devices->count()]) }}
                    </span>

                    <button type="button"
                        data-modal-target="modal-create-device"
                        class="inline-flex items-center gap-2 bg-[#0AB600] hover:bg-[#089A00] text-white text-sm font-semibold py-2.5 px-4 rounded-lg shadow-sm transition">
                        <i class="fa-solid fa-plus"></i>
                        {{ __('ui.add_new_device') }}
                    </button>
                </div>
            </div>

            {{-- Kartu daftar device --}}
            <div class="bg-white rounded-2xl border border-[#E5E7EB] overflow-hidden shadow-sm">
                <div class="px-6 py-4 border-b border-[#E5E7EB]">
                    <h2 class="text-base font-semibold text-[#111827]">{{ __('ui.device_list') }}</h2>
                </div>

                @if($devices->isEmpty())
                <div class="px-6 py-16 text-center">
                    <span class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#F8F9FA] border border-[#E5E7EB] text-[#9CA3AF] mb-4">
                        <i class="fa-solid fa-satellite-dish text-2xl"></i>
                    </span>
                    <p class="text-[#111827] font-medium">{{ __('ui.no_devices_title') }}</p>
                    <p class="text-sm text-[#6B7280] mb-5">{{ __('ui.no_devices_desc') }}</p>
                </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wider text-[#6B7280] bg-[#FAFBFC] border-b border-[#E5E7EB]">
                                <th class="px-6 py-3 font-semibold">{{ __('ui.name') }}</th>
                                <th class="px-6 py-3 font-semibold">{{ __('ui.device_code') }}</th>
                                <th class="px-6 py-3 font-semibold">{{ __('ui.location') }}</th>
                                <th class="px-6 py-3 font-semibold">Status Kalibrasi</th>
                                <th class="px-6 py-3 font-semibold text-right">{{ __('ui.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E7EB]">
                            @foreach($devices as $device)
                            @php
                                $calStatus = App\Services\SensorCalibrationService::evaluateStatus($device->activeCalibration);
                            @endphp
                            <tr class="hover:bg-[#F9FAFB] transition">
                                <td class="px-6 py-4 font-semibold text-[#111827]">{{ $device->name }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-[#F1F3F5] text-[#4B5563] font-mono text-xs border border-[#E5E7EB]">
                                        {{ $device->device_code }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-[#4B5563]">
                                    {{ $device->location ?: '—' }}
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('devices.show', $device) }}#sensor-calibration" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $calStatus['badge_class'] }} hover:opacity-85 transition">
                                        <i class="fa-solid {{ $calStatus['icon'] }}"></i>
                                        <span>{{ $calStatus['label'] }}</span>
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('devices.show', $device) }}#sensor-calibration"
                                            class="inline-flex items-center gap-1.5 text-violet-600 hover:text-violet-700 font-semibold">
                                            <i class="fa-solid fa-sliders"></i> Kalibrasi
                                        </a>
                                        <a href="{{ route('devices.show', $device) }}"
                                            class="inline-flex items-center gap-1.5 text-[#0AB600] hover:text-[#089A00] font-semibold">
                                            <i class="fa-solid fa-eye"></i> {{ __('ui.view') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Tambah Device --}}
    <div id="modal-create-device" tabindex="-1" aria-modal="true" role="dialog" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-sm p-3 sm:p-6 flex items-center justify-center min-h-screen">
        <div class="relative w-full max-w-lg bg-white rounded-2xl border border-[#E5E7EB] shadow-2xl my-auto flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-3rem)] max-h-[calc(100dvh-2rem)] sm:max-h-[calc(100dvh-3rem)] overflow-hidden">
            <form action="{{ route('devices.store') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf

                {{-- Modal Header --}}
                <div class="flex items-center justify-between px-6 py-4 border-b border-[#E5E7EB] bg-white shrink-0">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-[#EAF8E8] text-[#0AB600]">
                            <i class="fa-solid fa-microchip text-sm"></i>
                        </span>
                        <h3 class="text-base font-bold text-[#111827]">{{ __('ui.add_new_device') }}</h3>
                    </div>
                    <button type="button" data-modal-hide="modal-create-device" class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition text-lg leading-none" aria-label="Close modal">&times;</button>
                </div>

                {{-- Modal Body (Scrollable) --}}
                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    <div>
                        <label for="input-device-name" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-1.5">
                            {{ __('ui.device_name') }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                            id="input-device-name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="e.g. Buoy A1"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#E5E7EB] bg-[#FAFBFC] focus:bg-white focus:border-[#0AB600] focus:ring-2 focus:ring-[#0AB600]/20 text-sm outline-none transition"
                            required>
                        <x-input-error :messages="$errors->get('name')" class="text-xs text-red-500 mt-1" />
                    </div>

                    <div>
                        <label for="input-device-location" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-1.5">
                            {{ __('ui.location') }}
                        </label>
                        <input type="text"
                            id="input-device-location"
                            name="location"
                            value="{{ old('location') }}"
                            placeholder="e.g. Pond Zone 1"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#E5E7EB] bg-[#FAFBFC] focus:bg-white focus:border-[#0AB600] focus:ring-2 focus:ring-[#0AB600]/20 text-sm outline-none transition">
                        <x-input-error :messages="$errors->get('location')" class="text-xs text-red-500 mt-1" />
                    </div>

                    <div>
                        <label for="input-device-description" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-1.5">
                            {{ __('ui.description') }}
                        </label>
                        <textarea id="input-device-description"
                            name="description"
                            rows="3"
                            placeholder="Catatan opsional mengenai perangkat ini..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#E5E7EB] bg-[#FAFBFC] focus:bg-white focus:border-[#0AB600] focus:ring-2 focus:ring-[#0AB600]/20 text-sm outline-none transition resize-none">{{ old('description') }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="text-xs text-red-500 mt-1" />
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-[#E5E7EB] bg-[#F9FAFB] shrink-0">
                    <button type="button" data-modal-hide="modal-create-device" class="px-4 py-2.5 rounded-xl border border-[#E5E7EB] bg-white text-[#4B5563] font-semibold text-sm hover:bg-gray-100 transition">
                        {{ __('ui.cancel') }}
                    </button>
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0AB600] hover:bg-[#089A00] text-white font-semibold text-sm shadow-sm transition">
                        <i class="fa-solid fa-plus text-xs"></i>
                        {{ __('ui.save_device') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const openDeviceModal = () => {
            const el = document.getElementById('modal-create-device');
            if (el) {
                el.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                setTimeout(() => document.getElementById('input-device-name')?.focus(), 50);
            }
        };

        const closeDeviceModal = () => {
            const el = document.getElementById('modal-create-device');
            if (el) {
                el.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        };

        document.querySelectorAll('[data-modal-target="modal-create-device"]').forEach(btn => {
            btn.addEventListener('click', openDeviceModal);
        });

        document.querySelectorAll('[data-modal-hide="modal-create-device"]').forEach(btn => {
            btn.addEventListener('click', closeDeviceModal);
        });

        const modalCreateDevice = document.getElementById('modal-create-device');
        if (modalCreateDevice) {
            modalCreateDevice.addEventListener('click', (e) => {
                if (e.target === modalCreateDevice) {
                    closeDeviceModal();
                }
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDeviceModal();
            }
        });

        // Auto open if open_create parameter or validation errors exist
        @if(request()->has('open_create') || $errors->any())
        openDeviceModal();
        @endif
    </script>
</x-app-layout>
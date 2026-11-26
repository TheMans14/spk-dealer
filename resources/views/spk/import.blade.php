<x-app-layout>
    <x-slot name="header"><h1>Impor data transaksi</h1></x-slot>
    <section class="spk-card mx-auto my-8 max-w-3xl p-6">
        <p class="mb-5">Unggah file Excel (.xlsx) dengan data transaksi di Sheet1. Peringkat akan dihitung menggunakan bobot tersimpan.</p>
        <form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <x-input-label for="workbook" value="File transaksi (maksimum 10 MB)" />
            <input id="workbook" type="file" name="workbook" accept=".xlsx" required class="block w-full">
            <x-input-error :messages="$errors->get('workbook')" />
            <button class="spk-button">Impor dan hitung</button>
        </form>
    </section>
</x-app-layout>

@extends('layouts.app')
@section('title', 'Edit Ticket')

@section('content')
<div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
    <a href="{{ route('tickets.show', $ticket) }}" class="hover:text-brand-600">{{ $ticket->ticket_number }}</a>
    <i class="fas fa-chevron-right text-[10px] text-gray-300"></i>
    <span class="text-brand-600 font-medium">Edit</span>
</div>

<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Edit Ticket {{ $ticket->ticket_number }}</h1>
        <p class="text-sm text-gray-500 mt-1">Update ticket details for Requester: <strong class="text-gray-800">{{ $ticket->requester->name ?? 'Unknown' }}</strong></p>
    </div>
    @php
        $editComp = $ticket->company->name ?? ($ticket->requester->company->name ?? 'PT Amarin Ship Management');
        $editLower = strtolower($editComp);
        $editColor = 'bg-blue-50 text-blue-700 border-blue-200';
        if ($ticket->vendor || str_contains($editLower, 'vendor')) {
            $editColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } elseif (str_contains($editLower, 'caraka')) {
            $editColor = 'bg-red-50 text-red-700 border-red-200';
        } elseif (str_contains($editLower, 'crewing')) {
            $editColor = 'bg-amber-50 text-amber-700 border-amber-200';
        }
    @endphp
    <span class="px-3 py-1 rounded-lg text-xs font-bold border {{ $editColor }}">
        Company: {{ $editComp }}
    </span>
</div>

<div class="max-w-3xl">
    <form action="{{ route('tickets.update', $ticket) }}" method="POST">
        @csrf @method('PUT')
        <div class="bg-white rounded-xl border border-gray-100 p-6 space-y-5">
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Subject *</label>
                <input type="text" name="title" value="{{ old('title', $ticket->title) }}" required class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
            </div>

            <!-- Di dalam form edit.blade.php, tambahkan field Vendor di bawah Category & Priority -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Category</label>
                    <select name="category_id" class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm bg-white">
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $ticket->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Priority</label>
                    <select name="priority_id" class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm bg-white">
                        @foreach($priorities as $pri)
                        <option value="{{ $pri->id }}" {{ $ticket->priority_id == $pri->id ? 'selected' : '' }}>{{ $pri->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- TAMBAHAN: PILIH VENDOR DI HALAMAN EDIT -->
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Delegated Vendor (Third-Party)</label>
                <select name="vendor_id" class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm bg-white">
                    <option value="">-- Tanpa Vendor Eksternal (Internal IT) --</option>
                    @foreach($vendors as $v)
                        <option value="{{ $v->id }}" {{ $ticket->vendor_id == $v->id ? 'selected' : '' }}>
                            {{ $v->name }} {{ $v->code ? '('.$v->code.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Location</label>
                    <input type="text" name="location" value="{{ old('location', $ticket->location) }}" class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Impact</label>
                    <select name="impact" class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm bg-white">
                        @foreach(['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'] as $val => $label)
                        <option value="{{ $val }}" {{ $ticket->impact == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Description *</label>
                <textarea name="description" rows="6" required class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm">{{ old('description', $ticket->description) }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 mt-6">
            <a href="{{ route('tickets.show', $ticket) }}" class="px-5 py-2.5 border border-gray-200 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-50">Cancel</a>
            <button type="submit" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-lg text-sm font-semibold transition">
                <i class="fas fa-save mr-1"></i> Save Changes
            </button>
        </div>
    </form>
</div>
@endsection

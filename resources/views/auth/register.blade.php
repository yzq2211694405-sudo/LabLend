@extends('layouts.guest')

@section('title', 'Register — LabLend')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Create member account</h1>
        <p class="mt-1 text-sm text-slate-500">Register with your matric or staff number.</p>
    </div>

    <form method="POST" action="{{ url('/register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="100" required
                autocomplete="name"
                class="w-full rounded-lg border @error('name') border-rose-400 @else border-slate-300 @enderror bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            @error('name')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="matric_staff_no" class="block text-sm font-medium text-slate-700 mb-1">Matric / Staff no.</label>
            <input type="text" id="matric_staff_no" name="matric_staff_no" value="{{ old('matric_staff_no') }}"
                maxlength="20" required placeholder="e.g. 231991"
                class="w-full rounded-lg border @error('matric_staff_no') border-rose-400 @else border-slate-300 @enderror bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            @error('matric_staff_no')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" required
                autocomplete="email"
                class="w-full rounded-lg border @error('email') border-rose-400 @else border-slate-300 @enderror bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            @error('email')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input type="password" id="password" name="password" required autocomplete="new-password"
                class="w-full rounded-lg border @error('password') border-rose-400 @else border-slate-300 @enderror bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            @error('password')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirm
                password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required
                autocomplete="new-password"
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
        </div>

        <button type="submit"
            class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 transition-colors cursor-pointer">
            Create Account
        </button>
    </form>

    <p class="mt-5 text-center text-xs text-slate-500">
        Already have an account?
        <a href="{{ url('/login') }}" class="font-medium text-indigo-600 hover:text-indigo-700">Sign in</a>
    </p>
@endsection

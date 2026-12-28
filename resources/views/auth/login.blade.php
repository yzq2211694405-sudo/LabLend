@extends('layouts.guest')

@section('title', 'Sign In — LabLend')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Sign in to LabLend</h1>
        <p class="mt-1 text-sm text-slate-500">Use your FSKTM account to book labs and borrow equipment.</p>
    </div>

    <form method="POST" action="{{ url('/login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                autocomplete="email" placeholder="student@lablend.test"
                class="w-full rounded-lg border @error('email') border-rose-400 @else border-slate-300 @enderror bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            @error('email')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password"
                class="w-full rounded-lg border @error('password') border-rose-400 @else border-slate-300 @enderror bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            @error('password')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <span>Remember me</span>
        </label>

        <button type="submit"
            class="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-800 transition-colors cursor-pointer">
            Sign In
        </button>
    </form>

    <p class="mt-5 text-center text-xs text-slate-500">
        New member?
        <a href="{{ url('/register') }}" class="font-medium text-indigo-600 hover:text-indigo-700">Create an account</a>
    </p>
@endsection

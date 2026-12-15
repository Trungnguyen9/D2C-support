<x-layouts.app title="Register Business Workspace">
    <div class="min-h-screen flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-lg bg-white border border-zinc-200 rounded-lg p-8">
            <h1 class="text-xl font-semibold text-zinc-900">Register your D2C business</h1>
            <p class="mt-1 text-sm text-zinc-500">Launch an isolated storefront, Knowledge Base, and AI support workspace.</p>
            <x-ui.flash-alerts />
            <form method="POST" action="{{ route('register.business') }}" class="mt-6 space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="business_name" class="block text-sm font-medium text-zinc-700">Business name</label>
                        <input id="business_name" name="business_name" type="text" value="{{ old('business_name') }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="slug" class="block text-sm font-medium text-zinc-700">Store URL slug</label>
                        <input id="slug" name="slug" type="text" value="{{ old('slug') }}" placeholder="lumiere-skincare" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label for="owner_name" class="block text-sm font-medium text-zinc-700">Admin full name</label>
                    <input id="owner_name" name="owner_name" type="text" value="{{ old('owner_name') }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-zinc-700">Admin email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-zinc-700">Password</label>
                        <input id="password" name="password" type="password" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-zinc-700">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="w-full rounded-md bg-[#0F4C5C] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3B47]">Create Workspace</button>
            </form>
        </div>
    </div>
</x-layouts.app>


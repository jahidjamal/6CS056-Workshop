<x-layouts.app title="Login">
    <div class="flex w-full flex-1 items-center justify-center">
        <div class="mx-auto w-full max-w-md rounded-lg border border-gray-200 bg-white p-6 shadow-sm md:p-8">
            <h1 class="mb-6 text-2xl font-bold text-gray-900">Login</h1>

            <form method="POST" action="{{ route('login.attempt') }}" class="flex flex-col gap-5">
                @csrf
                <x-form-input name="email" label="Email" type="email" required />
                <x-form-input name="password" label="Password" type="password" required />
                <x-primary-button class="sm:w-full">Login</x-primary-button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-600">
                Don't have an account?
                <a href="{{ route('register') }}" class="font-medium text-blue-600 hover:text-blue-700 hover:underline">Register</a>
            </p>
        </div>
    </div>
</x-layouts.app>

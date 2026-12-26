<x-layouts.app title="Create Student">
    <div class="mx-auto w-full rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6 md:max-w-2xl md:p-8">
        <h1 class="mb-6 text-2xl font-bold text-gray-900">Create Student</h1>

        @include('students.form', ['student' => $student, 'method' => 'POST', 'action' => route('students.store')])
    </div>
</x-layouts.app>

<x-layouts.app title="Edit Course">
    <div class="mx-auto w-full rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6 md:max-w-2xl md:p-8">
        <h1 class="mb-6 text-2xl font-bold text-gray-900">Edit Course</h1>

        @include('courses.form', ['course' => $course, 'method' => 'PUT', 'action' => route('courses.update', $course)])
    </div>
</x-layouts.app>

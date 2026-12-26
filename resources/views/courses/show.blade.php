<x-layouts.app title="Course Details">
    <div class="mx-auto flex w-full flex-col gap-6 md:max-w-3xl">
        <div>
            <p class="text-sm text-gray-500">Course Details</p>
            <h1 class="text-2xl font-bold break-words text-gray-900 md:text-3xl">{{ $course->name }}</h1>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <dl class="grid grid-cols-1 gap-5 md:grid-cols-2 md:gap-6">
                <x-detail-field label="Description" class="md:col-span-2">{{ $course->description ?: 'No description provided.' }}</x-detail-field>
                <x-detail-field label="Duration">{{ $course->duration }} weeks</x-detail-field>
                <x-detail-field label="Fee">{{ number_format((float) $course->fee, 2) }}</x-detail-field>
                <x-detail-field label="Difficulty">{{ $course->difficulty }}</x-detail-field>
                <x-detail-field label="Status">{{ $course->is_active ? 'Active' : 'Inactive' }}</x-detail-field>
            </dl>

            <div class="mt-6 flex flex-col gap-3 border-t border-gray-200 pt-6 sm:flex-row">
                <x-primary-button href="{{ route('courses.edit', $course) }}">Edit</x-primary-button>
                <x-secondary-link href="{{ route('courses.index') }}">Back to Courses</x-secondary-link>
            </div>
        </div>
    </div>
</x-layouts.app>

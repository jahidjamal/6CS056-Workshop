<x-layouts.app title="Student Details">
    <div class="mx-auto flex w-full flex-col gap-6 md:max-w-3xl">
        <div>
            <p class="text-sm text-gray-500">Student Details</p>
            <h1 class="text-2xl font-bold break-words text-gray-900 md:text-3xl">{{ $student->name }}</h1>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <dl class="grid grid-cols-1 gap-5 md:grid-cols-2 md:gap-6">
                <x-detail-field label="Email">{{ $student->email }}</x-detail-field>
                <x-detail-field label="Phone">{{ $student->phone }}</x-detail-field>
                <x-detail-field label="Address">{{ $student->address ?: 'Not provided' }}</x-detail-field>
                <x-detail-field label="Date of birth">{{ optional($student->date_of_birth)->format('F j, Y') ?: 'Not provided' }}</x-detail-field>
            </dl>

            <div class="mt-6 flex flex-col gap-3 border-t border-gray-200 pt-6 sm:flex-row">
                <x-primary-button href="{{ route('students.edit', $student) }}">Edit</x-primary-button>
                <x-secondary-link href="{{ route('students.index') }}">Back to Students</x-secondary-link>
            </div>
        </div>
    </div>
</x-layouts.app>

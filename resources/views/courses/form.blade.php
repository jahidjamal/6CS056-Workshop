<form method="POST" action="{{ $action }}" class="flex flex-col gap-5">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <x-form-input name="name" label="Name" :value="$course->name" required />
    <x-form-textarea name="description" label="Description" :value="$course->description" />

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <x-form-input name="duration" label="Duration (weeks)" type="number" min="1" :value="$course->duration" required />
        <x-form-input name="fee" label="Fee" type="number" min="0" step="0.01" :value="$course->fee" required />
    </div>

    <x-form-select name="difficulty" label="Difficulty" :options="['Easy', 'Medium', 'Hard']" :value="$course->difficulty" required />

    <div>
        <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
            <input type="checkbox" name="is_active" value="1" class="size-4 accent-blue-600" @checked(old('is_active', $course->exists ? $course->is_active : true))>
            Active
        </label>
        @error('is_active')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col gap-3 sm:flex-row">
        <x-primary-button>{{ $method === 'POST' ? 'Create' : 'Update' }} Course</x-primary-button>
        <x-secondary-link href="{{ route('courses.index') }}">Cancel</x-secondary-link>
    </div>
</form>

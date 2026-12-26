<form method="POST" action="{{ $action }}" class="flex flex-col gap-5">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <x-form-input name="name" label="Name" :value="$student->name" required />
    <x-form-input name="email" label="Email" type="email" :value="$student->email" required />
    <x-form-input name="phone" label="Phone" :value="$student->phone" required />
    <x-form-textarea name="address" label="Address" :value="$student->address" />
    <x-form-input name="date_of_birth" label="Date of birth" type="date" :value="optional($student->date_of_birth)->format('Y-m-d')" />

    <div class="flex flex-col gap-3 sm:flex-row">
        <x-primary-button>{{ $method === 'POST' ? 'Create' : 'Update' }} Student</x-primary-button>
        <x-secondary-link href="{{ route('students.index') }}">Cancel</x-secondary-link>
    </div>
</form>

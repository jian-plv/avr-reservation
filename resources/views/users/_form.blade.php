@php $editing = isset($user); @endphp
<div class="space-y-5">
    <div>
        <x-input-label for="name" value="Full name" />
        <x-text-input id="name" name="name" :value="old('name', $user->name ?? '')" class="mt-1 block w-full" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="email" value="Email" />
        <x-text-input id="email" type="email" name="email" :value="old('email', $user->email ?? '')" class="mt-1 block w-full" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="role" value="Role" />
        <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy">
            @foreach (\App\Models\User::ROLES as $role)
                <option value="{{ $role }}" @selected(old('role', $user->role ?? 'faculty') === $role)>
                    {{ ['faculty' => 'Faculty / Club Adviser', 'lab_incharge' => 'Lab / AVR In-Charge', 'admin' => 'Admin'][$role] }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('role')" class="mt-2" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="password" :value="$editing ? 'New password (leave blank to keep)' : 'Password'" />
            <x-text-input id="password" type="password" name="password" class="mt-1 block w-full" autocomplete="new-password" :required="! $editing" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Confirm password" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" class="mt-1 block w-full" autocomplete="new-password" />
        </div>
    </div>
</div>

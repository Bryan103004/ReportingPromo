<details class="text-left">
    <summary class="cursor-pointer whitespace-nowrap rounded-md bg-violet-50 px-3 py-1.5 font-medium text-violet-700 hover:bg-violet-100">
        Bagikan / akses
    </summary>
    <div class="mt-2 w-72 max-w-[80vw] rounded-lg border border-gray-200 bg-white p-3 shadow-lg">
        <p class="text-sm font-semibold text-gray-800">User yang punya akses</p>
        <ul class="mt-1 max-h-24 space-y-1 overflow-y-auto text-xs text-gray-600">
            @foreach ($sharedUserIds as $userId)
                @php($accessUser = $usersWithAccess->get($userId))
                @if ($userId === (int) auth()->id())
                    <li>Anda</li>
                @elseif ($accessUser)
                    <li>{{ $accessUser->name }} ({{ $accessUser->username }})</li>
                @endif
            @endforeach
        </ul>

        <form action="{{ route('spreadsheets.share', $item->id) }}" method="POST" class="mt-3 border-t border-gray-100 pt-3">
            @csrf
            @method('PUT')
            <p class="mb-2 text-sm font-semibold text-gray-800">Atur user yang punya akses</p>
            @if ($users->isEmpty())
                <p class="text-xs text-gray-500">Tidak ada user lain yang memiliki akses ke menu spreadsheet.</p>
            @else
                <div class="max-h-32 space-y-1 overflow-y-auto">
                    @foreach ($users as $user)
                        <label for="share-{{ $item->id }}-user-{{ $user->id }}" class="flex items-center gap-2 text-sm text-gray-700">
                            <input
                                id="share-{{ $item->id }}-user-{{ $user->id }}"
                                type="checkbox"
                                name="shared_user_ids[]"
                                value="{{ $user->id }}"
                                {{ in_array((int) $user->id, $sharedUserIds, true) ? 'checked' : '' }}
                                class="rounded border-gray-300 text-violet-600 shadow-sm focus:ring-violet-500">
                            <span>{{ $user->name }} <span class="text-xs text-gray-500">({{ $user->username }})</span></span>
                        </label>
                    @endforeach
                </div>
            @endif

            @error('shared_user_ids')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
            @error('shared_user_ids.*')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror

            <button type="submit" class="mt-3 w-full rounded-md bg-violet-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-violet-700">
                Simpan akses
            </button>
        </form>
    </div>
</details>

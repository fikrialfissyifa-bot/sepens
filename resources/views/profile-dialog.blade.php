@use('App\Support\Avatar')

<dialog id="profile-dialog" class="profile-dialog" aria-labelledby="profile-name">
    <div class="profile-tools row">
        <button type="button" class="icon-button" data-profile-close aria-label="Tutup profil" autofocus><span aria-hidden="true">×</span></button>
    </div>
    <div class="profile-pouch">
        <div class="profile-card">
            <div class="profile-label">
                <span class="profile-brand" aria-hidden="true">✳ sepens.</span>
                <div data-profile-avatar></div>
                <h2 id="profile-name" tabindex="-1"></h2>
                <div data-profile-tag hidden></div>
                <button type="button" data-profile-edit hidden>Edit avatar</button>
            </div>
        </div>
    </div>
    @if($profileEditor?->isApprovedMember())
        <form class="stack card" method="post" action="{{ route('avatar.save') }}"
            data-avatar-editor data-profile-editor="{{ $profileEditor->username }}" hidden>
            @csrf
            <h3 tabindex="-1">Edit avatar</h3>
            <x-avatar-choices :expression="Avatar::expression($profileEditor->avatar_expression_id)"
                :color="Avatar::color($profileEditor->avatar_color_id)" />
            <p class="notice error" role="alert" data-profile-error hidden></p>
            <div class="row">
                <button type="submit" class="primary">Simpan avatar</button>
                <button type="button" data-profile-cancel>Batal</button>
            </div>
        </form>
    @endif
    <p class="sr-only" role="status" data-profile-status></p>
</dialog>

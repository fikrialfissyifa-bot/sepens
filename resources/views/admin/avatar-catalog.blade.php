@use('App\Support\Avatar')
<h2>Kelola Avatar</h2>
@foreach(['expression' => ['Ekspresi', Avatar::expressions()], 'color' => ['Warna', Avatar::colors()]] as $kind => [$label, $choices])
    <section class="card stack">
        <div class="row between">
            <h3>{{ $label }}</h3>
            <a class="btn primary" href="{{ route('admin.avatar.form', $kind) }}">Tambah {{ strtolower($label) }}</a>
        </div>
        <ul class="stack avatar-catalog">
            @foreach($choices as $choice)
                <li class="row between">
                    <div class="row">
                        <x-avatar :expression="$kind === 'expression' ? $choice->id : null"
                            :color="$kind === 'color' ? $choice->id : null" />
                        <span>{{ $choice->name }} @if($kind === 'color')<small>{{ $choice->hex }}</small>@endif</span>
                        @if($choice->is_default)<span class="badge">Bawaan</span>@endif
                    </div>
                    <div class="row">
                        <a class="btn" href="{{ route('admin.avatar.form', [$kind, $choice->id]) }}" aria-label="Edit {{ $choice->name }}">Edit</a>
                        <a class="btn danger" href="{{ route('admin.avatar.confirm', [$kind, $choice->id]) }}" aria-label="Hapus {{ $choice->name }}">Hapus</a>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endforeach
